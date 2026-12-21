<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Models\Game;
use App\Models\MpesaTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebAdminController extends Controller
{
    public function showLogin()
    {
        if (class_exists(\Inertia\Inertia::class)) {
            return \Inertia\Inertia::render('Admin/Login');
        }
        return view('app');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $digits = preg_replace('/[^\d]/', '', $credentials['phone']);
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '254' . substr($digits, 1);
        }

        if (Auth::attempt(['phone' => $digits, 'password' => $credentials['password']], $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->is_admin) {
                Auth::logout();
                return back()->withErrors(['phone' => 'You do not have admin access permissions.']);
            }

            if ($user->is_banned) {
                Auth::logout();
                return back()->withErrors(['phone' => 'Your account has been suspended.']);
            }

            $request->session()->regenerate();
            return redirect()->intended('/admin/dashboard');
        }

        return back()->withErrors([
            'phone' => 'Invalid admin credentials.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    public function dashboard()
    {
        $totalUsers          = User::count();
        $totalWaitingTables  = Game::where('status', 'waiting')->count();
        $totalActiveMatches  = Game::where('status', 'active')->count();
        $totalPendingWd      = MpesaTransaction::where('type', 'b2c')->where('status', 'pending')->count();
        $openFraudFlags      = FraudFlag::where('status', 'open')->count();
        $pendingKycCount     = User::where('kyc_status', 'pending')->count();

        $totalDepositedSum   = \App\Models\Wallet::sum('total_deposited');
        $totalWithdrawnSum   = \App\Models\Wallet::sum('total_withdrawn');
        $platformFeeSum      = Game::where('status', 'finished')->sum('platform_fee');

        $recentGames = Game::query()
            ->with('players.user')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn ($g) => [
                'id'               => $g->id,
                'firebase_room_id' => $g->firebase_room_id,
                'status'           => $g->status,
                'stake_amount'     => (float) $g->stake_amount,
                'player_count'     => $g->players->count(),
                'max_players'      => $g->maxPlayers(),
                'created_at'       => $g->created_at->toDateTimeString(),
            ]);

        $data = [
            'metrics' => [
                'total_users'         => $totalUsers,
                'active_matches'      => $totalActiveMatches,
                'waiting_tables'      => $totalWaitingTables,
                'pending_withdrawals' => $totalPendingWd,
                'open_fraud_flags'    => $openFraudFlags,
                'pending_kyc_count'   => $pendingKycCount,
                'total_deposited'     => number_format((float) $totalDepositedSum, 2),
                'total_withdrawn'     => number_format((float) $totalWithdrawnSum, 2),
                'platform_fees'       => number_format((float) $platformFeeSum, 2),
            ],
            'recentGames' => $recentGames,
        ];

        if (class_exists(\Inertia\Inertia::class)) {
            return \Inertia\Inertia::render('Admin/Dashboard', $data);
        }

        return view('app', $data);
    }

    public function tables(Request $request)
    {
        $games = Game::query()
            ->with('players.user')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(25);

        $data = [
            'games' => $games->through(fn ($g) => [
                'id'               => $g->id,
                'firebase_room_id' => $g->firebase_room_id,
                'stake_amount'     => number_format((float) $g->stake_amount, 2),
                'status'           => $g->status,
                'max_players'      => $g->maxPlayers(),
                'players'          => $g->players->map(fn ($p) => [
                    'id'   => $p->id,
                    'name' => $p->user?->name ?? "User #{$p->user_id}",
                ]),
                'started_at'       => $g->started_at?->toDateTimeString(),
                'created_at'       => $g->created_at->toDateTimeString(),
            ]),
        ];

        return \Inertia\Inertia::render('Admin/Tables', $data);
    }

    public function withdrawals(Request $request)
    {
        $withdrawals = MpesaTransaction::query()
            ->where('type', 'b2c')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->with('user')
            ->latest()
            ->paginate(25);

        $data = [
            'withdrawals' => $withdrawals->through(fn ($w) => [
                'id'                  => $w->id,
                'user'                => $w->user?->name ?? 'User',
                'phone'               => $w->phone,
                'amount'              => number_format((float) $w->amount, 2),
                'status'              => $w->status,
                'merchant_request_id' => $w->merchant_request_id,
                'created_at'          => $w->created_at->toDateTimeString(),
            ]),
        ];

        return \Inertia\Inertia::render('Admin/Withdrawals', $data);
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->with('wallet')
            ->when($request->search, fn ($q, $search) =>
                $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))
            )
            ->latest()
            ->paginate(25);

        $data = [
            'users' => $users->through(fn ($u) => [
                'id'              => $u->id,
                'name'            => $u->name,
                'phone'           => $u->phone,
                'kyc_status'      => $u->kyc_status,
                'is_banned'       => (bool) $u->is_banned,
                'is_admin'        => (bool) $u->is_admin,
                'balance'         => number_format((float) ($u->wallet?->balance ?? 0), 2),
                'total_deposited' => number_format((float) ($u->wallet?->total_deposited ?? 0), 2),
                'total_won'       => number_format((float) ($u->wallet?->total_won ?? 0), 2),
                'created_at'      => $u->created_at->toDateString(),
            ]),
        ];

        return \Inertia\Inertia::render('Admin/Users', $data);
    }

    public function fraudFlags(Request $request)
    {
        $flags = FraudFlag::query()
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->with('user')
            ->latest()
            ->paginate(25);

        $data = [
            'flags' => $flags->through(fn ($f) => [
                'id'         => $f->id,
                'user'       => $f->user?->name ?? "User #{$f->user_id}",
                'user_id'    => $f->user_id,
                'rule'       => $f->rule,
                'severity'   => $f->severity,
                'detail'     => $f->detail,
                'status'     => $f->status,
                'flagged_at' => $f->created_at->toDateTimeString(),
            ]),
        ];

        return \Inertia\Inertia::render('Admin/Fraud', $data);
    }
}
