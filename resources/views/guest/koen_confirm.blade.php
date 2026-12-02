@extends('adminlte::page')

@section('title', '講演登録確認')
@section('plugins.Summernote', true)

@section('content')
<div class="container py-5">
    <div class="card">
        <div class="card-body">
            <div class="jp">
                {!! $authorOptions['confirmform']->note_ja !!}
            </div>
            <div class="en">
                {!! $authorOptions['confirmform']->note_en !!}
            </div>
        </div>
    </div>
    <x-koen-regist-form
        :code="$code"
        :endai="$endai"
        :koenFormItems="$koenFormItems"
        :description="$description"
        :authorOptions="$authorOptions"
        :form="$form"
        :is-admin="false"
        :participant="$participant"
        :is-confirm="true"
        :participant-values="$participantValues"
    />

    <div class="d-flex justify-content-between mt-4">
        <a href="{{ route('top.koen.regist') }}"
           class="btn btn-secondary">
            <span class="jp">{{ $buttons['back']->label_ja }}</span>
            <span class="en">{{ $buttons['back']->label_en }}</span>
        </a>

        <form method="POST" action="{{ route('top.koen.complete') }}">
          @csrf
          <button type="submit" class="btn btn-primary">
              <span class="jp">{{ $buttons['regist']->label_ja }}</span>
              <span class="en">{{ $buttons['regist']->label_en }}</span>
          </button>
        </form>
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
        background: #fff;
    }
</style>
@stop
