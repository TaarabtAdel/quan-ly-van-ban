<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LegacyRecordController extends Controller
{
    public function __invoke(Request $request, string $kind): RedirectResponse
    {
        $query = $request->except(['id', 'record']);
        if (! $request->filled('id')) {
            return to_route($kind.'.index', $query);
        }

        abort_unless(ctype_digit((string) $request->query('id')), 404);

        return to_route($kind.'.show', ['record' => $request->integer('id')] + $query);
    }
}
