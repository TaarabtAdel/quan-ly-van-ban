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

    private const DOCUMENT_TABLE_SIZE = 21;

    public function __construct(private readonly RecordSpreadsheet $spreadsheet) {}

    public function render(RecordFilterRequest $request, string $page, ?Record $selected = null): View|Response
    {
        $user = $request->user();
        $workspace = new OfficeWorkspace($user);
        $listing = $workspace->listing($request, $page);
        $selectedId = $selected?->id ?? $request->integer('id');
        if ($selectedId) {
            abort_unless($listing['base']->has($selectedId), 404);
        }
        $bookmarks = [];
        if ($page === 'in') {
            $bookmarks = DB::table('record_bookmarks')->where('user_id', $user->id)
                ->pluck('record_id')->flip()->all();
            if ($request->boolean('saved')) {
                $listing['list'] = $listing['list']->only(array_keys($bookmarks));
            }
        }
        if (config('committee.enabled') && $page === 'in' && ! $request->has('table') && ! $request->has('selected')) {
            return DirectiveRegister::render($request, $workspace, $listing, $bookmarks, $selectedId);
        }
        if ($request->has('excel')) {
            if (in_array($page, ['in', 'out'], true) && $request->filled('selected')) {
                $listing['list'] = $listing['list']->only($request->input('selected'));
            }

            return $this->spreadsheet->download($page, $workspace, $listing['list']);
        }

        $table = $request->has('table') || ($page === 'loan' && ! $selectedId && ! $request->view);
        $size = in_array($page, ['in', 'out'], true) && $table ? self::DOCUMENT_TABLE_SIZE : self::PAGE_SIZE;
        $rows = $listing['list']->forPage($request->integer('p', 1), $size);
        $record = $selectedId
            ? $listing['base'][$selectedId]
            : ($table ? null : $rows->first());

        $actions = $steps = [];
        if ($record && ! $request->has('new')) {
            if (! $table && $selectedId) {
                $this->markRead($record, $user);
            }
            $actions = Workflow::actions($record, $user);
            $steps = DB::table('steps')->where('record_id', $record->id)->latest('id')->get();
        }

        return view('office', $workspace->layout($page, 'inbox') + $listing + [
            'selectedId' => $selectedId,
            'bookmarks' => $bookmarks,
            'overdue' => in_array($page, ['in', 'out'], true)
                ? $listing['list']->filter(fn (Record $item) => $item->urgency() === 'danger')->count()
                : 0,
            'filters' => $request->except(['id', 'record', 'new', 'parent', 'table', 'excel', 'selected']),
            'size' => $size,
            'mailboxSize' => self::PAGE_SIZE,
            'rows' => $rows,
            'table' => $table,
            'd' => $record,
            'folders' => $workspace->records->where('kind', 'folder'),
            'actions' => $actions,
            'steps' => $steps,
            'waiting' => $record ? Workflow::waitingFor($record, $workspace->users) : null,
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
