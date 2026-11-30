
@extends('layouts.icsce-master-app')
@section('title', 'Goforfit | ' . $title)
@section('content')

<style>
    .select-terms{
        height: 35px;
        margin-left: 10px;
    }
    .term-select{
        border-color: var(--org-color);
        height: 100%;
        padding: 2px;
        border-radius:5px;
        color: var(--org-color);
    }

    .list-group {
      border-radius: 0px !important;
    
    }

    .test-cat .arrow-i i {
        transition: all 0.2s ease-in-out;
        display: inline-block;
    }

    .test-cat[aria-expanded="true"] .arrow-i i {
        transform: rotate(45deg);
    }

    .test-cat .arrow-i i {
        transition: transform 0.25s ease;
        display: inline-block;
    }

</style>
@if (session('warning') || isset($warning))
    <script>
        Swal.fire({
            icon: 'warning',
            title: 'Browser Recommendation',
            width: '600px',
            html: `
            <div style="background-color:#f8f9fa; border:1px solid #ddd; border-radius:8px; padding:16px; max-width:470px; margin:auto; font-family:Arial, sans-serif; color:#333;">
                    <strong>{{ $warning ?? session('warning') }}</strong>
                    <ul style="margin:0 0 10px 0; text-align:left; padding:5px;">
                        <li class="pb-2">For the best experience, please use <strong>Google Chrome</strong> as your browser.</li>
                        <li class="pb-2">Make sure that <strong>JavaScript</strong> and <strong>cookies</strong> are enabled.</li>
                    </ul>

                    <div style="margin-top:15px; align-item:center;">
                        <p style="margin:0 0 8px 0; font-weight:500;">Download Google Chrome</p>

                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap;">

                            <!-- Play Store -->
                            <a href="https://play.google.com/store/apps/details?id=com.android.chrome" target="_blank"
                            style="display:inline-flex; align-items:center; text-decoration:none;">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg"
                                    alt="Download on Google Play" style="height:35px;">
                            </a>

                            <!-- App Store -->
                            <a href="https://apps.apple.com/app/google-chrome/id535886823" target="_blank"
                            style="display:inline-flex; align-items:center; text-decoration:none;">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/91/Download_on_the_App_Store_RGB_blk.svg/2560px-Download_on_the_App_Store_RGB_blk.svg.png"
                                    alt="Download on App Store" style="height:35px;">
                            </a>

                            <!-- Desktop Chrome -->
                            <a href="https://www.google.com/chrome/" target="_blank"
                            style="display:inline-flex; align-items:center; text-decoration:none;">
                                <img src="https://www.google.com/chrome/static/images/fallback/chrome-logo-2023.png"
                                    alt="Get Chrome for Desktop" style="height:35px; border-radius:6px;">
                            </a>

                        </div>
                    </div>
                </div>

            `,
            confirmButtonText: 'OK',

            confirmButtonColor: '#3085d6',
            allowOutsideClick: false,
        });
    </script>
@endif

