@extends('layouts.filldart-app')
@section('title', 'Goforfit | ' . $title)
@section('content')

      
<div class="container">
	<div class="t-mrg2 mb-5 pb-5">
		<div class="all-chaptr-cards mb-4" style="margin: 0;">
			<div class="row">

                <x:back-button title="{{$title}}" >
						<x-slot name="actionsOutside">
							<div class="form-group mb-3 select-class">
                           <input type="hidden" name="school_id" id="school_id" value="{{ $school->id }}">

                           <select class="form-control mx-0 w-100" name="skill_area" id="skill_area_select" onchange="getSKillList(this.value)">
                              <option value="0">Sports for all</option>
                              @foreach($skills as $key => $val)
                              <option value="{{ $val->id }}">{{ $val->name }}</option>
                              @endforeach
                           </select>
                     </div>
						</x-slot>
				</x:back-button>			
			</div>
		</div>
      
      @if($errors->any())
      <div class="alert alert-info">
         <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
         </ul>
      </div>
      @endif
      @if(session('success'))
         <div class="alert alert-info" style="text-align:center;">
            {{ session('success') }}
         </div>
      @endif

      <div class="col-12">
         <form method="POST" action="{{ route('mapping.sports.update', $school->id) }}">
            @csrf
            @method('PUT')
            <table class="table table-bordered mt-3" id="sports_table">
               <thead>
                  <tr>
                     <th>#</th>
                     <th>Sport Name</th>
                     <th>Category</th>                                 
                     <th>Select</th>
                  </tr>
               </thead>
               <tbody>
                  @foreach($sports as $index => $sport)

                  @php
                     $mappedSports = $school->sports->pluck('id')->toArray();
                     $alwaysChecked = ['19', '20', '21'];

                     $isChecked = in_array($sport->id, $mappedSports) || in_array($sport->id, $alwaysChecked) ? 'checked' : '';
                  @endphp
                  <tr>
                     <td>{{ $index + 1 }}</td>
                     <td>{{ $sport->name }}</td>
                     <td>{{ $sport->category ?? 'N/A' }}</td>
                     <td class="text-center"> <input type="checkbox" name="sports[]" value="{{ $sport->id }}"
                        {{ $isChecked }}>
                     </td>
                  </tr>
                  
                  @endforeach
               </tbody>
            </table>
            <div class="form-group mt-3 text-end float-end">
               <button type="submit" name="filldata" id="activity_fillter" value="filldatasubmit" class="btn btn-primary">
               <i class="fa fa-filter" aria-hidden="true"></i> Map Sports
               </button>
            </div>
         </form>
      </div>

   </div>
</div>




<script>

   const mappedSports = @json($school->sports->pluck('id'));

   function getSKillList(skillId){

      if (!skillId) {
         $('#sports_table tbody').html('');
         return;
      }

      $.ajax({
        url: "{{ route('mapping.sports') }}", 
        method: 'GET',
        data: {
            skill_id: skillId,
            _token: '{{ csrf_token() }}' 
        },
        success: function(response) {

            $('#sports_table tbody').html(response.html);

        },
        error: function(err) {
            console.error("Error fetching sports:", err);
        }
      });

   }
</script>
@endsection