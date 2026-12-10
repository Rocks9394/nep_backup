<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="twitter:card" value="summary">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="msapplication-TileImage" content="{{ asset('resources/images/edutok-fav.ico')}}" />
    <title>@yield('title')</title>
    <link rel="icon" href="{{ asset('favicon.ico')}}" sizes="32x32" />
    
    <link rel="stylesheet" href="{{ asset('resources/css/bootstrap.min.css') }}">

    <link href="{{ asset('resources/css/style.css') }}" rel="stylesheet" media="all">
    <link rel="stylesheet" href="{{ asset('resources/css/custom-style.css') }}">

    <link href="{{ asset('resources/css/print.css') }}" rel="stylesheet" media="print">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="{{ asset('resources/js/jquery.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('resources/js/bootstrap.bundle.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.8/js/select2.min.js" defer></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script> 
    <style>
        #top-admin-nav {
            padding: 0px 10px;
        }

        #top-admin-nav .nav-link,
        #top-admin-nav .navbar-nav .nav-link:hover {
            text-transform: uppercase;
            font-weight: 200;
            font-size: 10px;
        }
        .avtar>a {
            display: flex;
            justify-content: center;
            align-items: center;
            color: #333 !important;
            gap: 10px;
        }

    </style>
     
    <link rel="stylesheet" href="{{ asset('assets/css/customstyle.css') }}" type="text/css"> 
    <link rel="stylesheet" href="{{ asset('assets/css/take-test-root.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/take-test-style.css') }}">
    <link href="{{ asset('resources/css/responsive.css') }}" rel="stylesheet" media="screen">

</head>

<body oncopy="return false" oncut="return false" class="{{ last(request()->segments()) }}  common-inner-cls" >

