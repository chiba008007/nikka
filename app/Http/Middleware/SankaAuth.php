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

            return redirect()->route('top.sanka.login');
        }

        return $next($request);
    }
}
