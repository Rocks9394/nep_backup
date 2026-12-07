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
        
        
        <form class="row" method="POST" name="savePlateTappingRecord" id="save_hand-toss" action="">
            {{method_field('post')}}
            @csrf
                
            <input type="hidden" name="skillReportId" value="{{ $skillReportId }}">
            <input type="hidden" name="TestTypeMasterID" value="{{ $TestTypeMasterID }}">
            <input type="hidden" id="SchoolId" name="SchoolId" value="{{ $SchoolId }}">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
        
            <h2 class="mb-3 mt-4 text-center">{{$title}} Score</h2>
        
            {{-- footer for submit and reset button --}}
            @php
                $id = "plateTapping";
            @endphp
            <x-reset-submit-btn :id="$id"/>
            {{-- footer close --}}	
        </form>	
        
        @if(Auth::user()->id == '995')
            <button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center"  onclick="openAIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
                            
        @endif
    </div>
</div>

@endsection