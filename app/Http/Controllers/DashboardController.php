<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordFilterRequest;
use App\Models\Record;
use App\Services\OfficeReport;
use App\Services\OfficeWorkspace;
use App\Services\RecordSpreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class DashboardController extends Controller
{
    public function index(RecordFilterRequest $request, OfficeReport $report, RecordSpreadsheet $spreadsheet): View|Response
    {
        $workspace = new OfficeWorkspace($request->user());
        if (config('committee.enabled') && $request->routeIs('dashboard') && ! $request->has('excel')) {
            return view('office', $workspace->layout('home', 'dispatch') + \App\Services\DispatchBoard::load($request, $workspace));
        }
        $listing = $workspace->listing($request, 'home');
        if ($request->has('excel')) {
            return $spreadsheet->download('home', $workspace, $listing['list']);
        }

        $recent = DB::table('steps')->whereIn('record_id', $workspace->records->keys())
            ->latest('id')->limit(20)->get();

        return view('office', $workspace->layout('home', 'home') + $listing + $report->summarize($listing['list']) + [
            'recent' => $recent,
            'late' => $workspace->tasks->filter(fn (Record $record) => $record->urgency() === 'danger'),
            'soon' => $workspace->tasks->filter(fn (Record $record) => $record->urgency() === 'warning'),
        ]);
    }
}
