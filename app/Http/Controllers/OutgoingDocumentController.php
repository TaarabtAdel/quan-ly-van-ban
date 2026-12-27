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
            'recipient' => 'nullable|string|max:255',
            'field' => 'nullable|string|max:120',
            'pages' => 'nullable|integer|min:1|max:99999',
            'priority' => 'nullable|in:Thường,Khẩn,Hỏa tốc',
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
