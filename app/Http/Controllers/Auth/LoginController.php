<?php


namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Sstudent;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cookie;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Artisan;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    protected $redirectTo = '/academics';

    public function __construct()  {

  
        $this->middleware('guest')->except('logout');
    }


    public function newLoginForm() 	{

	    if (auth()->check()) {
	        $user = auth()->user();

	        switch ($user->role_id) {
	            case 3:
	            case 4:
	            case 8:
	                return redirect()->route('filldart.dashboard');
	            case 10:
	                return redirect()->route('guest.home');
	            case 9:
	            case 2:
	                return redirect()->route('cicse.dashboard');
	            default:
	                return redirect()->route('index');
	        }
	    }

	    if (Auth::guard('sstudent')->check()) {
	        return redirect()->route('student.dashboard');
	    }

	    $title = 'Login';
	    return view('auth.newloginpage', compact('title'));
	}


    public function authenticate(Request $request) {

        $data     = $request->all();
        $loginType = $data['login_by'] ?? null;

	    $rules = $this->getValidationRules($loginType);
	    $messages = $this->getValidationMessages($loginType);

	    $validator = Validator::make($data, $rules, $messages);
	    if ($validator->fails()) {
	        return redirect()->back()->withErrors($validator)->withInput();
	    }

	    $remember = $request->has('remember');

	    switch ($loginType) {
	    	case 'Parent':
	    		return $this->handleParentLogin($request, $remember,  $loginType);
	    		break;
	    	case 'Trainer':
	    		return $this->handleTrainerLogin($request, $remember, $loginType);
	    		break;
	    	case 'School':
	    		return $this->handleSchoolLogin($request, $remember, $loginType);
	    		break;
	    	case 'Guest':
	    		return $this->handleGuestLogin($request, $remember, $loginType);
	    		break;
	    	default:
	    		return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid login option selected.']);
	    }
    }

	
    public function logout(Request $request) {
        
        Helper::auditLog('log-out', 'System-logut');
		
		if(!empty(Auth::User()->role_id))
		{
		    $data = Auth::User();
			if ($data) 
			{
				$data->forceFill([
				'remember_token' => null,
				])->save();
			}
		  
			 if($data->role_id == 3 || $data->role_id == 4)
			  $this->guard('web')->logout();

		}else
		{
			$std = Auth::guard('sstudent')->user(); 
			if ($std) 
			{
				$std->forceFill([
				'remember_token' => null,
				])->save();
			}
			$this->guard('sstudent')->logout();
		}
		
		
		Cookie::queue(Cookie::forget('user_type'));
		Cookie::queue(Cookie::forget('student_id_cookie'));
		Cookie::queue(Cookie::forget('student_password_cookie'));
		Cookie::queue(Cookie::forget('student_remember_token'));
		Cookie::queue(Cookie::forget('redirectionRole'));

		$request->session()->invalidate();
		$request->session()->regenerateToken();
        return redirect()->route('login');
    }
	
	private function generateRandomString($length = 5) {
		$characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$charactersLength = strlen($characters);
		$randomString = '';

		for($i = 0; $i < $length; $i++) 
		{
			$randomString .= $characters[random_int(0, $charactersLength - 1)];
		}

		return $randomString;
	}
	 

    private function getValidationRules($loginType){

    	switch ($loginType) {
	        case 'Parent':
	            return [
	                'student_id' => 'required',
	                'dob' => 'required',
	                'g-recaptcha-response' => 'required',
	            ];
	        case 'Trainer':
	        case 'Cicse':
	        case 'School':
	            return [
	                'email' => 'required|email',
	                'password' => 'required',
	                'g-recaptcha-response' => 'required',
	            ];
	        default:
	            return [];
	    }
    }

    private function getValidationMessages($loginType){

    	return [
	        'student_id.required' => 'The school ID field is required.',
	        'dob.required' => 'The password field is required.',
	        'email.required' => 'The email field is required.',
	        'email.email' => 'Please enter a valid email address.',
	        'password.required' => 'The password field is required.',
	        'g-recaptcha-response.required' => 'The captcha field is required.',
	    ];
    }


    private function handleParentLogin(Request $request, $remember, $role) {

	    $student_id = $request->input('student_id');
	    $dob = $request->input('dob'); // Used as password

	    $student = Sstudent::where('user_id', $student_id)
        ->where('status', '<>', 'transfer')
        ->where('is_active', '<>', 0)
        ->orderByDesc('academic_year') 
        ->orderByDesc('id') 
        ->first();


        if (!$student) {
	        Auth::logout();
	        return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid credentials.']);
	    }

	    $storedPassword = $student->password;
    	$isValid        = false;


    	if ( 
    		str_starts_with($storedPassword, '$2y$') ||  
    		str_starts_with($storedPassword, '$2a$') ||   
    		str_starts_with($storedPassword, '$2b$') 
    	) {
	        $isValid = Hash::check($dob, $storedPassword);

	    } else {  

	        $isValid = hash_equals((string) $storedPassword, (string) $dob);
	        if ($isValid) {
	            $student->password = Hash::make($dob);
	            $student->save();
	        }
	    }

    	
	    if ($isValid) {

	        Auth::guard('sstudent')->login($student, $remember);
	        $request->session()->regenerate();

	        $this->setRememberMeCookies($remember, $request, $dob, $student->remember_token, 'Parent');

	        // Set cross-domain secure cookie
	        $cookie = cookie('my_cookie_dot', $this->generateRandomString(), 60, '/', config('app.cookie_domain'), true, true, false, 'None');
			Helper::auditLog('login', $role);
			if (Carbon::parse($student->updated_at)->lt(now()->subMonths(3))) {
				$route = route('student.profile');
				session()->flash('show_profile_update_popup', true);
				session()->flash('profile_update_route', $route);
			}
	        return redirect()->route('student.dashboard')->cookie($cookie);
	    }

	    Auth::logout();
	    return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid credentials.']);
	}


	private function handleSchoolLogin(Request $request, $remember, $role) {

		$loginField = $request->email;
		
		$credentials = [
	        'password' => $request->password,
	        'status'   => 1,
	    ];


	    if ((Auth::attempt(array_merge($credentials, ['email' => $loginField]), $remember) 
    	|| Auth::attempt(array_merge($credentials, ['userid' => $loginField]), $remember)) && in_array(Auth::user()->role_id, [4, 8])) {
    		
	        $user = Auth::user();
	        $request->session()->regenerate();

	        if ($user->status == 0) {
	            Auth::logout();
	            return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Account inactive.']);
	        }
	        $this->setRememberMeCookies($remember, $request, $request->password, $user->remember_token, 'School');

	        // $route = $role === 'School' ? 'schoolDashboard' : 'filldart.dashboard';
	        //$route = $role === 'School' ? 'filldart.dashboard' : 'filldart.dashboard';

	        Helper::auditLog('login', $role);

			if (Carbon::parse($user->updated_at)->lt(now()->subMonths(3))) {
				$route = route('update.profile');
				session()->flash('show_profile_update_popup', true);
				session()->flash('profile_update_route', $route);
			}

	        $cookie = cookie('my_cookie_dot', $this->generateRandomString(), 60, '/', config('app.cookie_domain'), true, true, false, 'None');

	        return redirect()->route('filldart.dashboard')->cookie($cookie);
	    }
	    Auth::logout();
	    return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid School credentials.']);
	}

	private function handleTrainerLogin(Request $request, $remember, $role) {
	    $credentials = [
	        'email' => $request->email,
	        'password' => $request->password,
	        'status' => 1,
	    ];

	    if (Auth::attempt($credentials, $remember) && Auth::user()->role_id == 3) {

	        $user = Auth::user();
	        if ($user->status == 0) {
	            Auth::logout();
	            return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Account inactive.']);
	        }
	        $request->session()->regenerate();
	        $this->setRememberMeCookies($remember, $request, $request->password, $user->remember_token, 'Trainer');
	        $cookie = cookie('my_cookie_dot', $this->generateRandomString(), 60,'/', config('app.cookie_domain'), true,  true, false, 'None');
			Helper::auditLog('login', $role);
			if (Carbon::parse($user->updated_at)->lt(now()->subMonths(3))) {
				$route = route('editprofile');
				session()->flash('show_profile_update_popup', true);
				session()->flash('profile_update_route', $route);
			}
	        return redirect()->route('filldart.dashboard')->cookie($cookie);
	    }

	    Auth::logout();
	    return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid trainer credentials.']);
	}

	private function setRememberMeCookies($remember, Request $request, $rawPassword, $rememberToken, $loginType) {

	    // if (!$remember) {
	    //     Cookie::queue('redirectionRole', $loginType === 'School' ? 'filldart.dashboard' : 'filldart.dashboard', 60 * 24 * 30);
	    //     return;
	    // }

		if (!$remember) {
			Cookie::queue(Cookie::forget('user_type'));
			Cookie::queue(
				'redirectionRole',
				$loginType === 'Guest' ? 'guest.home' : 'filldart.dashboard',
				60 * 24 * 30
			);
			return;
		}

	    if (!$rememberToken) {
	        $user = Auth::user();
	        $user->remember_token = Str::random(60);
	        $user->save();
	        $rememberToken = $user->remember_token;
	    }

	    $cookiePassword = base64_encode(base64_encode('S' . $rawPassword . 'A'));

	    Cookie::queue('user_type', $loginType, 60 * 24 * 30);
	    Cookie::queue('student_id_cookie', $loginType === 'Parent' ? $request->student_id : $request->email, 60 * 24 * 30);
	    Cookie::queue('student_password_cookie', $cookiePassword, 60 * 24 * 30);
	    Cookie::queue('student_remember_token', $rememberToken, 60 * 24 * 30);
	}

	private function queueGoogleLoginTypeCookie(int $roleId): void
	{
		$loginType = match ($roleId) {
			3 => 'Trainer',
			10 => 'Guest',
			default => throw new \InvalidArgumentException('Unsupported Google login role.'),
		};

		Cookie::queue('user_type', $loginType, 60 * 24 * 30);
	}

	// Guest User Login 

	private function handleGuestLogin(Request $request, $remember, $role) {
	    $credentials = [
	        'email' => $request->email,
	        'password' => $request->password,
	        'status' => 1,
	    ];

	    if (Auth::attempt($credentials, $remember) && Auth::user()->role_id == 10) {

	        $user = Auth::user();
	        if ($user->status == 0) {
	            Auth::logout();
	            return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Account inactive.']);
	        }
	        $request->session()->regenerate();
	        $this->setRememberMeCookies($remember, $request, $request->password, $user->remember_token, 'Guest');
	        $cookie = cookie('my_cookie_dot', $this->generateRandomString(), 60,'/', config('app.cookie_domain'), true,  true, false, 'None');
			Helper::auditLog('login', $role);
			
	        return redirect()->route('guest.home')->cookie($cookie);
	    }

	    Auth::logout();
	    return redirect()->route('login')->with(['status' => 'error', 'msg' => 'Invalid Guest credentials.']);
	}

	// Login with google 
	public function redirectToGoogle(Request $request): RedirectResponse
	{
		$selectedRoleId = $request->query('role_id');

		if (!in_array($selectedRoleId, [3, 10, '3', '10'], true)) {
			return redirect()->route('login')->with([
				'status' => 'error',
				'msg' => 'Please select Trainer or Guest before continuing with Google.'
			]);
		}

		$request->session()->forget('pending_google_parent');
		$request->session()->put('google_login_role_id', (int) $selectedRoleId);

		return Socialite::driver('google')->redirect();
	}

	public function handleGoogleCallback(Request $request): RedirectResponse
	{
		try {
			$googleUser = Socialite::driver('google')->user();
			$selectedRoleId = (int) $request->session()->pull('google_login_role_id');

			if (!in_array($selectedRoleId, [3, 10], true)) {
				return redirect()->route('login')->with([
					'status' => 'error',
					'msg' => 'Please select Trainer or Guest before continuing with Google.'
				]);
			}

			$email = strtolower(trim($googleUser->getEmail()));

			if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
				return redirect()->route('login')->with([
					'status' => 'error',
					'msg' => 'Google did not provide a valid email address.'
				]);
			}

			// Verify Google email
			$googleData = $googleUser->getRaw();

			$emailVerified = filter_var(
				$googleData['email_verified']
					?? $googleData['verified_email']
					?? false,
				FILTER_VALIDATE_BOOLEAN
			);

			if (!$emailVerified) {
				return redirect()->route('login')->with([
					'status' => 'error',
					'msg' => 'Please use a verified Google email address.'
				]);
			}

			$name = trim((string) $googleUser->getName());

			if ($name === '') {
				$name = explode('@', $email, 2)[0];
			}

			// Check existing account
			$user = User::where('email', $email)->first();

			if ($user) {
				if ((int) $user->role_id !== $selectedRoleId) {
					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'This email is registered with a different account type. Please select the matching role.'
					]);
				}

				if ($user->status != 1) {
					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'Google account is inactive.'
					]);
				}

				// Check Google account linking
				if (
					$user->google_id &&
					$user->google_id !== $googleUser->getId()
				) {
					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'This email is linked to another Google account.'
					]);
				}

				if (!$user->google_id) {
					$user->google_id = $googleUser->getId();
					$user->email_verified_at = now();
					$user->save();
				}

				Auth::login($user);
				request()->session()->regenerate();
				$this->queueGoogleLoginTypeCookie($selectedRoleId);

				Helper::auditLog('login', 'Google');

				// Trainer
				if ((int) $user->role_id === 3) {
					return redirect()->route('filldart.dashboard');
				}

				// Guest / Parent
				if ($selectedRoleId === 10) {
					return redirect()->route('guest.home');
				}
			}

			// New user: Store details temporarily
			session([
				'pending_google_parent' => [
					'google_id' => $googleUser->getId(),
					'name' => $name,
					'email' => $email,
					'role_id' => $selectedRoleId,
				]
			]);

			return redirect()->route('google.confirm');

		} catch (\Throwable $e) {

			$request->session()->forget('google_login_role_id');
			Log::error('Google Login Error: ' . $e->getMessage());

			return redirect()->route('login')->with([
				'status' => 'error',
				'msg' => 'Unable to login with Google. Please try again.'
			]);
		}
	}

	public function confirmGoogleRegistration(): View|RedirectResponse
	{
		$googleUser = session('pending_google_parent');

		if (!$googleUser || !in_array((int) ($googleUser['role_id'] ?? 0), [3, 10], true)) {
			return redirect()->route('login');
		}

		$selectedRoleName = (int) $googleUser['role_id'] === 3 ? 'Trainer' : 'Guest';

		return view('auth.google-confirm', compact('googleUser', 'selectedRoleName'));
	}


	public function registerGoogleParent(Request $request): RedirectResponse
	{
		$googleUser = session('pending_google_parent');

		if (!$googleUser) {
			return redirect()->route('login');
		}

		$selectedRoleId = (int) ($googleUser['role_id'] ?? 0);

		if (!in_array($selectedRoleId, [3, 10], true)) {
			$request->session()->forget('pending_google_parent');

			return redirect()->route('login')->with([
				'status' => 'error',
				'msg' => 'Please select Trainer or Guest before continuing with Google.'
			]);
		}

		try {

			// Recheck email to prevent duplicate registration
			$existingUser = User::where('email', $googleUser['email'])->first();

			if ($existingUser) {
				if ((int) $existingUser->role_id !== $selectedRoleId) {
					session()->forget('pending_google_parent');

					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'This email is registered with a different account type. Please select the matching role.'
					]);
				}

				if ($existingUser->status != 1) {
					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'Your account is inactive.'
					]);
				}

				if (
					$existingUser->google_id &&
					$existingUser->google_id !== $googleUser['google_id']
				) {
					return redirect()->route('login')->with([
						'status' => 'error',
						'msg' => 'This email is linked to another Google account.'
					]);
				}

				if (!$existingUser->google_id) {
					$existingUser->google_id = $googleUser['google_id'];
					$existingUser->email_verified_at = now();
					$existingUser->save();
				}

				Auth::login($existingUser);

				$request->session()->regenerate();
				$this->queueGoogleLoginTypeCookie($selectedRoleId);

				session()->forget('pending_google_parent');

				// Redirect according to existing account role
				if ((int) $existingUser->role_id === 3) {
					return redirect()->route('filldart.dashboard');
				}

				return redirect()->route('guest.home');
			}

			// Check whether Google ID is already linked to another account
			$googleIdExists = User::where(
				'google_id',
				$googleUser['google_id']
			)->exists();

			if ($googleIdExists) {
				return redirect()->route('login')->with([
					'status' => 'error',
					'msg' => 'This Google account is already registered.'
				]);
			}
			
			// Create account using the role selected before Google sign-in.
			$user = User::create([
				'name' => $googleUser['name'],
				'email' => $googleUser['email'],
				'google_id' => $googleUser['google_id'],
				'password' => Hash::make(Str::random(64)),
				'role_id' => $selectedRoleId,
				'status' => 1,
				'email_verified_at' => now(),
			]);

			if ($selectedRoleId === 3) {
				$serial = str_pad($user->id, 7, '0', STR_PAD_LEFT);
				$self_registrationId = 'GFFT' . $serial;
				$user->update([
					'self_registrationId' => $self_registrationId
				]);
			}else{
				$serial = str_pad($user->id, 6, '0', STR_PAD_LEFT);
				$self_registrationId = 'GFFGU' . $serial;
				$user->update([
					'self_registrationId' => $self_registrationId
				]);
			}



			Auth::login($user);

			$request->session()->regenerate();
			$this->queueGoogleLoginTypeCookie($selectedRoleId);

			session()->forget('pending_google_parent');

			Helper::auditLog('register', 'Google');

			// Redirect according to selected role
			if ($selectedRoleId === 3) {
				return redirect()->route('filldart.dashboard');
			}

			return redirect()->route('guest.home');

		} catch (\Throwable $e) {

			Log::error('Google Registration Error: ' . $e->getMessage());

			return redirect()->route('google.confirm')->with([
				'status' => 'error',
				'msg' => 'Unable to create your account. Please try again.'
			]);
		}
	}
    

}


