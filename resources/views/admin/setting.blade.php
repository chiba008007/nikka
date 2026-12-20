@extends('adminlte::page')
@section('plugins.Datatables', true)
@section('title', "設定")

@section('content_header')
    <p class="h4">{{ __('設定') }}</p>
@stop

@section('content')

@include('layouts.flash-message')
@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
<form method="POST"
    action="{{ route('home.list.setting.edit') }}"
    enctype="multipart/form-data">

    {{-- CSRF対策 --}}
    @csrf
    <button type="submit" class="btn btn-primary mb-2 w-100 sticky-save">
        保存
    </button>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title d-block">
                参加受付番号
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-6">
                    参加受付番号{{ config('const.lang') }}
                    <input type="text" name="sankanumber[name_ja]" value="{{ old('sankanumber.name_ja', $form['sankanumber']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-6">
                    &nbsp;
                    <input type="text" name="sankanumber[name_en]" value="{{ old('sankanumber.name_en', $form['sankanumber']->name_en ?? '') }}" class="form-control" />
                </div>
            </div>
            <div class="row mt-1">
                <div class="col-1">
                    コード①
                    <input type="text" name="sankacode1[name_ja]" value="{{ old('sankacode1.name_ja', $form['sankacode1']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-2">
                    コード②
                    <input type="text" name="sankacode2[name_ja]" value="{{ old('sankacode2.name_ja', $form['sankacode2']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-2">
                    コード③
                    <input type="text" name="sankacode3[name_ja]" value="{{ old('sankacode3.name_ja', $form['sankacode3']->name_ja ?? '') }}" class="form-control" />
                </div>
            </div>
            <div class="row">
                <div class="col-12">参加受付番号:例)
                    <span id="sankacode1">{{$form['sankacode1']->name_ja}}</span>0000-
                    <span id="sankacode2">{{$form['sankacode2']->name_ja}}</span>-
                    <span id="sankacode3">{{$form['sankacode3']->name_ja}}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-2">
        <div class="card-header">
            <h3 class="card-title d-block">
                講演受付番号
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-6">
                    講演受付番号{{ config('const.lang') }}
                    <input type="text" name="koennumber[name_ja]" value="{{ old('koennumber.name_ja', $form['koennumber']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-6">
                    &nbsp;
                    <input type="text" name="koennumber[name_en]" value="{{ old('koennumber.name_en', $form['koennumber']->name_en ?? '') }}" class="form-control" />
                </div>
            </div>
            <div class="row mt-1">
                <div class="col-1">
                    コード①
                    <input type="text" name="koencode1[name_ja]" value="{{ old('koencode1.name_ja', $form['koencode1']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-2">
                    コード②
                    <input type="text" name="koencode2[name_ja]" value="{{ old('koencode2.name_ja', $form['koencode2']->name_ja ?? '') }}" class="form-control" />
                </div>
                <div class="col-2">
                    コード③
                    <input type="text" name="koencode3[name_ja]" value="{{ old('koencode3.name_ja', $form['koencode3']->name_ja ?? '') }}" class="form-control" />
                </div>
            </div>
            <div class="row">
                <div class="col-12">講演受付番号:例)
                    <span id="koencode1">{{$form['koencode1']->name_ja}}</span>0000-
                    <span id="koencode2">{{$form['koencode2']->name_ja}}</span>-
                    <span id="koencode3">{{$form['koencode3']->name_ja}}</span>
                </div>
            </div>
        </div>
    </div>


    <div class="card mt-2">
        <div class="card-header">
            <h3 class="card-title">Stripe決済設定</h3>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label>Stripe決済</label>
                <select name="stripe[name_ja]" class="form-control">
                    <option value="0" @selected(old('stripe.name_ja', $form['stripe']->name_ja ?? '0') == '0')>無効</option>
                    <option value="1" @selected(old('stripe.name_ja', $form['stripe']->name_ja ?? '0') == '1')>有効</option>
                </select>
            </div>

            <div class="form-group">
                <label>動作モード</label>
                <select name="stripemode[name_ja]" class="form-control">
                    <option value="test" @selected(old('stripemode.name_ja', $form['stripemode']->name_ja ?? 'test') === 'test')>テスト</option>
                    <option value="live" @selected(old('stripemode.name_ja', $form['stripemode']->name_ja ?? 'test') === 'live')>本番</option>
                                </select>
            </div>

            {{-- Stripe APIキー設定 --}}
            @foreach (config('stripe.environments') as $environment)
                <hr>
                <h5>{{ $environment['label'] }}環境</h5>

                @foreach ($environment['keys'] as $field => $key)
                    <div class="form-group">
                        <label>{{ config("stripe.fields.$field.label") }}</label>
                        <input
                            type="{{ config("stripe.fields.$field.encrypted") ? 'password' : 'text' }}"
                            name="{{ $key }}[name_ja]"
                            class="form-control"
                            autocomplete="off"
                            value="{{ config("stripe.fields.$field.encrypted") ? '' : ($form[$key]->name_ja ?? '') }}"
                            placeholder="{{ !empty($form[$key]->name_ja) ? '設定済み' : '未設定' }}">
                    </div>
                @endforeach
            @endforeach

        </div>
    </div>

    <div class="card mt-2">
        <div class="card-header">
            <h3 class="card-title">領収書設定</h3>
        </div>
        <div class="card-body">
            @foreach ([
                'receiptname' => '大会名称',
                'receiptiss' => '発行責任者名',
            ] as $key => $label)
                <div class="form-group">
                    <label>{{ $label }}</label>
                    <input type="text"
                        name="{{ $key }}[name_ja]"
                        value="{{ old($key . '.name_ja', $form[$key]->name_ja ?? '') }}"
                        class="form-control">
                </div>
            @endforeach

            <div class="form-group">
                <label>印影画像</label>
                <input type="file"
                    name="receiptseal_file"
                    accept="image/png,image/jpeg"
                    class="form-control">

                @if (!empty($form['receiptseal']->name_ja))
                    <div class="mt-2">
                        <img src="{{ route('home.list.setting.document', ['type' => 'receiptseal']) }}"
                            alt="登録済み印影画像"
                            style="max-width: 150px; max-height: 150px;"
                            class="img-thumbnail">
                    </div>
                @endif
            </div>

            <div class="form-group">
                <label>参加証テンプレート</label>
                <input type="file"
                    name="certfile_upload"
                    accept="application/pdf,image/png,image/jpeg"
                    class="form-control">

                @if (!empty($form['certfile']->name_ja))
                    <div class="mt-2">
                        <a href="{{ route('home.list.setting.document', ['type' => 'certfile']) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye"></i> 登録済み参加証を確認
                        </a>
                    </div>
                @endif
            </div>

        </div>
    </div>


</form>


@stop
@section('js')
<script>
$(function () {
    $('input[name="sankacode1[name_ja]"]').on('input', function () {
        $('#sankacode1').text($(this).val());
    });

    $('input[name="sankacode2[name_ja]"]').on('input', function () {
        $('#sankacode2').text($(this).val());
    });

    $('input[name="sankacode3[name_ja]"]').on('input', function () {
        $('#sankacode3').text($(this).val());
    });

    $('input[name="koencode1[name_ja]"]').on('input', function () {
        $('#koencode1').text($(this).val());
    });

    $('input[name="koencode2[name_ja]"]').on('input', function () {
        $('#koencode2').text($(this).val());
    });

    $('input[name="koencode3[name_ja]"]').on('input', function () {
        $('#koencode3').text($(this).val());
    });
});
</script>
@stop
