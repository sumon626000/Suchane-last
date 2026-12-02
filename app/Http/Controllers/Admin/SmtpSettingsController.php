<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PortalMessage;
use App\Support\AccountAccess;
use App\Support\OperationSignals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SmtpSettingsController extends Controller
{
    public function index(): View
    {
        $driver = config('mail.mailers.'.config('mail.default').'.transport');
        $smtp = config('mail.mailers.smtp');

        return view('communications.smtp', [
            'active' => $driver === 'smtp',
            'driver' => $driver,
            'relay' => filled($smtp['url']) ? null : $smtp['host'].':'.$smtp['port'],
            'sender' => config('mail.from.address'),
            'tls' => $smtp['require_tls'],
        ]);
    }

    public function test(Request $request, AccountAccess $access, OperationSignals $signals): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password:office']]);
        if (config('mail.mailers.'.config('mail.default').'.transport') !== 'smtp') {
            return to_route('office.smtp.index')->withErrors(['smtp' => __('communications.smtp_inactive')]);
        }
        $actor = $request->user();
        $reference = $request->attributes->get('request_reference') ?? (string) Str::ulid();

        try {
            $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'suchana.local';
            $sent = Mail::to($actor->email)->locale(app()->getLocale())->send(new PortalMessage(
                __('communications.smtp_test_subject'), __('communications.smtp_test_body'), $reference.'@'.$host,
            ));
            if ($sent !== null) {
                $access->audit('communications.smtp_test_sent', $actor);

                return to_route('office.smtp.index')->with('success', __('communications.smtp_test_sent'));
            }
        } catch (Throwable) {
            // The relay response can contain private delivery information.
        }

        $signals->record('mail_recovery_failure', $reference, 'office.smtp.test');

        return to_route('office.smtp.index')->withErrors(['smtp' => __('communications.smtp_test_failed', ['reference' => $reference])]);
    }
}
