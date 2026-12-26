<?php

namespace App\Http\Controllers;

use App\Models\Record;
use Illuminate\Http\Request;

final class OutgoingDocumentController extends RecordController
{
    protected function kind(): string
    {
        return 'out';
    }

    protected function rules(): array
    {
        return [
            'type' => 'required|string|max:50',
            'unit' => 'required|alpha_dash|max:20',
            'department' => 'required|alpha_dash|max:20',
            'parent_id' => 'nullable|integer',
        ];
    }

    protected function prepare(Record $record, Request $request): string
    {
        $record->status = 'Dự thảo';
        if ($request->filled('parent_id')) {
            $this->linkParent($record, $request, 'in');
        }

        return 'Soạn dự thảo';
    }
}
