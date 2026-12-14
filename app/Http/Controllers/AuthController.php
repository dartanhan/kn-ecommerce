<?php

namespace App\Http\Controllers;

use App\Models\ErpSyncLog;
use App\Models\User;
use App\Rules\ValidCustomerEmail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login()
    {
        return view('pages.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail cadastrado.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'password.required' => 'Informe sua senha.',
        ]);

        if (! $this->verifyRecaptcha($request)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['recaptcha' => 'Confirme a verificação anti-robô (reCAPTCHA) para continuar.']);
        }

        $throttleKey = 'login:' . Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withInput($request->only('email'))
                ->with('error', "Muitas tentativas de login. Aguarde {$seconds} segundos e tente novamente.");
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'E-mail ou senha inválidos.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        if ($request->user()->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withInput($request->only('email'))
                ->with('error', 'Sua conta foi suspensa. Entre em contato com o suporte da loja.');
        }

        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('home'));
    }

    public function register()
    {
        if (! config('services.store.allow_registration')) {
            return redirect()->route('login')
                ->with('error', 'O cadastro de novas contas está temporariamente desabilitado.');
        }

        return view('pages.auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! config('services.store.allow_registration')) {
            return redirect()->route('login')
                ->with('error', 'O cadastro de novas contas está temporariamente desabilitado.');
        }
        // Honeypot + tempo mínimo anti-bot
        if ($request->filled('website') || ! $this->passedHumanTimingCheck($request)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'Não foi possível validar o envio do formulário.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email', new ValidCustomerEmail()],
            'phone' => ['required', 'string', 'min:10', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'Informe seu nome completo.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado. Tente acessar sua conta ou recuperar a senha.',
            'phone.required' => 'Informe seu telefone ou WhatsApp.',
            'phone.min' => 'Informe um telefone válido com DDD.',
            'password.required' => 'Informe uma senha.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.min' => 'A senha deve ter no mínimo 8 caracteres.',
            'password.letters' => 'A senha deve conter pelo menos uma letra.',
            'password.numbers' => 'A senha deve conter pelo menos um número.',
        ]);

        if (! $this->verifyRecaptcha($request)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['recaptcha' => 'Confirme a verificação anti-robô (reCAPTCHA) para continuar.']);
        }

        $user = User::create([
            'name' => trim(strip_tags($validated['name'])),
            'email' => Str::lower($validated['email']),
            'phone' => trim(strip_tags($validated['phone'])),
            'password' => $validated['password'],
        ]);

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            $this->recordEmailFailure($user, $e);

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('verification.notice')
                ->with('error', 'Sua conta foi criada, mas não conseguimos enviar o e-mail de confirmação agora. Clique em "Reenviar" em instantes.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('success', 'Conta criada! Enviamos um link de confirmação para o seu e-mail.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verificationNotice(Request $request)
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return view('pages.auth.verify-email');
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Link de verificação inválido.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('success', 'E-mail confirmado com sucesso! Bem-vinda à KN Cosméticos.');
    }

    private function passedHumanTimingCheck(Request $request): bool
    {
        $token = (string) $request->input('form_rendered_at', '');
        if ($token === '') {
            return true;
        }

        try {
            $renderedAt = (int) Crypt::decryptString($token);
            return (now()->timestamp - $renderedAt) >= 2;
        } catch (\Throwable) {
            return false;
        }
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            $this->recordEmailFailure($request->user(), $e);

            return back()->with('error', 'Não foi possível enviar o e-mail de confirmação no momento. Nossa equipe já foi notificada.');
        }

        return back()->with('success', 'Novo link de verificação enviado para o seu e-mail.');
    }

    private function recordEmailFailure(User $user, \Throwable $e): void
    {
        Log::error('Falha ao enviar e-mail de verificação.', [
            'user_id' => $user->id,
            'email' => $user->email,
            'error' => $e->getMessage(),
        ]);

        ErpSyncLog::create([
            'entity' => 'email',
            'direction' => 'system',
            'status' => 'failed',
            'records_processed' => 0,
            'records_failed' => 1,
            'message' => "Falha ao enviar e-mail para {$user->email}: {$e->getMessage()}",
            'context' => ['user_id' => $user->id, 'email' => $user->email],
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }

    public function forgotPassword()
    {
        return view('pages.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Informe seu e-mail cadastrado.',
            'email.email' => 'Informe um endereço de e-mail válido.',
        ]);

        if (! $this->verifyRecaptcha($request)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['recaptcha' => 'Confirme a verificação anti-robô (reCAPTCHA) para continuar.']);
        }

        $email = Str::lower(trim($validated['email']));
        $neutralMessage = 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.';

        $user = User::where('email', $email)->first();
        if (! $user || $user->is_blocked) {
            return back()->with('status', $neutralMessage);
        }

        try {
            $status = PasswordBroker::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            $this->recordEmailFailure($user, $e);

            return back()->withInput($request->only('email'))
                ->with('error', 'Não foi possível enviar o e-mail de redefinição no momento. Tente novamente em instantes.');
        }

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))
                ->with('error', 'Aguarde alguns instantes antes de solicitar outro link de redefinição.');
        }

        return back()->with('status', $neutralMessage);
    }

    public function resetPassword(Request $request, string $token)
    {
        return view('pages.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'token.required' => 'Token de redefinição inválido.',
            'email.required' => 'Informe seu e-mail cadastrado.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'password.required' => 'Informe uma nova senha.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.min' => 'A senha deve ter no mínimo 8 caracteres.',
            'password.letters' => 'A senha deve conter pelo menos uma letra.',
            'password.numbers' => 'A senha deve conter pelo menos um número.',
        ]);

        if (! $this->verifyRecaptcha($request)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['recaptcha' => 'Confirme a verificação anti-robô (reCAPTCHA) para continuar.']);
        }

        $email = Str::lower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user && $user->is_blocked) {
            return back()->withInput($request->only('email'))
                ->with('error', 'Sua conta foi suspensa. Entre em contato com o suporte da loja.');
        }

        $status = PasswordBroker::reset(
            [
                'email' => $email,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Senha redefinida com sucesso! Faça login com sua nova senha.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Link de redefinição inválido ou expirado. Solicite um novo link.']);
    }

    private function verifyRecaptcha(Request $request): bool
    {
        $secret = (string) config('services.recaptcha.secret_key', '');
        if ($secret === '') {
            return true;
        }

        $token = (string) $request->input('g-recaptcha-response', '');
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable) {
            return false;
        }
    }
}
