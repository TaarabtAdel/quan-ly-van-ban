<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class ArchiveController extends RecordController
{
    protected function kind(): string
    {
        return 'folder';
    }

    protected function rules(): array
    {
        return [
            'location' => 'required|string|max:150',
            'years' => 'required|integer|min:1|max:500',
            'dated' => 'required|date',
        ];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $record->status = 'Đang lưu';
        $record->due = Carbon::parse($request->dated)->addYearsNoOverflow($request->integer('years'));
        $record->code = Record::number('HS');

        return 'Tạo hồ sơ';
    }
}
