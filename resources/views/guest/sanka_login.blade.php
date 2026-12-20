@extends('adminlte::page')

@php
    $isEn = session('language', 'jp') === 'en';
    $label = $isEn ? 'label_en' : 'label_ja';
@endphp

@section('title', $formItems['login_form_title']->{$label})

@section('content')
<div class="container py-5" style="max-width: 650px;">

    <h4 class="mb-4 jp">
        {{ $formItems['login_form_title']->label_ja }}
    </h4>

    <h4 class="mb-4 en">
        {{ $formItems['login_form_title']->label_en }}
    </h4>

    <div class="card">
        <x-language-switch />
        <div class="card-body">

            <div class="mb-4 jp">
                {!! $formItems['login_form_descript']->label_ja !!}
            </div>

            <div class="mb-4 en">
                {!! $formItems['login_form_descript']->label_en !!}
            </div>

            @include('layouts.flash-message')

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('top.sanka.login') }}" method="POST">
                @csrf
                <input type="hidden" name="type" value="{{ $loginType ?? 'sanka' }}">
                <div class="form-group">
                    <label class="jp">{{ $formItems['login_form_login_id']->label_ja }}
                    </label>
                    <label class="en">{{ $formItems['login_form_login_id']->label_en }}
                    </label>
                    <div class="d-flex align-items-center">
                        <span>{{ $code['sankacode1'] }}</span>
                        <input type="text" name="login_id"
                            class="form-control mx-1 js-language-input"
                            data-placeholder-ja="{{ $formItems['login_form_login_id']->placeholder_ja }}"
                            data-placeholder-en="{{ $formItems['login_form_login_id']->placeholder_en }}"
                            style="width: 90px;"
                            maxlength="4" inputmode="numeric"
                            pattern="[0-9]{4}"
                            value="{{ old('login_id') }}" required>
                        <span>-{{ $code['sankacode2'] }}-{{ $code['sankacode3'] }}</span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="jp">{{ $formItems['login_form_login_password']->label_ja }}
                    </label>
                    <label class="en">{{ $formItems['login_form_login_password']->label_en }}
                    </label>
                    <div class="input-group">
                        <input type="password"
                            id="password"
                            name="password"
                            class="form-control js-language-input"
                            data-placeholder-ja="{{ $formItems['login_form_login_password']->placeholder_ja }}"
                            data-placeholder-en="{{ $formItems['login_form_login_password']->placeholder_en }}"
                            required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary"
                                    id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                  <a href="{{ route(in_array($loginType ?? 'sanka', ['sanka', 'top'], true) ? 'top' : 'top.koen') }}" class="btn btn-secondary">
                    <span class="jp">{{ $formItems['back']->label_ja }}</span>
                    <span class="en">{{ $formItems['back']->label_en }}</span>
                  </a>

                    <button type="submit" class="btn btn-primary">
                        <span class="jp">{{ $loginButton?->note_ja ?? 'ログイン' }}</span>
                        <span class="en">{{ $loginButton?->note_en ?? 'Login' }}</span>
                    </button>
                </div>
                <div class="text-center mt-3">
                    <a href="{{ route('top.sanka.password.request') }}">
                        パスワードをお忘れの方
                    </a>
                </div>
            </form>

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
    .card .btn-warning {
        min-width: 60px;
        white-space: nowrap;
    }
</style>
@stop
@section('js')
<script>
$('#togglePassword').on('click', function () {
    const password = $('#password');
    const show = password.attr('type') === 'password';

    password.attr('type', show ? 'text' : 'password');
    $(this).find('i').toggleClass('fa-eye fa-eye-slash');
});
</script>
@stop
