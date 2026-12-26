<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordFilterRequest;
use App\Services\Inbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

final class SearchController extends Controller
{
    public function index(RecordFilterRequest $request, Inbox $inbox): View|Response
    {
        return $inbox->render($request, 'search');
    }
}
