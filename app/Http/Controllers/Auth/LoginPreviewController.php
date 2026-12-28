<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Models\Sstudent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;


class LoginPreviewController extends Controller
{

    private const LOGIN_ID_FIELDS = [
        'School' => 'email',
        'Trainer' => 'email',
        'Parent' => 'student_id',
    ];

    public function showForm(Request $request): Response|RedirectResponse {

        if (Auth::guard('sstudent')->check()) {
            return redirect()->route('student.dashboard');
        }

        $rememberedRole = $request->cookie('user_type');

        return response()->view('auth.login-preview', [
            'title' => 'Login',
            'recaptchaSiteKey' => $this->isRecaptchaConfigured() ? config('login_preview.recaptcha.site_key') : null,
            'rememberedRole' => array_key_exists((string) $rememberedRole, self::LOGIN_ID_FIELDS) ? $rememberedRole : null,
            'rememberedLoginId' => $rememberedRole ? $request->cookie('student_id_cookie') : null,
           
            'roles' => array_keys(self::LOGIN_ID_FIELDS),
            'supportEmail' => config('login_preview.support_email'),
            'supportPhone' => config('login_preview.support_phone'),
            'supportHours' => config('login_preview.support_hours'),

            'socialLinks' => array_filter((array) config('login_preview.social'), fn (?string $url): bool => $url !== null),
        ])->withHeaders([
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "frame-ancestors 'none'",
        ]);
    }

    /**
     * Checks the form, the security check and the failed-attempt limit, then signs the person in for their role.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $role = (string) $request->input('login_by');

        if (! array_key_exists($role, self::LOGIN_ID_FIELDS)) {
            return $this->failed($request, 'Please choose whether you are a School, Trainer or Parent.');
        }

        $validator = Validator::make($request->all(), $this->rules($role), $this->messages());

        if ($validator->fails()) {
            return redirect()->route('login')
                ->withInput($request->except(['password', 'dob', 'g-recaptcha-response']))
                ->withErrors($validator);
        }

        $throttleKey = $this->throttleKey($request, $role);
        // LOGIN PREVIEW (lockout fix): a second counter per login id across all IP addresses, so spreading
        // guesses over many networks doesn't get around the per-IP lock.
        $accountKey = $this->accountThrottleKey($request, $role);

        $lockedForSeconds = $this->lockedForSeconds($throttleKey, $accountKey);

        if ($lockedForSeconds > 0) {
            return $this->failed($request, 'Too many failed sign-in attempts. Please try again in '.$this->describeWait($lockedForSeconds).'.');
        }

        if (! $this->passesRecaptcha($request)) {
            return $this->failed($request, 'The security check could not confirm you. Please try signing in again.');
        }

        $response = match ($role) {
            'Parent' => $this->signInParent($request),
            'School' => $this->signInStaff($request, 'School', [4, 8], ['email', 'userid'], 'update.profile'),
            'Trainer' => $this->signInStaff($request, 'Trainer', [3], ['email'], 'editprofile'),
        };

        if ($response === null) {
            // LOGIN PREVIEW (lockout fix): counts the failure and starts a lock once the limit is reached.
            $this->recordFailedAttempt($throttleKey, $accountKey);

            return $this->failed($request, match ($role) {
                'Parent' => 'Invalid user ID or password.',
                'School' => 'Invalid school email, user ID or password.',
                default => 'Invalid trainer email or password.',
            });
        }

        // LOGIN PREVIEW (lockout fix): a correct password resets every counter for this login, including how
        // many lockouts it has had, so the next lock starts again at the shortest step.
        RateLimiter::clear($throttleKey);
        RateLimiter::clear($throttleKey.'|lockouts');
        RateLimiter::clear($accountKey);

        return $response;
    }

    /**
     * Validation rules per role. Schools may type an email or a user id, so their login id is not checked as an email.
     *
     */
    private function rules(string $role): array
    {
        $rules = match ($role) {
            'Parent' => ['student_id' => 'required|string|max:255', 'dob' => 'required|string|max:255'],
            'School' => ['email' => 'required|string|max:255', 'password' => 'required|string|max:255'],
            default => ['email' => 'required|email|max:255', 'password' => 'required|string|max:255'],
        };

        if ($this->isRecaptchaConfigured()) {
            $rules['g-recaptcha-response'] = 'required|string';
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'student_id.required' => 'Please enter your user ID.',
            'dob.required' => 'Please enter your password.',
            'email.required' => 'Please enter your email address or user ID.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your password.',
            'g-recaptcha-response.required' => 'The security check did not run. Please try signing in again.',
        ];
    }

