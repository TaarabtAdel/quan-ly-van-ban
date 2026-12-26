<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Shuchkin\SimpleXLSXGen;

final class RecordSpreadsheet
{
    public function download(string $page, OfficeWorkspace $workspace, Collection $records, array $summary = []): Response
    {
        $rows = [];
        if ($summary) {
            $rows[] = ['Chỉ tiêu', 'Kết quả'];
            foreach ($summary['stats'] as $key => $value) {
                $rows[] = [$key, $value];
            }
            $rows[] = ['Nhận xét', $summary['remark']];
            $rows[] = [];
        }
        $rows[] = [
            'Phân loại', 'Số sổ', 'Số ký hiệu', 'Trích yếu', 'Trạng thái', 'Ngày đến / Ngày tạo',
            'Người phụ trách', 'Hạn', 'Vị trí', 'Hồ sơ / liên kết', 'Ngày hoàn tất',
        ];
        foreach ($records as $record) {
            // SimpleXLSXGen treats a leading NUL as literal text.
            $rows[] = array_map(fn ($value) => "\0".(string) $value, [
                Record::TYPES[$record->kind],
                $record->code,
                $record->symbol,
                $record->title,
                $record->status,
                $record->registerDate()->format('d/m/Y'),
                $workspace->users[$record->owner ?: $record->author]->name,
                $record->due?->format('d/m/Y'),
                $record->details['location'] ?? '',
                $workspace->records[$record->folder_id ?: $record->parent_id]->code ?? '',
                $record->finished?->format('d/m/Y'),
            ]);
        }

        return response((string) SimpleXLSXGen::fromArray($rows), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=$page.xlsx",
        ]);
    }
}