<div class="container">
    <div class="t-mrg2 mb-5 pb-5">
        <div class=" all-chaptr-cards" style="margin: 0;">
            <div class="row">
                    <div class="col">
                        <div class="heading-rw mt-0 mt-md-1 mb-0 p-0">
                            @if(auth()->guard('web')->check())

                            <a href="{{ route('filldart.dashboard') }}" class="back-button">
                                <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                                    </svg>
                                </span>
                            </a>

                            @elseif(auth()->guard('sstudent')->check())

                                <a href="{{ route('student.dashboard') }}" class="back-button">
                                    <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                                            </svg>
                                    </span>
                                </a>
                            @endif
                            
                            <h1 class="mt-2 mt-md-0 ml-md-4 mb-0">{{$title}}</h1>
                           
                        </div>
                    </div>
                    {{--
                    <div class="col-auto">
                        <div class="select-terms">
                            <select name="term" id="term" class="term-select">
                                @foreach($terms as $term)
                                    <option value="{{ $term->id }}"
                                        {{ $selectedTerm == $term->id ? 'selected' : '' }}>
                                        {{ $term->academic_year }} | {{ $term->term_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    --}}
                    <!-- assessments for fitness camp -->
                    <div class="col-auto">
                        <div class="select-camp">
                            <select name="camp" id="camp" class="form-control camp-select">
                                <option value="0" selected>School Test</option>
                                @foreach($camps as $camp)
                                    <option value="{{ $camp->id }}">
                                        {{ $camp->camp_name }} | {{ $camp->venue }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-auto">
                        <div class="btn-group toggle-btns" role="group" aria-label="Test Status Toggle">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btn-all" data-value="all">All</button>
                            <button type="button" class="btn btn-outline-primary btn-sm active" id="btn-remaining" data-value="remaining">Incomplete</button>
                        </div>
                    </div>
                </div>
<div class="row text-center justify-content-md-center mt-5 mt-lg-4">
    <div class="col-12 col-md-12 col-lg-12">
        <div class="all-tests mb-5" id="accordionContainer">                          
            
            <!-- Item 1 (Expanded by default) -->
            <h4 class="test-cat d-flex justify-content-between" 
                data-toggle="collapse" 
                data-target="#juniorDataList" 
                role="button" 
                aria-expanded="true" 
                aria-controls="juniorDataList" 
                style="cursor: pointer;">
                <div>Development Skills for Age 5-8 (Class 1-3)</div>          
                <div>
                    <!-- Plus icon (transforms into dash/minus via CSS when expanded) -->
                    <span class="arrow-i"><i class="bi bi-plus-lg"></i></span>
                </div>
            </h4>

            <div class="collapse show" id="juniorDataList" data-parent="#accordionContainer">
                <ul class="list-group mt-0">
                    @foreach($juniorData as $key => $val)
                        <li>
                            <a href="{{ route('assessor-app-test', ['TestcategoryId' => $val->TestCategoryID]) }}">
                                <span>{{ $val->TestCategoryName }}</span>
                                <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <br>

            <!-- Item 2 -->
            <h4 class="test-cat d-flex justify-content-between" 
                data-toggle="collapse" 
                data-target="#juniorDataList1" 
                role="button" 
                aria-expanded="false" 
                aria-controls="juniorDataList1" 
                style="cursor: pointer;">
                <div>Physical Fitness Assessment for Age 5-8 (Class 1-3)</div>
                <div>
                    <span class="arrow-i"><i class="bi bi-plus-lg"></i></span>
                </div>
            </h4>

            <div class="collapse" id="juniorDataList1" data-parent="#accordionContainer">
                <ul class="list-group mt-0">
                    @foreach($juniorData1 as $key1 => $val1)
                        <li>
                            <a href="{{ route('assessor.app.physical.test', ['TestcategoryId' => $val1->TestCategoryID]) }}">
                                <span>{{ $val1->TestCategoryName }}</span>
                                <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                            </a>
                        </li>
                    @endforeach    
                </ul>
            </div>

            <br>

            <!-- Item 3 -->
            <h4 class="test-cat d-flex justify-content-between" 
                data-toggle="collapse" 
                data-target="#seniorDataList" 
                role="button" 
                aria-expanded="false" 
                aria-controls="seniorDataList" 
                style="cursor: pointer;">
                <div>Physical Fitness Assessment for Age 9-18 (Class 4-12)</div>
                <div>
                    <span class="arrow-i"><i class="bi bi-plus-lg"></i></span>
                </div>
            </h4>

            <div class="collapse" id="seniorDataList" data-parent="#accordionContainer">
                <ul class="list-group mt-0">
                    @foreach($seniorData as $keys => $vals)
                        <li>
                            @if($vals->TestCategoryID == 3)
                                <a href="{{ route('assessor.app.physical.senior.test', ['TestcategoryId' => $vals->TestCategoryID, 'SeniorBMI'=>True]) }}">
                                    <span>{{ $vals->TestCategoryName }} </span>
                                    <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                                </a>
                            @else
                                <a href="{{ route('assessor.app.physical.test', ['TestcategoryId' => $vals->TestCategoryID]) }}">
                                    <span>{{ $vals->TestCategoryName }} </span>
                                    <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                                </a>  
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <br>

            <!-- Item 4 -->
            <h4 class="test-cat d-flex justify-content-between" 
                data-toggle="collapse" 
                data-target="#cwsnDataList" 
                role="button" 
                aria-expanded="false" 
                aria-controls="cwsnDataList" 
                style="cursor: pointer;">
                <div>Physical Fitness Assessment for CWSN</div>
                <div>
                    <span class="arrow-i"><i class="bi bi-plus-lg"></i></span>
                </div>
            </h4>

            <div class="collapse" id="cwsnDataList" data-parent="#accordionContainer">
                <ul class="list-group mt-0">                        
                    @foreach($cwsnCategory as $category)
                        @php $encrypted = encrypt($category->TestCategoryID); @endphp
                        <li>
                            <a href="{{ route('assessor.cwsn.category', ['TestcategoryId' => $encrypted]) }}">
                                <span>{{ $category->TestCategoryName }}</span>
                                <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                            </a>
                        </li>
                    @endforeach                    
                </ul>
            </div>

        </div>
    </div>
</div>


                {{--
                <div class="row text-center justify-content-md-center mt-3 mt-lg-4">
                    <div class="col-12 col-md-12 col-lg-12">
                        <div class="all-tests mb-5">
                            <h4 class="test-cat d-flex justify-content-between">
                                <div>Development Skills for Age 5-8 (Class 1-3)</div>
                            </h4>
                            
                            <ul class="list-group mt-0">
                            @foreach($juniorData as $key => $val)
                                <li>
                                    <a href="{{ route('assessor-app-test', ['TestcategoryId' => $val->TestCategoryID]) }}"><span>{{ $val->TestCategoryName }}</span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>
                                </li>
                            @endforeach  
                            </ul>

                            <br>
                            <h4 class="test-cat">Physical Fitness Assessment for Age 5-8 (Class 1-3)</h4>
                            <ul class="list-group mt-0">
                            
                            @foreach($juniorData1 as $key1 => $val1)
                                <li>
                                    <a href="{{ route('assessor.app.physical.test', ['TestcategoryId' => $val1->TestCategoryID]) }}"><span>{{ $val1->TestCategoryName }}</span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>
                                </li>
                            @endforeach 
                        
                            </ul>
                             <br>
                             <h4 class="test-cat">Physical Fitness Assessment for Age 9-18 (Class 4-12)</h4>
                            <ul class="list-group mt-0">
                            
                            @foreach($seniorData as $keys => $vals)
                                <li>
                                    @if($vals->TestCategoryID == 3) 
                                     <a href="{{ route('assessor.app.physical.senior.test', ['TestcategoryId' => $vals->TestCategoryID, 'SeniorBMI'=>True]) }}"><span>{{ $vals->TestCategoryName }} </span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>
                                    @else
                                    <a href="{{ route('assessor.app.physical.test', ['TestcategoryId' => $vals->TestCategoryID]) }}"><span>{{ $vals->TestCategoryName }} </span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>  
                                    @endif                                   

                                </li>
                            @endforeach 
                        
                            </ul>
                            @if(Auth::user()->id == 995)
                            <br>
                             <h4 class="test-cat">Adittional Fitness Assessment for Age 13-18 (Class 9-12)</h4>
                            <ul class="list-group mt-0">
                            
                            @foreach($cbseData as $keys => $vals)
                                <li>
                                    @if(in_array($vals->TestCategoryID, [2,6])) 
                                     <a href="{{ route('assessor.app.physical.senior.test', ['TestcategoryId' => $vals->TestCategoryID, 'SeniorBMI'=>True]) }}"><span>{{ $vals->TestCategoryName }} </span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>
                                    @else
                                    <a href="{{ route('assessor.app.physical.test', ['TestcategoryId' => $vals->TestCategoryID]) }}"><span>{{ $vals->TestCategoryName }} </span><span class="arrow-i"><i class="bi bi-arrow-right"></i></span></a>  
                                    @endif                                   

                                </li>
                            @endforeach 
                        
                            </ul>
                            @endif



                            <br>
                            <h4 class="test-cat">Physical Fitness Assessment for CWSN</h4>
                            <ul class="list-group mt-0">                        
                                @foreach($cwsnCategory as $category)
                                    @php $encrypted = encrypt($category->TestCategoryID); @endphp

                                    <li>
                                        <a 
                                        href="{{ route('assessor.cwsn.category', ['TestcategoryId' => $encrypted]) }}">
                                            <span>{{ $category->TestCategoryName }}</span>
                                            <span class="arrow-i"><i class="bi bi-arrow-right"></i></span>
                                        </a>
                                    </li>
                                @endforeach                    
                            </ul>


                        </div>
                    </div>
                </div>
                --}}
           
        </div>
    </div>

</div>
<!-- <script>
    window.addEventListener('pageshow', function (event) {
        localStorage.removeItem('selected_class');
    });
    document.addEventListener('DOMContentLoaded', function () {
        localStorage.removeItem('selected_class');
        const termSelect = document.getElementById('term');
        let previousValue = termSelect.value;

        termSelect.addEventListener('change', function () {
            const selectedValue = this.value;
            const termText = termSelect.options[termSelect.selectedIndex].text;
            Swal.fire({
                icon: 'warning',
                title: 'Confirmation!',
                html: `Would you like to proceed with the test for <strong>${termText}</strog>?`,
                showCancelButton: true,
                allowOutsideClick: false,
                confirmButtonText: 'Yes, proceed.',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    saveTerm(selectedValue);
                    previousValue = selectedValue;

                    Swal.fire({
                        icon: 'success',
                        html: `You are going to take test for <strong>${termText}</strong>.`,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                    });
                } else {
                    termSelect.value = previousValue;
                }
            });
        });

        function saveTerm(termId) {
            fetch("{{ route('save.term.session') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ term_id: termId })
            });
        }
    });


    document.addEventListener('DOMContentLoaded', function () {
        const buttons = document.querySelectorAll('[data-value]');
        const testStatusKey = "testStatus";

        // If no value is saved yet, default to "remaining" and store it
        let savedStatus = localStorage.getItem(testStatusKey);
        if (!savedStatus) {
            savedStatus = "remaining";
            localStorage.setItem(testStatusKey, savedStatus);
        }

        buttons.forEach(btn => {
            if (btn.dataset.value === savedStatus) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
        buttons.forEach(button => {
            button.addEventListener('click', function () {
                const selectedValue = this.dataset.value;
                localStorage.setItem(testStatusKey, selectedValue);

                buttons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
            });
        });
    });
</script> -->

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const campSelect = document.getElementById('camp');
        const termSelect = document.getElementById('term');

        const statusButtons = document.querySelectorAll('.toggle-btns button[data-value]');
        const campStorageKey = 'selected_camp';
        const statusStorageKey = 'testStatus';
        localStorage.removeItem('selected_class');

        function saveTerm(termId = null, campId = null) {

            fetch("{{ route('save.term.session') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    term_id: termId,
                    camp_id: campId
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Unable to save selection.');
                }
                return response.json();
            })
            .then(data => {
                console.log('Selection saved:', data);
            })
            .catch(error => {
                console.error('Save error:', error);
            });
        }
        if (termSelect) {
            let previousValue = termSelect.value;
            termSelect.addEventListener('change', function () {
                const selectedValue = this.value;
                const termText = this.options[
                    this.selectedIndex
                ].text;
                Swal.fire({
                    icon: 'warning',
                    title: 'Confirmation!',
                    html: `Would you like to proceed with the test for
                        <strong>${termText}</strong>?`,
                    showCancelButton: true,
                    allowOutsideClick: false,
                    confirmButtonText: 'Yes, proceed.',
                    cancelButtonText: 'Cancel'
                }).then(result => {
                    if (result.isConfirmed) {
                        saveTerm(selectedValue, null);
                        previousValue = selectedValue;
                        Swal.fire({
                            icon: 'success',
                            html: `You are going to take test for
                                <strong>${termText}</strong>.`,
                            showConfirmButton: true,
                            allowOutsideClick: false
                        });
                    } else {
                        termSelect.value = previousValue;
                    }
                });
            });
        }
        if (campSelect) {
            const savedCamp = localStorage.getItem(campStorageKey);
            // Restore previously selected camp
            if (
                savedCamp !== null &&
                Array.from(campSelect.options).some(
                    option => option.value === savedCamp
                )
            ) {
                campSelect.value = savedCamp;
            }
            // Save selected camp
            campSelect.addEventListener('change', function () {
                const selectedCamp = this.value;
                localStorage.setItem(
                    campStorageKey,
                    selectedCamp
                );
                saveTerm(null, selectedCamp);
            });
        }

        let savedStatus = localStorage.getItem(statusStorageKey);
        if (!['all', 'remaining'].includes(savedStatus)) {
            savedStatus = 'remaining';
            localStorage.setItem(
                statusStorageKey,
                savedStatus
            );

        }
        // Set active button
        function updateStatus(selectedValue) {
            statusButtons.forEach(button => {
                button.classList.toggle(
                    'active',
                    button.dataset.value === selectedValue
                );
            });
        }

        updateStatus(savedStatus);
        // Button click events
        statusButtons.forEach(button => {
            button.addEventListener('click', function () {
                const selectedValue = this.dataset.value;
                localStorage.setItem(
                    statusStorageKey,
                    selectedValue
                );
                updateStatus(selectedValue);
                console.log('Selected status:', selectedValue);

            });
        });
    });

    window.addEventListener('pageshow', function () {

        localStorage.removeItem('selected_class');

    });
</script>


@endsection