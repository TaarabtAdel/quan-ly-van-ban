<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Shuchkin\SimpleXLSXGen;

class OfficeController extends Controller
{
    public function user(Request $r)
    {
        $admin = $r->user()->role === 'Quản trị';
        $u = $r->integer('id') ? User::findOrFail($r->integer('id')) : new User;
        abort_unless($admin || $r->user()->is($u), 403);
        $rules = ['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($u->id)], 'password' => [$u->exists ? 'nullable' : 'required', 'string', 'min:8']];
        if ($admin) {
            $rules += ['department' => 'required|string|max:60', 'role' => ['required', Rule::in(Record::ROLES)]];
        }
        $data = $r->validate($rules);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($r->user()->is($u)) {
            unset($data['role']);
        }
        $u->forceFill($data)->save();

        return back()->with('ok', 'Đã lưu tài khoản.');
    }

    public function index(Request $r, $page = 'home')
    {
        $u = $r->user();
        $types = Record::TYPES;
        $menu = ['home' => 'Tổng quan', 'tasks' => 'Việc của tôi', 'report' => 'Báo cáo'] + $types + ($u->role === 'Quản trị' ? ['users' => 'Danh mục'] : []) + ['settings' => 'Cài đặt', 'help' => 'Hướng dẫn', 'search' => 'Tìm kiếm'];
        abort_unless(isset($menu[$page]), 404);
        $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($r->from ? '|after_or_equal:from' : ''), 'q' => 'nullable|string|max:150', 'status' => 'nullable|string', 'id' => 'nullable|integer', 'dept' => 'nullable|string', 'person' => 'nullable|integer']);
        $users = User::orderBy('name')->get()->keyBy('id');
        $all = Record::latest('id')->get()->filter(fn ($d) => $d->visible($u))->keyBy('id');
        $mine = $all->filter(fn ($d) => $d->pending($u));
        $late = $mine->where('due', '!=', null)->filter(fn ($d) => $d->urgency() === 'danger');
        $soon = $mine->filter(fn ($d) => $d->urgency() === 'warning');
        $folders = $all->where('kind', 'folder');
        $base = match ($page) {
            'tasks' => $mine,'search','home','report' => $all,default => $all->where('kind', $page)
        };
        $from = $r->from ?: ($page === 'report' ? today()->startOfYear()->toDateString() : '');
        $to = $r->to ?: ($page === 'report' ? today()->toDateString() : '');
        $list = $base->filter(function ($d) use ($r, $users, $from, $to) {
            $day = $d->created_at->toDateString();
            $person = $users[$d->owner ?: $d->author];

            return (! $from || $day >= $from) && (! $to || $day <= $to) && (! $r->status || $r->status === $d->status) && (! $r->dept || $person->department === $r->dept) && (! $r->person || $r->integer('person') === $person->id) && (! $r->urgency || $d->urgency() === $r->urgency) && (! $r->q || str_contains(mb_strtolower(implode(' ', [$d->title, $d->code, $d->symbol, $d->details['sender'] ?? '', $person->name])), mb_strtolower($r->q)));
        });
        $in = $list->where('kind', 'in');
        $out = $list->where('kind', 'out');
        $done = $in->whereNotNull('finished');
        $ontime = fn ($x) => $x->count() ? round(100 * $x->filter(fn ($d) => ! $d->due || $d->finished->lte($d->due->copy()->endOfDay()))->count() / $x->count()) : 0;
        $rate = $ontime($done);
        $running = $in->where('status', 'Đang xử lý');
        $stats = ['Văn bản đến' => $in->count(), 'Văn bản đi' => $out->count(), 'Đang xử lý' => $running->count(), 'Quá hạn xử lý' => $in->filter(fn ($d) => $d->urgency() === 'danger')->count(), 'Hồ sơ lưu trữ' => $list->where('kind', 'folder')->count(), 'Văn bản đến đã hoàn thành' => $done->count(), 'Tỷ lệ đúng hạn' => $rate.'%'];
        $remark = 'Trong kỳ, đơn vị tiếp nhận '.$in->count().' văn bản đến, lập '.$out->count().' văn bản đi. Có '.$stats['Quá hạn xử lý'].' văn bản đến quá hạn. '.($stats['Quá hạn xử lý'] ? 'Cần đôn đốc người chủ trì và rà soát thời hạn.' : 'Không có văn bản đến tồn quá hạn.');
        if ($r->has('excel')) {
            $rows = [['Phân loại', 'Số sổ', 'Số ký hiệu', 'Trích yếu', 'Trạng thái', 'Ngày tạo', 'Người phụ trách', 'Hạn', 'Vị trí', 'Hồ sơ / liên kết', 'Ngày hoàn tất']];
            if ($page === 'report') {
                $rows = [['Chỉ tiêu', 'Kết quả']];
                foreach ($stats as $key => $v) {
                    $rows[] = [$key, $v];
                }
                $rows[] = ['Nhận xét', $remark];
                $rows[] = [];
                $rows[] = ['Phân loại', 'Số sổ', 'Số ký hiệu', 'Trích yếu', 'Trạng thái', 'Ngày tạo', 'Người phụ trách', 'Hạn', 'Vị trí', 'Hồ sơ / liên kết', 'Ngày hoàn tất'];
            }
            foreach ($list as $x) {
                $rows[] = array_map(fn ($v) => "\0".(string) $v, [$types[$x->kind], $x->code, $x->symbol, $x->title, $x->status, $x->created_at->format('d/m/Y'), $users[$x->owner ?: $x->author]->name, $x->due?->format('d/m/Y'), $x->details['location'] ?? '', $all[$x->folder_id ?: $x->parent_id]->code ?? '', $x->finished?->format('d/m/Y')]);
            }

            return response((string) SimpleXLSXGen::fromArray($rows), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => "attachment; filename=$page.xlsx"]);
        }
        $size = 14;
        $rows = $list->forPage(max(1, $r->integer('p', 1)), $size);
        $table = $r->has('table') || ($page === 'loan' && ! $r->id && ! $r->view);
        $d = $r->id ? ($base[$r->id] ?? abort(404)) : ($table ? null : $rows->first());
        $actions = $steps = [];
        if ($d && ! in_array($page, ['home', 'report']) && ! $r->has('new')) {
            if (! $table && $r->id && $d->kind === 'internal' && in_array($u->id, $d->people) && ! isset($d->reads[$u->id])) {
                DB::transaction(function () use ($d, $u) {
                    $fresh = Record::lockForUpdate()->findOrFail($d->id);
                    $fresh->reads = $fresh->reads + [$u->id => now()->format('d/m/Y H:i')];
                    if (! array_diff($fresh->people, array_keys($fresh->reads))) {
                        $fresh->finished = now();
                    }
                    $fresh->save();
                    $d->refresh();
                });
            }
            $actions = Workflow::actions($d, $u);
            $steps = DB::table('steps')->where('record_id', $d->id)->latest('id')->get();
        }
        $recent = DB::table('steps')->whereIn('record_id', $all->keys())->latest('id')->limit(20)->get();
        $part = match ($page) {
            'home','report' => $page,'users','settings','help' => 'admin',default => 'inbox'
        };

        return view('office', get_defined_vars());
    }
}
