<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MissionBoard
{
    public static function results(string $month)
    {
        return DB::table('indicator_results')->where('month', $month)->get()->map(function ($row) {
            $row->data = json_decode($row->data, true);
            $row->history = json_decode($row->history, true);

            return $row;
        })->keyBy('indicator_id');
    }

    public static function indicators(string $month)
    {
        $n = (int) substr($month, 5);
        $frequencies = ['month'];
        if ($n % 3 === 0) {
            $frequencies[] = 'quarter';
        }
        if ($n === 12) {
            $frequencies[] = 'year';
        }

        return DB::table('indicators')->where('start', '<=', $month)->whereIn('frequency', $frequencies);
    }

    public static function load(OfficeWorkspace $workspace, string $month): array
    {
        $period = DB::table('report_months')->where('month', $month)->first();
        $closed = (bool) ($period->closed ?? false);
        $log = json_decode($period->log ?? '[]', true);
        $missions = WorkBoard::visible($workspace->records);
        $metrics = self::indicators($month)->whereIn('mission_id', $missions->keys())->get();
        $results = self::results($month)->only($metrics->pluck('id')->all());
        $previous = self::results(CarbonImmutable::parse($month.'-01')->subMonth()->format('Y-m'))
            ->where('state', 'approved')->only($metrics->pluck('id')->all());
        $approved = $results->where('state', 'approved');

        return compact('month', 'closed', 'log', 'missions', 'metrics', 'results', 'previous', 'approved');
    }

    public static function value(array $data): string
    {
        if ($data['quality'] === 'missing') {
            return 'Chưa có số liệu · '.$data['reason'];
        }

        return $data['amount'].(isset($data['total']) ? ' / '.$data['total'].' ('.round(100 * $data['amount'] / $data['total'], 2).'%)' : '');
    }
}
