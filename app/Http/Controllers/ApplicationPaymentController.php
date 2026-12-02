<?php

namespace App\Http\Controllers;

use App\Support\ApplicationPayments;
use App\Support\EbtDrafts;
use App\Support\MerchantGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationPaymentController extends Controller
{
    public function __construct(private ApplicationPayments $payments, private EbtDrafts $drafts) {}

    public function start(Request $request, int $application, string $provider): RedirectResponse
    {
        $this->drafts->owned($application, $request->user());
        $attempt = $this->payments->begin($request->user(), $application, $provider);
        if ($attempt?->status === 'pending' && $attempt->checkout_url) {
            return redirect()->away($attempt->checkout_url);
        }

        return to_route('account.ebt.preview', $application);
    }

    public function verify(Request $request, int $application, string $checkout): RedirectResponse
    {
        $this->drafts->owned($application, $request->user());
        $id = DB::table('payment_attempts')->where('application_id', $application)->where('checkout_key', $checkout)->value('id');
        abort_unless($id, 404);
        $this->payments->reconcile($id);

        return to_route('account.ebt.preview', $application);
    }

    public function returned(Request $request, string $provider): RedirectResponse
    {
        $key = $provider === 'bkash' ? 'paymentID' : 'payment_ref_id';
        $reference = MerchantGateway::reference($request->query($key));
        if ($reference) {
            $attempt = DB::table('payment_attempts')->where('provider', $provider)->where('gateway_reference', $reference)->get(['id', 'application_id']);
            if ($attempt->count() === 1) {
                $record = $attempt->first();
                $this->payments->reconcile($record->id, $request->query('status') === 'success');
                if (Auth::guard('web')->id() && DB::table('applications')->where('applicant_id', Auth::guard('web')->id())->where('id', $record->application_id)->exists()) {
                    return to_route('account.ebt.preview', $record->application_id);
                }
            }
        }

        return to_route('account.ebt.index');
    }

    public function receipt(Request $request, int $application): View
    {
        $receipt = $this->payments->receipt($request->user(), $application);

        return view('ebt.receipt', compact('receipt', 'application'));
    }
}
