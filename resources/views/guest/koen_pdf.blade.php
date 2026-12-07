@extends('adminlte::page')

@php
    $lang = session('language', 'jp') === 'en'
        ? 'note_en' : 'note_ja';

    $fields = [
        'uploadfile1' => 'manualflash',
        'uploadfile2' => 'manualcopy',
        'uploadfile3' => 'manualfile',
    ];
@endphp

@section('title', $form['manualformtitle']->{$lang})

@section('content')
<div class="container py-5">
    <h4 class="jp">{{ $form['manualformtitle']->note_ja }}</h4>
    <h4 class="en">{{ $form['manualformtitle']->note_en }}</h4>

    <div class="card">
        <x-language-switch />
        <div class="card-body">
            @if (session('pdf_success'))
              <div class="alert alert-success">
                  <div class="jp">
                      {!! $form['manualfinishmessage']->note_ja !!}
                  </div>
                  <div class="en">
                      {!! $form['manualfinishmessage']->note_en !!}
                  </div>
              </div>
            @endif
            <div class="jp">{!! $form['manualformexplain']->note_ja !!}</div>
            <div class="en">{!! $form['manualformexplain']->note_en !!}</div>
            @foreach ($fields as $name => $type)
                <form method="POST"
                    action="{{ route('top.koen.pdf.store') }}"
                    enctype="multipart/form-data"
                    class="border-bottom py-3">
                    @csrf

                    <label class="jp">{{ $form[$type]->note_ja }}</label>
                    <label class="en">{{ $form[$type]->note_en }}</label>
                    <input type="file" name="{{ $name }}"
                        class="form-control mb-2" required>

                    @error($name)
                        <div class="text-danger">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="btn btn-primary">
                        <span class="jp">{{ $form[$type.'registbutton']->note_ja }}</span>
                        <span class="en">{{ $form[$type.'registbutton']->note_en }}</span>
                    </button>
                </form>
                @if ($koen->{$name})
                    <div class="mb-2">
                        <a href="{{ route('top.koen.pdf.download', ['file' => $name]) }}">
                            <span class="jp">{{ $form[$type.'link']->note_ja }}</span>
                            <span class="en">{{ $form[$type.'link']->note_en }}</span>
                        </a>

                        <div class="text-muted small">
                            {{ basename($koen->{$name}) }}
                        </div>
                    </div>
                    <button type="submit"
                      form="delete-{{ $name }}"
                      class="btn btn-outline-danger btn-sm">
                      <span class="jp">{{ $form[$type.'delete']->note_ja }}</span>
                      <span class="en">{{ $form[$type.'delete']->note_en }}</span>
                  </button>
                @endif
                @if ($koen->{$name})
                    <form id="delete-{{ $name }}"
                        method="POST"
                        action="{{ route('top.koen.pdf.delete', ['file' => $name]) }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach

            <div class="mt-4">
                <a href="{{ route('top.koen') }}" class="btn btn-secondary">
                    <span class="jp">{{ $form['manualfinishback']->note_ja }}</span>
                    <span class="en">{{ $form['manualfinishback']->note_en }}</span>
                </a>
            </div>

        </div>
    </div>
</div>
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('css/top.css') }}">
<style>
    .main-sidebar, .main-header,
    .main-footer, .content-header {
        display: none !important;
    }
    .content-wrapper {
        margin-left: 0 !important;
        background: #fff;
    }
</style>
@stop
