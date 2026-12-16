<?php

namespace App\Services;

use App\Models\KoenParticipant;
use App\Models\KoenParticipantForm;

class KoenWordService
{
    public function getParticipants(string $presentationType)
    {
        return KoenParticipant::where('status', 1)
            ->where(
                config('form.koen.presentation_type'),
                $presentationType
            )
            ->with([
                'authors' => fn ($q) => $q
                    ->whereNull('deleted_at')
                    ->orderBy('author_number'),
                'affiliations' => fn ($q) => $q
                    ->whereNull('deleted_at')
                    ->orderBy('affiliation_number'),
            ])
            ->orderBy('announcenumber')
            ->get();
    }

    public function createWord(
        string $outputType,
        string $presentationType
    ): string {
        $participants = $this->getParticipants($presentationType);

        if ($outputType === 'poster') {
            $participants = $participants
                ->filter(
                    fn ($participant) =>
                    str_starts_with($participant->koen_number ?? '', 'P')
                )
                ->sortBy('koen_number')
                ->values();
        }

        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();

        foreach ($participants as $participant) {
            $title = $participant->{config('form.koen.presentation_title')};

            $affiliations = $participant->affiliations
                ->pluck('short_name')
                ->filter()
                ->unique()
                ->implode(',');

            $authors = $participant->authors
                ->map(function ($author) {
                    return ($author->is_presenter ? '○' : '')
                        . $author->family_name_ja
                        . $author->given_name_ja;
                })
                ->implode(',');

            if ($outputType === 'poster') {
                $section->addText($participant->koen_number);
            }

            $run = $section->addTextRun();

            if ($outputType !== 'poster') {
                $run->addText($participant->announcenumber . '　');
            }

            \PhpOffice\PhpWord\Shared\Html::addHtml(
                $run,
                strip_tags($title ?? '', '<sup><sub><b><strong><i><em><u>'),
                false,
                false
            );

            $run->addText(
                ($affiliations ? "({$affiliations})" : '')
                . ' ' . $authors
            );

            if ($outputType === 'poster') {
                $section->addTextBreak();
            }
        }

        $filePath = tempnam(sys_get_temp_dir(), 'koen_');

        $phpWord->save($filePath, 'Word2007');

        return $filePath;
    }

    public function getFileName(
        string $outputType,
        string $presentationType
    ): string {
        $presentationName = KoenParticipantForm::where('page_type', 'koenform')
            ->where('name', config('form.koen.presentation_type'))
            ->firstOrFail()
            ->options()
            ->where('status', 1)
            ->where('value', $presentationType)
            ->firstOrFail()
            ->label_ja;

        $outputName = match ($outputType) {
            'poster' => 'ポスター編成用',
            'abstract_ja' => '予稿原稿用（日本語）',
            'abstract_en' => '予稿原稿用（英語）',
        };

        return '_data_download_' . $outputName . '_'
            . str_replace(['/', '\\'], '／', $presentationName)
            . '-' . now()->format('Y-m-d')
            . '.docx';
    }

}
