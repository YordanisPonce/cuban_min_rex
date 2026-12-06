<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request)
    {
        try {
            $request->authenticate();
            $request->session()->regenerate();

            $user = Auth::user();

            if($user->isBlocked()){
                $msg = 'Usuario bloqueado. Razon: '. $user->block_reason . '. Para más información contante con soporte.';
                
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                //redirect('/login')->with('error', $msg);
                return response()->json(['error' => $msg], 403);
            }

            /*if ($user->role === 'admin') {
                return redirect()->intended('/admin');
            }*/

            return response()->json(['success' => 'Sesión Iniciada'], 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => 'Usuario o Contraseña Incorrectos'], 401);
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
