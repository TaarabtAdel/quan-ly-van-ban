<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Services\Attachments;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttachmentController extends Controller
{
    public function show(Request $request, Record $record, int $index): StreamedResponse
    {
        abort_unless($record->visible($request->user()), 403);

        return Attachments::open($record, $index, $request->has('download'));
    }
}
