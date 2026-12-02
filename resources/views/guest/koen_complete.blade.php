@extends('adminlte::page')

@section('title', $finish['finishtitle']->note_ja)

@section('content')
<div class="container pt-4">
    <div class="card">
        <div class="card-header">
            <span class="jp">{{ $finish['finishtitle']->note_ja }}</span>
            <span class="en">{{ $finish['finishtitle']->note_en }}</span>
            <x-language-switch />
        </div>

        <div class="card-body">
            <div class="jp">{!! $finish['finishform']->note_ja !!}</div>
            <div class="en">{!! $finish['finishform']->note_en !!}</div>

            <div class="alert alert-info mt-4">
                <span class="jp">{{ $finish['finishid']->note_ja }}</span>
                <span class="en">{{ $finish['finishid']->note_en }}</span>
                <strong>{{ $koen->koen_number }}</strong>
            </div>

            <a href="{{ route('top.koen') }}" class="btn btn-primary">
                <span class="jp">{{ $finish['finishnextbutton']->note_ja }}</span>
                <span class="en">{{ $finish['finishnextbutton']->note_en }}</span>
            </a>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .main-header,
    .main-sidebar,
    .main-footer {
        display: none !important;
    }

    .content-wrapper {
        margin-left: 0 !important;
    }
</style>
@stop
