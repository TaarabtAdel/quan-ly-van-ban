<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class DispatchBoard
{
    public const STATES = [
        'urgent' => ['Việc khẩn', 'exclamation-triangle'],
        'late' => ['Việc chậm', 'clock'],
        'review' => ['Chờ duyệt', 'file-earmark-check'],
        'active' => ['Đang thực hiện', 'check-circle'],
        'done' => ['Hoàn thành', 'check2-square'],
        'unassigned' => ['Chờ giao', 'person-plus'],
        'all' => ['Tổng nhiệm vụ', 'card-list'],
    ];

    public static function load(Request $request, OfficeWorkspace $workspace): array
    {
        $request->validate(['calendar' => 'nullable|date_format:Y-m', 'all_notes' => 'nullable|boolean']);
        $date = CarbonImmutable::parse(($request->input('calendar') ?: today()->format('Y-m')).'-01');
        $jobs = WorkBoard::visible($workspace->records);
        $notes = [];
        $today = today()->toDateString();
        foreach ($jobs as $job) {
            $priority = $workspace->records->get($job->record_id)?->details['priority'] ?? '';
            $job->group = match (true) {
                $job->stage === 'done' => 'done',
                $job->stage === 'review' => 'review',
                $job->due && $job->due < $today => 'late',
                in_array($priority, ['Khẩn', 'Hỏa tốc']) || WorkBoard::urgent($job) => 'urgent',
                ! $job->owner => 'unassigned',
                default => 'active',
            };
            $events = json_decode($job->events ?? '[]', true);
            $job->version = count($events);
            foreach ($events as $event) {
                if ($event['action'] === 'direct') {
                    $notes[] = $event + ['task' => $job];
                }
            }
        }
        $notes = collect($notes)->sortByDesc('at');
        $counts = $jobs->countBy('group');
        $units = $jobs->pluck('unit')->filter()->unique()->sort();
        $rank = array_flip(array_keys(self::STATES));
        $matches = $jobs->filter(fn ($j) => (! $request->filled('status') || $j->group === $request->status)
            && (! $request->filled('dept') || $j->unit === $request->dept)
            && (! $request->filled('q') || mb_stripos('NV-'.$j->id.' '.$j->title, $request->q) !== false)
        )->sortBy(fn ($j) => [$j->group === 'done' ? 99 : $rank[$j->group], $j->due ?? '9999']);
        $page = min(max(1, $request->integer('p', 1)), max(1, (int) ceil($matches->count() / 5)));
        $tasks = new LengthAwarePaginator($matches->forPage($page, 5), $matches->count(), 5, $page, ['path' => route('dashboard'), 'pageName' => 'p']);
        $tasks->appends($request->except('p'));
        $dates = $jobs->filter(fn ($j) => $j->due && ! $j->completed_at && str_starts_with($j->due, $date->format('Y-m')))->sortBy('due');
        $period = CommitteeReport::period($date->format('Y-m'));
        $schedule = $dates->map(fn ($j) => ['date' => $j->due, 'name' => $j->title, 'info' => 'Hạn xử lý · '.$j->unit, 'href' => route('work.index').'#job-'.$j->id])->values();
        foreach (['confirm' => 'Xác nhận số liệu', 'due' => 'Hạn gửi báo cáo tháng'] as $key => $label) {
            $schedule->push(['date' => $period[$key], 'name' => $label, 'info' => 'Kỳ '.$date->format('m/Y'), 'href' => route($key === 'due' ? 'monthly.index' : 'missions.index', ['month' => $date->format('Y-m')])]);
        }
        $schedule = $schedule->sortBy('date');
        $states = self::STATES;

        return compact('jobs', 'notes', 'counts', 'units', 'tasks', 'date', 'schedule', 'states');
    }
}
