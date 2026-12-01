@extends('layouts.icsce-master-app')
@section('title', 'Goforfit | ' . $title)
@section('content')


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
        $type = "allFmsTest";
        @endphp
        <x-get-student-list :classes="$classes" :type="$type" :title="$title" />

        <form class="row" method="POST" name="fms_types_submit" id="fms_types_submit_id" action="">
            {{method_field('post')}}
            @csrf

            <input type="hidden" name="skillReportId" value="{{ $skillReportId }}" id="skillReportId">
            <input type="hidden" name="TestTypeMasterID" value="{{ $TestTypeMasterID }}">
            <input type="hidden" name="SchoolId" id="SchoolId"  value="{{ $SchoolId }}">
            <input type="hidden" name="student_id" id="selected_student_id" >


                <div class="col-12">
                    <div class="list-group mb-4">

                        @foreach($skillTypes as $key => $val)
                        <label class="list-group-item pe-3">
                            <input class="form-check-input me-1" name="description[]" type="checkbox" value="{{ $val->id }}">
                            {{ $val->description }}
                        </label>
                        @endforeach

                    </div>
                </div>

                {{-- footer for submit and reset button --}}
                @php
                    $id = "fmsTest";
                @endphp
                <x-reset-submit-btn :id="$id"/>
                {{-- footer close --}}
        </form>
    </div>
</div>


<script>
$(document).ready(function() {
    $('#fms_types_submit_id').submit(function(e) {
        e.preventDefault(); // prevent default form submission
    
        const studentId = document.getElementById('selected_student_id').value;
        if(!studentId){
            handleResponseMessages( 'warning',  'Select Student', 'Please select the student');
            return;
        }

        const checkedCount = $('input[name="description[]"]:checked').length;

        if (checkedCount === 0) {
            handleResponseMessages( 'warning',  'No Observation Selected', 'Please select at least one observation before submitting');
            return;
        }
        submitLoader();
        $.ajax({
            url: '{{ route("fms.types.submit") }}', 
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {	
                Swal.close();	
                $('#fms_types_submit_id')[0].reset();
                
                handleResponseMessages( 'success',  '', response.message, {
                    confirmText: 'OK',
                    onConfirm: function () {
                        location.reload();
                    }
                });		
					
            },
            error: function(xhr) {
                Swal.close();
                let errors = xhr.responseJSON.errors;
                let errorHtml = '<ul>';
                $.each(errors, function(key, value) {
                    errorHtml += '<li>' + value[0] + '</li>';
                });
                errorHtml += '</ul>';
                $('#response').html('<div style="color:red;">' + errorHtml + '</div>');
				
				Swal.fire({
					title: "error!",
					html: errorHtml,
					icon: "error"
					});
				
            }
        });
    });
});
</script>

@endsection