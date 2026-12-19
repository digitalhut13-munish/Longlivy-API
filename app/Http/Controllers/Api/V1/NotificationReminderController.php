<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Notification\StoreNotificationReminderRequest;
use App\Http\Requests\Api\V1\Notification\UpdateNotificationReminderRequest;
use App\Http\Resources\NotificationReminderResource;
use App\Models\NotificationReminder;
use App\Services\Notification\NotificationReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationReminderController extends Controller
{
    public function __construct(
        private readonly NotificationReminderService $reminderService
    ) {}

    /**
     * Get the user's notification reminders.
     */
    public function index(Request $request): JsonResponse
    {
        $reminders = $this->reminderService->list(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification reminders retrieved successfully.',
            'data' => [
                'reminders' => NotificationReminderResource::collection(
                    $reminders
                ),
            ],
        ]);
    }

    /**
     * Create a notification reminder.
     */
    public function store(
        StoreNotificationReminderRequest $request
    ): JsonResponse {
        $reminder = $this->reminderService->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification reminder created successfully.',
            'data' => [
                'reminder' => new NotificationReminderResource($reminder),
            ],
        ], 201);
    }

    /**
     * Update a notification reminder.
     */
    public function update(
        UpdateNotificationReminderRequest $request,
        NotificationReminder $reminder
    ): JsonResponse {
        $this->authorize('update', $reminder);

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

        $reminder = $this->reminderService->update(
            $reminder,
            $data
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification reminder updated successfully.',
            'data' => [
                'reminder' => new NotificationReminderResource($reminder),
            ],
        ]);
    }

    /**
     * Delete a notification reminder.
     */
    public function destroy(
        NotificationReminder $reminder
    ): JsonResponse {
        $this->authorize('delete', $reminder);

        $this->reminderService->delete($reminder);

        return response()->json([
            'success' => true,
            'message' => 'Notification reminder deleted.',
        ]);
    }
}
