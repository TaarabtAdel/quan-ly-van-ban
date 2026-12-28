<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class WorkBoard
{
    public static function visible($records)
    {
        return DB::table('missions')->orderByDesc('id')->get()
            ->when(config('committee.enabled'), fn ($list) => $list->filter(fn ($m) => ! $m->record_id || ! ($records->get($m->record_id)?->secret ?? true)))
            ->filter(fn ($m) => ! $m->record_id || $records->has($m->record_id))->keyBy('id');
    }

    public static function related($records, int $id)
    {
        $linked = DB::table('mission_links')->where('record_id', $id)->pluck('mission_id');

        return self::visible($records)->filter(fn ($m) => $m->record_id === $id || $linked->contains($m->id));
    }

    public static function status($job): string
    {
        if (! $job->reviewer) {
            return 'Chờ giao việc';
        }
        if (! $job->owner) {
            return 'Chờ phân công';
        }

        return match ($job->stage) {
            'done' => 'Hoàn thành','review' => 'Chờ duyệt','returned' => 'Cần làm lại',
            default => $job->progress ? 'Đang xử lý' : 'Đã giao'
        };
    }

    public static function urgent($job): bool
    {
        return $job->due && ! $job->completed_at && $job->due <= today()->addDays(3)->toDateString();
    }

    public static function matches($job, User $u, $filter): bool
    {
        return match ($filter) {
            'assigned' => (bool) $job->reviewer,
            'sent' => $job->reviewer === $u->id || ($job->head === $u->id && $job->owner),
            'mine' => in_array($u->id, [$job->head, $job->owner], true),
            'unit' => $job->unit === $u->department,
            'assign' => ! $job->reviewer || ($job->head === $u->id && ! $job->owner),
            'review' => $job->stage === 'review' && $job->reviewer === $u->id,
            'urgent' => self::urgent($job),
            'late','ontime' => $job->completed_at && (substr($job->completed_at, 0, 10) > $job->due) === ($filter === 'late'),
            'overdue','running' => $job->due && ! $job->completed_at && ($job->due < today()->toDateString()) === ($filter === 'overdue'),
            default => true,
        };
    }
}
