<?php

namespace App\Services;

use App\Http\Requests\RecordFilterRequest;
use App\Models\Record;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class Inbox
{
    private const PAGE_SIZE = 14;

    public function __construct(private readonly RecordSpreadsheet $spreadsheet) {}

    public function render(RecordFilterRequest $request, string $page): View|Response
    {
        $user = $request->user();
        $workspace = new OfficeWorkspace($user);
        $listing = $workspace->listing($request, $page);
        if ($request->has('excel')) {
            return $this->spreadsheet->download($page, $workspace, $listing['list']);
        }

        $rows = $listing['list']->forPage($request->integer('p', 1), self::PAGE_SIZE);
        $table = $request->has('table') || ($page === 'loan' && ! $request->id && ! $request->view);
        $record = $request->id
            ? ($listing['base'][$request->id] ?? abort(404))
            : ($table ? null : $rows->first());

        $actions = $steps = [];
        if ($record && ! $request->has('new')) {
            if (! $table && $request->id) {
                $this->markRead($record, $user);
            }
            $actions = Workflow::actions($record, $user);
            $steps = DB::table('steps')->where('record_id', $record->id)->latest('id')->get();
        }

        return view('office', $workspace->layout($page, 'inbox') + $listing + [
            'size' => self::PAGE_SIZE,
            'rows' => $rows,
            'table' => $table,
            'd' => $record,
            'folders' => $workspace->records->where('kind', 'folder'),
            'actions' => $actions,
            'steps' => $steps,
        ]);
    }

    private function markRead(Record $record, User $user): void
    {
        if ($record->kind !== 'internal' || ! in_array($user->id, $record->people, true) || isset($record->reads[$user->id])) {
            return;
        }

        DB::transaction(function () use ($record, $user) {
            $fresh = Record::lockForUpdate()->findOrFail($record->id);
            $fresh->reads = $fresh->reads + [$user->id => now()->format('d/m/Y H:i')];
            if (! array_diff($fresh->people, array_keys($fresh->reads))) {
                $fresh->finished ??= now();
            }
            $fresh->save();
            $record->refresh();
        });
    }
}
