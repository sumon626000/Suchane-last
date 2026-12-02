<?php

namespace App\Http\Controllers;

use App\Support\CertificatePdf;
use App\Support\OperationSignals;
use App\Support\QrCode;
use App\Support\TrainingCertificates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class TrainingCertificateController extends Controller
{
    public function __construct(private TrainingCertificates $certificates) {}

    public function verifyForm(): View
    {
        return view('certificates.verify');
    }

    public function verify(Request $request): View
    {
        if (! $request->has('certificate_no') && $request->has('code')) {
            $request->merge(['certificate_no' => $request->input('code')]);
        }
        $input = $request->validate(['certificate_no' => ['required', 'string', 'max:128', 'regex:/^[\p{L}\p{N}_-]+$/uD']]);

        return $this->verifyCode($input['certificate_no']);
    }

    public function verifyCode(string $code): View
    {
        $certificate = $this->certificates->lookup($code);
        $info = $certificate ? $this->certificates->info($certificate) : [];

        return view('certificates.verify', compact('certificate', 'info') + ['searched' => true]);
    }

    public function show(Request $request, string $number, QrCode $qr): View
    {
        $certificate = $this->certificates->authorize($request, $number);
        $info = $this->certificates->info($certificate);
        $verification = $this->certificates->link($certificate);
        $image = base64_encode($qr->png($verification));

        return view('certificates.show', compact('certificate', 'info', 'verification', 'image') + ['preview' => true]);
    }

    public function pdf(Request $request, string $number, CertificatePdf $generator): Response
    {
        $certificate = $this->certificates->authorize($request, $number);
        try {
            $pdf = $generator->content($certificate);
        } catch (Throwable) {
            $reference = $request->attributes->get('request_reference');
            app(OperationSignals::class)->record('pdf_failure', $reference, 'certificate.pdf');

            return response()->view('certificates.unavailable', compact('number', 'reference'), 503);
        }
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '-', $certificate->certificate_number);

        return response($pdf, headers: ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store']);
    }
}
