<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SankaFormItem;
use App\Models\KoenParticipantForm;
use App\Models\KoenParticipantAuthorOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\KoenParticipant;
use App\Models\KoenParticipantAffiliation;
use App\Models\KoenParticipantAuthor;

class KoenFormService
{
    public function __construct(
        private KoenPdfService $koenPdfService
    ) {
    }

    public function getFormData(): array
    {
        $form = KoenParticipantForm::query()
            ->where('page_type', 'koenform')
            ->with([
                'options' => function ($query) {
                    $query->where('status', 1)
                        ->orderBy('sort_order');
                },
            ])
            ->orderBy('sort_order')
            ->get()
            ->keyBy('name');

        return [
            'form' => $form,
        ];
    }

    public function getRegistFormData(
        SankaFormService $sankaFormService
    ): array {

        $code = Setting::get()->keyBy('type');
        // 演題登録画面表示用入力フォーム
        $endai = $sankaFormService->formatLabels(
            SankaFormItem::where('endai_regist_flag', 1)
        ->whereNotIn('name', function ($query) {
            $query->selectRaw("CONCAT('title', SUBSTRING(name, 12))")
                ->from('sanka_form_items')
                ->where('group_key', 'password')
                ->where('name', 'like', 'add_column_%');
        })
        ->orderByRaw('CAST(SUBSTRING(name, 6) AS UNSIGNED)')
        ->get()
        );


        $koenFormItems = KoenParticipantForm::where('page_type', 'koenform')
            ->where('status', 1)
            ->where('name', 'regexp', '^add_column_([1-9]|[1-4][0-9]|50)$')
            ->with(['options' => function ($query) {
                $query->where('status', 1)->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();
        $koenFormItems = $sankaFormService->formatLabels($koenFormItems);

        // 説明文
        $description = KoenParticipantForm::where('page_type', 'koenform')
            ->where('status', 1)
            ->where('name', 'koen_form_descript')
            ->first();

        $authorOptions = KoenParticipantAuthorOption::where('status', 1)
        ->get()
        ->map(function ($item) {
            if (in_array($item->type, ['author_title', 'author_name'], true)) {
                $item->note_ja = new \Illuminate\Support\HtmlString(
                    str_replace(
                        '[必須]',
                        '<span class="required-label">必須</span>',
                        e($item->note_ja ?? '')
                    )
                );
            }
            return $item;
        })
        ->keyBy('type');

        $buttons = KoenParticipantForm::where('page_type', 'koenform')
            ->where('status', 1)
            ->whereIn('name', ['back', 'next', 'regist'])
            ->get()
            ->keyBy('name');

        return compact(
            'code',
            'endai',
            'koenFormItems',
            'description',
            'buttons',
            'authorOptions'
        );
    }
    public function validateRegist(Request $request)
    {
        // 既存のバリデーション処理を移動

        $items = KoenParticipantForm::where('page_type', 'koenform')
            ->where('status', 1)
            ->where('name', 'regexp', '^add_column_([1-9]|[1-4][0-9]|50)$')
            ->get();

        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($items as $item) {
            $required = (int) $item->required === 1;

            if ($item->enable_source_name) {
                $source = $items->firstWhere('name', $item->enable_source_name);

                $sourceValue = $source?->options()
                    ->where('status', 1)
                    ->where('label_ja', $item->enable_source_value)
                    ->value('value');

                $required = $required
                    && $sourceValue !== null
                    && (string) $request->input($item->enable_source_name) === (string) $sourceValue;
            }

            $rules[$item->name] = $required ? 'required' : 'nullable';

            $attributes[$item->name] = preg_replace(
                '/\[[^\]]*\]/u',
                '',
                $item->label_ja ?? $item->name
            );

            if ($item->error_message) {
                $messages["{$item->name}.required"] = $item->error_message;
            }
        }


        $request->validate([
            'uploadfile1' => 'nullable|file|max:10240',
            'uploadfile2' => 'nullable|file|max:10240',
            'uploadfile3' => 'nullable|file|max:10240',
        ]);


        $authorCount = (int) $request->input('author_count', 1);

        $authorLabels = KoenParticipantAuthorOption::query()
            ->where('status', 1)
            ->pluck('note_ja', 'type');

        $rules = array_merge($rules, [
            'author_count' => 'required|integer|between:1,10',
            'presenter_index' => "required|integer|between:1,{$authorCount}",
            'award_contact_index' => "required|integer|between:1,{$authorCount}",
        ]);

        $authorFields = [
            'family_name_ja' => 'author_speak_ja_sei',
            'given_name_ja' => 'author_speak_ja_mei',
            'given_name_en' => 'author_speak_en_sei',
            'family_name_en' => 'author_speak_en_mei',
            'affiliation_numbers' => 'author_connect_number',
        ];
        $affiliationCount = (int) $request->input('affiliation_count', 1);
        for ($i = 1; $i <= $authorCount; $i++) {
            foreach ($authorFields as $field => $type) {
                $key = "authors.{$i}.{$field}";

                $rules[$key] = $field === 'affiliation_numbers'
                    ? [
                        'required',
                        function ($attribute, $value, $fail) use ($affiliationCount) {
                            foreach (explode(',', $value) as $number) {
                                if (!ctype_digit($number)
                                    || (int) $number < 1
                                    || (int) $number > $affiliationCount) {
                                    $fail("所属番号に誤りがあります。");
                                    return;
                                }
                            }
                        }
                    ]
                    : 'required';
                $attributes[$key] = "著者{$i}の"
                    . $authorLabels->get($type, $field);
            }
        }

        $request->validate(
            $rules,
            array_merge([
                'required' => ':attributeは必須です。',
                'integer' => ':attributeは数値で入力してください。',
                'between' => ':attributeの値が範囲外です。',
            ], $messages),
            array_merge([
                'author_count' => '著者数',
                'presenter_index' => '発表者',
                'award_contact_index' => '連絡担当者',
            ], $attributes)
        );

        return $items;
    }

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

    public function saveRegist(
        Request $request,
        int $participantId,
        $items,
        FileUploadService $uploadService
    ): bool {

        try {
            $isUpdate = DB::transaction(function () use (
                $request,
                $participantId,
                $items,
                $uploadService
            ) {
                DB::statement('SET @koen_operation_id = UUID()');
                // 講演番号の設定を取得
                $codes = $this->getKoenCodeSettings();

                $prefix = $codes['koencode1'];
                $suffix = $codes['koencode2'] . '-' . $codes['koencode3'];

                // 最新の講演番号を取得
                $lastNumber = DB::table('koen_participants')
                    ->where('koen_number', 'like', "{$prefix}%-{$suffix}")
                    ->orderByDesc('id')
                    ->value('koen_number');

                $serial = 1;

                if ($lastNumber !== null) {
                    $head = explode('-', $lastNumber, 2)[0];
                    $serial = (int) substr($head, strlen($prefix)) + 1;
                }

                $koenNumber = $prefix
                    . str_pad((string) $serial, 4, '0', STR_PAD_LEFT)
                    . '-' . $suffix;

                $koen = KoenParticipant::firstOrNew([
                    'participant_id' => $participantId,
                ]);

                $wasUpdate = $koen->exists;

                if (!$koen->exists) {
                    $koen->koen_number = $koenNumber;
                }
                $koen->status = 1;

                foreach ($items as $item) {
                    $value = $request->input($item->name);

                    $koen->{$item->name} = is_array($value)
                        ? json_encode($value, JSON_UNESCAPED_UNICODE)
                        : $value;
                }

                $koen->othertext = $request->input('othertext');

                $koen->announcenumber = $request->input('announcenumber');
                $numberChanged = $koen->isDirty('announcenumber');
                $koen->save();

                // アップロードファイルを保存
                for ($i = 1; $i <= 3; $i++) {
                    $field = "uploadfile{$i}";

                    if ($request->hasFile($field)) {
                        $path = $request->file($field)
                            ->store("koen/{$koen->id}", 'local');

                        $koen->{$field} = $path;
                    }
                }

                $koen->save();


                for ($i = 1; $i <= 3; $i++) {
                    $field = "uploadfile{$i}";

                    if ($request->hasFile($field)) {
                        $koen->{$field} = $uploadService->upload(
                            $request->file($field),
                            "koen/upload{$i}",
                            "{$koen->announcenumber}-{$koen->koen_number}"
                        );
                    }
                }

                $koen->save();
                if (
                    filled($koen->announcenumber) &&
                    ($numberChanged || $request->hasFile('uploadfile3'))
                ) {
                    $this->koenPdfService->prepare($koen);
                }
                // 既存の所属機関を論理削除
                KoenParticipantAffiliation::where('koen_participant_id', $koen->id)
                    ->whereNull('deleted_at')
                    ->update(['deleted_at' => now()]);

                // 既存の著者名を論理削除
                KoenParticipantAuthor::where('koen_participant_id', $koen->id)
                    ->whereNull('deleted_at')
                    ->update(['deleted_at' => now()]);


                // 所属機関を保存
                foreach ($request->input('affiliations', []) as $number => $row) {
                    KoenParticipantAffiliation::create([
                        'koen_participant_id' => $koen->id,
                        'affiliation_number' => (int) $number,
                        'organization' => $row['organization'] ?? null,
                        'department' => $row['department'] ?? null,
                        'short_name' => $row['short_name'] ?? null,
                        'english' => $row['english'] ?? null,
                        'english_short' => $row['english_short'] ?? null,
                    ]);
                }

                // 著者名を保存
                foreach ($request->input('authors', []) as $number => $row) {
                    KoenParticipantAuthor::create([
                        'koen_participant_id' => $koen->id,
                        'author_number' => (int) $number,
                        'is_presenter' => (int) $request->input('presenter_index') === (int) $number,
                        'is_award_contact' => (int) $request->input('award_contact_index') === (int) $number,
                        'family_name_ja' => $row['family_name_ja'] ?? null,
                        'given_name_ja' => $row['given_name_ja'] ?? null,
                        'given_name_en' => $row['given_name_en'] ?? null,
                        'family_name_en' => $row['family_name_en'] ?? null,
                        'affiliation_numbers' => $row['affiliation_numbers'] ?? null,
                    ]);
                }

                return $wasUpdate;

            });
        } finally {
            DB::statement('SET @koen_operation_id = NULL');
        }

        return $isUpdate;
    }

}
