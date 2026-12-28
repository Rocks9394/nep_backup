<?php

namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use App\Models\User;

class TrainerSchoolMiddleware 
{
   
    public function handle($request, Closure $next, ...$guards) {
		
	    if(!Auth::check()) {

			if ($request->hasCookie('student_remember_token')) {
				Cookie::queue(Cookie::forget('student_remember_token'));
			}

			return redirect()->route('login.test');
		}

		return $next($request);
    }

    public function handle_bk($request, Closure $next, ...$guards)
    {
		
	    if(!Auth::check()) {

			$rememberToken = $request->cookie('student_remember_token');

			if ($rememberToken) 
			{
				// Use the User model directly
				$student = User::where('remember_token', $rememberToken)->first();
				if ($student) 
				{
					Auth::login($student);
					$request->session()->regenerate();
					return $next($request);
				}
			
			}

			return redirect()->route('login.test');
		}

		return $next($request);
    }
}
