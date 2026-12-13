<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PageTop;
use App\Models\Banner;
use App\Models\KoenParticipant;
use App\Services\KoenUploadService;
use App\Models\KoenUploadResult;
use App\Services\KoenPdfService;
use Illuminate\Support\Facades\Cache;
use App\Services\KoenPdfDownloadService;
use App\Services\KoenPdfReuploadService;

class EditPageController extends Controller
{
    //
    public function top()
    {

        $pageTops = PageTop::whereBetween('num', [1, 100])->get();
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return view('admin.edit.top', compact('pageTops', 'banners'));
    }

    public function edit(Request $request)
    {
        $validated = $request->validate([
            'num' => 'required|integer|exists:page_top,num',
            'note' => 'required|string',
        ]);

        $pageTop = PageTop::where('num', $validated['num'])->firstOrFail();

        $pageTop->update([
            'note' => $validated['note'],
        ]);

        return response()->json(['success' => true]);
    }

    public function koen()
    {

        $pageTops = PageTop::where('num', '>=', 101)->get()->keyBy('num');
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return view('admin.edit.topkoen', compact('pageTops', 'banners'));
    }

    // 発表番号一括アップロード画面
    public function koenUpload()
    {
        $results = KoenUploadResult::with('koenParticipant')
        ->orderBy('announcenumber')
        ->get();

        return view('admin.koen.upload', compact('results'));
    }

    public function koenUploadEdit(
        Request $request,
        KoenUploadService $service
    ) {
        $request->validate([
            'csv_file' => 'required|file|extensions:csv',
        ]);

        $result = $service->upload(
            $request->file('csv_file')
        );

        return back()
            ->with('success', "{$result['success']}件の発表番号を登録しました。")
            ->with('failed', $result['failed']);
    }

    // 発表番号登録用CSVテンプレート
    public function koenUploadTemplate()
    {
        $participants = KoenParticipant::where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('koen_number')
            ->get(['koen_number', 'announcenumber']);

        return response()->streamDownload(function () use ($participants) {
            $stream = fopen('php://output', 'w');

            stream_filter_append(
                $stream,
                'convert.iconv.UTF-8/CP932',
                STREAM_FILTER_WRITE
            );

            fputcsv($stream, ['受付ID', '発表番号']);

            foreach ($participants as $participant) {
                fputcsv($stream, [
                    $participant->koen_number,
                    $participant->announcenumber ?? '',
                ]);
            }

            fclose($stream);
        }, 'template_' . date('YmdHis') . '.csv', [
            'Content-Type' => 'text/csv; charset=CP932',
        ]);
    }

    // PDF印字処理の進捗取得
    public function koenUploadProgress()
    {
        $counts = KoenUploadResult::query()
            ->selectRaw('status, COUNT(*) AS count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $total = $counts->sum();

        $pending = (int) ($counts[KoenUploadResult::STATUS_PENDING] ?? 0);
        $success = (int) ($counts[KoenUploadResult::STATUS_SUCCESS] ?? 0);
        $failed = (int) ($counts[KoenUploadResult::STATUS_FAILED] ?? 0);
        $noFile = (int) ($counts[KoenUploadResult::STATUS_NO_FILE] ?? 0);

        $completed = $success + $failed + $noFile;

        return response()->json([
            'total' => $total,
            'pending' => $pending,
            'success' => $success,
            'failed' => $failed,
            'no_file' => $noFile,
            'completed' => $completed,
            'progress' => $total > 0
            ? round($completed / $total * 100)
            : 0,
            'results' => KoenUploadResult::all()->map(fn ($result) => [
                'id' => $result->id,
                'status_label' => $result->status_label,
                'status_class' => $result->status_class,
            ]),
        ]);
    }

    // PDF印字処理（1件ずつ実行）
    public function koenUploadProcess(KoenPdfService $service)
    {
        $lock = Cache::lock('koen-pdf-stamp', 300);

        if (!$lock->get()) {
            return response()->json(['busy' => true]);
        }

        try {
            $result = KoenUploadResult::where(
                'status',
                KoenUploadResult::STATUS_PENDING
            )->orderBy('id')->first();

            if (!$result) {
                return response()->json(['completed' => true]);
            }

            $service->process($result);

            return response()->json(['completed' => false]);
        } finally {
            $lock->release();
        }
    }

    // 表記不可PDF一括ダウンロード
    public function koenUploadFailedDownload(
        KoenPdfDownloadService $service
    ) {
        try {
            $path = $service->createFailedZip();
        } catch (\RuntimeException $e) {
            return back()->withErrors([
                'download' => $e->getMessage(),
            ]);
        }

        return response()->download(
            $path,
            'failed_pdf_' . date('YmdHis') . '.zip',
            ['Content-Type' => 'application/zip']
        )->deleteFileAfterSend(true);
    }

    // 修正済みPDF一括アップロード
    public function koenUploadFailedEdit(
        Request $request,
        KoenPdfReuploadService $service
    ) {
        $request->validate([
            'zip_file' => 'required|file|mimes:zip|max:102400',
        ]);

        $result = $service->upload(
            $request->file('zip_file')
        );

        return back()
            ->with('success', "{$result['success']}件のPDFを再登録しました。")
            ->with('failed', $result['failed']);
    }

}
