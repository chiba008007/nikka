<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KoenParticipantForm;
use App\Services\KoenFormService;
use App\Models\KoenParticipantAuthorOption;
use App\Models\Setting;
use App\Models\SankaFormItem;
use App\Services\SankaFormService;
use App\Models\SankaParticipant;
use App\Models\KoenParticipant;
use App\Models\KoenParticipantAffiliation;
use App\Models\KoenParticipantAuthor;
use App\Services\FileUploadService;
use App\Services\TemplateMailService;
use Illuminate\Support\Facades\Storage;
use App\Models\KoenUploadResult;
use App\Services\KoenPdfService;
use App\Services\KoenPdfDownloadService;

class KoenListController extends Controller
{
    public const MANUAL_FORM_ARRAY = [
        "manualformtitle",
        "manualformexplain",
        "manualflash",
        "manualflashdelete",
        "manualflashlink",
        "manualflashregistbutton",
        "manualflasherrormessage",
        "manualcopy",
        "manualcopydelete",
        "manualcopylink",
        "manualcopyregistbutton",
        "manualcopyerrormessage",
        "manualfile",
        "manualfiledelete",
        "manualfilelink",
        "manualfileregistbutton",
        "manualfileerrormessage",
        "manualfinish",
        "manualfinishmessage",
        "manualfinishback",

    ];
    public const MANUAL_ARRAY = [
        "manuallogintitle",
        "manualloginexplain",
        "manualloginid",
        "manualloginplaceholder",
        "manualloginpassword",
        "manualloginpasswordplacdholder",
        "manualloginbutton",
        "manualloginbuttonback",
        "manualloginerrormessage",
    ];
    public const KOEN_ARRAY = [
        "editlogin",
        "editlogintitle",
        "editloginexplain",
        "editloginid",
        "editloginidplaceholder",
        "editloginpassword",
        "editloginpasswordplacdholder",
        "editloginbutton",
        "editloginbuttonback",
        "editloginerrormessage",
    ];
    public const FINISH_ARRAY = [
        "finishform",
        "finishtitle",
        "finishid",
        "finishnextbutton",
    ];
    public const CONFIRM_ARRAY = [
        "confirmform"
    ];
    public const AUTHOR_ARRAY = [
        'author_title',
        'author_count',
        'author_explain',
        'author_number',
        'author_kikan',
        'author_kikan_placeholder',
        'author_kikan_gakubu_placeholder',
        'author_ryaku',
        'author_ryaku_placeholder',
        'author_english',
        'author_english_placeholder',
        'author_english_ryaku_placeholder',
        'author_name',
        'author_name_count',
        'author_name_explain',
        'author_speak',
        'author_contact',
        'author_speak_ja',
        'author_speak_ja_sei',
        'author_speak_ja_mei',
        'author_speak_en_sei',
        'author_speak_en_mei',
        'author_speak_syozoku_number',
        'author_speak_en',
        'author_connect_number',
        'author_other',
        'author_draft',
    ];


    public function list()
    {

        $headers = KoenParticipantForm::query()
            ->with(['options' => function ($query) {
                $query->where('status', 1);
            }])
            ->select('*')
            ->selectRaw("TRIM(REGEXP_REPLACE(label_ja, '\\\\[[^]]*\\\\]', '')) AS label_ja_clean")
            ->where('page_type', 'koenform')
            ->where('status', 1)
            ->where('list_display', 1)
            ->orderBy('sort_order')
            ->get();

        $lists = KoenParticipant::query()
            ->with([
                'participant:id,reception_number,add_column_1,add_column_2'
            ])
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        return view('admin.koen.list', compact('lists', 'headers'));

    }

    public function destroy(int $id)
    {
        $koenParticipant = KoenParticipant::findOrFail($id);

        $koenParticipant->delete();

        return redirect()
            ->route('koen.list.index')
            ->with('success', '講演情報を削除しました。');
    }
    public function csv()
    {
        // 有効な講演フォーム項目を取得
        $headers = KoenParticipantForm::query()
            ->where('status', 1)
            ->where('name', 'like', 'add_column_%')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($item) {
                return preg_replace(
                    '/\[[^\]]*\]/u',
                    '',
                    $item->label_ja ?? ''
                );
            })
            ->all();

