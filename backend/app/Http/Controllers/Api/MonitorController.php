<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Requests\UpdateMonitorRequest;
use App\Models\UserMonitor;
use App\Services\MonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitorController extends Controller
{
    public function __construct(
        private readonly MonitorService $monitorService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $monitors = $this->monitorService->listByUser($request->user());

        return response()->json([
            'data' => $monitors,
        ]);
    }

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $monitor = $this->monitorService->createMonitor(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Monitoramento criado com sucesso.',
            'data' => $monitor,
        ], 201);
    }

    public function update(UpdateMonitorRequest $request, UserMonitor $monitor): JsonResponse
    {
        if ($monitor->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Acesso negado.'], 403);
        }

        $updated = $this->monitorService->updateMonitor($monitor, $request->validated());

        return response()->json([
            'message' => 'Monitoramento atualizado com sucesso.',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, UserMonitor $monitor): JsonResponse
    {
        if ($monitor->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Acesso negado.'], 403);
        }

        $this->monitorService->deleteMonitor($monitor);

        return response()->json([
            'message' => 'Monitoramento removido com sucesso.',
        ]);
    }
}
