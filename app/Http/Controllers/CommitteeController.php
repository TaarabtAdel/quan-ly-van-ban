<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\CommitteeReport;
use App\Services\MissionExport;
use App\Services\OfficeWorkspace;
use App\Services\ReportOverview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommitteeController extends Controller
{
    public function overview(Request $request)
    {
        $request->validate([
            'year' => 'nullable|integer|between:1900,2100',
            'quarter' => 'nullable|integer|between:0,4',
            'unit' => 'nullable|string|max:255',
            'export' => 'sometimes|in:xlsx',
        ]);
        $workspace = new OfficeWorkspace($request->user());
        $data = ReportOverview::load($request, $workspace);
        if ($request->has('export')) {
            return ReportOverview::export($data);
        }

        return view('office', $workspace->layout('monthly', 'report-overview') + $data);
    }

    public function index(Request $request)
    {
        $request->validate(['month' => 'sometimes|required|date_format:Y-m', 'export' => 'sometimes|in:docx,xlsx', 'revision' => 'nullable|integer|min:1']);
        $month = $request->input('month', today()->format('Y-m'));
        $workspace = new OfficeWorkspace($request->user());
        $report = DB::table('committee_reports')->where('month', $month)->first();
        $history = json_decode($report->history ?? '[]', true);
        $fields = json_decode($report->fields ?? '[]', true);
        $state = $report->state ?? 'draft';
        $snapshot = json_decode($report->snapshot ?? 'null', true);
        if ($request->filled('revision')) {
            $snapshot = $history[$request->integer('revision') - 1]['approved'] ?? null;
            abort_unless($snapshot, 404);
            $state = 'archive';
            $fields = $snapshot['fields'];
        }
        $canEdit = Record::clerk($request->user());
        $canApprove = in_array($request->user()->role, ['Quản trị', 'Lãnh đạo']);
        if (! $canEdit && ! $canApprove && ! in_array($state, ['approved', 'archive'])) {
            abort_if($request->has('export'), 403);

            return redirect()->route('missions.index', compact('month'))->with('ok', 'Báo cáo tháng chưa được duyệt. Bạn có thể kiểm tra và cập nhật số liệu đơn vị.');
        }
        $summary = $snapshot ?? CommitteeReport::build($workspace, $month, $fields);
        if ($request->has('export')) {
            abort_unless(in_array($state, ['approved', 'archive']) && empty($summary['missing']), 403);

            return MissionExport::committee($summary['rows'], $month, $request->input('export'));
        }
        $months = DB::table('committee_reports')->orderByDesc('month')->pluck('state', 'month');

        return view('office', $workspace->layout('monthly', 'monthly') + compact('report', 'months', 'month', 'history', 'fields', 'state', 'summary', 'canEdit', 'canApprove'));
    }

    public function save(Request $request)
    {
        $request->validate(['month' => 'required|date_format:Y-m', 'op' => 'required|in:save,submit,return,approve,reopen', 'version' => 'required|integer|min:0']);
        $user = $request->user();
        $month = $request->month;
        $op = $request->op;
        DB::transaction(function () use ($request, $user, $month, $op) {
            DB::table('report_months')->insertOrIgnore(['month' => $month]);
            $period = DB::table('report_months')->where('month', $month);
            $lock = $period->lockForUpdate()->first();
            DB::table('committee_reports')->insertOrIgnore(['month' => $month]);
            $query = DB::table('committee_reports')->where('month', $month);
            $row = $query->lockForUpdate()->first();
            if ($request->integer('version') !== $row->version) {
                throw ValidationException::withMessages(['version' => 'Báo cáo đã thay đổi, vui lòng tải lại.']);
            }
            $history = json_decode($row->history ?? '[]', true);
            $event = ['by' => $user->id, 'at' => now()->toDateTimeString(), 'op' => $op];
            $changes = ['version' => $row->version + 1];
            if (in_array($op, ['save', 'submit'])) {
                abort_unless(Record::clerk($user) && $row->state === 'draft', 403);
                $request->validate(['fields' => 'required|array|max:27', 'fields.*' => 'nullable|string|max:12000']);
                $fields = array_intersect_key($request->input('fields'), CommitteeReport::tables() + array_flip(array_map(fn ($i) => 's'.$i, range(0, 7))));
                $changes += ['fields' => json_encode($fields), 'author' => $user->id];
                if ($op === 'submit') {
                    $event['unit'] = $user->department;
                    $summary = CommitteeReport::build(new OfficeWorkspace($user), $month, $fields);
                    if ($summary['missing']) {
                        throw ValidationException::withMessages(['fields' => implode(' · ', $summary['missing'])]);
                    }
                    $changes += ['state' => 'pending', 'snapshot' => json_encode($summary + compact('fields'))];
                }
            } else {
                abort_unless(in_array($user->role, ['Quản trị', 'Lãnh đạo']), 403);
                abort_unless($row->state === ($op === 'reopen' ? 'approved' : 'pending'), 409);
                if ($op === 'approve') {
                    abort_if($row->author === $user->id, 403);
                    $changes += ['state' => 'approved'];
                    $period->update(['closed' => true]);
                    $event['approved'] = json_decode($row->snapshot, true);
                } else {
                    $event += $request->validate(['reason' => 'required|string|max:1500']);
                    $changes += ['state' => 'draft', 'snapshot' => null];
                    if ($op === 'reopen') {
                        $log = json_decode($lock->log ?? '[]', true);
                        $log[] = $event;
                        $period->update(['closed' => false, 'log' => json_encode($log)]);
                    }
                }
            }
            $history[] = $event;
            $query->update($changes + ['history' => json_encode($history)]);
        });

        return redirect()->route('monthly.index', compact('month'))->with('ok', 'Đã cập nhật báo cáo.');
    }

    public function configure(Request $request)
    {
        abort_unless($request->user()->role === 'Quản trị', 403);
        if ($request->has('unit')) {
            $request->validate(['unit' => 'required|string|max:100|unique:committee_units,name']);
            DB::table('committee_units')->insert(['name' => $request->unit]);
        } else {
            $settings = $request->validate(['name' => 'required|string|max:150', 'start' => 'required|integer|between:1,28', 'end' => 'required|integer|between:1,28', 'due' => 'required|integer|between:1,28|gte:end', 'lead' => 'required|integer|min:0|lt:due', 'columns' => 'nullable|array|max:19', 'columns.*' => 'nullable|string|max:300']);
            foreach (['start', 'end', 'due', 'lead'] as $key) {
                $settings[$key] = (int) $settings[$key];
            }
            $settings['columns'] = $settings['columns'] ?? [];
            DB::table('committee_settings')->updateOrInsert(['id' => 1], ['settings' => json_encode($settings)]);
        }

        \App\Services\AdminDashboard::log($request->user(),$request->has('unit')?'Thêm đơn vị':'Cấu hình báo cáo',$request->input('unit')??'Thiết lập kỳ và biểu mẫu');
        return back()->with('ok', 'Đã lưu cấu hình.');
    }
}
