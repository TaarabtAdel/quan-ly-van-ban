<?php

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class Workflow
{
    public static function actions(Record $record, User $user): array
    {
        $actions = [];
        if ($record->pending($user)) {
            $actions = match ($record->status) {
                'Chờ bút phê' => ['assign' => 'Bút phê, giao xử lý'],
                'Đang xử lý' => $record->owner === $user->id ? ['submit' => 'Báo cáo kết quả', 'move' => 'Đổi người xử lý'] : [],
                'Chờ duyệt kết quả' => ['finish' => 'Duyệt kết quả', 'redo' => 'Yêu cầu làm lại'],
                'Dự thảo' => ['edit' => 'Sửa dự thảo', 'send' => 'Trình duyệt'],
                'Chờ duyệt' => ['approve' => 'Duyệt, ký', 'reject' => 'Trả lại sửa'],
                'Chờ cấp số' => ['issue' => 'Cấp số, phát hành'],
                'Chờ mượn' => ['lend' => 'Duyệt mượn', 'deny' => 'Từ chối'],
                default => []
            };
        }
        if ($record->status === 'Chờ duyệt' && $user->id === $record->author) {
            $actions['recall'] = 'Thu hồi';
        }
        if ($record->status === 'Đang mượn' && Record::clerk($user)) {
            $actions['return'] = 'Nhận lại';
        }
        if (Record::clerk($user) && in_array($record->status, ['Đã phát hành', 'Hoàn thành'])) {
            $actions['archive'] = 'Lưu hồ sơ';
        }
        $participant = $record->pending($user)
            || in_array($user->id, [$record->reviewer, $record->author, $record->owner], true)
            || in_array($user->id, $record->people, true);
        if ($participant && in_array($record->kind, ['in', 'out', 'internal'], true)) {
            $actions['comment'] = 'Ghi ý kiến';
        }

        return $actions;
    }

    public static function waitingFor(Record $record, Collection $users): ?array
    {
        $reviewer = $users->get($record->reviewer)?->name;
        $author = $users->get($record->author)?->name;
        $pending = match ($record->status) {
            'Chờ bút phê' => [$reviewer, 'Bút phê, giao xử lý'],
            'Đang xử lý' => [$users->get($record->owner)?->name, 'Báo cáo kết quả'],
            'Chờ duyệt kết quả' => [$reviewer, 'Duyệt kết quả'],
            'Dự thảo' => [$author, 'Trình duyệt'],
            'Chờ duyệt' => [$reviewer, 'Duyệt, ký'],
            'Chờ cấp số' => ['Văn thư', 'Cấp số, phát hành'],
            'Chờ mượn' => ['Văn thư', 'Duyệt mượn hồ sơ'],
            'Đang mượn' => [$author, 'Trả hồ sơ'],
            'Đã gửi' => [
                $users->only(array_diff($record->people, array_keys($record->reads)))
                    ->pluck('name')->join(', '),
                'Đọc văn bản',
            ],
            default => null,
        };

        if (empty($pending[0])) {
            return null;
        }

        return ['person' => $pending[0], 'action' => $pending[1]];
    }

    public static function leader(Request $request): int
    {
        $request->validate(['reviewer' => 'required|integer|exists:users,id']);
        $user = User::findOrFail($request->reviewer);
        if (! Record::leader($user)) {
            throw ValidationException::withMessages(['reviewer' => 'Chọn lãnh đạo hoặc trưởng phòng.']);
        }

        return $user->id;
    }

    public static function change(Request $request, int $id, string $action): Record
    {
        $record = Record::lockForUpdate()->findOrFail($id);
        abort_unless($record->visible($request->user()), 403);
        $label = self::actions($record, $request->user())[$action] ?? abort(403);
        $requiresNote = in_array($action, ['submit', 'redo', 'reject', 'comment', 'deny'], true);
        $request->validate([
            'note' => [$requiresNote ? 'required' : 'nullable', 'string', 'max:8000'],
        ]);

        switch ($action) {
            case 'assign':
            case 'move':
                $request->validate([
                    'owner' => 'required|integer|exists:users,id|not_in:'.$record->reviewer,
                    'people' => 'array',
                    'people.*' => 'integer|distinct|exists:users,id',
                    'due' => 'required|date',
                ]);
                $record->owner = (int) $request->owner;
                $record->people = array_map('intval', $request->input('people', []));
                $record->due = $request->due;
                $record->status = 'Đang xử lý';
                break;
            case 'edit':
                $request->validate(['body' => 'required|string|max:30000', 'title' => 'required|string|max:255']);
                $record->title = $request->title;
                $record->details = ['body' => $request->body] + $record->details;
                break;
            case 'send':
                $record->reviewer = self::leader($request);
                if ($record->author === $record->reviewer) {
                    throw ValidationException::withMessages(['reviewer' => 'Chọn người khác duyệt dự thảo.']);
                }
                $record->status = 'Chờ duyệt';
                break;
            case 'reject':
            case 'recall':
                $record->status = 'Dự thảo';
                $record->reviewer = null;
                break;
            case 'approve':
                $record->status = 'Chờ cấp số';
                break;
            case 'issue':
                $details = $record->details;
                $prefix = implode('-', [$details['type'], $details['unit'], $details['department']]);
                $record->code = Record::number($prefix);
                $record->symbol = $record->code;
                $record->status = 'Đã phát hành';
                $record->finished = now();
                break;
            case 'submit':
                $record->status = 'Chờ duyệt kết quả';
                break;
            case 'redo':
                $record->status = 'Đang xử lý';
                break;
            case 'finish':
                $record->status = 'Hoàn thành';
                $record->finished = now();
                break;
            case 'archive':
                $folder = Record::where('kind', 'folder')->findOrFail($request->integer('folder_id'));
                $record->folder_id = $folder->id;
                $record->status = 'Đã lưu hồ sơ';
                break;
            case 'lend':
                Record::lockForUpdate()->findOrFail($record->parent_id);
                if (Record::where('parent_id', $record->parent_id)->where('status', 'Đang mượn')->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['loan' => 'Hồ sơ đang được mượn.']);
                }
                $record->status = 'Đang mượn';
                break;
            case 'deny':
            case 'return':
                $record->status = $action === 'deny' ? 'Từ chối' : 'Đã trả';
                $record->finished = now();
                break;
        }
        $record->files = array_merge($record->files, Attachments::upload($request));
        $record->save();
        $record->logStep($label, $request->note);
        if ($action !== 'comment') {
            Notices::dispatch($record);
        }

        return $record;
    }
}
