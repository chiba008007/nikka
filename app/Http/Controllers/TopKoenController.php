<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SankaParticipant;
use App\Services\KoenFormService;
use App\Services\SankaFormService;
use App\Services\FileUploadService;
use App\Models\KoenParticipant;
use App\Models\KoenParticipantAuthorOption;
use App\Services\TemplateMailService;
use App\Models\SankaFormItem;
use App\Models\KoenParticipantForm;
use App\Models\KoenParticipantAuthor;
use App\Models\KoenParticipantAffiliation;
use App\Services\LoginFormService;
use Illuminate\Support\Facades\Storage;
use App\Models\KoenUploadResult;
use App\Services\KoenPdfService;

class TopKoenController extends Controller
{
    //
    public function regist(
        KoenFormService $koenFormService,
        SankaFormService $sankaFormService
    ) {

        if (KoenParticipant::where(
            'participant_id',
            session('sanka_participant_id')
        )->exists()) {
            $message = KoenParticipantForm::where('page_type', 'koenform')
                ->where('name', 'samemessage')
                ->where('status', 1)
                ->firstOrFail();

            return redirect()->route('top.koen')
                ->with('koen_error_ja', $message->label_ja)
                ->with('koen_error_en', $message->label_en);
        }

        $data = $koenFormService->getRegistFormData($sankaFormService);

        $data['participant'] = SankaParticipant::findOrFail(
            session('sanka_participant_id')
        );
        $data['participantValues'] = $sankaFormService
            ->getParticipantValues($data['participant']);
        $data['form'] = session('koen_input', []);
        session(['koen_is_update' => false]);
        return view('guest.koen_regist', $data);
    }

    public function confirm(
        Request $request,
        KoenFormService $koenFormService,
        SankaFormService $sankaFormService
    ) {
        // 共通バリデーション
        $koenFormService->validateRegist($request);

        // 入力内容をセッションに保存
        $input = $request->except('_token');
        session(['koen_input' => $input]);

        // 共通フォームの設定情報を取得
        $data = $koenFormService->getRegistFormData(
            $sankaFormService
        );

        // ログイン済み参加者情報
        $data['participant'] = SankaParticipant::findOrFail(
            session('sanka_participant_id')
        );
        $data['participantValues'] = $sankaFormService
            ->getParticipantValues($data['participant']);

        $data['form'] = $input;

        return view('guest.koen_confirm', $data);
    }

    public function complete(
        Request $request,
        KoenFormService $koenFormService,
        FileUploadService $uploadService,
        TemplateMailService $mailService
    ) {
        $data = session('koen_input');

        if (!$data) {
            return redirect()->route('top.koen.regist');
        }

        $participantId = session('sanka_participant_id');

        // 重複登録チェック
        if (!session('koen_is_update', false)
            && KoenParticipant::where('participant_id', $participantId)->exists()) {
            $message = KoenParticipantForm::where('page_type', 'koenform')
                ->where('name', 'samemessage')
                ->where('status', 1)
                ->firstOrFail();

            session()->forget(['koen_input', 'koen_is_update']);
            return redirect()->route('top.koen')
                ->with('koen_error_ja', $message->label_ja)
                ->with('koen_error_en', $message->label_en);
        }

        // 確認済みの入力内容を復元
        $request->replace($data);

        // 入力チェック
        $items = $koenFormService->validateRegist($request);

        // 講演登録
        $isUpdate = $koenFormService->saveRegist(
            $request,
            $participantId,
            $items,
            $uploadService
        );


        // 参加者のメールアドレスを取得
        $mailColumn = SankaFormItem::where('group_key', 'mail')
            ->where('name', 'like', 'add_column_%')
            ->value('name');

        $participantEmail = $mailColumn
            ? SankaParticipant::find($participantId)?->{$mailColumn}
            : null;

        // 管理者への通知
        $mailService->send(
            'presentation_application',
            config('mail.admin_address'),
            $isUpdate,
            $participantId
        );

        // 参加者への通知
        if ($participantEmail) {
            $mailService->send(
                'presentation_application',
                $participantEmail,
                $isUpdate,
                $participantId
            );
        }

        // 二重登録防止
        session()->forget('koen_input');
        $koen = KoenParticipant::where('participant_id', $participantId)->firstOrFail();

        $finish = KoenParticipantAuthorOption::where('status', 1)
            ->whereIn('type', [
                'finishtitle',
                'finishform',
                'finishid',
                'finishnextbutton',
            ])
            ->get()
            ->keyBy('type');

        return view('guest.koen_complete', compact(
            'koen',
            'finish'
        ));
    }

