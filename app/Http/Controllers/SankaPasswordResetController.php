<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SankaParticipant;
use App\Models\SankaFormItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class SankaPasswordResetController extends Controller
{
    public function request()
    {
        return view('guest.sanka_password_forgot');
    }

    public function send(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $column = SankaFormItem::where('group_key', 'mail')
            ->where('status', 1)
            ->value('name');

        abort_unless($column, 500);

        $participants = SankaParticipant::where('status', 1)
            ->where($column, $request->email)
            ->get();

        foreach ($participants as $participant) {
            $token = Str::random(64);

            DB::table('sanka_password_reset_tokens')->updateOrInsert(
                ['participant_id' => $participant->id],
                [
                    'token' => hash('sha256', $token),
                    'created_at' => now(),
                ]
            );

            $url = route('top.sanka.password.reset', [
                'token' => $token,
            ]);

            Mail::raw(
                "受付番号：{$participant->reception_number}\n"
                . "以下のURLから60分以内に再設定してください。\n{$url}",
                function ($message) use ($participant, $column) {
                    $message->to($participant->{$column})
                        ->subject('パスワード再設定');
                }
            );
        }

        return back()->with(
            'status',
            '登録済みの場合、再設定用メールが送信されます。'
        );
    }


    public function reset(string $token)
    {
        $record = DB::table('sanka_password_reset_tokens')
            ->where('token', hash('sha256', $token))
            ->where('created_at', '>=', now()->subMinutes(60))
            ->first();

        abort_unless(
            $record,
            403,
            '再設定用URLが無効、または有効期限が切れています。'
        );

        return view('guest.sanka_password_reset', [
            'token' => $token,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required|string|size:64',
            'password' => 'required|string|min:8|max:72|confirmed',
        ], [
            'token.required' => '再設定用URLが無効です。',
            'token.string' => '再設定用URLが無効です。',
            'token.size' => '再設定用URLが無効です。',
            'password.required' => 'パスワードを入力してください。',
            'password.string' => 'パスワードは文字列で入力してください。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
            'password.max' => 'パスワードは72文字以内で入力してください。',
            'password.confirmed' => '確認用パスワードが一致しません。',
        ]);

        $column = SankaFormItem::where('group_key', 'password')
            ->where('status', 1)
            ->where('name', 'like', 'add_column_%')
            ->value('name');

        abort_unless($column, 500);

        DB::transaction(function () use ($request, $column) {
            $record = DB::table('sanka_password_reset_tokens')
                ->where('token', hash('sha256', $request->token))
                ->where('created_at', '>=', now()->subMinutes(60))
                ->lockForUpdate()
                ->first();

            abort_unless($record, 403, '再設定用URLが無効です。');

            $participant = SankaParticipant::where('status', 1)
                ->findOrFail($record->participant_id);

            $participant->{$column} = Hash::make($request->password);
            $participant->save();

            DB::table('sanka_password_reset_tokens')
                ->where('participant_id', $participant->id)
                ->delete();
        });

        return redirect()->route('top.sanka.login', ['type' => 'top'])
            ->with('status', 'パスワードを変更しました。');
    }

}
