@extends('adminlte::page')

@section('title', '参加登録内容確認')

@section('content')

@php
    $isEn = session('language', 'jp') === 'en';
    $label = $isEn ? 'label_en' : 'label_ja';
@endphp

<div class="container py-4">
    <h4 class="mb-4">
        {{ $isEn ? 'Registration Confirmation' : '参加登録内容確認' }}
    </h4>

    <div class="card">
        <div class="card-body">

            <div class="mb-4">
                {!! $formItems['description_confirm']->{$label} ?? '' !!}
            </div>

            <table class="table table-bordered">
                @for ($i = 1; $i <= 50; $i++)
                    @php
                        $key = 'add_column_' . $i;
                        $item = $formItems[$key] ?? null;
                        $value = $input[$key] ?? null;
                    @endphp

                    @if ($item && $value !== null)
                        <tr>
                            <th class="bg-light" style="width:30%;">
                                {{ $item->{$label} ?: ($formItems['title' . $i]->{$label} ?? '') }}
                            </th>
                            <td>
                                @if ($item->group_key === 'password')
                                    ********
                                @elseif (in_array($item->group_key, ['radio', 'checkbox']))
                                    @php
                                        $values = (array) ($value['values'] ?? $value);
                                    @endphp

                                    @foreach ($item->options as $option)
                                        @if (in_array($option->value, $values))
                                            {{ $option->{$label} }}
                                        @endif
                                    @endforeach

                                    @if (is_array($value))
                                        {{ $value['other'] ?? '' }}
                                    @endif
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        </tr>
                    @endif
                @endfor

                @if (!$isUpdate)
                    @foreach (['registration_fee', 'banquet_fee'] as $key)
                        @if (isset($feeItems[$key]))
                            <tr>
                                <th class="bg-light">
                                    {{ $feeItems[$key]->{$label} }}
                                </th>
                                <td>
                                    @foreach ($feeItems[$key]->options as $option)
                                        @if (($input[$key] ?? null) == $option->value)
                                            {{ $option->{$label} }}
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                        @endif
                    @endforeach
                @endif
            </table>

            <form action="{{ route($isUpdate ? 'top.sanka.update' : 'top.sanka.regist') }}" method="POST">
                @csrf

                <div class="d-flex justify-content-between mt-4">
                    <button type="button"
                            class="btn btn-secondary"
                            onclick="history.back()">
                        {{ $formItems['back']->{$label} }}
                    </button>

                    <button type="submit"
                            class="btn btn-primary">
                        {{ $formItems['regist']->{$label} }}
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
</style>
@stop
