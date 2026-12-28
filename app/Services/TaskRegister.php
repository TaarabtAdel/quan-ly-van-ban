<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Shuchkin\SimpleXLSXGen;

final class TaskRegister
{
    public static function load(Request $request, $workspace, $missions): array
    {
        $year = $request->integer('year') ?: today()->year;
        $user = $request->user();
        $units = $missions->pluck('unit')->filter()->unique()->sort();
        $years = $missions->map(fn ($m) => substr($m->due ?? $m->registered ?? '', 0, 4))->filter()->push($year, today()->year, today()->year + 1)->unique()->sortDesc();
        $jobs = $missions->filter(fn ($m) => ! $m->due || substr($m->due, 0, 4) == $year || ($year === today()->year && ! $m->completed_at && $m->due < today()->toDateString()));
        $metrics = DB::table('indicators')->whereIn('mission_id', $missions->keys())->where('start', '<=', "$year-12")->orderBy('id')->get()->keyBy('id');
        $results = DB::table('indicator_results')->whereIn('indicator_id', $metrics->keys())->whereBetween('month', ["$year-01", "$year-12"])->orderBy('month')->get();
        $monthly = [];
        $latest = [];
        foreach ($results as $entry) {
            $data = json_decode($entry->data, true);
            $latest[$entry->indicator_id] = [$entry, $data];
            if ($entry->state === 'approved' && isset($data['amount'],$data['total']) && $data['total'] > 0) {
                $monthly[(int) substr($entry->month, 5)][] = 100 * $data['amount'] / $data['total'];
            }
        }
        $trend = array_map(fn ($values) => round(array_sum($values) / count($values), 1), $monthly);
        $rows = collect();
        $statuses = ['done' => 'Hoàn thành', 'running' => 'Đang thực hiện', 'late' => 'Quá hạn', 'review' => 'Chờ duyệt', 'assign' => 'Chờ giao', 'returned' => 'Cần làm lại', 'approved' => 'Đã duyệt', 'new' => 'Chưa nhập'];
        foreach ($jobs as $job) {
            $status = match (true) {
                $job->stage === 'done' => 'done',
                $job->due && $job->due < today()->toDateString() => 'late',
                $job->stage === 'review' => 'review',
                ! $job->owner => 'assign',
                $job->stage === 'returned' => 'returned',
                default => 'running',
            };
            $rows[] = ['job' => $job, 'code' => 'NV-'.$job->id, 'name' => $job->title, 'status' => $status, 'progress' => $job->progress, 'value' => $job->progress.'%', 'deadline' => $job->due ? date('d/m/Y', strtotime($job->due)) : 'Chưa giao', 'link' => '#job-'.$job->id, 'metric' => false];
        }
        $counts = $rows->countBy('status');
        $numbers = ['all' => $jobs->whereNotNull('reviewer')->count(), 'metrics' => $metrics->count(), 'done' => $counts->get('done', 0), 'running' => $counts->get('running', 0), 'late' => $counts->get('late', 0)];
        foreach ($metrics as $metric) {
            $job = $missions[$metric->mission_id];
            [$entry,$data] = $latest[$metric->id] ?? [null, []];
            $status = match ($entry->state ?? null) {
                'pending' => 'review','approved' => 'approved','returned' => 'returned',default => 'new'
            };
            $progress = isset($data['amount'],$data['total']) && $data['total'] > 0 ? round(100 * $data['amount'] / $data['total'], 1) : null;
            $interval = ['month' => 1, 'quarter' => 3, 'year' => 12][$metric->frequency];
            $current = $year === today()->year ? today()->month : ($year < today()->year ? 12 : 1);
            $period = sprintf('%04d-%02d', $year, ceil(max($current, (int) substr($metric->start, 0, 4) === $year ? (int) substr($metric->start, 5) : 1) / $interval) * $interval);
            $month = $entry->month ?? $period;
            $rows[] = ['job' => $job, 'code' => 'CT-'.$metric->id, 'name' => $metric->name, 'status' => $status, 'progress' => $progress, 'value' => $entry ? MissionBoard::value($data) : '—', 'deadline' => ['month' => 'Hằng tháng', 'quarter' => 'Hằng quý', 'year' => 'Hằng năm'][$metric->frequency], 'link' => route('missions.index', ['month' => $month]).'#metric-'.$metric->id, 'metric' => true, 'period' => $month, 'edit' => route('missions.index', ['month' => $period]).'#metric-'.$metric->id];
        }
        $rows = $rows->filter(function ($row) use ($request, $user) {
            $j = $row['job'];

            return (! $request->filled('dept') || $request->dept === $j->unit)
                && (! $request->filled('state') || $request->state === $row['status'])
                && (! $request->filled('q') || mb_stripos($row['code'].' '.$row['name'], trim($request->q)) !== false)
                && (! $request->filled('sector') || $request->sector === $j->sector)
                && (! $request->filled('person') || $request->integer('person') === $j->owner)
                && ($request->tab !== 'metrics' || $row['metric'])
                && ($request->tab !== 'tasks' || ! $row['metric'])
                && (! $request->filled('filter') || (! $row['metric'] && WorkBoard::matches($j, $user, $request->filter)));
        })->sortBy(fn ($r) => [$r['status'] === 'done', $r['job']->due ?? '9999', $r['metric']])->values();
        $currentPage = min(max(1, $request->integer('p')), max(1, (int) ceil($rows->count() / 8)));
        $pageRows = $rows->forPage($currentPage, 8);

        return compact('jobs', 'units', 'years', 'year', 'rows', 'pageRows', 'currentPage', 'trend', 'statuses', 'counts', 'numbers');
    }

    public static function excel(array $register)
    {
        $data = [['Mã', 'Nhiệm vụ / Chỉ tiêu', 'Đơn vị', 'Thời hạn', 'Tiến độ', 'Trạng thái', 'Kỳ số liệu']];
        foreach ($register['rows'] as $r) {
            $data[] = array_map(fn ($v) => "\0".$v, [$r['code'], $r['name'], $r['job']->unit, $r['deadline'], $r['value'], $register['statuses'][$r['status']], $r['period'] ?? '']);
        }

        return response((string) SimpleXLSXGen::fromArray($data), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename=nhiem-vu-'.$register['year'].'.xlsx']);
    }
}
