<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class LoanController extends RecordController
{
    protected function kind(): string
    {
        return 'loan';
    }

    protected function rules(): array
    {
        return [
            'parent_id' => 'required|integer',
            'due' => 'required|date|after_or_equal:today',
        ];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $this->linkParent($record, $request, 'folder');
        $pending = Record::where('parent_id', $record->parent_id)
            ->where('author', $record->author)
            ->whereIn('status', ['Đang mượn', 'Chờ mượn'])
            ->exists();
        if ($pending) {
            throw ValidationException::withMessages(['loan' => 'Bạn đã có yêu cầu mượn hồ sơ này.']);
        }

        $record->status = 'Chờ mượn';
        $record->code = Record::number('PM');

        return 'Xin mượn';
    }
}
