<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BodyFat\StoreBodyFatLogRequest;
use App\Http\Requests\Api\V1\BodyFat\UpdateBodyFatLogRequest;
use App\Http\Resources\BodyFatLogResource;
use App\Models\BodyFatLog;
use App\Services\Weight\WeightService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BodyFatLogController extends Controller
{
    public function __construct(
        private readonly WeightService $weightService
    ) {
    }

    /**
     * List body fat entries.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:365'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $request->user()->bodyFatLogs()
            ->orderBy('logged_at')
            ->orderBy('id');

        if (isset($filters['from']) && $filters['from'] !== null) {
            $logs->whereDate('logged_at', '>=', $filters['from']);
        }

        if (isset($filters['to']) && $filters['to'] !== null) {
            $logs->whereDate('logged_at', '<=', $filters['to']);
        }

        $perPage = (int) ($filters['per_page'] ?? $filters['limit'] ?? 50);

        $logs = $logs->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Body fat entries retrieved successfully.',
            'data' => [
                'body_fat_logs' => BodyFatLogResource::collection(
                    $logs->items()
                ),
                'meta' => [
                    'current_page' => $logs->currentPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                    'last_page' => $logs->lastPage(),
                ],
            ],
        ]);
    }

    /**
     * Log a body fat entry.
     */
    public function store(
        StoreBodyFatLogRequest $request
    ): JsonResponse {
        $data = $request->validated();

        $timezone = $request->user()->profile?->timezone() ?? 'UTC';

        if (isset($data['logged_at'])) {
            $data['logged_at'] = Carbon::parse($data['logged_at'])->copy()->utc();
        } else {
            $data['logged_at'] = Carbon::now($timezone)->copy()->utc();
        }

        $log = $request->user()->bodyFatLogs()->create(
            $data
        );

        return response()->json([
            'success' => true,
            'message' => 'Body fat entry saved successfully.',
            'data' => [
                'body_fat_log' => new BodyFatLogResource($log),
            ],
        ], 201);
    }

    /**
     * Get a body fat entry.
     */
    public function show(
        Request $request,
        BodyFatLog $bodyFatLog
    ): JsonResponse {
        $this->authorize('view', $bodyFatLog);

        return response()->json([
            'success' => true,
            'message' => 'Body fat entry retrieved successfully.',
            'data' => [
                'body_fat_log' => new BodyFatLogResource($bodyFatLog),
            ],
        ]);
    }

    /**
     * Update a body fat entry.
     */
    public function update(
        UpdateBodyFatLogRequest $request,
        BodyFatLog $bodyFatLog
    ): JsonResponse {
        $this->authorize('update', $bodyFatLog);

        $data = $request->validated();

        if ($data === []) {
            return response()->json([
                'success' => false,
                'message' => 'No updatable fields received.',
                'errors' => [
                    'body' => [
                        'Send the payload as JSON with '
                        .'Content-Type: application/json. Note that '
                        .'multipart/form-data is not supported for PUT.',
                    ],
                ],
            ], 422);
        }

        if (isset($data['logged_at'])) {
            $data['logged_at'] = Carbon::parse($data['logged_at'])->copy()->utc();
        }

        $bodyFatLog->fill($data);
        $bodyFatLog->save();

        return response()->json([
            'success' => true,
            'message' => 'Body fat entry updated successfully.',
            'data' => [
                'body_fat_log' => new BodyFatLogResource($bodyFatLog),
            ],
        ]);
    }

    /**
     * Delete a body fat entry.
     */
    public function destroy(
        Request $request,
        BodyFatLog $bodyFatLog
    ): JsonResponse {
        $this->authorize('delete', $bodyFatLog);

        $bodyFatLog->delete();

        return response()->json([
            'success' => true,
            'message' => 'Body fat entry deleted successfully.',
        ]);
    }
}
