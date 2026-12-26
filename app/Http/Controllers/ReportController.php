<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordFilterRequest;
use App\Services\OfficeReport;
use App\Services\OfficeWorkspace;
use App\Services\RecordSpreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

final class ReportController extends Controller
{
    public function index(RecordFilterRequest $request, OfficeReport $report, RecordSpreadsheet $spreadsheet): View|Response
    {
        $workspace = new OfficeWorkspace($request->user());
        $listing = $workspace->listing($request, 'report');
        $summary = $report->summarize($listing['list']);
        if ($request->has('excel')) {
            return $spreadsheet->download('report', $workspace, $listing['list'], $summary);
        }

        return view('office', $workspace->layout('report', 'report') + $listing + $summary);
    }
}
