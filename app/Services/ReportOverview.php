<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReportOverview
{
    public const LABELS = ['Nhiệm vụ đến hạn', 'Đơn vị chủ trì', 'Nhiệm vụ hoàn thành', 'Chỉ tiêu đạt', 'Báo cáo đã nộp'];

    public static function load(Request $request, OfficeWorkspace $workspace): array
    {
        $year = $request->integer('year') ?: today()->year;
        $quarter = $request->integer('quarter');
        $unit = $request->input('unit');
        $jobs = WorkBoard::visible($workspace->records);
        $units = $jobs->pluck('unit')->merge($workspace->users->pluck('department'))->filter()->unique()->sort();
        $years = $jobs->pluck('due')->merge(DB::table('committee_reports')->pluck('month'))->merge(DB::table('indicator_results')->distinct()->pluck('month'))
            ->filter()->map(fn ($d) => (int) substr($d, 0, 4))->merge(range(today()->year - 4, today()->year + 1))->push($year)->unique()->sortDesc();
        $filtered = $jobs->filter(fn ($j) => ! $unit || $j->unit === $unit);
        $full = Record::clerk($request->user()) || $request->user()->role === 'Lãnh đạo';
        $current = self::period($workspace, $filtered, $year, $quarter, $unit, $full);
        $prior = self::period($workspace, $filtered, $year - 1, $quarter, $unit, $full);
        $changes = [];
        foreach ($current['numbers'] as $i => $now) {
            $before = $prior['numbers'][$i];
            $changes[] = $before ? round(($now - $before) * 100 / $before, 1) : null;
        }
        $labels = self::LABELS;

        return $current + compact('jobs', 'year', 'years', 'quarter', 'units', 'unit', 'changes', 'labels', 'full');
    }

    private static function period($workspace, $jobs, $year, $quarter, $unit, $full): array
    {
        $first = $quarter ? 3 * $quarter - 2 : 1;
        $last = $quarter ? 3 * $quarter : 12;
        $start = sprintf('%04d-%02d', $year, $first);
        $end = sprintf('%04d-%02d', $year, $last);
        $due = $jobs->filter(fn ($j) => $j->due && substr($j->due, 0, 7) >= $start && substr($j->due, 0, 7) <= $end);
        $completed = $due->where('stage', 'done');
        $late = $due->filter(fn ($j) => ! $j->completed_at && $j->due < today()->toDateString());
        $sectors = $due->countBy('sector')->sortDesc()->all();
        $completion = ['Hoàn thành' => $completed->count(), 'Đang thực hiện' => $due->count() - $completed->count() - $late->count(), 'Quá hạn' => $late->count()];
        $series = [];
        foreach (range($first, $last) as $m) {
            $period = sprintf('%04d-%02d', $year, $m);
            $series[$m] = $period > today()->format('Y-m') ? null : $jobs->filter(fn ($j) => $j->completed_at && substr($j->completed_at, 0, 7) === $period)->count();
        }
        $indicators = DB::table('indicators')->whereIn('mission_id', $jobs->keys())->where('start', '<=', $end)->get()
            ->filter(fn ($i) => $i->frequency !== 'year' || $last === 12)->keyBy('id');
        $results = DB::table('indicator_results')->whereIn('indicator_id', $indicators->keys())->whereBetween('month', [$start, $end])
            ->where('state', 'approved')->orderBy('month')->get()->keyBy('indicator_id');
        $ratios = [];
        foreach ($indicators as $id => $indicator) {
            $entry = $results->get($id);
            $d = json_decode($entry->data ?? '{}', true);
            $percent = isset($d['amount'],$d['total']) && $d['total'] > 0 && ($d['quality'] ?? '') === 'confirmed' ? round($d['amount'] * 100 / $d['total'], 1) : null;
            $ratios[] = ['id' => $id, 'name' => $indicator->name, 'period' => $entry->month ?? $end, 'percent' => $percent, 'met' => $percent !== null && $d['amount'] >= $d['total']];
        }
        $reports = DB::table('committee_reports')->whereBetween('month', [$start, $end])->whereIn('state', $full ? ['approved', 'pending'] : ['approved'])
            ->orderByDesc('month')->get()->map(function ($r) use ($workspace) {
                $event = collect(json_decode($r->history ?? '[]', true))->where('op', 'submit')->last();
                $r->unit = $event['unit'] ?? $workspace->users->get($r->author)?->department ?? '—';
                $r->submitted = $event['at'] ?? null;
                $r->name = json_decode($r->snapshot ?? '{}', true)['title'] ?? 'Báo cáo tháng '.$r->month;
                $r->label = $r->state === 'approved' ? 'Đã duyệt' : 'Chờ duyệt';

                return $r;
            })->filter(fn ($r) => ! $unit || $r->unit === $unit)->values();
        $numbers = [$due->count(), $due->pluck('unit')->filter()->unique()->count(), $completed->count(), collect($ratios)->where('met', true)->count(), $reports->count()];

        return compact('start', 'end', 'sectors', 'completion', 'series', 'ratios', 'reports', 'numbers');
    }

    public static function export(array $data)
    {
        $rows = [['Báo cáo tổng hợp', $data['start'], $data['end'], $data['unit'] ?: 'Tất cả đơn vị'], ['Thống kê', 'Kết quả', 'So với cùng kỳ năm trước']];
        foreach ($data['numbers'] as $i => $value) {
            $rows[] = [self::LABELS[$i], $i === 3 ? $value.'/'.count($data['ratios']) : $value, $data['changes'][$i] === null ? '—' : $data['changes'][$i].'%'];
        }
        foreach (['sectors' => 'Lĩnh vực', 'completion' => 'Trạng thái', 'series' => 'Tháng hoàn thành'] as $key => $name) {
            $rows[] = [$name, 'Số nhiệm vụ'];
            foreach ($data[$key] as $label => $n) {
                $rows[] = [$label, $n ?? '—'];
            }
        }
        $rows[] = ['Chỉ tiêu', 'Kỳ', 'Tỷ lệ'];
        foreach ($data['ratios'] as $r) {
            $rows[] = [$r['name'], $r['period'], $r['percent'] === null ? '—' : $r['percent'].'%'];
        }
        $rows[] = ['Tên báo cáo', 'Đơn vị nộp', 'Kỳ báo cáo', 'Ngày nộp', 'Trạng thái'];
        foreach ($data['reports'] as $r) {
            $rows[] = [$r->name, $r->unit, $r->month, $r->submitted ?? '—', $r->label];
        }

        return MissionExport::committee($rows, $data['start'].'_'.$data['end'], 'xlsx');
    }
}
