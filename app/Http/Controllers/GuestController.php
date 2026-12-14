<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Auth;
use Carbon\Carbon;
use App\Helpers\Helper;
use App\Models\User;
use App\Models\Usermeta;
use App\Models\Sstudent;
use App\Models\School;
use App\Models\Sclass;
use App\Helpers\AuditHelper;

class GuestController extends Controller
{
    public function __construct()
	{
        $this->middleware('auth:web');
    }

    Public function home(){
        $title = "Home";
        return view('guest.home', compact('title'));
    }

}