        $labels = SankaFormItem::where('status', 1)
            ->whereIn('name', [
                'reception_number',
                'title1',
                'title3',
                'title13',
                'title18',
            ])
            ->pluck('label_ja', 'name')
            ->map(fn ($label) => trim(preg_replace('/\[[^\]]*\]/u', '', $label)));

        $settingsLabels = Setting::whereIn('type', [
            'koennumber',
            'sankanumber',
        ])->pluck('name_ja', 'type');

        $authorLabels = KoenParticipantAuthorOption::where('status', 1)
            ->whereIn('type', [
                'author_count',
                'author_name',
                'author_contact',
                'author_speak',
                'author_name_count',
                'author_number',
                'author_kikan',
                'author_ryaku',
                'author_english',
                'author_speak_ja',
                'author_speak_en',
                'author_connect_number',
                'author_other',
            ])
            ->pluck('note_ja', 'type')
            ->map(fn ($label) => trim(
                preg_replace('/\[[^\]]*\]|\([^)]*\)|※.*/us', '', strip_tags($label))
            ));

        $headers = array_merge([
            $labels[ 'reception_number' ],
            $authorLabels[ 'author_name' ],
            $authorLabels[ 'author_contact' ],
            $settingsLabels[ 'koennumber' ],
            $settingsLabels[ 'sankanumber' ],
            $labels[ 'title1' ],
            $labels[ 'title3' ],
            $labels[ 'title13' ],

        ], $headers);

        $headers[] = $labels[ 'title18' ];
        $headers[] = $authorLabels[ 'author_count' ];
        for ($i = 1; $i <= 10; $i++) {
            $headers[] = $authorLabels[ 'author_kikan' ]."(大学/勤務先){$i}";
            $headers[] = $authorLabels[ 'author_kikan' ]."(学部/部署){$i}";
            $headers[] = $authorLabels[ 'author_ryaku' ]."{$i}";
            $headers[] = $authorLabels[ 'author_english' ]."(大学/勤務先){$i}";
            $headers[] = $authorLabels[ 'author_english' ]."(学部/部署){$i}";
        }

        $headers[] = $authorLabels[ 'author_name_count' ];

        for ($i = 1; $i <= 10; $i++) {
            $headers[] = $authorLabels[ 'author_speak_ja' ]."(姓){$i}";
            $headers[] = $authorLabels[ 'author_speak_ja' ]."(名){$i}";
            $headers[] = $authorLabels[ 'author_speak_en' ]."(姓){$i}";
            $headers[] = $authorLabels[ 'author_speak_en' ]."(名){$i}";
            $headers[] = $authorLabels[ 'author_connect_number' ]."{$i}";
        }

        $headers[] = $authorLabels[ 'author_other' ];

        $participants = KoenParticipant::with([
            'participant',
            'authors' => fn ($query) => $query->whereNull('deleted_at'),
            'affiliations' => fn ($query) => $query
                ->whereNull('deleted_at')
                ->orderBy('affiliation_number'),
        ])->orderBy('id')->get();

        $items = KoenParticipantForm::query()
            ->where('status', 1)
            ->where('name', 'like', 'add_column\_%')
            ->with(['options' => fn ($query) => $query->where('status', 1)])
            ->orderBy('sort_order')
            ->get();

