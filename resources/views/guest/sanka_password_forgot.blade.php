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

            @if (session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            <p>参加登録時のメールアドレスを入力してください。</p>

            <form method="POST"
                action="{{ route('top.sanka.password.email') }}">
                @csrf

                <div class="form-group">
                    <label>メールアドレス</label>
                    <input type="email" name="email"
                        class="form-control"
                        value="{{ old('email') }}" required>

                    @error('email')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    再設定用メールを送信
                </button>

                <a href="{{ route('top') }}"
                    class="btn btn-secondary btn-block">
                    トップページに戻る
                </a>
            </form>
        </div>
    </div>
</div>
@stop
