@extends('layouts.filldart-app')
@section('title', 'Goforfit | ' . $title)
@section('content')

<style type="text/css">
    .session_term .dropdown, .dropup {
        position: relative;
        height: 33px;
        padding: 6px;
    }
</style>

<div class="container all-chaptr-cards mt-5">
   <div class="row mb-5">
      <div class="col-12 d-flex">   
         <div class="heading-rw mt-0 mt-md-1 mb-0 p-0">
               @if(auth()->guard('sstudent')->check())
               <a href="{{route('student.dashboard')}}" class="back-button">
               <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16"> <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                  </svg></span> 
               </a>
               @else
               <a href="{{route('filldart.dashboard')}}" class="back-button">
               <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16"> <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                  </svg></span> 
               </a>
               @endif
         
               <h1 class="ml-md-4 px-4 mb-0">{{$title}}</h1>
         </div>  
         <div class="col">
            <div class="session_term d-flex flex-row-reverse">
               <select class="dropdown" name="session_term" id="session_term">
                  @php
                     $maxId = $SessionAndTerm->max('id');
                  @endphp

                  @foreach($SessionAndTerm as $data)
                     <option 
                        class="dropdown-item" 
                        value="{{ $data->id }}" 
                        {{ $data->id == $maxId ? 'selected' : '' }}>
                        {{ $data->academic_year }} | {{ $data->term_name }}
                     </option>
                  @endforeach
               </select>
            </div>
         </div>    
      </div>      
   </div>

   <div class="row" id="skill_report1">
      <div class="col-12">
         <div class="container-fluid1">
            <div class="row">
               <div class="col-12">
                  <div class=" student-info">
                     <div class="student-info" id="personal_info"> 
                        <div class="row">
                           <div class="col-12 col-md-4 col-lg " style="text-align: left;">
                              <span class="lb" >Name:</span><span>{{ $reportDetail['studentProfile']['name'] }}</span>
                           </div>
                           <div class="col-6 col-md-4 col-lg">
                              <span class="lb">Class:</span><span>{{ $reportDetail['studentProfile']['class']  }} - {{$reportDetail['studentProfile']['section'] ?? '' }}</span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">Roll No:</span><span>{{ $reportDetail['studentProfile']['rollno'] }}</span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">DOB:</span><span>{{ $reportDetail['studentProfile']['dob'] }}</span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">Gender:</span><span>{{ $reportDetail['studentProfile']['gender'] }}</span>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
            <div class="row mt-4">
               <div class="col-12 student-report" id="student_report_card">
                  @include('parent.partials.report_card_details', ['reportDetail' => $reportDetail, 'levels' => $levels])
               </div>
            </div>
         </div>
      </div>
   </div>
</div>



<script>
   $('#session_term').on('change', function () {
        let sessionTermId = $(this).val();

        if (sessionTermId) {
            $.ajax({
                url: "{{ route('skill.report') }}",
                type: 'GET',
                data: { session_term_id: sessionTermId },
                beforeSend: function() {
                    $('#student_report_card').html('<div class="text-center">Loading...</div>');
                },
                success: function (response) {
                  $('#student_report_card').html(response.html);

                  var html = `
                     <div class="row">
                        <div class="col-12 col-md-4 col-lg " style="text-align: left;">
                            <span class="lb">Name:</span>${response.personalinfo.student_name}<span></span>
                        </div>
                        <div class="col-6 col-md-4 col-lg">
                            <span class="lb">Class:</span>${response.personalinfo.className}<span></span>
                        </div>
                       <div class="col-6 col-md-4 col-lg">
                            <span class="lb">Roll No:</span>${response.personalinfo.rollno}<span></span>
                        </div>
                        <div class="col-6 col-md-4 col-lg">
                            <span class="lb">DOB:</span>${response.personalinfo.dob}<span></span>
                        </div>
                        <div class="col-6 col-md-4 col-lg">
                            <span class="lb">Gender:</span>${response.personalinfo.gender}<span></span>
                        </div>
                    </div>`;
                  $('#personal_info').empty().html(html)

                },
                error: function () {
                    $('#student_report_card').html('<div class="text-danger">Something went wrong.</div>');
                }
            });
        }
    });
</script>
@endsection