        return response()->streamDownload(function () use ($headers, $participants, $items) {
            $stream = fopen('php://output', 'w');

            // Excelでの文字化け対策
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headers);

            foreach ($participants as $participant) {
                $presenter = $participant->authors->firstWhere('is_presenter', 1);
                $awardContact = $participant->authors->firstWhere('is_award_contact', 1);

                $row = [
                    $participant->announcenumber,
                    trim(($presenter?->family_name_ja ?? '') . ' ' . ($presenter?->given_name_ja ?? '')),
                    trim(($awardContact?->family_name_ja ?? '') . ' ' . ($awardContact?->given_name_ja ?? '')),
                    $participant->koen_number,
                    $participant->participant?->reception_number ?? '',
                    trim(
                        ($participant->participant?->add_column_1 ?? '') . ' ' .
                        ($participant->participant?->add_column_2 ?? '')
                    ),
                    trim(
                        ($participant->participant?->add_column_3 ?? '') . ' ' .
                        ($participant->participant?->add_column_4 ?? '')
                    ),
                    $participant->participant?->add_column_13 ?? '',

                ];
                foreach ($items as $item) {
                    $value = $participant->{$item->name} ?? '';
                    $option = $item->options->firstWhere('value', (string) $value);
                    $row[] = $option?->label_ja ?? $value;
                }
                // 備考
                $row[] = $participant->participant?->add_column_18 ?? '';

                $affiliations = $participant->affiliations->keyBy('affiliation_number');

                // 所属機関総数
                $row[] = $affiliations->count();

                for ($i = 1; $i <= 10; $i++) {
                    $affiliation = $affiliations->get($i);

                    $row[] = $affiliation?->organization ?? '';
                    $row[] = $affiliation?->department ?? '';
                    $row[] = $affiliation?->short_name ?? '';
                    $row[] = $affiliation?->english ?? '';
                    $row[] = $affiliation?->english_short ?? '';
                }

                $authors = $participant->authors->keyBy('author_number');

                // 著者総数
                $row[] = $authors->count();

                for ($i = 1; $i <= 10; $i++) {
                    $author = $authors->get($i);

                    $row[] = $author?->family_name_ja ?? '';
                    $row[] = $author?->given_name_ja ?? '';
                    $row[] = $author?->family_name_en ?? '';
                    $row[] = $author?->given_name_en ?? '';
                    $row[] = $author?->affiliation_numbers ?? '';
                }
                // 備考演題
                $row[] = $participant->othertext;

                fputcsv($stream, $row);
            }

            fclose($stream);
        }, 'endai_'.date('Ymdhis').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }


    public function download($id, $file, KoenPdfService $koenPdfService)
    {
        $koen = KoenParticipant::findOrFail($id);

        $path = $koenPdfService->resolvePath($koen, $file);

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404
        );

        return response()->download(
            Storage::disk('local')->path($path)
        );
    }

    public function deleteFile(
        int $id,
        string $file,
        KoenPdfService $koenPdfService
    ) {
        $koen = KoenParticipant::findOrFail($id);
        $path = $koen->{$file};

        if ($path) {
            $koen->{$file} = null;
            $koen->save();

            Storage::disk('local')->delete($path);

            // 予稿原稿PDFの削除処理
            if ($file === 'uploadfile3') {
                $koenPdfService->remove($koen);
            }
        }

        return back()->with('success', 'ファイルを削除しました。');
    }

    public function downloadManuscriptZip(
        KoenPdfDownloadService $downloadService,
        KoenPdfService $koenPdfService
    ) {
        try {
            $path = $downloadService->createManuscriptZip(
                $koenPdfService
            );

            return response()->download(
                $path,
                '予稿原稿PDF_' . now()->format('YmdHis') . '.zip'
            )->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('koen.list.index')->with('error', $e->getMessage());
        }
    }

    public function downloadFlashZip(
        KoenPdfDownloadService $downloadService,
        KoenPdfService $koenPdfService
    ) {
        try {
            $path = $downloadService->createFileZip(
                $koenPdfService,
                'uploadfile1',
                'フラッシュ発表PPT'
            );

            return response()->download(
                $path,
                'フラッシュ発表PPT_' . now()->format('YmdHis') . '.zip'
            )->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('koen.list.index')
                ->with('error', $e->getMessage());
        }
    }

    public function downloadPosterZip(
        KoenPdfDownloadService $downloadService,
        KoenPdfService $koenPdfService
    ) {
        try {
            $path = $downloadService->createFileZip(
                $koenPdfService,
                'uploadfile2',
                'ポスターPDF'
            );

            return response()->download(
                $path,
                'ポスターPDF_' . now()->format('YmdHis') . '.zip'
            )->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('koen.list.index')
                ->with('error', $e->getMessage());
        }
    }

    public function loginform()
    {
        $form = KoenParticipantForm::where('page_type', 'login')
            ->get()
            ->keyBy('name');
        return view('admin.koen.login', compact('form'));
    }
    public function loginformUpdate(Request $request)
    {
        foreach ($request->except('_token') as $name => $values) {

            if (!is_array($values)) {
                continue;
            }

            if (isset($values['note_ja'])) {
                $values['note_ja'] = $this->normalizeRichText($values['note_ja']);
            }

            if (isset($values['note_en'])) {
                $values['note_en'] = $this->normalizeRichText($values['note_en']);
            }

            KoenParticipantForm::where('name', $name)
                ->where('page_type', 'login')
                ->update($values);
        }

        return redirect()
            ->route('koen.list.loginform')
            ->with('success', '更新しました。');
    }

    private function normalizeRichText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/<p[^>]*>/i', '', $value);
        $value = preg_replace('/<\/p>/i', '<br>', $value);
        $value = preg_replace('/(<br>\s*)+$/i', '', $value);

        return $value;
    }

    public function koenform(
        KoenFormService $koenFormService
    ) {
        $data = $koenFormService->getFormData();

        return view('admin.koen.koenform', $data);
    }

    public function koenformUpdate(Request $request)
    {
        foreach ($request->except('_token') as $name => $values) {

            if (!is_array($values)) {
                continue;
            }

            // 選択肢は別テーブルに保存するため取り出す
            $options = $values['options'] ?? [];
            unset($values['options']);

            $form = KoenParticipantForm::where('name', $name)
                ->where('page_type', 'koenform')
                ->first();

            if (!$form) {
                continue;
            }

            // koen_participant_form を更新
            $form->update($values);

            $form->options()->delete();
            // koen_participant_form_options を更新
            foreach ($options as $sortOrder => $option) {

                $labelJa = $option['label_ja'] ?? null;
                $labelEn = $option['label_en'] ?? null;

                // 空欄の選択肢は登録しない
                if (blank($labelJa) && blank($labelEn)) {
                    continue;
                }

                $form->options()->updateOrCreate(
                    [
                        'sort_order' => $sortOrder,
                    ],
                    [
                        'label_ja' => $labelJa,
                        'label_en' => $labelEn,
                        'value' => (string) $sortOrder,
                        'status' => 1,
                    ]
                );
            }
        }

        return redirect()
            ->route('koen.list.koenform')
            ->with('success', '更新しました。');
    }
    public function author()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::AUTHOR_ARRAY)->get()->keyBy('type');

        return view('admin.koen.authorform', compact('form'));
    }

    public function authorUpdate(Request $request)
    {

        foreach (self::AUTHOR_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.list.author')
            ->with('success', '更新しました。');
    }

    public function confirm()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::CONFIRM_ARRAY)->get()->keyBy('type');

        return view('admin.koen.confirmform', compact('form'));
    }

    public function confirmUpdate(Request $request)
    {

        foreach (self::CONFIRM_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.list.confirm')
            ->with('success', '更新しました。');
    }

    public function finish()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::FINISH_ARRAY)->get()->keyBy('type');

        return view('admin.koen.finishform', compact('form'));
    }

    public function finishUpdate(Request $request)
    {

        foreach (self::FINISH_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.list.finish')
            ->with('success', '更新しました。');
    }

    public function editlogin()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::KOEN_ARRAY)->get()->keyBy('type');

        return view('admin.koen.editloginform', compact('form'));
    }

    public function editloginUpdate(Request $request)
    {

        foreach (self::KOEN_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.edit.login')
            ->with('success', '更新しました。');
    }

    public function manuallogin()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::MANUAL_ARRAY)->get()->keyBy('type');

        return view('admin.koen.manualloginform', compact('form'));
    }

    public function manualloginUpdate(Request $request)
    {

        foreach (self::MANUAL_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.manual.login')
            ->with('success', '更新しました。');
    }

    public function manualform()
    {
        $form = KoenParticipantAuthorOption::whereIn('type', self::MANUAL_FORM_ARRAY)->get()->keyBy('type');

        return view('admin.koen.manualform', compact('form'));
    }

    public function manualformUpdate(Request $request)
    {

        foreach (self::MANUAL_FORM_ARRAY as $type) {
            KoenParticipantAuthorOption::where('type', $type)->update([
                'note_ja' => $request->input("authors.{$type}.note_ja"),
                'note_en' => $request->input("authors.{$type}.note_en"),
                'status' => $request->boolean('status'),
                'required' => $request->boolean('required'),
            ]);
        }

        return redirect()
            ->route('koen.manual.form')
            ->with('success', '更新しました。');
    }


    //
    public function regist(
        SankaFormService $sankaFormService,
        KoenFormService $koenFormService,
        KoenPdfService $koenPdfService,
        ?int $id = null
    ) {
        $form = [];
        if ($id !== null) {
            $koenParticipant = KoenParticipant::with('participant')->findOrFail($id);

            $form = $koenParticipant->toArray();

            $form['uploadfile3'] = $koenPdfService->resolvePath(
                $koenParticipant,
                'uploadfile3'
            );

            $form['authors'] = KoenParticipantAuthor::where('koen_participant_id', $id)
                ->whereNull('deleted_at')
                ->orderBy('author_number')
                ->get()
                ->keyBy('author_number')
                ->toArray();

            $authors = collect($form['authors']);

            $form['presenter_index'] = $authors
                ->firstWhere('is_presenter', 1)['author_number'] ?? 1;

            $form['award_contact_index'] = $authors
                ->firstWhere('is_award_contact', 1)['author_number'] ?? 0;

            $form['affiliations'] = KoenParticipantAffiliation::where('koen_participant_id', $id)
                ->whereNull('deleted_at')
                ->orderBy('affiliation_number')
                ->get()
                ->keyBy('affiliation_number')
                ->toArray();

            $form['reception_number'] = substr(
                $koenParticipant->participant->reception_number,
                1,
                4
            );
        }
        $data = $koenFormService->getRegistFormData(
            $sankaFormService
        );

        $data['form'] = $form;

        return view('admin.koen.registform', $data);

    }


    public function koenRegists(
        Request $request,
        FileUploadService $uploadService,
        TemplateMailService $mailService,
        KoenFormService $koenFormService,
        KoenPdfService $koenPdfService,
    ) {
        $participantId = $request->session()->get('koen_participant_id');

        if (!$participantId ||
            !SankaParticipant::whereKey($participantId)->exists()) {
            return back()
                ->withErrors(['participant' => '参加者が確認できません。'])
                ->withInput();
        }

        $items = $koenFormService->validateRegist($request);

        $isUpdate = $koenFormService->saveRegist(
            $request,
            $participantId,
            $items,
            $uploadService
        );

        // 未処理のPDFに発表番号を印字
        $result = KoenUploadResult::whereHas(
            'koenParticipant',
            fn ($query) => $query->where('participant_id', $participantId)
        )->where(
            'status',
            KoenUploadResult::STATUS_PENDING
        )->first();

        if ($result) {
            $koenPdfService->process($result);
        }

        // ここに管理者・参加者へのメール送信処理

        $adminEmail = config('mail.admin_address');
        // メールアドレスのキーを取得
        $mailColumn = SankaFormItem::where('group_key', 'mail')
            ->where('name', 'like', 'add_column_%')
            ->value('name');

        $participantEmail = $mailColumn
            ? SankaParticipant::find($participantId)?->{$mailColumn}
            : null;

        $mailTypes = [
            'presentation_application' => 'presentation_mail',
        //    'manuscript_registration' => 'manuscript_mail',
        ];

        foreach ($mailTypes as $type => $checkboxName) {
            // 管理者には必ず送信
            $mailService->send($type, $adminEmail, $isUpdate, $participantId);

            // 参加者にはチェックされた場合のみ送信
            if ($request->boolean($checkboxName) && $participantEmail) {
                $mailService->send($type, $participantEmail, $isUpdate, $participantId);
            }
        }


        return back()->withInput()->with('success', '登録しました。');
    }

    /**
     * 講演番号用の設定値を取得
     */
    private function getKoenCodeSettings(): array
    {
        $types = ['koencode1', 'koencode2', 'koencode3'];

        $settings = Setting::whereIn('type', $types)
            ->orderBy('type')
            ->lockForUpdate()
            ->pluck('name_ja', 'type')
            ->all();

        foreach ($types as $type) {
            if (blank($settings[$type] ?? null)) {
                throw new \RuntimeException("設定がありません: {$type}");
            }
        }

        return $settings;
    }

}
