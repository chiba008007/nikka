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
            <form id="sanka-confirm-form"
                action="{{ route($isUpdate ? 'top.sanka.update' : 'top.sanka.regist') }}"
                method="POST">
                @csrf

                {{-- Stripeカード情報入力欄 --}}
                @if (!$isUpdate && ($requiresPayment ?? false))
                    <div class="form-group mt-4">
                        <label>
                            {{ $isEn ? 'Credit card information' : 'クレジットカード情報' }}
                        </label>
                        <div id="card-element" class="form-control"></div>
                        <div id="card-errors" class="text-danger mt-2"></div>
                    </div>
                @endif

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
@section('js')
@if (!$isUpdate && ($requiresPayment ?? false))
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const stripe = Stripe('{{ $stripePublicKey }}');
            const elements = stripe.elements();

            // カード情報入力欄を生成
            const card = elements.create('card', {
                hidePostalCode: true
            });

            card.mount('#card-element');

            // 参加登録フォームを取得
            const form = document.getElementById('sanka-confirm-form');

            // Stripe決済時の登録ボタン押下処理
            let processing = false;

            form.addEventListener('submit', async function (event) {
                event.preventDefault();

                if (processing) return;

                processing = true;

                const button = form.querySelector('[type="submit"]');
                const errors = document.getElementById('card-errors');

                button.disabled = true;
                errors.textContent = '';

                try {
                    // 参加費・懇親会費を順番に決済
                    while (true) {
                        const response = await fetch(
                            "{{ route('top.sanka.payment') }}",
                            {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                                    'Accept': 'application/json'
                                }
                            }
                        );

                        if (!response.ok) {
                            throw new Error('決済情報の取得に失敗しました。');
                        }

                        const payment = await response.json();

                        // 同じカード入力欄を使用
                        let result = await stripe.retrievePaymentIntent(
                            payment.clientSecret
                        );

                        if (result.error) {
                            throw new Error(result.error.message);
                        }

                        // 決済済みの場合は再決済しない
                        if (result.paymentIntent.status !== 'succeeded') {
                            result = await stripe.confirmCardPayment(
                                payment.clientSecret,
                                {
                                    payment_method: { card: card }
                                }
                            );
                        }

                        if (result.error) {
                            throw new Error(result.error.message);
                        }

                        if (result.paymentIntent.status !== 'succeeded') {
                            throw new Error('決済が完了していません。');
                        }

                        // サーバー側で決済結果を照合
                        const successUrl = new window.URL(
                            "{{ route('top.sanka.payment.success') }}"
                        );

                        successUrl.searchParams.set(
                            'payment_type', payment.paymentType
                        );

                        const successResponse = await fetch(successUrl, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });

                        if (!successResponse.ok) {
                            throw new Error('決済結果の確認に失敗しました。');
                        }

                        const completion = await successResponse.json();

                        // 全決済完了後に画面遷移
                        if (completion.completed) {
                            window.location.href = completion.redirectUrl;
                            return;
                        }
                    }
                } catch (error) {
                    errors.textContent = error.message;
                    processing = false;
                    button.disabled = false;
                }
            });


            // カード入力エラーを表示
            card.on('change', function (event) {
                document.getElementById('card-errors').textContent =
                    event.error ? event.error.message : '';
            });
        });
    </script>
@endif
@stop
