<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\AuthVerificationCodeMail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const CAPTCHA_SESSION_KEY = 'auth.public.captcha';

    private const REGISTER_CODE_SESSION_KEY = 'auth.public.register_code';

    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_DECAY_SECONDS = 60;

    private const REGISTER_CODE_TTL_MINUTES = 10;

    private const REGISTER_CODE_COOLDOWN_SECONDS = 60;

    /**
     * Show the login form
     */
    public function showLoginForm(Request $request): View
    {
        $this->ensureCaptchaCode($request);

        return view('auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string', 'size:5'],
        ], [
            'login.required' => __('auth.required_field'),
            'password.required' => __('auth.required_field'),
            'captcha.required' => __('auth.captcha_required'),
            'captcha.size' => __('auth.invalid_captcha'),
        ]);

        $identifier = trim((string) $validated['login']);
        $throttleKey = $this->loginThrottleKey($request, $identifier);

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'login' => __('auth.throttle', ['seconds' => $seconds]),
            ])->onlyInput('login');
        }

        if (! $this->isValidCaptcha($request, $validated['captcha'])) {
            $this->refreshCaptchaCode($request);

            return back()->withErrors([
                'captcha' => __('auth.invalid_captcha'),
            ])->onlyInput('login');
        }

        $remember = $request->boolean('remember');
        $user = $this->findLoginUser($identifier);

        if (! $user || ! Hash::check($validated['password'], (string) $user->getAuthPassword())) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            $this->refreshCaptchaCode($request);

            return back()->withErrors([
                'login' => __('auth.invalid_credentials'),
            ])->onlyInput('login');
        }

        RateLimiter::clear($throttleKey);
        $this->refreshCaptchaCode($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->redirectAfterAuthentication($user);
    }

    /**
     * Show the registration form
     */
    public function showRegistrationForm(Request $request): View
    {
        $preferredUserType = $request->query('type');

        if (! in_array($preferredUserType, ['client', 'tasker'], true)) {
            $preferredUserType = null;
        }

        return view('auth.register', [
            'verificationSentTo' => data_get($request->session()->get(self::REGISTER_CODE_SESSION_KEY), 'email'),
            'preferredUserType' => $preferredUserType,
        ]);
    }

    /**
     * Handle registration request
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-()]{8,20}$/', 'max:20', 'unique:users,phone'],
            'verification_code' => ['required', 'digits:6'],
            'user_type' => ['required', 'in:client,tasker'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->mixedCase()->numbers()->symbols()],
            'terms' => ['accepted'],
        ], [
            'name.required' => __('auth.required_field'),
            'email.required' => __('auth.required_field'),
            'email.email' => __('auth.invalid_email'),
            'email.unique' => __('auth.email_already_exists'),
            'phone.required' => __('auth.required_field'),
            'phone.regex' => __('auth.invalid_phone'),
            'phone.unique' => __('auth.phone_already_exists'),
            'verification_code.required' => __('auth.verification_code_required'),
            'verification_code.digits' => __('auth.verification_code_invalid'),
            'user_type.required' => __('auth.required_field'),
            'password.required' => __('auth.required_field'),
            'password.confirmed' => __('auth.passwords_do_not_match'),
            'terms.accepted' => __('auth.terms_agreement'),
        ]);

        $verificationStatus = $this->consumeRegistrationCode(
            $request,
            (string) $validated['email'],
            (string) $validated['verification_code'],
        );

        if ($verificationStatus !== true) {
            return back()
                ->withErrors(['verification_code' => __($verificationStatus)])
                ->withInput($request->except(['password', 'password_confirmation', 'verification_code']));
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => $validated['user_type'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->forget(self::REGISTER_CODE_SESSION_KEY);

        return $this->redirectAfterAuthentication($user)
            ->with('success', __('auth.registration_successful'));
    }

    public function sendRegistrationVerificationCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], [
            'email.required' => __('auth.required_field'),
            'email.email' => __('auth.invalid_email'),
            'email.unique' => __('auth.email_already_exists'),
        ]);

        $email = Str::lower(trim((string) $validated['email']));
        $rateLimitKey = 'auth-register-code:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return response()->json([
                'ok' => false,
                'message' => __('auth.verification_code_recently_sent', [
                    'seconds' => RateLimiter::availableIn($rateLimitKey),
                ]),
            ], 429);
        }

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(self::REGISTER_CODE_TTL_MINUTES);

        try {
            Mail::to($email)->send(new AuthVerificationCodeMail($code, self::REGISTER_CODE_TTL_MINUTES));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'ok' => false,
                'message' => __('auth.verification_code_send_failed'),
            ], 500);
        }

        $request->session()->put(self::REGISTER_CODE_SESSION_KEY, [
            'email' => $email,
            'code_hash' => hash('sha256', $code),
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        RateLimiter::hit($rateLimitKey, self::REGISTER_CODE_COOLDOWN_SECONDS);

        return response()->json([
            'ok' => true,
            'message' => __('auth.verification_code_sent'),
            'cooldown' => self::REGISTER_CODE_COOLDOWN_SECONDS,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    public function captchaImage(Request $request): Response
    {
        $captcha = $this->ensureCaptchaCode($request);

        return response($this->buildCaptchaSvg($captcha), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function refreshCaptcha(Request $request): JsonResponse
    {
        $this->refreshCaptchaCode($request);

        return response()->json([
            'ok' => true,
            'image_url' => localized_route('auth.captcha.image', ['v' => Str::random(8)]),
        ]);
    }

    /**
     * Show password reset request form
     */
    public function showLinkRequestForm(): View
    {
        return view('auth.passwords.email');
    }

    /**
     * Send password reset link
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'البريد الإلكتروني غير صحيح',
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني.');
        }

        return back()->withErrors([
            'email' => 'لم نتمكن من العثور على مستخدم بهذا البريد الإلكتروني.',
        ]);
    }

    /**
     * Show password reset form
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.passwords.reset', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Reset password
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect(localized_route('login'))->with('status', 'تم إعادة تعيين كلمة المرور بنجاح.');
        }

        return back()->withErrors([
            'email' => 'حدث خطأ أثناء إعادة تعيين كلمة المرور.',
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Fix: Use localized_route instead of hardcoded redirect
        return redirect(localized_route('home'));
    }

    private function redirectAfterAuthentication(User $user): RedirectResponse
    {
        if ($user->role === 'client') {
            return redirect()->intended(localized_route('dashboard.client'));
        }

        if ($user->role === 'tasker') {
            return redirect()->intended(localized_route('dashboard.tasker'));
        }

        return redirect()->intended(localized_route('home'));
    }

    private function findLoginUser(string $identifier): ?User
    {
        $value = trim($identifier);

        return User::query()
            ->where(function ($query) use ($value) {
                $query->where('email', $value)
                    ->orWhere('phone', $value)
                    ->orWhere('name', $value);
            })
            ->first();
    }

    private function loginThrottleKey(Request $request, string $identifier): string
    {
        return 'auth-login:'.sha1(Str::lower($identifier).'|'.$request->ip());
    }

    private function ensureCaptchaCode(Request $request): string
    {
        $existing = (string) $request->session()->get(self::CAPTCHA_SESSION_KEY, '');

        if ($existing !== '') {
            return $existing;
        }

        return $this->refreshCaptchaCode($request);
    }

    private function refreshCaptchaCode(Request $request): string
    {
        $captcha = strtoupper(Str::random(5));
        $request->session()->put(self::CAPTCHA_SESSION_KEY, $captcha);

        return $captcha;
    }

    private function isValidCaptcha(Request $request, string $candidate): bool
    {
        $expected = (string) $request->session()->get(self::CAPTCHA_SESSION_KEY, '');

        return $expected !== ''
            && hash_equals(Str::lower($expected), Str::lower(trim($candidate)));
    }

    private function consumeRegistrationCode(Request $request, string $email, string $code): bool|string
    {
        $payload = $request->session()->get(self::REGISTER_CODE_SESSION_KEY);

        if (! is_array($payload) || empty($payload['email']) || empty($payload['code_hash'])) {
            return 'auth.verification_code_not_sent';
        }

        if (Str::lower((string) $payload['email']) !== Str::lower($email)) {
            return 'auth.verification_code_email_mismatch';
        }

        $expiresAt = data_get($payload, 'expires_at');

        if (! $expiresAt || now()->greaterThan(\Illuminate\Support\Carbon::parse((string) $expiresAt))) {
            $request->session()->forget(self::REGISTER_CODE_SESSION_KEY);

            return 'auth.verification_code_expired';
        }

        if (! hash_equals((string) $payload['code_hash'], hash('sha256', trim($code)))) {
            return 'auth.verification_code_invalid';
        }

        return true;
    }

    private function buildCaptchaSvg(string $code): string
    {
        $characters = str_split($code);
        $text = '';

        foreach ($characters as $index => $character) {
            $x = 20 + ($index * 26);
            $y = random_int(24, 36);
            $rotation = random_int(-18, 18);
            $size = random_int(20, 24);

            $text .= sprintf(
                '<text x="%d" y="%d" font-size="%d" font-family="monospace" font-weight="700" fill="#0e355a" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $size,
                $rotation,
                $x,
                $y,
                $character
            );
        }

        $noise = '';

        for ($i = 0; $i < 5; $i++) {
            $noise .= sprintf(
                '<path d="M%d %d C %d %d, %d %d, %d %d" stroke="rgba(17,153,158,0.25)" stroke-width="1.4" fill="none" />',
                random_int(0, 20),
                random_int(10, 50),
                random_int(20, 50),
                random_int(0, 50),
                random_int(60, 100),
                random_int(0, 50),
                random_int(110, 140),
                random_int(10, 50),
            );
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="150" height="56" viewBox="0 0 150 56" role="img" aria-label="captcha">
    <rect width="150" height="56" rx="16" fill="#f8fafc" />
    <rect x="1" y="1" width="148" height="54" rx="15" fill="none" stroke="rgba(14,53,90,0.14)" />
    {$noise}
    {$text}
</svg>
SVG;
    }
}