    public function edit(
        KoenFormService $koenFormService,
        SankaFormService $sankaFormService
    ) {
        $data = $koenFormService->getRegistFormData($sankaFormService);

        $participant = SankaParticipant::findOrFail(
            session('sanka_participant_id')
        );

        $koen = KoenParticipant::where(
            'participant_id',
            $participant->id
        )->first();

        if (!$koen) {
            return redirect()->route('top.sanka.login', [
                'type' => 'koen_edit',
            ])->withErrors([
                'login_id' => app(LoginFormService::class)
                    ->getErrorMessage('koen_edit', ''),
            ]);
        }

        $form = $koen->toArray();

        $authors = KoenParticipantAuthor::where('koen_participant_id', $koen->id)
            ->whereNull('deleted_at')
            ->orderBy('author_number')
            ->get()
            ->keyBy('author_number');

        $form['authors'] = $authors->toArray();

        $form['presenter_index'] =
            $authors->firstWhere('is_presenter', 1)?->author_number ?? 1;

        $form['award_contact_index'] =
            $authors->firstWhere('is_award_contact', 1)?->author_number ?? 0;

        $form['affiliations'] = KoenParticipantAffiliation::where('koen_participant_id', $koen->id)
            ->whereNull('deleted_at')
            ->orderBy('affiliation_number')
            ->get()
            ->keyBy('affiliation_number')
            ->toArray();

        $data['participant'] = $participant;
        $data['participantValues'] = $sankaFormService
            ->getParticipantValues($participant);
        $data['form'] = session('koen_input', $form);
        session(['koen_is_update' => true]);
        return view('guest.koen_regist', $data);
    }

    public function pdf(KoenPdfService $koenPdfService)
    {
        $participant = SankaParticipant::findOrFail(
            session('sanka_participant_id')
        );

        $koen = KoenParticipant::where(
            'participant_id',
            $participant->id
        )->first();

        if (!$koen) {
            return redirect()->route('top.sanka.login', [
                'type' => 'koen_pdf',
            ])->withErrors([
                'login_id' => app(LoginFormService::class)
                    ->getErrorMessage('koen_pdf', ''),
            ]);
        }

        $form = KoenParticipantAuthorOption::where('type', 'like', 'manual%')
            ->get()
            ->keyBy('type');

        $koen->uploadfile3 = $koenPdfService->resolvePath(
            $koen,
            'uploadfile3'
        );

        return view('guest.koen_pdf', compact(
            'participant',
            'koen',
            'form'
        ));
    }

    public function pdfStore(
        Request $request,
        FileUploadService $uploadService,
        TemplateMailService $mailService,
        KoenPdfService $koenPdfService,
    ) {
        $koen = KoenParticipant::where(
            'participant_id',
            session('sanka_participant_id')
        )->firstOrFail();

        $lang = session('language', 'jp') === 'en'
            ? 'note_en' : 'note_ja';

        $messages = KoenParticipantAuthorOption::whereIn('type', [
            'manualflasherrormessage',
            'manualcopyerrormessage',
            'manualfileerrormessage',
        ])->pluck($lang, 'type');

        $request->validate([
            'uploadfile1' => 'nullable|file|mimes:ppt,pptx|max:10240',
            'uploadfile2' => 'nullable|file|mimes:pdf|max:10240',
            'uploadfile3' => 'nullable|file|mimes:pdf|max:10240',
        ], [
            'uploadfile1.*' => $messages['manualflasherrormessage'],
            'uploadfile2.*' => $messages['manualcopyerrormessage'],
            'uploadfile3.*' => $messages['manualfileerrormessage'],
        ]);
        $isUpdate = false;
        for ($i = 1; $i <= 3; $i++) {
            $field = "uploadfile{$i}";

            if ($request->hasFile($field)) {
                if (!empty($koen->{$field})) {
                    $isUpdate = true;
                }
                $koen->{$field} = $uploadService->upload(
                    $request->file($field),
                    "koen/upload{$i}",
                    "{$koen->announcenumber}-{$koen->koen_number}"
                );
            }
        }

        $koen->save();

        // 発表番号登録済みの予稿原稿を差し替えた場合
        if (
            filled($koen->announcenumber) &&
            $request->hasFile('uploadfile3')
        ) {
            $result = $koenPdfService->prepare($koen);
            $koenPdfService->process($result);
        }

        $participantId = $koen->participant_id;

        $mailColumn = SankaFormItem::where('group_key', 'mail')
            ->where('name', 'like', 'add_column_%')
            ->value('name');

        $participantEmail = $mailColumn
            ? SankaParticipant::find($participantId)?->{$mailColumn}
            : null;

        // 管理者への通知
        $mailService->send(
            'manuscript_registration',
            config('mail.admin_address'),
            $isUpdate,
            $participantId
        );

        // 参加者への通知
        if ($participantEmail) {
            $mailService->send(
                'manuscript_registration',
                $participantEmail,
                $isUpdate,
                $participantId
            );
        }

        return redirect()->route('top.koen.pdf')->with('pdf_success', true);
    }

    public function pdfDownload(
        string $file,
        KoenPdfService $koenPdfService
    ) {
        $koen = KoenParticipant::where(
            'participant_id',
            session('sanka_participant_id')
        )->firstOrFail();

        $path = $koenPdfService->resolvePath($koen, $file);

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404
        );

        return Storage::disk('local')->download($path);
    }

    public function pdfDelete(
        string $file,
        KoenPdfService $koenPdfService
    ) {
        $koen = KoenParticipant::where(
            'participant_id',
            session('sanka_participant_id')
        )->firstOrFail();

        $path = $koen->{$file};

        if ($path) {
            $koen->{$file} = null;
            $koen->save();

            Storage::disk('local')->delete($path);
            if ($file === 'uploadfile3') {
                $koenPdfService->remove($koen);
            }
        }

        return redirect()->route('top.koen.pdf');
    }

}
