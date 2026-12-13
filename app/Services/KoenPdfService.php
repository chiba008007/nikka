<?php

namespace App\Services;

use App\Models\KoenUploadResult;
use Illuminate\Support\Facades\Storage;
use App\Models\KoenParticipant;

class KoenPdfService
{
    public function __construct(
        private PdfStampService $pdfStampService
    ) {
    }

    public function process(KoenUploadResult $result): void
    {
        try {
            $disk = Storage::disk('local');

            if (!$result->file_path) {
                $result->update([
                    'status' => KoenUploadResult::STATUS_NO_FILE,
                    'error_message' => 'PDF未登録',
                ]);

                return;
            }

            if (!$disk->exists($result->file_path)) {
                throw new \RuntimeException('PDFファイルが存在しません');
            }

            $filename = basename($result->file_path);
            $koenNumber = $result->koenParticipant->koen_number;

            // 既存の発表番号を除去
            $position = strpos($filename, $koenNumber);

            if ($position === false) {
                throw new \RuntimeException('ファイル名の形式が不正です');
            }

            $filename = substr($filename, $position);

            $output = $this->getStampedPath($result);
            $disk->makeDirectory('koen/stamped');

            $this->pdfStampService->stamp(
                $disk->path($result->file_path),
                $disk->path($output),
                $result->announcenumber
            );

            $result->update([
                'status' => KoenUploadResult::STATUS_SUCCESS,
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $result->update([
                'status' => KoenUploadResult::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    public function prepare(KoenParticipant $koen): KoenUploadResult
    {
        return KoenUploadResult::updateOrCreate(
            [
                'koen_participant_id' => $koen->id,
            ],
            [
                'announcenumber' => $koen->announcenumber,
                'file_path' => $koen->uploadfile3,
                'status' => KoenUploadResult::STATUS_PENDING,
                'error_message' => null,
            ]
        );
    }

    public function getStampedPath(KoenUploadResult $result): string
    {
        $filename = basename($result->file_path);
        $koenNumber = $result->koenParticipant->koen_number;

        $position = strpos($filename, $koenNumber);

        if ($position === false) {
            throw new \RuntimeException('ファイル名の形式が不正です');
        }

        return 'koen/stamped/'
            . $result->announcenumber . '-'
            . substr($filename, $position);
    }

    public function resolvePath(
        KoenParticipant $koen,
        string $file
    ): ?string {
        $path = $koen->{$file};

        if ($file !== 'uploadfile3' || !$path) {
            return $path;
        }

        $result = KoenUploadResult::where(
            'koen_participant_id',
            $koen->id
        )->first();

        if (!$result ||
            (int) $result->status !== KoenUploadResult::STATUS_SUCCESS ||
            $result->announcenumber !== $koen->announcenumber ||
            $result->file_path !== $path) {
            return $path;
        }

        $stampedPath = $this->getStampedPath($result);

        return Storage::disk('local')->exists($stampedPath)
            ? $stampedPath
            : $path;
    }

    public function remove(KoenParticipant $koen): void
    {
        $result = KoenUploadResult::where(
            'koen_participant_id',
            $koen->id
        )->first();

        if (!$result) {
            return;
        }

        if ($result->file_path) {
            Storage::disk('local')->delete(
                $this->getStampedPath($result)
            );
        }

        $result->update([
            'file_path' => null,
            'status' => KoenUploadResult::STATUS_NO_FILE,
            'error_message' => 'PDF未登録',
        ]);
    }

}
