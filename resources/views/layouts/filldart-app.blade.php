<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="twitter:card" value="summary">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="msapplication-TileImage" content="{{ asset('favicon.ico')}}" />
    <title>@yield('title')</title>
    <link rel="icon" href="{{ asset('favicon.ico')}}" sizes="32x32" />
    <link rel="apple-touch-icon-precomposed" href="{{ asset('favicon.ico')}}" />
    <link rel="stylesheet" href="{{ asset('resources/css/bootstrap.min.css') }}">

    <link rel="stylesheet" href="{{ asset('resources/css/dashboard.min.css') }}" media="screen">
    <link href="{{ asset('resources/css/style.css') }}" rel="stylesheet" media="all">
    <link rel="stylesheet" href="{{ asset('resources/css/custom-style.css') }}">
    <link href="{{ asset('resources/css/responsive.css') }}" rel="stylesheet" media="screen">

    <link href="{{ asset('resources/css/print.css') }}" rel="stylesheet" media="print">
    
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.4/summernote.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    
    <script src="{{ asset('resources/js/jquery.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.4/summernote.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.8/js/select2.min.js" defer></script>

    <script src="{{ asset('resources/js/bootstrap.bundle.min.js') }}"></script>
    <!-- DataTable CSS -->
    <script src="{{ asset('assets/DataTables/datatables.js') }}"></script>
    <script src="{{ asset('assets/DataTables/datatables.min.js') }}"></script>
    <!-- DataTables Buttons JS -->    
    <script src="https://cdn.datatables.net/select/2.0.3/js/dataTables.select.js"></script>
    <script src="https://cdn.datatables.net/select/2.0.3/js/select.bootstrap4.js"></script>
    <script src="https://cdn.datatables.net/datetime/1.5.3/js/dataTables.dateTime.min.js"></script>
    <script src="https://cdn.datatables.net/colreorder/2.0.3/js/dataTables.colReorder.js"></script>
    <script src="https://cdn.datatables.net/colreorder/2.0.3/js/colReorder.bootstrap4.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.1.0/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.1.0/js/buttons.bootstrap4.js"></script>
    <!-- JSZip for Excel export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <!-- PDFMake for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <!-- Buttons HTML5 for export -->
    <script src="https://cdn.datatables.net/buttons/3.1.0/js/buttons.html5.min.js"></script>
    <!-- Buttons print for print button -->
    <script src="https://cdn.datatables.net/buttons/3.1.0/js/buttons.print.min.js"></script>
    <!-- sweet alert  -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        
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
        .notifications-center {
            position: relative;
            display: flex;
            align-items: center;
        }
        .notifications-button {
            position: relative;
            width: 42px;
            height: 42px;
            border: none;
            background: #fff;
            color: #434386;
        }
        .notifications-count {
            position: absolute;
            top: 2px;
            right: 1px;
            display: flex;
            min-width: 18px;
            height: 18px;
            align-items: center;
            justify-content: center;
            padding: 0 2px;
            border: 1px solid #fff;
            border-radius: 999px;
            background: #ff8000;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
        }
        .notifications-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: -230px;
            z-index: 1100;
            width: min(340px, calc(100vw - 32px));
            max-height: 360px;
            overflow-y: auto;
            padding: 8px;
            border: 1px solid #e3e5ee;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
        }
        .notification-item {
            position: relative;
            cursor: pointer;
            display: block;
            width: 100%;
            padding: 10px;
            border: 0;
            border-radius: 7px;
            background: #f3f4fb;
            color: #25283a;
            text-align: left;
        }
        .notification-item + .notification-item {
            margin-top: 6px;
        }
        .notification-item:hover{
            background: #ff8000;
            color:  #f3f4fb;
        }

        .notification-item:hover::after {
            content: "Mark as read";
            position: absolute;
            right: 10px;
            top: -20px;
            background: #333;
            color: #fff;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 999;
        }

        .notification-flash {
            width: 250px;
            position: fixed;
            top: 50px;
            right: 5px;
            z-index: 1300;
            max-width: min(420px, calc(100vw - 36px));
            box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
        }


    </style>

    <script>
        function disableSelect(event) {
            event.preventDefault();
        }

        function startDrag(event) {
            window.addEventListener('mouseup', onDragEnd);
            window.addEventListener('selectstart', disableSelect);
            // ... my other code
        }

        function onDragEnd() {
            window.removeEventListener('mouseup', onDragEnd);
            window.removeEventListener('selectstart', disableSelect);
            // ... my other code
        }

        window.addEventListener('selectstart', function(e) {
            e.preventDefault();
        });
    </script>

    @stack('style-css')

    <link rel="stylesheet" href="{{ asset('assets/css/take-test-root.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/take-test-style.css') }}">

