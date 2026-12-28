<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordFilterRequest;
use App\Models\Record;
use App\Services\Attachments;
use App\Services\Inbox;
use App\Services\Notices;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

abstract class RecordController extends Controller
{
    abstract protected function kind(): string;

    abstract protected function rules(): array;

    abstract protected function prepare(Record $record, Request $request): string;

    final public function index(RecordFilterRequest $request, Inbox $inbox): View|Response
    {
        return $inbox->render($request, $this->kind());
    }

    final public function show(RecordFilterRequest $request, Inbox $inbox, Record $record): View|Response
    {
        abort_unless($record->kind === $this->kind(), 404);

        return $inbox->render($request, $this->kind(), $record);
    }

    final public function store(Request $request): RedirectResponse
    {
        $kind = $this->kind();
        abort_unless(Record::canCreate($kind, $request->user()), 403);
        $data = $request->validate($this->rules() + [
            'title' => 'required|string|max:255',
            'body' => 'nullable|string|max:30000',
            'link' => 'nullable|url:http,https|max:2000',
            'due' => 'nullable|date',
            'secret' => 'nullable|boolean',
        ]);

        $record = DB::transaction(function () use ($request, $kind, $data) {
            $record = new Record([
                'author' => $request->user()->id,
                'kind' => $kind,
                'title' => $data['title'],
                'secret' => in_array($kind, ['in', 'out', 'internal'], true) && $request->boolean('secret'),
                'people' => [],
                'reads' => [],
                'details' => array_intersect_key($data, array_flip([
                    'body', 'link', 'type', 'department', 'unit', 'location', 'sender', 'dated', 'years',
                    'recipient', 'signer', 'field', 'priority', 'pages',
                ])),
                'due' => in_array($kind, ['folder', 'form'], true) ? null : ($data['due'] ?? null),
            ]);

            $action = $this->prepare($record, $request);
            if(config('committee.enabled') && $record->secret) throw \Illuminate\Validation\ValidationException::withMessages(['secret'=>'Không tiếp nhận văn bản mật trên hệ thống Ban Chỉ đạo.']);
            $record->files = Attachments::upload($request);
            $record->save();
            $record->logStep($action);
            Notices::dispatch($record);

            return $record;
        });

        return to_route($kind.'.show', $record)->with('ok', 'Đã lưu thành công.');
    }

    protected function linkParent(Record $record, Request $request, string $kind): void
    {
        $parent = Record::where('kind', $kind)->lockForUpdate()->findOrFail($request->integer('parent_id'));
        abort_unless($parent->visible($request->user()), 403);

        $record->parent_id = $parent->id;
        $record->secret = $record->secret || $parent->secret;
    }
}
