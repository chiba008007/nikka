@extends('adminlte::page')

@section('title', '発表番号一括アップロード')

@section('content_header')
    <h1>発表番号一括アップロード</h1>
@stop

@section('content')
    @include('layouts.flash-message')

    <div class="card">
        <div class="card-header">
            発表番号アップロード
        </div>

        <div class="card-body">
            <p>
              アップロードした発表番号をPDFに表記します。<br />
              ※ステータスが登録可のPDFが対象となります。<br />
              ※ステータスが表記不可は圧縮解除状態でPDFを再作成いただくと表記可ステータスに変更されます。
            </p>
            <div class="mb-3">
              <a href="{{ route('koen.list.upload.template') }}"
                  class="btn btn-success">
                  <i class="fas fa-download"></i>
                  テンプレートダウンロード
              </a>
            </div>
            <form method="POST"
                action="{{ route('koen.list.upload.edit') }}"
                enctype="multipart/form-data">

                @csrf

                <div class="form-group">
                    <label>発表番号登録CSVファイル</label>
                    <input type="file"
                        name="csv_file"
                        accept=".csv"
                        class="form-control"
                        required>
                    @error('csv_file')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    アップロード
                </button>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">PDF印字処理状況</div>
        <div class="card-body">
            <div id="pdf-processing-message"
                class="alert alert-warning d-none">
                <strong>PDFへの発表番号印字処理中</strong><br>
                処理が完了するまで、ブラウザを閉じたり、
                別の画面へ移動したりしないでください。
            </div>
            <div class="progress mb-3">
                <div id="pdf-progress"
                    class="progress-bar"
                    style="width: 0%">0%</div>
            </div>

            <div id="pdf-progress-detail"></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">登録ファイル登録可否チェック</div>
        <div class="card-body">
            <p>
                表記不可のPDFをダウンロードし、
                圧縮を解除した状態で再作成してください。
            </p>

            <a href="{{ route('koen.list.upload.failed.download') }}"
                class="btn btn-success">
                <i class="fas fa-download"></i>
                表記不可PDF一括ダウンロード
            </a>
            <hr>

            <form method="POST"
                action="{{ route('koen.list.upload.failed.edit') }}"
                enctype="multipart/form-data">

                @csrf

                <div class="form-group">
                    <label>修正済みPDFファイル（ZIP形式）</label>
                    <input type="file"
                        name="zip_file"
                        accept=".zip"
                        class="form-control"
                        required>

                    @error('zip_file')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <p class="text-muted">
                    ※ファイル名は変更せずにZIP形式でアップロードしてください。
                </p>

                <button type="submit" class="btn btn-primary">
                    再アップロード
                </button>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">予稿原稿一覧（{{ $results->count() }}件）</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>受付ID</th>
                        <th>発表番号</th>
                        <th>ファイル名</th>
                        <th>ステータス</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results as $result)
                        <tr>
                            <td>{{ $result->koenParticipant?->koen_number }}</td>
                            <td>{{ $result->announcenumber }}</td>
                            <td>{{ basename($result->file_path ?? '') }}</td>
                            <td>
                                <span id="pdf-status-{{ $result->id }}"
                                    class="{{ $result->status_class }}">
                                    {{ $result->status_label }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">
                                登録データがありません。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@stop
@section('js')
<script>
$(function () {
    function updateProgress() {
        $.getJSON(
            "{{ route('koen.list.upload.progress') }}"
        ).done(function (data) {

            // 一覧のステータスを更新
            data.results.forEach(function (result) {
                $('#pdf-status-' + result.id)
                    .attr('class', result.status_class)
                    .text(result.status_label);
            });

            const processing = data.pending > 0;

            $('#pdf-processing-message')
                .toggleClass('d-none', !processing);

            $('button[type="submit"]')
                .prop('disabled', processing);

            $('#pdf-progress')
                .css('width', data.progress + '%')
                .text(data.progress + '%');

            $('#pdf-progress-detail').text(
                `対象：${data.total}件 / ` +
                `未処理：${data.pending}件 / ` +
                `表記可：${data.success}件 / ` +
                `表記不可：${data.failed}件 / ` +
                `PDF未登録：${data.no_file}件`
            );

            if (processing) {
                processPdf();
            }
        }).fail(showError);
    }

    function processPdf() {
        $.post(
            "{{ route('koen.list.upload.process') }}",
            { _token: "{{ csrf_token() }}" }
        ).done(function () {
            setTimeout(updateProgress, 1000);
        }).fail(showError);
    }

    function showError() {
        $('#pdf-processing-message')
            .removeClass('d-none')
            .text('通信エラーが発生しました。画面を再読み込みしてください。');
    }

    updateProgress();
});
</script>
@stop
