<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;

final class TemplateController extends RecordController
{
    protected function kind(): string
    {
        return 'form';
    }

    protected function rules(): array
    {
        return [];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $record->status = 'Dùng chung';
        $record->code = Record::number('BM');

        return 'Thêm biểu mẫu';
    }
}
