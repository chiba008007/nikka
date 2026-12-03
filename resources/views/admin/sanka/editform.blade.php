@extends('adminlte::page')

{{-- リッチテキストエディタを有効化 --}}
@section('plugins.Summernote', true)

@section('title', __('sanka.title.editform'))

@section('content_header')
    <h1>入力ページ</h1>
@stop
@php
    $enable = "有効";
    $listDisplay = "一覧表示";
    $koenDisplay = "講演登録画面";
    $required = "必須";
    $column = "2分割";
    $enablemessage = "「有効」を選択すると、この項目が画面に表示されます。";
    $columnmessage = "「2分割」を選択すると、この項目と次の項目が横2列で表示されます。次の項目のタイトルは表示されません。";
    $lang = "(日本語/英語)";
    $requiredmessage = "※ []で囲まれた文字は赤文字で表示されます。";
    $errortype = "エラーチェック型式";
    $placeholder = "仮置きメッセージ";
    $selectholder = "選択肢メッセージ";
    $errormessage = "エラーメッセージ";
    $title = "タイトル";
    $typearray = ['text','numeric','alpha','alphanumeric','kana'];
    $typemessage = "「text」はすべての文字、「numeric」は数字のみ、「alpha」は英字のみ、「alphanumeric」は半角英数記号のみ、「kana」はカナのみ入力できます。";
    $groupKeyArray = ['text','radio','select','checkbox','postcode','address','mail','mailcheck','password','textarea' ];
    $othermessage = "備考説明文";
@endphp

