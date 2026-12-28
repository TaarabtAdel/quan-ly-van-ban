<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Shuchkin\SimpleXLSXGen;

final class DirectiveRegister
{
    public const TYPES = ['Công văn', 'Chỉ đạo', 'Hướng dẫn', 'Thông báo', 'Quyết định', 'Giấy mời', 'Báo cáo', 'Kế hoạch', 'Tờ trình', 'Nghị quyết', 'Chỉ thị', 'Khác'];

    public const STATES = ['done' => 'Đã triển khai', 'active' => 'Đang triển khai', 'new' => 'Chưa triển khai'];

    private const CATALOG_ID = 2;

    public static function catalog()
    {
        return json_decode(DB::table('committee_settings')->where('id', self::CATALOG_ID)->value('settings') ?? 'null', true) ?? self::TYPES;
    }

    public static function updateCatalog(Request $request): void
    {
        abort_unless(Record::clerk($request->user()), 403);
        $request->validate(['category' => 'required|string|max:80', 'operation' => 'required|in:add,hide,rename', 'original'=>'required_if:operation,rename|nullable|string|max:80']);
        $name = str($request->category)->squish()->toString();
        DB::transaction(function () use ($request, $name) {
            DB::table('committee_settings')->insertOrIgnore(['id' => self::CATALOG_ID, 'settings' => json_encode(self::TYPES)]);
            $row = DB::table('committee_settings')->where('id', self::CATALOG_ID);
            $types = collect(json_decode($row->lockForUpdate()->first()->settings, true));
            if ($request->operation === 'rename') {
                abort_unless($request->user()->role==='Quản trị',403);
                $index=$types->search($request->original,true);
                if ($index===false || $types->except([$index])->contains(fn($type)=>mb_strtolower($type)===mb_strtolower($name))) {
                    throw ValidationException::withMessages(['category'=>'Tên đã tồn tại hoặc danh mục đã thay đổi.']);
                }
                $types[$index]=$name;
            } elseif ($request->operation === 'add') {
                if ($types->contains(fn ($type) => mb_strtolower($name) === mb_strtolower($type))) {
                    throw ValidationException::withMessages(['category' => 'Loại văn bản đã tồn tại.']);
                }
                $types->push($name);
            } else {
                $types = $types->reject(fn ($type) => $type === $name);
                if ($types->isEmpty()) {
                    throw ValidationException::withMessages(['category' => 'Cần giữ ít nhất một loại văn bản.']);
                }
            }
            $row->update(['settings' => json_encode($types->values())]);
        });
    }

    public static function render(Request $request, OfficeWorkspace $workspace, array $listing, array $bookmarks, ?int $selectedId)
    {
        $request->validate(['type' => 'nullable|string|max:80', 'implementation' => 'nullable|in:new,active,done', 'year' => 'nullable|integer|between:1000,9999', 'size' => 'nullable|in:6,10,20,50']);
        $base = $listing['base'];
        $jobs = WorkBoard::visible($workspace->records);
        $related = [];
        foreach ($jobs as $job) {
            if ($job->record_id) {
                $related[$job->record_id][$job->id] = $job;
            }
        }
        foreach (DB::table('mission_links')->whereIn('record_id', $base->keys())->get() as $link) {
            if (isset($jobs[$link->mission_id])) {
                $related[$link->record_id][$link->mission_id] = $jobs[$link->mission_id];
            }
        }
        $info = $base->map(function ($doc) use ($related) {
            $tasks = collect($related[$doc->id] ?? []);
            $done = $tasks->where('stage', 'done')->count();
            $state = match (true) {
                $tasks->isEmpty() && ($doc->finished || in_array($doc->status, ['Hoàn thành', 'Đã lưu hồ sơ'])) => 'done',
                $tasks->isEmpty() && ($doc->owner || in_array($doc->status, ['Đang xử lý', 'Chờ duyệt kết quả'])) => 'active',
                $done && $done === $tasks->count() => 'done',
                $tasks->contains(fn ($job) => $job->reviewer || $job->owner || $job->stage === 'done') => 'active',
                default => 'new',
            };
            $type = $doc->details['type'] ?? 'Công văn';
            $dated = $doc->details['dated'] ?? null;

            return compact('tasks', 'done', 'state', 'type', 'dated');
        });
        $catalog = self::catalog();
        $categories = collect($catalog)->merge($info->pluck('type'))->unique();
        $years = $info->pluck('dated')->filter()->map(fn ($day) => substr($day, 0, 4))->push(today()->year)->unique()->sortDesc();
        $matched = $listing['list']->filter(fn ($doc) => (! $request->filled('type') || $info[$doc->id]['type'] === $request->input('type')) &&
            (! $request->filled('year') || substr($info[$doc->id]['dated'] ?? '', 0, 4) == $request->year));
        $counts = $matched->countBy(fn ($doc) => $info[$doc->id]['state']);
        $list = $matched->filter(fn ($doc) => ! $request->filled('implementation') || $info[$doc->id]['state'] === $request->implementation);
        $states = self::STATES;
        if ($request->has('excel')) {
            $data = [['Số ký hiệu', 'Ngày ban hành', 'Trích yếu', 'Loại văn bản', 'Cơ quan ban hành', 'Người ký', 'Trạng thái', 'Số nhiệm vụ', 'Đã hoàn thành']];
            foreach ($list as $doc) {
                $meta = $info[$doc->id];
                $data[] = array_map(fn ($v) => "\0".$v, [$doc->symbol, $meta['dated'], $doc->title, $meta['type'], $doc->details['sender'] ?? '', $doc->details['signer'] ?? '', $states[$meta['state']], $meta['tasks']->count(), $meta['done']]);
            }

            return response((string) SimpleXLSXGen::fromArray($data), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename=van-ban-chi-dao.xlsx']);
        }
        $size = $request->integer('size', 6) ?: 6;
        $pages = max(1, ceil($list->count() / $size));
        $current = min($pages, max(1, $request->integer('p', 1)));
        if ($selectedId && $list->has($selectedId)) {
            $current = intdiv($list->keys()->search($selectedId), $size) + 1;
        }
        $rows = $list->forPage($current, $size);
        $d = $selectedId ? $base->get($selectedId) : $rows->first();
        $filters = $request->only(['q', 'type', 'year', 'implementation', 'p', 'size', 'saved', 'from', 'to', 'status', 'urgency', 'person', 'dept']);
        $waiting = $d && $d->owner ? Workflow::waitingFor($d, $workspace->users) : null;
        $steps = $d ? DB::table('steps')->where('record_id', $d->id)->latest('id')->get() : collect();

        return view('office', $workspace->layout('in', 'directives') + compact('base', 'list', 'matched', 'bookmarks', 'jobs', 'info', 'states', 'catalog', 'categories', 'years', 'counts', 'size', 'current', 'pages', 'rows', 'd', 'filters', 'waiting', 'steps'));
    }
}
