@extends('adminlte::page')

@php
    $isEn = session('language', 'jp') === 'en';
    $label = $isEn ? 'label_en' : 'label_ja';
    $placeholder = $isEn ? 'placeholder_en' : 'placeholder_ja';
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

                <div class="form-group">
                    <label class="jp">{{ $formItems['login_form_login_id']->label_ja }}
                    </label>
                    <label class="en">{{ $formItems['login_form_login_id']->label_en }}
                    </label>
                    <input type="text"
                      name="login_id"
                      class="form-control js-language-input"
                      value="{{ old('login_id') }}"
                      data-placeholder-ja="{{ $formItems['login_form_login_id']->placeholder_ja }}"
                      data-placeholder-en="{{ $formItems['login_form_login_id']->placeholder_en }}"
                      required>
                </div>

                <div class="form-group">
                    <label class="jp">{{ $formItems['login_form_login_password']->label_ja }}
                    </label>
                    <label class="en">{{ $formItems['login_form_login_password']->label_en }}
                    </label>
                    <input type="password"
                          name="password"
                          class="form-control js-language-input"
                          data-placeholder-ja="{{ $formItems['login_form_login_password']->placeholder_ja }}"
                          data-placeholder-en="{{ $formItems['login_form_login_password']->placeholder_en }}"
                          required>
                </div>

                <div class="d-flex justify-content-between mt-4">
                  <a href="{{ url('/top') }}" class="btn btn-secondary">
                      <span class="jp">{{ $formItems['back']->label_ja }}</span>
                      <span class="en">{{ $formItems['back']->label_en }}</span>
                  </a>

                  <button type="submit" class="btn btn-primary">
                      <span class="jp">ログイン</span>
                      <span class="en">Login</span>
                  </button>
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