@section('content')
    <form method="POST" action="{{ route('sanka.list.editform.update') }}">
        {{-- CSRF対策 --}}
        @csrf
        @method('PUT')
        <button type="submit" class="btn btn-primary mb-2 w-100 sticky-save">
            保存
        </button>
        @include('layouts.flash-message')
        <div class="card">
            <div class="card-body">
                {{-- タイトル --}}
                <div class="form-group">
                    <label for="title">タイトル {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="title[status]"
                            value="1"
                            {{ old('title.status', $form['title']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="title[label_ja]"
                                class="form-control"
                                value="{{ old('title.label_ja', $form['title']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="title[label_en]"
                                class="form-control"
                                value="{{ old('title.label_en', $form['title']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body ">
                <div class="form-group">
                    <label>戻るボタン名 {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="back[status]"
                            value="1"
                            {{ old('back.status', $form['back']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="back[label_ja]"
                                class="form-control"
                                value="{{ old('back.label_ja', $form['back']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="back[label_en]"
                                class="form-control"
                                value="{{ old('back.label_en', $form['back']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>次へボタン名 {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="next[status]"
                            value="1"
                            {{ old('next.status', $form['next']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="next[label_ja]"
                                class="form-control"
                                value="{{ old('next.label_ja', $form['next']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="next[label_en]"
                                class="form-control"
                                value="{{ old('next.label_en', $form['next']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>登録ボタン名 {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="regist[status]"
                            value="1"
                            {{ old('regist.status', $form['regist']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="regist[label_ja]"
                                class="form-control"
                                value="{{ old('regist.label_ja', $form['regist']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="regist[label_en]"
                                class="form-control"
                                value="{{ old('regist.label_en', $form['regist']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>印刷ボタン名 {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="print[status]"
                            value="1"
                            {{ old('print.status', $form['print']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="print[label_ja]"
                                class="form-control"
                                value="{{ old('print.label_ja', $form['print']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="print[label_en]"
                                class="form-control"
                                value="{{ old('print.label_en', $form['print']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>参加登録ページへ戻る {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="complete_back_button[status]"
                            value="1"
                            {{ old('complete_back_button.status', $form['complete_back_button']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="complete_back_button[label_ja]"
                                class="form-control"
                                value="{{ old('complete_back_button.label_ja', $form['complete_back_button']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="complete_back_button[label_en]"
                                class="form-control"
                                value="{{ old('complete_back_button.label_en', $form['complete_back_button']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>講演登録に進む {{$lang}}</label>
                    <label class="row mb-2 ml-2">
                        <input
                            type="checkbox"
                            name="complete_go_lecture[status]"
                            value="1"
                            {{ old('complete_go_lecture.status', $form['complete_go_lecture']->status ?? 0) ? 'checked' : '' }}
                        > {{$enable}}
                    </label>
                    <div class="row">
                        <div class="col-6">
                            <input
                                type="text"
                                name="complete_go_lecture[label_ja]"
                                class="form-control"
                                value="{{ old('complete_go_lecture.label_ja', $form['complete_go_lecture']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="complete_go_lecture[label_en]"
                                class="form-control"
                                value="{{ old('complete_go_lecture.label_en', $form['complete_go_lecture']->label_en ?? '') }}"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body ">
                <div class="form-group">
                    <label for="title">説明文 {{$lang}}</label>
                    <textarea
                        class="description"
                        name="description[label_ja]"
                    >
                    {{ old('description.label_ja', $form['description']->label_ja ?? '') }}</textarea>
                    <textarea
                        class="description"
                        name="description[label_en]"
                    >
                    {{ old('description.label_en', $form['description']->label_en ?? '') }}</textarea>
                </div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body ">
                <ul>
                    <li>{{$enablemessage }}</li>
                    <li>{{$columnmessage }}</li>
                    <li>{{$typemessage }}</li>

                </ul>


                <div class="form-group mt-3">
                    <h4>受付番号{{$lang}}</h4>

                    <div class="row mt-3">
                        <div class="col-6">
                            <input
                                type="text"
                                name="reception_number[label_ja]"
                                class="form-control"
                                value="{{ old('reception_number.label_ja', $form['reception_number']->label_ja ?? '') }}"
                            >
                        </div>
                        <div class="col-6">
                            <input
                                type="text"
                                name="reception_number[label_en]"
                                class="form-control"
                                value="{{ old('reception_number.label_en', $form['reception_number']->label_en ?? '') }}"
                            >
                        </div>
                    </div>

                </div>

                <div class="card p-3">
                    <div class="row ">
                        <div class="col-12 text-danger">
                            以下項番は固定となります。
                        </div>
                        <div class="col-3">■「No.1」参加者氏名(苗字)</div>
                        <div class="col-3">■「No.2」参加者氏名(名前)</div>
                        <div class="col-3">■「No.3」参加者氏名(苗字かな)</div>
                        <div class="col-3">■「No.4」参加者氏名(名前かな)</div>
                        <div class="col-3">■「No.13」メールアドレス</div>
                        <div class="col-3">■「No.14」メールアドレス(確認)</div>
                        <div class="col-3">■「No.15」パスワード</div>
                        <div class="col-3">■「No.18」備考</div>
                    </div>
                </div>

                @for ($i = 1; $i <= 50; $i++)
                    @php
                        // DBのnameと同じキーを作成
                        $key = 'add_column_' . $i;

                        // title1 ～ title50 のキーを作成
                        $titleKey = 'title' . $i;
                        $disabled = in_array($i, [1, 2, 3, 4, 13, 18]) ? 'disabled' : '';
                    @endphp
                    <div class="form-group">
                        <hr />
                        <h4>No{{ $i }}.</h4>
                        <label for="title">{{$title}} {{$lang}}</label>
                        <div class="row">
                            <div class="col-4">
                                @foreach ([
                                    'status' => $enable,
                                    'list_display' => $listDisplay,
                                    'endai_regist_flag' => $koenDisplay,
                                ] as $field => $label)

                                    @php
                                        $value = $form[$titleKey]->{$field} ?? 0;
                                    @endphp

                                    <label class="mb-0 pb-0">
                                        <input
                                            type="checkbox"
                                            name="{{ $titleKey }}[{{ $field }}]"
                                            value="1"
                                            {{ old($titleKey . '.' . $field, $value) ? 'checked' : '' }}
                                            {{ $disabled ? 'disabled' : '' }}
                                        >

                                        @if ($disabled)
                                            <input
                                                type="hidden"
                                                name="{{ $titleKey }}[{{ $field }}]"
                                                value="{{ $value }}"
                                            >
                                        @endif

                                        {{ $label }}
                                    </label>
                                @endforeach

                                <div>{{ $requiredmessage }}</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12 d-flex">
                                <input
                                    type="text"
                                    name="{{ $titleKey }}[label_ja]"
                                    class="form-control"
                                    value="{{ old($titleKey . '.label_ja', $form[$titleKey]->label_ja ?? '') }}"
                                    {{ $disabled ? 'disabled' : '' }}
                                >
                                @if ($disabled)
                                    <input
                                        type="hidden"
                                        name="{{ $titleKey }}[label_ja]"
                                        value="{{ old($titleKey . '.label_ja', $form[$titleKey]->label_ja ?? '') }}"
                                    >
                                @endif
                                <input
                                    type="text"
                                    name="{{ $titleKey }}[label_en]"
                                    class="form-control ml-2"
                                    value="{{ old($titleKey . '.label_en', $form[$titleKey]->label_en ?? '') }}"
                                    {{ $disabled ? 'disabled' : '' }}
                                >
                                @if ($disabled)
                                    <input
                                        type="hidden"
                                        name="{{ $titleKey }}[label_en]"
                                        value="{{ old($titleKey . '.label_en', $form[$titleKey]->label_en ?? '') }}"
                                    >
                                @endif
                            </div>
                        </div>
                        <div class="row mt-3">
                            <label for="title">説明文{{$lang}}</label>
                            <div class="col-12 d-flex">
                                <textarea
                                    name="{{ $key }}[explain_jp]"
                                    class="form-control"
                                    rows=4
                                >{{ old($key . '.explain_jp', $form[$key]->explain_jp ?? '') }}</textarea>
                                <textarea
                                    name="{{ $key }}[explain_en]"
                                    class="form-control ml-2"
                                    rows=4
                                >{{ old($key . '.explain_en', $form[$key]->explain_en ?? '') }}</textarea>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12 d-flex">
                                <label>
                                    <input
                                        type="checkbox"
                                        name="{{ $key }}[status]"
                                        value="1"
                                        {{ old($key . '.status', $form[$key]->status ?? 0) ? 'checked' : '' }}
                                        {{ $disabled ? 'disabled' : '' }}
                                    > {{ $enable }}
                                    @if ($disabled)
                                        <input
                                            type="hidden"
                                            name="{{ $key }}[status]"
                                            value="{{ $form[$key]->status ?? 0 }}"
                                        >
                                    @endif
                                </label>

                                <label class="ml-2">
                                    <input
                                        type="checkbox"
                                        name="{{ $key }}[required]"
                                        value="1"
                                        {{ old($key . '.required', $form[$key]->required ?? 0) ? 'checked' : '' }}
                                        {{ $disabled ? 'disabled' : '' }}
                                    > {{ $required }}
                                    @if ($disabled)
                                        <input
                                            type="hidden"
                                            name="{{ $key }}[required]"
                                            value="{{ $form[$key]->required ?? 0 }}"
                                        >
                                    @endif
                                </label>

                                <label class="ml-2">
                                    <input
                                        type="checkbox"
                                        name="{{ $key }}[column]"
                                        value="2"
                                        {{ old($key . '.column', $form[$key]->column ?? 1) == 2 ? 'checked' : '' }}
                                        {{ $disabled ? 'disabled' : '' }}
                                    > {{ $column }}
                                    @if ($disabled)
                                        <input
                                            type="hidden"
                                            name="{{ $key }}[column]"
                                            value="{{ $form[$key]->column ?? 1 }}"
                                        >
                                    @endif
                                </label>
                            </div>
                            <div class="col-12 d-flex">
                                @php
                                    $fixedGroup = [
                                        1  => 'text',
                                        2  => 'text',
                                        3  => 'text',
                                        4  => 'text',
                                        13 => 'mail',
                                        14 => 'mailcheck',
                                        15 => 'password',
                                        18 => 'textarea',
                                    ][$i] ?? null;
                                @endphp

                                @foreach ($groupKeyArray as $groupKey)
                                    @php
                                        $locked = $disabled || $fixedGroup !== null
                                            || in_array($groupKey, ['mail', 'mailcheck', 'password']);
                                    @endphp

                                    <label class="mr-3 {{ $locked ? 'text-muted' : '' }}">
                                        <input
                                            class="group-key-radio"
                                            data-index="{{ $i }}"
                                            type="radio"
                                            name="{{ $key }}[group_key]"
                                            value="{{ $groupKey }}"
                                            @checked(($fixedGroup ?? old($key . '.group_key', $form[$key]->group_key ?? 'text')) === $groupKey)
                                            @disabled($locked)
                                        >
                                        {{ $groupKey }}
                                    </label>
                                @endforeach

                                @if ($disabled || $fixedGroup !== null)
                                    <input type="hidden"
                                        name="{{ $key }}[group_key]"
                                        value="{{ $fixedGroup ?? $form[$key]->group_key ?? 'text' }}">
                                @endif
                            </div>

                        </div>
                        {{-- テキスト用 --}}
                        <div class="row" id="text-option-{{ $i }}">
                            <label for="title" class="mb-0 pb-0">{{ $placeholder }}{{$lang}}</label>
                            <div class="col-12 d-flex" >
                                <input
                                    type="text"
                                    name="{{ $key }}[placeholder_ja]"
                                    class="form-control"
                                    value="{{ old($key . '.placeholder_ja', $form[$key]->placeholder_ja ?? '') }}"
                                >

                                <input
                                    type="text"
                                    name="{{ $key }}[placeholder_en]"
                                    class="form-control ml-2"
                                    value="{{ old($key . '.placeholder_en', $form[$key]->placeholder_en ?? '') }}"
                                >
                            </div>
                        </div>
                        {{-- テキスト用以外 --}}
                        <div class="row" id="check-option-{{ $i }}">
                            <div class="col-12">
                            <label for="title" class="mb-0 pb-0">{{ $selectholder }}{{$lang}}</label>
                            </div>
                            <div class="col-12">
                                @php
                                    // 登録済みの選択肢数
                                    $optionCount = isset($form[$key])
                                        ? $form[$key]->options->count()
                                        : 1;
                                @endphp
                                <select
                                    class="form-control w-25 option-count"
                                    data-index="{{ $i }}"
                                >
                                @for($j = 1; $j <= 20; $j++)
                                    <option value="{{$j}}" {{ $optionCount == $j ? 'selected' : '' }}>{{$j}}</option>
                                @endfor
                                </select>
                            </div>
                            @for($j = 1; $j <= 20; $j++)
                                @php
                                    // 現在のフォーム項目に紐づく選択肢を取得
                                    $option = isset($form[$key])
                                        ? $form[$key]->options->firstWhere('sort_order', $j)
                                        : null;
                                @endphp

                                <div
                                    class="col-6 option-item-{{ $i }}"
                                    data-option-number="{{ $j }}"
                                >
                                    <input
                                        type="text"
                                        name="{{ $key }}[options][{{ $j }}][label_ja]"
                                        class="form-control mt-1"
                                        placeholder="選択肢を入力してください(日本語)"
                                        value="{{ old($key . '.options.' . $j . '.label_ja', $option->label_ja ?? '') }}"
                                    >
                                </div>

                                <div
                                    class="col-6 option-item-{{ $i }}"
                                    data-option-number="{{ $j }}"
                                >
                                    <input
                                        type="text"
                                        name="{{ $key }}[options][{{ $j }}][label_en]"
                                        class="form-control mt-1"
                                        placeholder="選択肢を入力してください(英語)"
                                        value="{{ old($key . '.options.' . $j . '.label_en', $option->label_en ?? '') }}"
                                    >
                                </div>
                            @endfor
                        </div>

                        {{-- エラーメッセージ --}}
                        <div class="row">
                            <label for="title" class="mb-0 pb-0">{{ $errormessage }}{{$lang}}</label>
                            <div class="col-12 d-flex">
                                <input
                                    type="text"
                                    name="{{ $key }}[error_message_ja]"
                                    class="form-control"
                                    value="{{ old($key . '.error_message_ja', $form[$key]->error_message_ja ?? '') }}"
                                >
                                <input
                                    type="text"
                                    name="{{ $key }}[error_message_en]"
                                    class="form-control ml-2"
                                    value="{{ old($key . '.error_message_en', $form[$key]->error_message_en ?? '') }}"
                                >
                            </div>
                        </div>
                        <div class="row type-row" id="type-row-{{ $i }}">
                            <label for="title" class="mb-0 pb-0">{{ $errortype }}</label>
                            <div class="col-12 ">
                                <select
                                    name="{{ $key }}[type]"
                                    class="form-control"
                                    {{ $disabled ? 'disabled' : '' }}
                                >
                                    @foreach ($typearray as $type)
                                        <option
                                            value="{{ $type }}"
                                            {{ old($key . '.type', $form[$key]->type ?? '') === $type ? 'selected' : '' }}
                                        >
                                            {{ $type }}
                                        </option>
                                    @endforeach
                                </select>

                                @if ($disabled)
                                    <input
                                        type="hidden"
                                        name="{{ $key }}[type]"
                                        value="{{ $form[$key]->type ?? 'text' }}"
                                    >
                                @endif
                            </div>
                        </div>
                        {{-- チェックボックス選択時の備考説明文 --}}
                        <div class="row mt-2" id="checkbox-note-{{ $i }}" style="display:none;">
                            <div class="col-6">
                                <label class="mb-0 pb-0">{{$othermessage}} {{$lang}}</label>
                                <textarea
                                    name="{{ $key }}[checkbox_note_description]"
                                    class="form-control"
                                    rows="3"
                                >{{ old($key . '.checkbox_note_description', $form[$key]->checkbox_note_description ?? '') }}</textarea>
                            </div>

                            <div class="col-6">
                                <label class="mb-0 pb-0">&nbsp;</label>
                                <textarea
                                    name="{{ $key }}[checkbox_note_description_en]"
                                    class="form-control"
                                    rows="3"
                                >{{ old($key . '.checkbox_note_description_en', $form[$key]->checkbox_note_description_en ?? '') }}</textarea>
                            </div>
                        </div>

                    </div>
                @endfor
            </div>
        </div>
    </form>
@stop

@section('js')
<script>
$(function () {
    // 説明文をリッチテキストエディタにする
    $('.description').summernote({
        height: 120,
        lang: 'ja-JP'
    });

    /**
     * group_key に応じて入力許可文字型を表示・非表示にする
     */
    function changeTypeDisplay(index) {
        var value = $('.group-key-radio[data-index="' + index + '"]:checked').val();
        if (value === 'radio' || value === 'select' || value === 'checkbox' ) {
            $('#type-row-' + index).hide();
            $('#text-option-' + index).hide();
            $('#check-option-' + index).show();
        } else {
            $('#type-row-' + index).show();
            $('#text-option-' + index).show();
            $('#check-option-' + index).hide();
        }

        // checkboxの場合のみ備考説明文を表示
        if (value === 'checkbox') {
            $('#checkbox-note-' + index).show();
        } else {
            $('#checkbox-note-' + index).hide();
        }

    }

    // 選択変更時
    $('.group-key-radio').on('change', function () {
        changeTypeDisplay($(this).data('index'));
    });

    // 初期表示
    $('.group-key-radio:checked').each(function () {
        changeTypeDisplay($(this).data('index'));
    });

    /**
     * 選択された件数まで選択肢入力欄を表示する
     */
    function changeOptionCount(index, count) {
        $('.option-item-' + index).each(function () {
            var optionNumber = Number($(this).data('option-number'));

            if (optionNumber <= count) {
                $(this).show();
            } else {
                $(this).hide();
            }

            // 選択数を超えた入力欄は送信しない
            $(this).find('input').prop('disabled', optionNumber > count);
        });
    }

    // 件数変更時
    $('.option-count').on('change', function () {

        var index = $(this).data('index');
        var count = Number($(this).val());

        changeOptionCount(index, count);
    });

    // 初期表示
    $('.option-count').each(function () {

        var index = $(this).data('index');
        var count = Number($(this).val());

        changeOptionCount(index, count);
    });


});
</script>
@stop
@section('css')
<style>
.sticky-save {
    position: sticky;
    top: 10px;
    z-index: 1030;
}
input[type="checkbox"]:disabled,
input[type="radio"]:disabled {
    appearance: none;
    -webkit-appearance: none;
    width: 16px;
    height: 16px;
    border: 2px solid #000;
    background-color: white;
    opacity: 1;
    vertical-align: middle;
    cursor: not-allowed;
}

input[type="checkbox"]:disabled {
    border-radius: 3px;
}

input[type="radio"]:disabled {
    border-radius: 50%;
}

input[type="checkbox"]:disabled:checked,
input[type="radio"]:disabled:checked {
    background-color: #000;
    box-shadow: inset 0 0 0 3px white;
}
</style>
@stop
