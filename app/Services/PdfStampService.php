<?php

namespace App\Services;

use setasign\Fpdi\Tcpdf\Fpdi;
use Symfony\Component\Process\Process;
use setasign\Fpdi\PdfParser\PdfParserException;

class PdfStampService
{
    public function stampPdf(
        string $source,
        string $destination,
        string $announceNumber
    ): void {
        $pdf = new Fpdi();

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);

        $pageCount = $pdf->setSourceFile($source);

        for ($i = 1; $i <= $pageCount; $i++) {
            $template = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($template);

            $pdf->AddPage(
                $size['orientation'],
                [$size['width'], $size['height']]
            );

            $pdf->useTemplate($template);

            // 1ページ目の左上に発表番号を印字
            if ($i === 1) {
                $pdf->SetFont('helvetica', 'B', 12);
                $pdf->SetXY(10, 10);
                $pdf->Cell(0, 6, $announceNumber);
            }
        }

        $pdf->Output($destination, 'F');
    }


    public function stamp(
        string $source,
        string $destination,
        string $announceNumber
    ): void {
        try {
            $this->stampPdf($source, $destination, $announceNumber);
            return;
        } catch (PdfParserException $e) {
            // 読み込み不可の場合はPDF変換
        }

        $converted = tempnam(sys_get_temp_dir(), 'pdf_');

        if ($converted === false) {
            throw new \RuntimeException('一時ファイル作成失敗');
        }

        try {
            $process = new Process([
                'gs',
                '-sDEVICE=pdfwrite',
                '-dCompatibilityLevel=1.4',
                '-dNOPAUSE',
                '-dBATCH',
                '-dSAFER',
                '-sOutputFile=' . $converted,
                $source,
            ]);

            $process->setTimeout(120);
            $process->mustRun();

            $this->stampPdf(
                $converted,
                $destination,
                $announceNumber
            );
        } finally {
            @unlink($converted);
        }
    }

}
