<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErpSyncLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $query = User::query()
            ->withCount('orders')
            ->with(['orders' => fn ($q) => $q->latest('id')->limit(5)])
            ->latest('id');

        if ($search !== '') {
            $like = '%' . addcslashes(mb_strtolower($search), '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$like]);
            });
        }

        match ($status) {
            'active' => $query->where('is_blocked', false),
            'blocked' => $query->where('is_blocked', true),
            'unverified' => $query->whereNull('email_verified_at'),
            default => null,
        };

        $customers = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total' => User::count(),
            'active' => User::where('is_blocked', false)->count(),
            'blocked' => User::where('is_blocked', true)->count(),
            'unverified' => User::whereNull('email_verified_at')->count(),
        ];

        $emailFailures = ErpSyncLog::query()
            ->where('entity', 'email')
            ->where('status', 'failed')
            ->latest('id')
            ->limit(3)
            ->get();

        return view('pages.admin.customers', compact('customers', 'stats', 'search', 'status', 'perPage', 'emailFailures'));
    }

    public function toggleBlock(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Você não pode bloquear a sua própria conta administradora.');
        }

        $willBlock = ! $user->is_blocked;
        $user->update([
            'is_blocked' => $willBlock,
            'blocked_at' => $willBlock ? now() : null,
        ]);

        $msg = $willBlock
            ? "Cliente {$user->name} bloqueado com sucesso."
            : "Cliente {$user->name} desbloqueado com sucesso.";

        return back()->with('success', $msg);
    }

    public function verifyManually(User $user): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return back()->with('success', "E-mail de {$user->name} marcado como verificado.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id || $user->is_admin) {
            return back()->with('error', 'Não é permitido excluir contas administradoras.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "Cliente {$name} excluído permanentemente.");
    }
}
