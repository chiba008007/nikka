
@extends('adminlte::page')

@section('title', '学会公式サイト')

@section('content_header')
@stop

@section('content')
<div class="conference-page">
    <div class="container py-4">

        <div class="d-flex justify-content-between
                    align-items-center mb-4">
            <h4 class="font-weight-bold mb-0">
                参加登録
            </h4>

            <a href="{{ url('/top') }}"
               class="btn btn-outline-secondary">
                <i class="fas fa-home mr-1"></i>
                トップページへ戻る
            </a>
        </div>

        @include('layouts.flash-message')

        <x-participant-form
            :action="route('top.sanka.confirm')"
            :formItems="$formItems"
            :feeItems="$feeItems"
            :adminflag=false
        />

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
            min-height: 100vh !important;
            background: #fff;
        }

        .content,
        .content > .container-fluid {
            padding: 0 !important;
        }
    </style>
@stop

@section('js')
<script>
    document.body.classList.add('public-top');
</script>
@stop
