<?php

namespace App\Http\Controllers;

use App\Actions\ImportCardioAction;
use App\Enums\CardioType;
use App\Http\Requests\ImportCardioRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CardioImportController extends Controller
{
    public function create(Request $request): View
    {
        $request->validate(['sessionId' => ['nullable', 'ulid']]);
        $sessions = $request->user()->trainingSessions()->whereNotNull('started_at');

        if ($request->filled('sessionId')) {
            $sessions->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$request->input('sessionId')]);
        }

        return view('cardio-import.create', [
            'sessions' => $sessions->latest('started_at')->limit(30)->get(),
            'types' => CardioType::cases(),
        ]);
    }

    public function store(ImportCardioRequest $request, ImportCardioAction $import): RedirectResponse
    {
        $entry = $import->execute(
            $request->user(),
            $request->file('activity'),
            $request->enum('cardioType', CardioType::class),
            $request->validated('sessionId'),
        );

        $message = $entry->wasRecentlyCreated
            ? __('Cardio activity imported.')
            : __('This activity is already in your history. No changes were made.');

        return to_route('history.show', $entry->training_session_id)->with('cardioStatus', $message);
    }
}
