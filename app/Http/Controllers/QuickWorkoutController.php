<?php

namespace App\Http\Controllers;

use App\Actions\StoreQuickWorkoutAction;
use App\Http\Requests\StoreQuickWorkoutRequest;
use App\Repositories\WorkoutCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickWorkoutController extends Controller
{
    public function index(Request $request, WorkoutCatalogue $catalogue): JsonResponse
    {
        return response()->json([
            'userId' => $request->user()->id,
            'csrfToken' => $request->session()->token(),
            ...$catalogue->forUser($request->user()),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(StoreQuickWorkoutRequest $request, StoreQuickWorkoutAction $store): JsonResponse
    {
        $session = $store->execute($request->user(), $request->validated());

        return response()->json([
            'sessionId' => $session->id,
            'clientId' => $session->client_id,
        ], $session->wasRecentlyCreated ? 201 : 200);
    }
}
