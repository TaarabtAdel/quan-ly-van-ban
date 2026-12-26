<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordFilterRequest;
use App\Models\Record;
use App\Services\Inbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

final class SearchController extends Controller
{
    public function show(RecordFilterRequest $request, Inbox $inbox, Record $record): View|Response
    {
        return $inbox->render($request, 'search', $record);
    }

    public function index(RecordFilterRequest $request, Inbox $inbox): View|Response
    {
        return $inbox->render($request, 'search');
    }
}
