<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\Workflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class IncomingDocumentController extends RecordController
{
    protected function kind(): string
    {
        return 'in';
    }

    public function bookmark(Request $request, Record $record): RedirectResponse
    {
        abort_unless($record->kind === 'in' && $record->visible($request->user()), 404);
        $request->validate(['saved' => 'required|boolean']);

        $key = ['user_id' => $request->user()->id, 'record_id' => $record->id];
        if ($request->boolean('saved')) {
            DB::table('record_bookmarks')->insertOrIgnore($key);
        } else {
            DB::table('record_bookmarks')->where($key)->delete();
        }

        return back();
    }

    protected function rules(): array
    {
        return [
            'symbol' => 'required|string|max:100',
            'sender' => 'required|string|max:150',
            'type' => 'nullable|string|max:80',
            'dated' => 'required|date',
            'signer' => 'nullable|string|max:120',
            'field' => 'nullable|string|max:120',
            'priority' => 'nullable|in:Thường,Khẩn,Hỏa tốc',
            'pages' => 'nullable|integer|min:1|max:99999',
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
