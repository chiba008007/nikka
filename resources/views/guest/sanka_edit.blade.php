@extends('adminlte::page')

@section('title', '参加登録修正フォーム')

@section('content')

<div class="conference-page">
    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="font-weight-bold mb-0">
                <span class="jp">
                    {{ $formItems['login_form_title']->label_ja }}
                </span>
                <span class="en">
                    {{ $formItems['login_form_title']->label_en }}
                </span>
            </h4>

            <a href="{{ url('/top') }}"
               class="btn btn-outline-secondary">
                <span class="jp">トップページへ戻る</span>
                <span class="en">Back to Home</span>
            </a>
        </div>

        @include('layouts.flash-message')

        <x-participant-form
            :action="route('top.sanka.update.confirm')"
            :formItems="$formItems"
            :feeItems="$feeItems"
            :participant="$participant"
            :adminflag="false"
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
        min-height: 100vh;
        background: #fff;
    }

    .content,
    .content > .container-fluid {
        padding: 0 !important;
    }
</style>
@stop
