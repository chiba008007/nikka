<?php

namespace App\Services;

use App\Models\KoenParticipant;
use Illuminate\Http\UploadedFile;

class KoenUploadService
{
    public function __construct(
        private KoenPdfService $koenPdfService
    ) {
    }

    public function upload(UploadedFile $file): array
    {
        return $this->updateNumbers($this->readCsv($file));
    }

    // CSV読み込み
    private function readCsv(UploadedFile $file): array
    {
        $stream = fopen($file->getRealPath(), 'r');

        stream_filter_append(
            $stream,
            'convert.iconv.CP932/UTF-8',
            STREAM_FILTER_READ
        );

        $rows = [];

        try {
            fgetcsv($stream); // ヘッダー除外

            while (($row = fgetcsv($stream)) !== false) {
                $rows[] = $row;
            }
        } finally {
            fclose($stream);
        }

        return $rows;
    }

    // 発表番号更新
    private function updateNumbers(array $rows): array
    {
        $success = 0;
        $failed = [];

        foreach ($rows as $row) {
            $koenNumber = trim($row[0] ?? '');
            $announceNumber = trim($row[1] ?? '');

            if ($announceNumber === '') {
                continue;
            }

            $koen = KoenParticipant::where('koen_number', $koenNumber)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->first();

            if (!$koen) {
                $failed[] = $koenNumber;
                continue;
            }

            $koen->announcenumber = $announceNumber;
            $koen->save();

            $this->koenPdfService->prepare($koen);


            $success++;
        }

        return compact('success', 'failed');
    }

    public function startPdfStamp(): void
    {
        $command = sprintf(
            '%s %s koen:pdf-stamp --isolated > %s 2>&1 &',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(base_path('artisan')),
            escapeshellarg(storage_path('logs/pdf_stamp.log'))
        );

        exec($command);
    }

}
