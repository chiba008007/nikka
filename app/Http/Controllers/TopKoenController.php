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

class TopKoenController extends Controller
{
    //
    public function regist(
        KoenFormService $koenFormService,
        SankaFormService $sankaFormService
    ) {
        $data = $koenFormService->getRegistFormData($sankaFormService);

        $data['participant'] = SankaParticipant::findOrFail(
            session('sanka_participant_id')
        );
        $data['participantValues'] = $sankaFormService
            ->getParticipantValues($data['participant']);
        $data['form'] = session('koen_input', []);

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

}
