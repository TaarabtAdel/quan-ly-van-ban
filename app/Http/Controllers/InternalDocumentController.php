<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;

final class InternalDocumentController extends RecordController
{
    protected function kind(): string
    {
        return 'internal';
    }

    protected function rules(): array
    {
        return [
            'people' => 'required|array|min:1',
            'people.*' => 'integer|distinct|exists:users,id',
        ];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $record->status = 'Đã gửi';
        $record->people = array_map('intval', $request->input('people'));
        $record->code = Record::number('NB');

        return 'Gửi nội bộ';
    }
}
