@extends('adminlte::page')

@php
    $isEn = session('language', 'jp') === 'en';
    $label = $isEn ? 'label_en' : 'label_ja';
@endphp

@section('title', $formItems['complete_title']->{$label})

@section('content')
<div class="container py-5">
    <div class="card">
        <div class="card-body py-5">

            <h3 class="mb-4 text-center">
                {{ $formItems['complete_title']->{$label} }}
            </h3>

            <div class="mb-4">
                {!! $formItems['complete_message']->{$label} !!}
            </div>

            <div class="alert alert-info text-center my-4">
                <h4 class="font-weight-bold mb-0">
                    {{ $sankaNumber->{$isEn ? 'name_en' : 'name_ja'} }}：
                    {{ session('reception_number') }}
                </h4>
            </div>

            <div class="mb-4">
                {!! $formItems['complete_explain']->{$label} !!}
            </div>

            <div class="d-flex justify-content-between">
                <a href="{{ url('/top/sanka') }}"
                   class="btn btn-secondary">
                    {{ $formItems['complete_back_button']->{$label} }}
                </a>

                <a href="{{ url('/top/koen') }}"
                   class="btn btn-primary">
                    {{ $formItems['complete_go_lecture']->{$label} }}
                </a>
            </div>

        </div>
    </div>
</div>
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('css/top.css') }}">
<style>
    .main-sidebar,
    .main-header,
    .main-footer,
    .content-header {
        display: none !important;
    }

    .content-wrapper {
        margin-left: 0 !important;
        min-height: 100vh;
        background: #fff;
    }
</style>
@stop