<nav class="navbar navbar-light top_nav_bar px-0 general">
    <div class="container d-flex justify-content-between w-100">
         <!-- Left Logo -->
        <div class="ms-5 ml-sm-0">
            @php  $SchoolDetails = \App\Helpers\Helper::GetSchoolDetails();  @endphp

            @if(!empty($SchoolDetails))
                @if($SchoolDetails->logo)
                    @if(auth()->guard('sstudent')->check())
                    <a href="{{ route('student.dashboard') }}"></a>
                        <img src="{{ asset('assets/uploads/logos/' . $SchoolDetails->logo) }}" style="height:42px; padding:0;">
                    </a>
                    @else
                    <a href="{{ route('filldart.dashboard') }}">
                        <img src="{{ asset('assets/uploads/logos/' . $SchoolDetails->logo) }}" style="height:42px; padding:0;">
                    </a>
                    @endif
                @else
                    <p>School: {{ $SchoolDetails->school_name }} @if($SchoolDetails->school_code)| {{ $SchoolDetails->school_code }}@endif</p>
                @endif
            @endif   
        
        </div>
        <!-- Mid-Logo -->
        @if(auth()->guard('sstudent')->check())
            <a class="navbar-brand logo d-md-block d-none" href="{{ route('student.dashboard') }}">
                <img src="{{ asset('resources/images/gofor-fit-logo.png') }}" class="d-inline-block align-top" alt="student">
            </a>
        @else
            <a class="navbar-brand logo d-md-block d-none" href="{{ route('filldart.dashboard') }}">
                <img src="{{ asset('resources/images/gofor-fit-logo.png') }}" class="d-inline-block align-top" alt="others">
            </a>
        @endif
        <!-- Right Side DropDown -->
        <div class="btn-group">
            <div class="user-cred order-md-12">
                <ul class="navbar-nav">

                    {{--
                    @guest
                    <li class="nav-item l_area me-2">
                        @if(Route::has('login'))
                        <a class="nav-link user-login" href="{{ route('login') }}">{{ __('Login') }}</a>
                        @endif
                    </li>

                    @else
                    <li class="nav-item dropdown avtar">
                        <a id="navbarDropdown" class="nav-link dropdown-toggle" href="{{ route('filldart.dashboard') }}" role="button"
                            data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            <img src="{{ asset('resources/images/avtar.png') }}" class="d-inline-block align-top" height="32" alt="avtar">
                            {{ Auth::user()->name }}
                        </a>
                        <div class="dropdown-menu user-menu" aria-labelledby="navbarDropdown">
                            <a class="dropdown-item" href="{{ url('editprofile') }}/{{ Auth::user()->id }}">
                                {{ __('Edit Profile') }}
                            </a>
                            <a class="dropdown-item last_child" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                {{ __('Logout') }}
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </div>
                    </li>
                    @endguest
                    --}}

                    @if(auth()->guard('web')->guest() && auth()->guard('sstudent')->guest())
                        <li class="nav-item l_area me-2">
                            <a class="nav-link user-login" href="{{ route('login') }}">{{ __('Login') }}</a>
                        </li>
                    @else
                        <li class="nav-item dropdown avtar">
                            <a id="navbarDropdown" class="nav-link dropdown-toggle" href="{{ route('filldart.dashboard') }}" role="button"  data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            @if(auth()->guard('web')->check() && Auth::user()->profile_picture)
                                <img src="{{ asset('assets/uploads/profilePictures/users/' .Auth::user()->profile_picture) }}" class="d-inline-block align-top" height="32" width="32" alt="avtar" style="border-radius: 50%;">
                            @elseif(auth()->guard('sstudent')->check() && Auth::guard('sstudent')->user()->profile_picture)
                                <img src="{{ asset('assets/uploads/profilePictures/student/' .Auth::guard('sstudent')->user()->profile_picture) }}" class="d-inline-block align-top" height="32" width="32" alt="avtar" style="border-radius: 50%;">
                            @else
                                <img src="{{ asset('assets/imgs/icard/boy.png') }}" class="d-inline-block align-top" height="32" alt="avtar">
                            @endif  
                                <span class="d-md-block d-none">
                                    @if(auth()->guard('web')->check())                                        
                                        {{ Auth::user()->name }}
                                    @elseif(auth()->guard('sstudent')->check())
                                        {{ Auth::guard('sstudent')->user()->student_name }}
                                    @endif
                                </span>
                            </a>
                            <div class="dropdown-menu user-menu mt-2" aria-labelledby="navbarDropdown">
                                @if(auth()->guard('web')->check())
                                    @if(Auth::user()->role_id == '4')
                                        <a class="dropdown-item" href="{{ route('update.profile')}}"> {{ __('School Profile') }} </a>
                                        @if(Auth::user()->role_id == '4' && Auth::user()->id == '974')
                                            <a class="dropdown-item" href="{{ route('password.change')}}"> {{ __('Change Password') }} </a>
                                        @endif
                                    @else
                                    <a class="dropdown-item" href="{{ url('editprofile') }}">
                                        {{ __('Edit Profile') }}
                                    </a>
                                    <a class="dropdown-item switch-school" href="#"> {{ __('Switch School') }}</a>
                                    @endif
                                @elseif(auth()->guard('sstudent')->check())
                                    <a class="dropdown-item" href="{{ route('student.profile')}}">
                                        {{ __('Edit Profile') }}
                                    </a>
                                @endif
                                <a class="dropdown-item last_child" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    {{ __('Logout') }}
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

    </div>
</nav>


<!-- Header -->

<!-- Header end -->
<!-- Content section -->
@yield('content')
<!-- Content section end-->
<!-- Footer -->

@include('layouts.icsce-master-footer')
<script>
    $(document).on('click', '.switch-school', function(e) {
        e.preventDefault();

        $.ajax({
            url: "{{ route('clear.selected.school') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                if (response.success) {
                    window.location.replace("{{ route('filldart.dashboard') }}");
                }

            },
            error: function(xhr) {
                alert('Unable to switch school. Please try again.');
            }
        });
    });
</script>
</body>

</html>