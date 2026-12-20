<?php

namespace App\Http\Controllers;

use App\Models\SankaParticipant;
use App\Services\SankaDocumentService;
use Illuminate\Support\Facades\DB;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SankaDocumentController extends Controller
{
    public function participationReceipt(
        SankaDocumentService $documentService
    ) {
        $pdf = DB::transaction(function () use ($documentService) {
            $participant = SankaParticipant::where('status', 1)
                ->lockForUpdate()
                ->findOrFail(session('sanka_participant_id'));

            abort_unless(
                $participant->participation_payment_status === config('const.payment_status.paid.value'),
                403,
                '参加費が支払われていません。'
            );

            $pdf = $documentService->participationReceipt($participant);

            $participant->increment('participation_receipt_count');

            return $pdf;
        });

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="participation_receipt.pdf"',
        ]);
    }

    public function banquetReceipt(
        SankaDocumentService $documentService
    ) {
        $pdf = DB::transaction(function () use ($documentService) {
            $participant = SankaParticipant::where('status', 1)
                ->lockForUpdate()
                ->findOrFail(session('sanka_participant_id'));

            abort_unless(
                $participant->banquet_payment_status === config('const.payment_status.paid.value'),
                403,
                '懇親会費が支払われていません。'
            );

            $pdf = $documentService->banquetReceipt($participant);

            $participant->increment('banquet_receipt_count');

            return $pdf;
        });

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="banquet_receipt.pdf"',
        ]);
    }

    public function certificate()
    {
        $path = Setting::where('type', 'certfile')
            ->value('name_ja');

        $disk = Storage::disk('local');

        abort_unless(
            $path && $disk->exists($path),
            404,
            '参加証が登録されていません。'
        );

        return $disk->download(
            $path,
            'certificate.' . pathinfo($path, PATHINFO_EXTENSION)
        );
    }

}
