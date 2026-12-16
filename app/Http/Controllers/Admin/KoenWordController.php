<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KoenParticipantForm;
use App\Services\KoenWordService;

class KoenWordController extends Controller
{
    //
    public function index()
    {
        $presentationTypes = KoenParticipantForm::where('page_type', 'koenform')
            ->where('name', config('form.koen.presentation_type'))
            ->where('status', 1)
            ->firstOrFail()
            ->options()
            ->where('status', 1)
            ->orderBy('sort_order')
            ->get();

        return view('admin.koen.word', compact('presentationTypes'));
    }

    public function download(
        Request $request,
        KoenWordService $service
    ) {
        $validated = $request->validate([
            'output_type' => 'required|in:poster,abstract_ja,abstract_en',
            'presentation_type' => 'required|string',
        ]);

        $filePath = $service->createWord(
            $validated['output_type'],
            $validated['presentation_type']
        );

        $fileName = $service->getFileName(
            $validated['output_type'],
            $validated['presentation_type']
        );

        return response()->download(
            $filePath,
            $fileName
        )->deleteFileAfterSend(true);
    }

}
