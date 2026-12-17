@extends('layouts.filldart-app')

@section('title', $title)

@section('content')

<div class="container-fluid guest-page-wrapper">
    <div class="row">
        @include('fill-darts.layouts.sidebar')

        <div class="col pt-3 pb-4 mb-5 main-content ">
            @include('fill-darts.layouts.members')
            @include('fill-darts.layouts.additional-fitness')

        </div>
    </div>
</div>



@endsection
