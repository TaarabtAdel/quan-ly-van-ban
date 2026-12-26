<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Support\Collection;

final class OfficeReport
{
    public function summarize(Collection $list): array
    {
        $in = $list->where('kind', 'in');
        $out = $list->where('kind', 'out');
        $done = $in->whereNotNull('finished');
        $running = $in->where('status', 'Đang xử lý');
        $late = $in->filter(fn (Record $record) => $record->urgency() === 'danger')->count();
        $ontime = $this->onTimeRate(...);
        $stats = [
            'Văn bản đến' => $in->count(),
            'Văn bản đi' => $out->count(),
            'Đang xử lý' => $running->count(),
            'Quá hạn xử lý' => $late,
            'Hồ sơ lưu trữ' => $list->where('kind', 'folder')->count(),
            'Văn bản đến đã hoàn thành' => $done->count(),
            'Tỷ lệ đúng hạn' => $ontime($done).'%',
        ];
        $remark = sprintf(
            'Trong kỳ, đơn vị tiếp nhận %d văn bản đến, lập %d văn bản đi. Có %d văn bản đến quá hạn. %s',
            $in->count(), $out->count(), $late,
            $late ? 'Cần đôn đốc người chủ trì và rà soát thời hạn.' : 'Không có văn bản đến tồn quá hạn.'
        );

        return compact('in', 'out', 'done', 'running', 'ontime', 'stats', 'remark');
    }

    private function onTimeRate(Collection $records): int
    {
        if ($records->isEmpty()) {
            return 0;
        }
        $onTime = $records->filter(fn (Record $record) => ! $record->due || $record->finished->lte($record->due->copy()->endOfDay())
        );

        return (int) round(100 * $onTime->count() / $records->count());
    }
}
