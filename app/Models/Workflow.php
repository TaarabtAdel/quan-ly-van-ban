<?php

namespace App\Models;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class Workflow
{
    public static function actions(Record $d, User $u): array
    {
        $a = [];
        if ($d->pending($u)) {
            $a = match ($d->status) {
                'Chờ bút phê' => ['assign' => 'Bút phê, giao xử lý'],
                'Đang xử lý' => $d->owner === $u->id ? ['submit' => 'Báo cáo kết quả', 'move' => 'Chuyển xử lý'] : [],
                'Chờ duyệt kết quả' => ['finish' => 'Duyệt kết quả', 'redo' => 'Yêu cầu làm lại'],
                'Dự thảo' => ['edit' => 'Sửa dự thảo', 'send' => 'Trình duyệt'],
                'Chờ duyệt' => ['approve' => 'Duyệt, ký', 'reject' => 'Trả lại sửa'],
                'Chờ cấp số' => ['issue' => 'Cấp số, phát hành'],
                'Chờ mượn' => ['lend' => 'Duyệt mượn', 'deny' => 'Từ chối'],
                default => []
            };
        }
        if ($d->status === 'Chờ duyệt' && $u->id === $d->author) {
            $a['recall'] = 'Thu hồi';
        }
        if ($d->status === 'Đang mượn' && Record::clerk($u)) {
            $a['return'] = 'Nhận lại';
        }
        if (Record::clerk($u) && in_array($d->status, ['Đã phát hành', 'Hoàn thành'])) {
            $a['archive'] = 'Lưu hồ sơ';
        }
        if (in_array($d->kind, ['in', 'out', 'internal']) && ($d->pending($u) || in_array($u->id, [$d->reviewer, $d->author, $d->owner]) || in_array($u->id, $d->people))) {
            $a['comment'] = 'Ghi ý kiến';
        }

        return $a;
    }

    public static function leader(Request $r)
    {
        $r->validate(['reviewer' => 'required|integer|exists:users,id']);
        $user = User::findOrFail($r->reviewer);
        if (! Record::leader($user)) {
            throw ValidationException::withMessages(['reviewer' => 'Chọn lãnh đạo hoặc trưởng phòng.']);
        }

        return $user->id;
    }

    public static function create(Request $r, string $kind)
    {
        abort_unless(isset(Record::TYPES[$kind]) && Record::canCreate($kind, $r->user()), 403);
        $rules = ['title' => 'required|string|max:255', 'secret' => 'nullable|boolean', 'due' => 'nullable|date', 'people' => 'array', 'people.*' => 'integer|distinct|exists:users,id', 'link' => 'nullable|url:http,https|max:2000', 'body' => 'nullable|string|max:30000'];
        foreach (['type', 'unit', 'department', 'sender', 'location', 'symbol'] as $key) {
            $rules[$key] = 'nullable|string|max:80';
        }
        $r->validate(match ($kind) {
            'in' => ['symbol' => 'required|string|max:100', 'sender' => 'required|string|max:150', 'dated' => 'required|date'],
            'out' => ['type' => 'required|string|max:50', 'unit' => 'required|alpha_dash|max:20', 'department' => 'required|alpha_dash|max:20', 'parent_id' => 'nullable|integer'],
            'internal' => ['people' => 'required|array|min:1'],
            'folder' => ['location' => 'required|string|max:150', 'years' => 'required|integer|min:1|max:500', 'dated' => 'required|date'],
            'loan' => ['parent_id' => 'required|integer', 'due' => 'required|date|after_or_equal:today'],
            default => []
        } + $rules);
        $d = new Record(['author' => $r->user()->id, 'kind' => $kind, 'title' => $r->title, 'secret' => in_array($kind, ['in', 'out', 'internal']) && $r->boolean('secret'), 'people' => $kind === 'internal' ? array_map('intval', $r->input('people', [])) : [], 'files' => [], 'reads' => [], 'details' => $r->only('body', 'link', 'type', 'department', 'unit', 'location', 'sender', 'dated', 'years'), 'due' => in_array($kind, ['in', 'out', 'loan', 'internal']) ? $r->due : null]);
        $d->status = match ($kind) {
            'in' => 'Chờ bút phê','out' => 'Dự thảo','internal' => 'Đã gửi','folder' => 'Đang lưu','loan' => 'Chờ mượn','form' => 'Dùng chung'
        };
        if ($kind === 'in') {
            $d->reviewer = self::leader($r);
            $d->symbol = trim($r->symbol);
            $d->code = Record::number('ĐẾN');
            if (Record::where('kind', 'in')->where('symbol', $d->symbol)->whereYear('created_at', now()->year)->lockForUpdate()->first() && ! $r->boolean('confirm')) {
                throw ValidationException::withMessages(['symbol' => 'Số ký hiệu đã có trong năm. Kiểm tra lại hoặc xác nhận trùng để tiếp tục.']);
            }
        }
        if ($kind === 'folder') {
            $d->due = \Carbon\Carbon::parse($r->dated)->addYearsNoOverflow((int) $r->years);
        }
        if ($kind === 'loan' || ($kind === 'out' && $r->parent_id)) {
            $p = Record::where('kind', $kind === 'loan' ? 'folder' : 'in')->lockForUpdate()->findOrFail($r->parent_id);
            abort_unless($p->visible($r->user()), 403);
            $d->parent_id = $p->id;
            $d->secret = $d->secret || $p->secret;
            if ($kind === 'loan' && Record::where('parent_id', $p->id)->where('author', $d->author)->whereIn('status', ['Đang mượn', 'Chờ mượn'])->exists()) {
                throw ValidationException::withMessages(['loan' => 'Bạn đã có yêu cầu mượn hồ sơ này.']);
            }
        }
        if (! in_array($kind, ['in', 'out'])) {
            $d->code = Record::number(['in' => 'ĐẾN', 'folder' => 'HS', 'internal' => 'NB', 'loan' => 'PM', 'form' => 'BM'][$kind]);
        }
        $d->files = Attachments::upload($r);
        $d->save();
        $d->logStep(['in' => 'Vào sổ', 'out' => 'Soạn dự thảo', 'internal' => 'Gửi nội bộ', 'folder' => 'Tạo hồ sơ', 'loan' => 'Xin mượn', 'form' => 'Thêm biểu mẫu'][$kind]);
        Notices::dispatch($d);

        return $d;
    }

