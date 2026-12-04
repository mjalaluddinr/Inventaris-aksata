<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function index()
    {
        return view('pages.auth.login');
    }

    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $user = User::query()
                ->where('username', $request->username)
                ->get()
                ->first(
                    // ASVS 2.2.1: Preserve exact username matching even with a case-insensitive database collation.
                    fn (User $candidate): bool => hash_equals($candidate->username, $request->username),
                );
        } catch (QueryException $exception) {
            report($exception);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Layanan login sedang tidak tersedia. Silakan coba lagi nanti.',
                ], 503);
            }

            return back()->withErrors([
                'service' => 'Layanan login sedang tidak tersedia. Silakan coba lagi nanti.',
            ])->withInput($request->only('username'));
        }

        if (! $user || ! Hash::check($request->password, $user->password_hash)) {
            return $this->loginFailure($request, 'username', 'Username atau password salah.');
        }

        if (! $user->is_active) {
            return $this->loginFailure($request, 'username', 'Username atau password salah.');
        }

        $allowedRoles = ['admin', 'laboran', 'peminjam'];
        if (! in_array($user->role, $allowedRoles, true)) {
            return $this->loginFailure($request, 'role', 'Role Anda tidak memiliki akses.');
        }

        $user->last_login_at = Carbon::now();
        $user->save();

        Auth::login($user);
        // ASVS 7.2.4: Replace the session identifier immediately after authentication.
        $request->session()->regenerate();

        $accessFlags = $user->getAccessFlags();

        $request->session()->put('user_id', $user->akun_id);
        $request->session()->put('user_role', $user->role);
        $request->session()->put('username', $user->username);

        // Inject boolean flags langsung ke session root
        $request->session()->put('can_melihat', $accessFlags['can_melihat']);
        $request->session()->put('can_meminjamkan', $accessFlags['can_meminjamkan']);
        $request->session()->put('is_laboran', $accessFlags['is_laboran']);
        $request->session()->forget('password_change_reauth_user_id');

        if ($user->must_change_password) {
            $request->session()->put('password_change_reauth_user_id', $user->getAuthIdentifier());

            $destinationRoute = 'password.change';
            $showSuccessMessage = false;
        } elseif (
            $user->role === 'laboran'
            && $accessFlags['can_meminjamkan']
            && ! $accessFlags['can_melihat']
        ) {
            // ASVS V8.2: Direct loan-only staff to a queue protected by server-side permission middleware.
            $destinationRoute = 'admin.peminjaman';
            $showSuccessMessage = true;
        } elseif (in_array($user->role, ['admin', 'laboran'], true)) {
            $destinationRoute = 'admin.dashboard';
            $showSuccessMessage = true;
        } else {
            $destinationRoute = 'user.beranda';
            $showSuccessMessage = true;
        }

        $redirectUrl = route($destinationRoute, [], false);

        if ($request->expectsJson()) {
            if ($showSuccessMessage) {
                $request->session()->flash('success', 'Login berhasil!');
            }

            return response()->json(['redirect_url' => $redirectUrl]);
        }

        // ASVS 16.5.1: Only successful traditional logins receive the transition flag.
        $request->session()->flash('login_succeeded', true);
        $redirect = redirect()->to($redirectUrl);

        return $showSuccessMessage
            ? $redirect->with('success', 'Login berhasil!')
            : $redirect;
    }

    private function loginFailure(
        LoginRequest $request,
        string $field,
        string $message,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            // ASVS 16.5.1: Return a generic, field-scoped error without exposing account state.
            return response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return back()->withErrors([$field => $message])->withInput($request->only('username'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Berhasil logout.');
    }
}
