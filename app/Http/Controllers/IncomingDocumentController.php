<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\Workflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class IncomingDocumentController extends RecordController
{
    protected function kind(): string
    {
        return 'in';
    }

    protected function rules(): array
    {
        return [
            'symbol' => 'required|string|max:100',
            'sender' => 'required|string|max:150',
            'type' => 'nullable|string|max:80',
            'dated' => 'required|date',
        ];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $record->status = 'Chờ bút phê';
        $record->reviewer = Workflow::leader($request);
        $record->symbol = trim($request->symbol);
        $record->code = Record::number('ĐẾN');

        $duplicate = Record::where('kind', 'in')
            ->where('symbol', $record->symbol)
            ->whereYear('created_at', now()->year)
            ->lockForUpdate()->first();
        if ($duplicate && ! $request->boolean('confirm')) {
            throw ValidationException::withMessages([
                'symbol' => 'Số ký hiệu đã có trong năm. Kiểm tra lại hoặc xác nhận trùng để tiếp tục.',
            ]);
        }

        return 'Vào sổ';
    }
}
