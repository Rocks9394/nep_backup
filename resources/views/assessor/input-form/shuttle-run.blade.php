@extends('layouts.icsce-master-app')
@section('title', 'Goforfit | ' . $title)
@section('content')
<style>
    .hide{
        pointer-events: none;   
        opacity: 0.6;    
        cursor: not-allowed;
    }
</style>
<div class="container">
	<div class="t-mrg2 mb-5 pb-5">
		<div class="all-chaptr-cards mb-4" style="margin: 0;">
			<div class="row">
				<x:back-button title="{{$title}}" >
					<x-slot name="actionsOutside">	
				    </x-slot>
				</x:back-button>
			</div>
		</div>

        {{-- get student list componet --}}

        @php
        $type = "fitnessTest";
        @endphp

        <x-get-student-list :classes="$classes" :type="$type" :title="$title"  />
        
        
        <form class="row" method="POST" name="saveshuttelRunRecord" id="save_shuttle_run" action="">
            {{method_field('post')}}
            @csrf
                
            <input type="hidden" name="skillReportId" value="{{ $skillReportId }}">
            <input type="hidden" name="TestTypeMasterID" value="{{ $TestTypeMasterID }}">
            <input type="hidden" id="SchoolId" name="SchoolId" value="{{ $SchoolId }}">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
            
            <h2 class="mb-3 text-center">{{$title}} Score</h2>
            <div class="card border-0 bg-light col-12 p-2 d-flex flex-column align-items-center justify-content-center text-center">       
        
                <!-- Timer Display (mm:ss:SS) -->
                <div id="timer_display" class="mb-3 fw-bold text-dark" style="font-family: monospace; font-size: 1.5rem;">00:00:00</div>

                <div class="counter-container d-flex justify-content-center align-items-center w-100 mb-3">
                    <div class="d-flex align-items-center justify-content-center" style="max-width: 280px; width: 100%;">
                        <button type="button" id="minus_btn" onclick="changeLap(-1)" class="btn btn-secondary d-flex align-items-center justify-content-center fw-bold fs-3 user-select-none" style="width: 55px; height: 45px; font-size: 20px;">-</button>

                        <input type="number" id="laps_completed" name="laps_completed" value="0" min="0" class="form-control text-center mx-3 fw-bolder fs-3 bg-light" readonly>

                        <button type="button" id="plus_btn" onclick="changeLap(1)" class="btn btn-primary d-flex align-items-center justify-content-center fw-bold fs-3 user-select-none" style="width: 55px; height: 45px; font-size: 20px;">+</button>
                    </div>
                </div>
                
                <div class="badge bg-light text-dark p-2 border mb-4" style="font-size: 14px;">
                    Current State: <span class="fw-bold text-indigo" id="live_status_badge">Ready to Start</span>
                </div>

                <!-- Timer Action Controller -->
                <div class="w-100 d-flex justify-content-center">
                    <a href="javascript:void(0)" id="startBtn" class="btn btn-success text-light py-2 w-100 d-flex justify-content-center align-items-center" style="gap: 10px;">
                        <i class="bi bi-stopwatch fs-4"></i><span style="color: #fff;">Start Test</span>
                    </a>
                </div>
            </div>
        
            {{-- footer for submit and reset button --}}
            @php
                $id = "shuttelRun";
            @endphp
            <x-reset-submit-btn :id="$id"/>
            {{-- footer close --}}	
        </form>
    </div>
</div>

@endsection