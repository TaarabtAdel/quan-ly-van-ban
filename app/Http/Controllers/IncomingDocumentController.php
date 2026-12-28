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
    public function categories(Request $request): RedirectResponse
    {
        \App\Services\DirectiveRegister::updateCatalog($request);
        \App\Services\AdminDashboard::log($request->user(),match($request->operation){'rename'=>'Đổi tên loại văn bản','add'=>'Thêm loại văn bản',default=>'Ẩn loại văn bản'},$request->category);

        return back()->with('ok', 'Đã cập nhật danh mục loại văn bản.');
    }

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
            'type' => 'sometimes|required|string|max:80',
            'received_on' => 'sometimes|required|date_format:Y-m-d',
            'parent_id' => 'nullable|integer',
            'links' => 'nullable|array|max:20',
            'links.*' => 'required|string|url:http,https|max:2000|distinct',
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
        $record->received_on = $request->input('received_on');
        $year = $record->received_on?->year ?? now()->year;
        $record->code = Record::number('ĐẾN', $year);

        if ($request->filled('parent_id')) {
            $related = Record::whereIn('kind', ['in', 'out', 'internal'])
                ->findOrFail($request->integer('parent_id'));
            abort_unless($related->visible($request->user()), 403);
            $record->parent_id = $related->id;
            $record->secret = $record->secret || $related->secret;
        }
        if ($request->filled('links')) {
            $record->details = $record->details + ['links' => array_values($request->input('links'))];
        }

        $duplicate = Record::where('kind', 'in')
            ->where('symbol', $record->symbol)
            ->where(function ($query) use ($year) {
                $query->whereYear('received_on', $year)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('received_on')->whereYear('created_at', $year));
            })
            ->lockForUpdate()->first();
        if ($duplicate && ! $request->boolean('confirm')) {
            throw ValidationException::withMessages([
                'symbol' => 'Số ký hiệu đã có trong năm. Kiểm tra lại hoặc xác nhận trùng để tiếp tục.',
            ]);
        }

        return 'Vào sổ';
    }
}