    public static function change(Request $r, $id, string $action)
    {
        $d = Record::lockForUpdate()->findOrFail($id);
        abort_unless($d->visible($r->user()), 403);
        $label = self::actions($d, $r->user())[$action] ?? abort(403);
        $r->validate(['note' => (in_array($action, ['submit', 'redo', 'reject', 'comment', 'deny']) ? 'required' : 'nullable').'|string|max:8000']);
        switch ($action) {
            case 'assign':case 'move':
                $r->validate(['owner' => 'required|integer|exists:users,id', 'people' => 'array', 'people.*' => 'integer|distinct|exists:users,id', 'due' => 'required|date']);
                $d->owner = (int) $r->owner;
                $d->people = array_map('intval', $r->input('people', []));
                $d->due = $r->due;
                $d->status = 'Đang xử lý';
                break;
            case 'edit':
                $r->validate(['body' => 'required|string|max:30000', 'title' => 'required|string|max:255']);
                $d->title = $r->title;
                $d->details = ['body' => $r->body] + $d->details;
                break;
            case 'send':
                $d->reviewer = self::leader($r);
                if ($d->author === $d->reviewer) {
                    throw ValidationException::withMessages(['reviewer' => 'Chọn người khác duyệt dự thảo.']);
                }
                $d->status = 'Chờ duyệt';
                break;
            case 'reject':case 'recall':$d->status = 'Dự thảo';
                $d->reviewer = null;
                break;
            case 'approve':$d->status = 'Chờ cấp số';
                break;
            case 'issue':
                $m = $d->details;
                $d->symbol = $d->code = Record::number(implode('-', [$m['type'], $m['unit'], $m['department']]));
                $d->status = 'Đã phát hành';
                $d->finished = now();
                break;
            case 'submit':$d->status = 'Chờ duyệt kết quả';
                break;
            case 'redo':$d->status = 'Đang xử lý';
                break;
            case 'finish':$d->status = 'Hoàn thành';
                $d->finished = now();
                break;
            case 'archive':
                $p = Record::where('kind', 'folder')->findOrFail($r->integer('folder_id'));
                $d->folder_id = $p->id;
                $d->status = 'Đã lưu hồ sơ';
                break;
            case 'lend':
                Record::lockForUpdate()->findOrFail($d->parent_id);
                if (Record::where('parent_id', $d->parent_id)->where('status', 'Đang mượn')->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['loan' => 'Hồ sơ đang được mượn.']);
                }
                $d->status = 'Đang mượn';
                break;
            case 'deny':case 'return':$d->status = $action === 'deny' ? 'Từ chối' : 'Đã trả';
                $d->finished = now();
                break;
        }
        $d->files = array_merge($d->files, Attachments::upload($r));
        $d->save();
        $d->logStep($label, $r->note);
        if ($action !== 'comment') {
            Notices::dispatch($d);
        }

        return $d;
    }
}
