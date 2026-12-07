<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErpSyncLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class AdminSyncLogController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $entity = (string) $request->query('entity', 'all');
        $perPage = in_array((int) $request->query('per_page', 15), [15, 25, 50], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $query = ErpSyncLog::query()->latest('id');

        if (in_array($status, ['success', 'failed', 'partial'], true)) {
            $query->where('status', $status);
        }

        if (in_array($entity, ['categories', 'products', 'stock', 'order', 'email'], true)) {
            $query->where('entity', $entity);
        }

        $logs = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total' => ErpSyncLog::count(),
            'success' => ErpSyncLog::where('status', 'success')->count(),
            'failed' => ErpSyncLog::where('status', 'failed')->count(),
            'partial' => ErpSyncLog::where('status', 'partial')->count(),
            'last_sync' => ErpSyncLog::latest('id')->first(),
        ];

        return view('pages.admin.sync-logs', compact('logs', 'stats', 'status', 'entity', 'perPage'));
    }

    public function run(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:categories,products,stock'],
        ]);

        $command = 'erp:sync-' . $validated['target'];
        $exitCode = Artisan::call($command);

        if ($exitCode === 0) {
            return back()->with('success', "Sincronização ({$command}) executada com sucesso!");
        }

        return back()->with('error', "A sincronização ({$command}) terminou com falhas. Confira os detalhes na tabela abaixo.");
    }
}
