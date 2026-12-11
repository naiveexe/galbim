<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

// Masuk, daftar, keluar, lupa password, dan masuk dengan Google
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'email', 'password' => 'password']);
        $data['email'] = strtolower(trim($data['email']));

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Incorrect email or password.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Signed in. All features are unlocked!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'email.unique' => 'This email is already registered. Sign in or use "Forgot password".',
            'password.confirmed' => 'Passwords don’t match.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        $data['email'] = strtolower(trim($data['email']));
        $user = User::create($data);
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Account created. Welcome, '.$user->name.'!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You’ve signed out.');
    }

    // ---------- Forgot password ----------
    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            $status = Password::sendResetLink(['email' => strtolower(trim($request->input('email')))]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'Our email server is having trouble, so the link wasn’t sent. Please try again later.'])->onlyInput('email');
        }

        // Pesan sama untuk email terdaftar atau tidak, supaya orang lain tidak bisa menebak email yang terdaftar
        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return back()->with('status', 'If that email is registered, we’ve sent a password reset link. Check your inbox or spam folder.');
        }

        return back()->withErrors(['email' => 'We couldn’t send the email. Please try again in a moment.'])->onlyInput('email');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.confirmed' => 'Passwords don’t match.',
            'password.min' => 'Password must be at least 8 characters.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Your password has been reset. Sign in with your new password.');
        }

        return back()->withErrors(['email' => 'This link has expired or is invalid. Request a new one.'])->onlyInput('email');
    }

    // ---------- Masuk dengan Google (OAuth 2.0, tanpa paket tambahan) ----------
    public function googleRedirect(Request $request)
    {
        $cfg = config('services.google');
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in isn’t enabled yet. Please use your email and password.']);
        }
        $state = Str::random(40);
        $request->session()->put('google_state', $state);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function googleCallback(Request $request)
    {
        $cfg = config('services.google');
        $fail = fn () => redirect()->route('login')->withErrors(['email' => 'Google sign-in failed. Please try again.']);

        $state = $request->session()->pull('google_state');
        if (! $state || ! hash_equals($state, (string) $request->query('state')) || ! $request->query('code')) {
            return $fail();
        }

        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect'],
            'grant_type' => 'authorization_code',
        ]);
        if (! $token->ok() || ! $token->json('access_token')) {
            return $fail();
        }

        $g = Http::withToken($token->json('access_token'))->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
        if (! $g->ok() || ! $g->json('sub') || ! $g->json('email') || ! $g->json('email_verified')) {
            return $fail();
        }

        $user = User::where('google_id', $g->json('sub'))->first()
            ?? User::where('email', strtolower($g->json('email')))->first();

        if ($user) {
            $user->forceFill([
                'google_id' => $g->json('sub'),
                'avatar' => $g->json('picture'),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $g->json('name') ?: Str::before($g->json('email'), '@'),
                'email' => strtolower($g->json('email')),
                'password' => Hash::make(Str::random(40)), // bisa dibuat lewat "Forgot password" nanti
                'google_id' => $g->json('sub'),
                'avatar' => $g->json('picture'),
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Signed in with Google.');
    }
}