    /**
     * Parent sign-in with the student's user id and password, as on the live page: an old plain-text password
     * still works once and is then stored hashed. Returns null when the details don't match.
     */
    private function signInParent(Request $request): ?RedirectResponse
    {
        $student = Sstudent::where('user_id', $request->input('student_id'))
            ->where('status', '<>', 'transfer')
            ->where('is_active', '<>', 0)
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->first();

        if (! $student) {
            return null;
        }

        $password = (string) $request->input('dob');
        $storedPassword = (string) $student->password;
        $isHashed = str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$2a$') || str_starts_with($storedPassword, '$2b$');
        $isValid = $isHashed ? Hash::check($password, $storedPassword) : hash_equals($storedPassword, $password);

        if (! $isValid) {
            return null;
        }

        if (! $isHashed) {
            $student->password = Hash::make($password);
            $student->save();
        }

        $remember = $request->boolean('remember');

        Auth::guard('sstudent')->login($student, $remember);
        $request->session()->regenerate();
        $this->queueRememberCookies($request, $student, 'Parent', $remember);
        Helper::auditLog('login', 'Parent');
        $this->flashProfileReminder($student, 'student.profile');

        return redirect()->route('student.dashboard')->cookie($this->sessionMarkerCookie());
    }

    /**
     * School and trainer sign-in. Tries each login column in turn (schools: email, then user id), keeps the
     * account only when it is active and has an allowed role, and otherwise signs it straight out again.
     *
     */
    private function signInStaff(Request $request, string $role, array $allowedRoles, array $loginColumns, string $profileRoute): ?RedirectResponse
    {
        $remember = $request->boolean('remember');
        $credentials = ['password' => (string) $request->input('password'), 'status' => 1];
        $isSignedIn = false;

        foreach ($loginColumns as $column) {
            if (Auth::attempt([...$credentials, $column => (string) $request->input('email')], $remember)) {
                $isSignedIn = true;

                break;
            }
        }

        if (! $isSignedIn) {
            return null;
        }

        $user = Auth::user();

        if (! in_array((int) $user->role_id, $allowedRoles, true)) {
            Auth::logout();

            return null;
        }

        $request->session()->regenerate();
        $this->queueRememberCookies($request, $user, $role, $remember);
        Helper::auditLog('login', $role);
        $this->flashProfileReminder($user, $profileRoute);

        return redirect()->route('filldart.dashboard')->cookie($this->sessionMarkerCookie());
    }

    private function queueRememberCookies(Request $request, Authenticatable $account, string $role, bool $remember): void {
        $thirtyDays = 60 * 24 * 30;

        Cookie::queue(Cookie::forget('student_password_cookie'));
        // REMEMBER-ME FIX: the raw remember-token cookie is no longer used to sign anyone in, so it is removed.
        Cookie::queue(Cookie::forget('student_remember_token'));

        if (! $remember) {
            Cookie::queue(Cookie::forget('user_type'));
            Cookie::queue('redirectionRole', 'filldart.dashboard', $thirtyDays);

            return;
        }

        // REMEMBER-ME FIX: no remember token is created or copied into a cookie here any more; Laravel's own
        // remember-me cookie (set by the sign-in itself) keeps the person signed in.
        Cookie::queue('user_type', $role, $thirtyDays);
        Cookie::queue('student_id_cookie', (string) $request->input(self::LOGIN_ID_FIELDS[$role]), $thirtyDays);
    }

    /**
     * Asks the person to review their profile when it hasn't been updated for three months, as the live login does.
     */
    private function flashProfileReminder(object $account, string $profileRoute): void
    {
        if ($account->updated_at && Carbon::parse($account->updated_at)->lt(now()->subMonths(3))) {
            session()->flash('show_profile_update_popup', true);
            session()->flash('profile_update_route', route($profileRoute));
        }
    }

