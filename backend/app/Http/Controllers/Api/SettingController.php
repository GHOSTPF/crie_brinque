<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->settings->parameters()->toArray(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $parameters = $this->settings->update($request->validated());

        return response()->json([
            'message' => 'Configurações atualizadas com sucesso.',
            'data' => $parameters->toArray(),
        ]);
    }
}
