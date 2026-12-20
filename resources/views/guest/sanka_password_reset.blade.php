@extends('adminlte::page')

@section('title', 'パスワード再設定')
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
@section('content')
<div class="container py-5" style="max-width: 650px;">
    <h4 class="mb-4">パスワード再設定</h4>

    <div class="card">
        <div class="card-body">
            <form method="POST"
                action="{{ route('top.sanka.password.update') }}">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group">
                    <label>新しいパスワード</label>
                    <input type="password" name="password"
                        class="form-control"
                        autocomplete="new-password" required>

                    @error('password')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label>新しいパスワード（確認）</label>
                    <input type="password" name="password_confirmation"
                        class="form-control"
                        autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    パスワードを変更する
                </button>
            </form>
        </div>
    </div>
</div>
@stop
