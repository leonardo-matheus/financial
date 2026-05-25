<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PluggyTokenExpiredException;
use App\Exceptions\PluggyTokenMissingException;
use App\Http\Controllers\Controller;
use App\Services\PluggyBridgeFactory;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PluggySyncController extends Controller
{
    public function store(
        PluggyBridgeFactory $factory,
        SyncService $syncService,
    ): JsonResponse {
        $user = Auth::user();

        try {
            $bridge = $factory->for($user);
            $result = $syncService->syncAll($user, $bridge);
        } catch (PluggyTokenMissingException $e) {
            return response()->json(['error' => $e->getMessage()], 412);
        } catch (PluggyTokenExpiredException $e) {
            return response()->json(['error' => $e->getMessage()], 401);
        }

        return response()->json($result);
    }
}