    /**
     * The short-lived cross-domain cookie the live login sets after every sign-in.
     */
    private function sessionMarkerCookie(): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie('my_cookie_dot', Str::random(5), 60, '/', config('app.cookie_domain'), true, true, false, 'None');
    }

    private function isRecaptchaConfigured(): bool
    {
        return filled(config('login_preview.recaptcha.site_key')) && filled(config('login_preview.recaptcha.secret_key'));
    }

    /**
     * Asks Google whether the security check's answer is genuine. Passes when reCAPTCHA isn't configured
     * (the page then says so), and fails when Google can't be reached.
     */
    private function passesRecaptcha(Request $request): bool
    {
        if (! $this->isRecaptchaConfigured()) {
            return true;
        }

        try {
            $response = Http::asForm()->timeout(8)->post(config('login_preview.recaptcha.verify_url'), [
                'secret' => config('login_preview.recaptcha.secret_key'),
                'response' => (string) $request->input('g-recaptcha-response'),
                'remoteip' => $request->ip(),
            ]);

            // LOGIN PREVIEW (reCAPTCHA fix): Google's "success" alone isn't enough; the answer must also have been
            // made on one of this site's domains (see isAllowedRecaptchaHostname).
            if ($response->successful() && $response->json('success') === true
                && $this->isAllowedRecaptchaHostname((string) $response->json('hostname'))) {
                return true;
            }

            // LOGIN PREVIEW: record Google's reason (e.g. "invalid-input-secret", "timeout-or-duplicate")
            // so a misconfigured key shows up in the log instead of only as a refused sign-in.
            Log::warning('Login preview: reCAPTCHA answer refused.', [
                'status' => $response->status(),
                'error_codes' => $response->json('error-codes', []),
                'hostname' => $response->json('hostname'),
            ]);

            return false;
        } catch (\Throwable $exception) {
            Log::warning('Login preview: reCAPTCHA check failed: '.$exception->getMessage());

            return false;
        }
    }

    private function isAllowedRecaptchaHostname(string $hostname): bool {
        $hostname = Str::lower($hostname);

        if ($hostname === 'testkey.google.com') {
            return (bool) config('login_preview.recaptcha.allow_test_keys');
        }

        $allowedHostnames = array_map(Str::lower(...), (array) config('login_preview.recaptcha.allowed_hostnames'));

        return $hostname !== '' && in_array($hostname, $allowedHostnames, true);
    }

    /**
     * LOGIN PREVIEW (lockout fix): seconds until this login may be tried again, or 0 when it isn't locked.
     * Checks the per-IP lock first, then the lock on the account across all IP addresses.
     */
    private function lockedForSeconds(string $throttleKey, string $accountKey): int
    {
        if (RateLimiter::tooManyAttempts($throttleKey.'|locked', 1)) {
            return max(1, RateLimiter::availableIn($throttleKey.'|locked'));
        }

        if (RateLimiter::tooManyAttempts($accountKey, (int) config('login_preview.account_max_attempts'))) {
            return max(1, RateLimiter::availableIn($accountKey));
        }

        return 0;
    }

    /**
     * LOGIN PREVIEW (lockout fix): counts one failed sign-in. When one IP address reaches max_attempts within
     * failure_window_seconds, its counter restarts and the login is locked for the next step of lockout_steps
     * (1, then 5, then 15 minutes). How many lockouts it has had is remembered for lockout_memory_seconds.
     */
    private function recordFailedAttempt(string $throttleKey, string $accountKey): void
    {
        RateLimiter::hit($accountKey, (int) config('login_preview.account_window_seconds'));

        $failures = RateLimiter::hit($throttleKey, (int) config('login_preview.failure_window_seconds'));

        if ($failures < (int) config('login_preview.max_attempts')) {
            return;
        }

        RateLimiter::clear($throttleKey);

        $lockouts = RateLimiter::hit($throttleKey.'|lockouts', (int) config('login_preview.lockout_memory_seconds'));
        $steps = array_values((array) config('login_preview.lockout_steps'));
        $seconds = (int) $steps[min($lockouts, count($steps)) - 1];

        RateLimiter::hit($throttleKey.'|locked', $seconds);
    }

    /**
     * LOGIN PREVIEW (lockout fix): a wait in words, in seconds under two minutes and in whole minutes above.
     */
    private function describeWait(int $seconds): string
    {
        if ($seconds < 120) {
            return $seconds.' '.Str::plural('second', $seconds);
        }

        $minutes = (int) ceil($seconds / 60);

        return $minutes.' minutes';
    }

    /**
     * LOGIN PREVIEW (lockout fix): one failed-attempt counter per role and login id, across all IP addresses.
     */
    private function accountThrottleKey(Request $request, string $role): string
    {
        return 'login-preview-account|'.$role.'|'.Str::lower((string) $request->input(self::LOGIN_ID_FIELDS[$role]));
    }

    /**
     * One failed-attempt counter per role, login id and IP address.
     */
    private function throttleKey(Request $request, string $role): string
    {
        return 'login-preview|'.$role.'|'.Str::lower((string) $request->input(self::LOGIN_ID_FIELDS[$role])).'|'.$request->ip();
    }

    /**
     * Back to the form with one message and everything typed except passwords.
     */
    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('login')
            ->withInput($request->except(['password', 'dob', 'g-recaptcha-response']))
            ->withErrors(['login' => $message]);
    }
}
