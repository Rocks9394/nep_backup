@extends('layouts.filldart-app') 
@section('title', $title)
@section('content')

<style>
    html, body {
        height: 100%;
        margin: 0;
        overflow: hidden;
    }

</style>


<div class="container-fluid">
    <div class="row">
        @include('fill-darts.layouts.sidebar')
     
        <!-- MAIN DASHBOARD -->
        <div class="col pt-3 pb-4 mb-5 main-content">
            <div class="row mb-3">
                

            </div>
        </div>
    </div>
</div>


@endsection