</head>


<body oncopy="return false" oncut="return false" class="{{ last(request()->segments()) }}  common-inner-cls" >

    <nav class="navbar navbar-light top_nav_bar px-0 cwsn">
        <div class="container d-flex justify-content-between w-100">
            <div class="ms-5 ml-sm-0">
            <!-- Left Logo -->
            @php  
                $SchoolDetails = \App\Helpers\Helper::GetSchoolDetails();
                $currentUser = auth()->guard('web')->user();
                $notificationRecipient = $currentUser ?? auth()->guard('sstudent')->user();
            @endphp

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
            @elseif($currentUser && $currentUser->role_id === 10)
                <a class="navbar-brand logo d-md-block d-none" href="{{ route('guest.home') }}">
                    <img src="{{ asset('resources/images/gofor-fit-logo.png') }}" class="d-inline-block align-top" alt="guest">
                </a>
            @else
                <a class="navbar-brand logo d-md-block d-none" href="{{ route('filldart.dashboard') }}">
                    <img src="{{ asset('resources/images/gofor-fit-logo.png') }}" class="d-inline-block align-top" alt="others">
                </a>
            @endif

            <!-- Right Side DropDown -->
            <div class="btn-group align-items-center">
                @if($notificationRecipient)
                <div class="notifications-center me-3">
                    <button type="button" class="notifications-button" id="notificationsButton" aria-label="Notifications" aria-expanded="false" aria-controls="notificationsPanel">
                        <i class="fa-solid fa-bell" style ="font-size:22px;" aria-hidden="true"></i>
                        <span class="notifications-count d-none" id="notificationsCount" aria-label="Unread notifications"></span>
                    </button>
                    <div class="notifications-panel d-none" id="notificationsPanel" aria-live="polite">
                        <p class="small text-muted mb-0" id="notificationsEmpty">No unread notifications.</p>
                        <div id="notificationItems"></div>
                    </div>
                </div>
                @endif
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
                                        @elseif(Auth::user()->role_id == '3')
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
        @if($notificationRecipient)
        <div class="alert alert-info notification-flash d-none" id="notificationFlash" role="alert"></div>
        @endif
        <noscript>
            <div style="background-color: #ffcc00; color: #000; padding: 20px; text-align: center;">
                ⚠️ JavaScript is disabled in your browser. Please <a href="https://www.google.com/httpservice/retry/enablejs" target="_blank" style="text-decoration:none;">Enable JavaScript</a> to continue using this site.
                
            </div>
        </noscript>
         @if (session('Auth_id'))
             <style>
                .btn-outline-custom {
                    color: #ff8000 !important;
                    /* border-color: #1900ff !important; */
                }

                .btn-outline-custom:hover {
                    color: #ff8000 !important;
                    font-weight: bold;
                    border-color: #ff8000 !important;
                }
            </style>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const navEntries = performance.getEntriesByType("navigation");
                    if (navEntries.length > 0 && navEntries[0].type === "reload") {
                        window.location.replace("/student");
                        return;
                    }
                    
                    history.pushState({ page: 1 }, "", "");
                    window.addEventListener("popstate", function (event) {
                        window.location.replace("/student");
                    });
                });
            </script>
            <div style="background-color: #292775; color: #fff; padding: 5px; text-align: center;">
                You are logged in as 
                <strong>{{ session('student_name') }}</strong> 
                ({{ session('clsss') }}-{{ session('section') }} | RollNo: {{session('rollno')}})&nbsp;                
                <button id="leaveImpersonation" class="btn btn-sm btn-outline-custom" style="border: 1px solid #ff7800;">Return to {{ session('Role_id') }}</button>
            </div>
        @endif

    @yield('content')

    @stack('page-script')
    @include('layouts.footer')   

    <script>            
        $('#leaveImpersonation').on('click', function() {
            $.ajax({
                url: "{{route('school.leaveStudent')}}",
                method: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.redirect_url;
                    } else {
                        alert(response.message || 'Failed to leave impersonation');
                    }
                }
            });
        });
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

     @if($notificationRecipient)
    <script>
        $(function () {
            const notificationsUrl = @json(route('notifications.unread'));
            const readUrlTemplate = @json(route('notifications.read', ['notificationId' => '__notification__']));
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            const seenNotificationIds = new Set();
            let initialNotificationLoad = true;
            let flashTimer;

            function showNotification(message) {
                const flash = $('#notificationFlash').text(message).removeClass('d-none');
                clearTimeout(flashTimer);
                flashTimer = setTimeout(function () {
                    flash.addClass('d-none');
                }, 3000);
            }

            function renderNotifications(response) {
                const items = $('#notificationItems').empty();
                const notifications = response.notifications || [];
                const newNotifications = [];

                const unreadCount = Number(response.unread_count) || 0;
                $('#notificationsCount')
                    .text(unreadCount)
                    .toggleClass('d-none', unreadCount === 0)
                    .attr('aria-label', unreadCount + ' unread notifications');
                $('#notificationsButton').attr(
                    'aria-label',
                    unreadCount > 0 ? 'Notifications, ' + unreadCount + ' unread' : 'Notifications'
                );
                $('#notificationsEmpty').toggleClass('d-none', notifications.length > 0);

                notifications.forEach(function (notification) {
                    const item = $('<button>', {
                        type: 'button',
                        class: 'notification-item'
                    })
                        .attr('aria-label', notification.message + '. Mark as read')
                        .text(notification.message);

                    item.on('click', function () {
                        $.ajax({
                            url: readUrlTemplate.replace('__notification__', encodeURIComponent(notification.id)),
                            type: 'PATCH',
                            data: { _token: csrfToken },
                            dataType: 'json'
                        })
                            .done(function () {
                                refreshNotifications(false);
                            })
                            .fail(function () {
                                showNotification('Unable to mark this notification as read. Please try again.');
                            });
                    });

                    items.append(item);

                    if (!seenNotificationIds.has(notification.id)) {
                        seenNotificationIds.add(notification.id);
                        newNotifications.push(notification);
                    }
                });

                if (initialNotificationLoad && notifications.length > 0) {
                    showNotification(notifications[0].message);
                } else if (newNotifications.length > 0) {
                    showNotification(newNotifications[0].message);
                }
                initialNotificationLoad = false;
            }

            function refreshNotifications(showErrors) {
                $.getJSON(notificationsUrl)
                    .done(renderNotifications)
                    .fail(function () {
                        if (showErrors) {
                            showNotification('Unable to load notifications.');
                        }
                    });
            }

            $('#notificationsButton').on('click', function () {
                const list = $('#notificationsPanel');
                const isExpanded = $(this).attr('aria-expanded') === 'true';
                $(this).attr('aria-expanded', String(!isExpanded));
                list.toggleClass('d-none', isExpanded);
                if (!isExpanded) {
                    refreshNotifications(true);
                }
            });

            refreshNotifications(true);
            setInterval(function () {
                refreshNotifications(false);
            }, 5000);
        });
    </script>
    @endif
</body>

</html>