@extends('layouts.filldart-app')

@section('title', $title)

@push('style-css')
<style>
    html,
    body {
        height: 100%;
        overflow: hidden;
    }

    .guest-page-wrapper {
        height: calc(100vh - 70px);
        overflow: hidden;
    }

    .guest-page-wrapper > .row {
        height: 100%;
        flex-wrap: nowrap;
    }

    .guest-page-wrapper > .row > * {
        min-height: 0;
    }

    .guest-page-wrapper .main-content {
        height: 100%;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding-bottom: 30px;
        scrollbar-width: thin;
        scrollbar-color: #c5cbd5 transparent;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar {
        width: 6px;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar-thumb {
        background: #c5cbd5;
        border-radius: 10px;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar-track {
        background: transparent;
    }
</style>
@endpush

@section('content')

<div class="container-fluid guest-page-wrapper">
    <div class="row">
        @include('fill-darts.layouts.sidebar')

        <div class="col pt-3 pb-4 mb-5 main-content ">
            @include('fill-darts.layouts.additional-fitness')

        </div>
    </div>
</div>



@endsection
