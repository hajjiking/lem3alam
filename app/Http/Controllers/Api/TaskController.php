<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Models\NearbyTaskSetting;
use App\Models\Task;
use App\Models\TaskApplication;
use App\Services\NearbyTaskService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TaskController extends Controller
{
    protected TaskService $taskService;
    protected NearbyTaskService $nearbyTaskService;

    public function __construct(TaskService $taskService, NearbyTaskService $nearbyTaskService)
    {
        $this->taskService = $taskService;
        $this->nearbyTaskService = $nearbyTaskService;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication is required to view tasks.',
            ], 403);
        }

        $filters = $request->all();
        $perPage = (int) $request->input('per_page', 15);

        $tasks = $this->taskService->search($filters, $perPage);

        return response()->json([
            'success' => true,
            'data' => $tasks,
        ]);
    }

    public function show(Request $request, Task $task)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication is required to view tasks.',
            ], 403);
        }

        if (! $task->canBeViewedBy($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to view this task.',
            ], 403);
        }

        $task->load(['client', 'category', 'assignedTasker']);

        if ($task->client_id === $user->id) {
            $task->load(['applications.tasker']);
        }

        return response()->json([
            'success' => true,
            'data' => $task,
        ]);
    }

    public function nearby(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->isTasker()) {
            return response()->json([
                'success' => false,
                'message' => 'Only taskers can view nearby tasks.',
            ], 403);
        }

        $settings = NearbyTaskSetting::current();
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'saved_only' => ['nullable', 'boolean'],
        ]);

        $tasks = $this->nearbyTaskService->searchForTasker($user, $data);

        return response()->json([
            'success' => true,
            'data' => $tasks,
            'meta' => [
                'settings' => [
                    'default_radius_km' => $settings->default_radius_km,
                    'min_radius_km' => $settings->min_radius_km,
                    'max_radius_km' => $settings->max_radius_km,
                    'refresh_interval_minutes' => $settings->refresh_interval_minutes,
                    'notification_min_urgency' => $settings->notification_min_urgency,
                    'notifications_enabled' => (bool) $settings->notifications_enabled,
                ],
            ],
        ]);
    }

    public function saveNearbyTask(Request $request, Task $task)
    {
        $user = $request->user();
        if (! $user || ! $user->isTasker()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $this->nearbyTaskService->saveTask($user, $task);

        return response()->json(['success' => true, 'message' => 'Task saved for later.']);
    }

    public function unsaveNearbyTask(Request $request, Task $task)
    {
        $user = $request->user();
        if (! $user || ! $user->isTasker()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $this->nearbyTaskService->unsaveTask($user, $task);

        return response()->json(['success' => true, 'message' => 'Saved task removed.']);
    }

    public function dismissNearbyTask(Request $request, Task $task)
    {
        $user = $request->user();
        if (! $user || ! $user->isTasker()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $this->nearbyTaskService->dismissTask($user, $task);

        return response()->json(['success' => true, 'message' => 'Task dismissed.']);
    }

    public function store(StoreTaskRequest $request)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->isClient()) {
            return response()->json([
                'success' => false,
                'message' => 'Only clients can create tasks.',
            ], 403);
        }

        $images = $request->file('images');
        $count = is_array($images) ? count($images) : ($images ? 1 : 0);
        Log::info('API task create request received', [
            'user_id' => Auth::id(),
            'has_images' => $request->hasFile('images'),
            'images_count' => $count,
            'files_keys' => array_keys($request->allFiles()),
            'content_type' => $request->header('content-type'),
        ]);

        $task = $this->taskService->createTask(
            $request->validated(),
            $images
        );

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => $task,
        ], 201);
    }

    public function update(StoreTaskRequest $request, Task $task)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->isClient() || $task->client_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $images = $request->file('images');
        $count = is_array($images) ? count($images) : ($images ? 1 : 0);
        Log::info('API task update request received', [
            'user_id' => Auth::id(),
            'task_id' => $task->id,
            'has_images' => $request->hasFile('images'),
            'images_count' => $count,
            'files_keys' => array_keys($request->allFiles()),
            'content_type' => $request->header('content-type'),
        ]);

        $task = $this->taskService->updateTask(
            $task,
            $request->validated(),
            $images
        );

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => $task,
        ]);
    }

    public function destroy(Task $task)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->isClient() || $task->client_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully',
        ]);
    }

    public function apply(ApplyTaskRequest $request, Task $task)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->isTasker()) {
            return response()->json([
                'success' => false,
                'message' => 'Only taskers can apply to tasks.',
            ], 403);
        }

        // Check if user already applied
        $existingApplication = TaskApplication::where('task_id', $task->id)
            ->where('tasker_id', Auth::id())
            ->first();

        if ($existingApplication) {
            return response()->json([
                'success' => false,
                'message' => 'You have already applied to this task',
            ], 409);
        }

        // Check if task is still open
        if ($task->status !== 'open') {
            return response()->json([
                'success' => false,
                'message' => 'This task is no longer accepting applications',
            ], 409);
        }

        $application = $this->taskService->submitApplication($task, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully',
            'data' => $application,
        ], 201);
    }

    public function myTasks(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication is required to view your tasks.',
            ], 403);
        }

        if (! $user->isClient() && ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only clients can view their private task list.',
            ], 403);
        }

        $data = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $perPage = (int) ($data['per_page'] ?? 15);

        $tasks = Task::where('client_id', $user->id)
            ->with(['category', 'applications.tasker', 'assignedTasker'])
            ->when(
                isset($data['category_id']),
                fn ($query) => $query->where('category_id', $data['category_id'])
            )
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $tasks,
        ]);
    }

    public function myApplications(Request $request)
    {
        $perPage = (int) $request->input('per_page', 15);

        $applications = TaskApplication::where('tasker_id', Auth::id())
            ->with(['task.client', 'task.category'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $applications,
        ]);
    }

    public function acceptApplication(TaskApplication $application)
    {
        $task = Task::findOrFail($application->task_id);

        if ($task->client_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($task->status !== 'open') {
            return response()->json(['success' => false, 'message' => 'Task is not open'], 400);
        }

        $task->update(['status' => 'assigned', 'assigned_tasker_id' => $application->tasker_id]);
        $application->update(['status' => 'accepted']);

        // Reject other applications?
        // TaskApplication::where('task_id', $task->id)->where('id', '!=', $application->id)->update(['status' => 'rejected']);

        return response()->json(['success' => true, 'message' => 'Application accepted']);
    }

    public function rejectApplication(TaskApplication $application)
    {
        $task = Task::findOrFail($application->task_id);

        if ($task->client_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $application->update(['status' => 'rejected']);

        return response()->json(['success' => true, 'message' => 'Application rejected']);
    }
}
