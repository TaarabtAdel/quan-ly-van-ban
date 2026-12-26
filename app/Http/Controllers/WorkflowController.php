<?php

namespace App\Http\Controllers;

use App\Services\Workflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WorkflowController extends Controller
{
    public function update(Request $request, int $id, string $action): RedirectResponse
    {
        $record = DB::transaction(fn () => Workflow::change($request, $id, $action));
        $redirect = $record->visible($request->user())
            ? to_route($record->kind.'.show', $record)
            : to_route($record->kind.'.index');

        return $redirect->with('ok', 'Đã cập nhật quy trình.');
    }
}
