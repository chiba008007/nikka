<?php

namespace App\Http\Middleware;

use App\Models\SankaParticipant;
use Closure;
use Illuminate\Http\Request;

class SankaAuth
{
    public function handle(Request $request, Closure $next)
    {
        $participant = SankaParticipant::where('status', 1)
            ->find(session('sanka_participant_id'));

        if (!$participant) {
            session()->forget('sanka_participant_id');

            $type = match ($request->route()->getName()) {
                'top.koen.edit' => 'koen_edit',
                'top.koen.pdf' => 'koen_pdf',
                default => 'sanka',
            };

            return redirect()->route('top.sanka.login', [
                'type' => $type,
            ]);
        }

        return $next($request);
    }
}
