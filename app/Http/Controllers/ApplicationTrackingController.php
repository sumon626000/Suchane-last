<?php

namespace App\Http\Controllers;

use App\Support\AdmissionWorkflow;
use App\Support\LocalizedValues;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationTrackingController extends Controller
{
    public function show(): View
    {
        return view('ebt.tracking');
    }

    public function lookup(Request $request): View
    {
        if (! $request->has('reference') && $request->has('application_no')) {
            $request->merge(['reference' => $request->input('application_no')]);
        }
        $input = $request->validate(['reference' => ['required', 'string', 'max:48', 'regex:/^[\p{L}\p{N}-]+$/uD']]);
        $reference = strtoupper(LocalizedValues::normalizeDigits($input['reference']));
        $status = DB::table('applications')->where('tracking_number', $reference)->whereNotNull('submitted_at')->value('status');
        $status = $status === null ? null : AdmissionWorkflow::status($status);

        return view('ebt.tracking', ['result' => in_array($status, AdmissionWorkflow::Statuses, true) ? $status : null, 'lookedUp' => true]);
    }
}
