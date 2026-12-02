<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use App\Support\OperationsBackup;
use App\Support\OperationSignals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OperationsController extends Controller
{
    public function __construct(private OperationsBackup $backups, private OperationSignals $signals, private AccountAccess $access) {}

    public function index(): View
    {
        $backups = DB::table('operation_backups')->latest('created_at')->latest('id')->paginate(15);
        $incidents = DB::table('operation_incidents')->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('checked_at')->get();
        $events = DB::table('operation_events')->latest('id')->limit(15)->get();
        $health = $this->signals->health();
        $retention = max(1, (int) config('operations.retention_days'));

        return view('operations.index', compact('backups', 'incidents', 'events', 'health', 'retention'));
    }

    public function create(Request $request): RedirectResponse
    {
        $this->backups->queue($request->user());
        $this->access->audit('operations.backup_queued', $request->user(), resource: 'operation_backups');

        return to_route('office.operations.index')->with('success', __('operations.queued_notice'));
    }

    public function download(Request $request, string $backup): BinaryFileResponse
    {
        $data = DB::table('operation_backups')->where('status', 'ready')->find($backup) ?? abort(404);
        $path = $this->backups->artifact($data->id);
        abort_unless(is_file($path), 404);
        $this->access->audit('operations.backup_downloaded', $request->user(), resource: 'operation_backups');

        return response()->download($path, $backup.'.smtbackup', ['Content-Type' => 'application/octet-stream']);
    }

    public function remove(Request $request, string $backup): RedirectResponse
    {
        $data = $request->validate(['confirm' => ['accepted'], 'current_password' => ['required', 'string', 'max:255']]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }
        abort_unless($this->backups->retire($backup), 404);
        $this->access->audit('operations.backup_deleted', $request->user(), resource: 'operation_backups');

        return to_route('office.operations.index')->with('success', __('operations.deleted_notice'));
    }

    public function acknowledge(Request $request, int $incident): RedirectResponse
    {
        $query = DB::table('operation_incidents')->whereNull('resolved_at')->where('id', $incident);
        abort_unless((clone $query)->exists(), 404);
        if ($query->whereNull('acknowledged_at')->update(['acknowledged_at' => now()]) === 1) {
            $this->access->audit('operations.incident_acknowledged', $request->user(), resource: 'operation_incidents', resourceId: $incident);
        }

        return to_route('office.operations.index')->with('success', __('operations.acknowledged_notice'));
    }

    public function health(): JsonResponse
    {
        $result = $this->signals->health();

        return response()->json($result, in_array(false, $result, true) ? 503 : 200);
    }
}
