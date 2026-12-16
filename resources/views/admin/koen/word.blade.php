@extends('adminlte::page')

@section('title', 'Word出力')

@section('content_header')
    <h1>Word出力</h1>
@stop

@section('content')
<div class="card">
    <div class="card-body">
      <form method="POST" action="{{ route('koen.list.word.download') }}">
        @csrf
        <div class="form-group">
            <label>出力形式</label>

            <div>
                <label class="mr-3">
                    <input type="radio" name="output_type"
                        value="poster" checked>
                    ポスター編成用
                </label>

                <label class="mr-3">
                    <input type="radio" name="output_type"
                        value="abstract_ja">
                    予稿原稿用（日本語）
                </label>
<!--
                <label>
                    <input type="radio" name="output_type"
                        value="abstract_en">
                    予稿原稿用（英語）
                </label> -->
            </div>
        </div>

        <div class="form-group">
            <label>発表形式</label>
            @foreach ($presentationTypes as $option)
                <div class="custom-control custom-radio">
                    <input
                        type="radio"
                        class="custom-control-input"
                        id="presentation_type_{{ $option->id }}"
                        name="presentation_type"
                        value="{{ $option->value }}"
                        required
                    >
                    <label
                        class="custom-control-label"
                        for="presentation_type_{{ $option->id }}"
                    >
                        {{ $option->label_ja }}
                    </label>
                </div>
            @endforeach

        </div>

        <button type="submit" class="btn btn-success">
          <i class="fas fa-download"></i>
          Wordダウンロード
        </button>
      </form>
    </div>
</div>
@stop
