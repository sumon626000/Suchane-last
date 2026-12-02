<?php

namespace App\Http\Controllers;

use App\Support\AccountAccess;
use App\Support\CommunicationOutbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SupportRequestController extends Controller
{
    public function store(Request $request, CommunicationOutbox $mail, AccountAccess $access): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $owner = Auth::guard('web')->user();
        $owner = $owner && $access->sessionMatches($request, $owner, 'web') ? $owner : null;
        $reference = 'SUP-'.strtoupper(bin2hex(random_bytes(10)));
        DB::transaction(function () use ($owner, $reference, $data, $mail, $access): void {
            $id = DB::table('support_requests')->insertGetId([
                'requester_id' => $owner?->id, 'reference' => $reference, 'status' => 'open',
                'encrypted_message' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $mail->forOffice('support', 'support:'.$id, ['reference' => $reference, 'link' => route('office.communications.inbox', ['request' => $id])]);
            $access->audit('support.received', $owner, resource: 'support_requests', resourceId: $id);
        }, 3);
        $message = __('communications.support_received', ['reference' => $reference]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'reference' => $reference], 201)
            : to_route('portal.section', 'contact')->with('success', $message);
    }
}
