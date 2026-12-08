<?php

namespace App\Services;

use App\Models\KoenParticipantAuthorOption;
use App\Models\KoenParticipantForm;

class LoginFormService
{
    public function apply(array $data, string $type): array
    {
        $prefix = match ($type) {
            'koen_edit' => 'editlogin',
            'koen_pdf' => 'manuallogin',
            default => null,
        };

        $data['loginType'] = $type;
        $data['loginButton'] = null;

        if (!$prefix) {
            $button = KoenParticipantForm::where('page_type', 'login')
                ->where('name', 'loginbutton')
                ->where('status', 1)
                ->first();

            if ($button) {
                $data['loginButton'] = (object) [
                    'note_ja' => $button->label_ja,
                    'note_en' => $button->label_en,
                ];
            }

            return $data;
        }

        $options = KoenParticipantAuthorOption::where(
            'type',
            'like',
            $prefix . '%'
        )->get()->keyBy('type');

        $fields = [
            'login_form_title' => 'title',
            'login_form_descript' => 'explain',
            'login_form_login_id' => 'id',
            'login_form_login_password' => 'password',
            'back' => 'buttonback',
        ];

        foreach ($fields as $key => $suffix) {
            $option = $options->get($prefix . $suffix);

            if ($option) {
                $data['formItems'][$key]->label_ja = $option->note_ja;
                $data['formItems'][$key]->label_en = $option->note_en;
            }
        }

        $placeholders = [
            'login_form_login_id' => $prefix === 'editlogin'
                ? 'editloginidplaceholder'
                : 'manualloginplaceholder',
            'login_form_login_password' => $prefix . 'passwordplacdholder',
        ];

        foreach ($placeholders as $key => $name) {
            $option = $options->get($name);

            $data['formItems'][$key]->placeholder_ja = $option?->note_ja ?? '';
            $data['formItems'][$key]->placeholder_en = $option?->note_en ?? '';
        }

        $data['loginButton'] = $options->get($prefix . 'button');

        return $data;
    }

    public function getErrorMessage(
        string $type,
        string $default
    ): string {
        $name = match ($type) {
            'koen_edit' => 'editloginerrormessage',
            'koen_pdf' => 'manualloginerrormessage',
            default => null,
        };

        if (!$name) {
            return $default;
        }

        $column = session('language', 'jp') === 'en'
            ? 'note_en'
            : 'note_ja';

        return KoenParticipantAuthorOption::where('type', $name)
            ->value($column) ?? $default;
    }

    public function getLogoutButton(): ?KoenParticipantForm
    {
        return KoenParticipantForm::where('page_type', 'login')
            ->where('name', 'logoutbutton')
            ->where('status', 1)
            ->first();
    }

}
