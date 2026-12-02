<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SankaParticipant;
use App\Models\KoenParticipant;
use App\Models\Banner;

class HomeController extends Controller
{
    //

    public function index()
    {

        $sankaCount = SankaParticipant::count();

        $koenCount = KoenParticipant::where('status', 1)->count();

        $manualCount = KoenParticipant::where('status', 1)
            ->whereNotNull('uploadfile1')
            ->where('uploadfile1', '!=', '')
            ->count();

        $bannerCount = Banner::count();

        return view('dashboard', compact(
            'sankaCount',
            'koenCount',
            'manualCount',
            'bannerCount'
        ));
    }
}
