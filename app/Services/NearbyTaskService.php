<?php

namespace App\Services;

use App\Models\NearbyTaskSetting;
use App\Models\Review;
use App\Models\Task;
use App\Models\TaskerTaskPreference;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

class NearbyTaskService
{
    public function settings(): NearbyTaskSetting
    {
        return NearbyTaskSetting::current();
    }

    public function searchForTasker(User $tasker, array $filters = []): LengthAwarePaginator
    {
        $settings = $this->settings();

        if (! $tasker->isTasker() || ! $tasker->available) {
            return new Paginator([], 0, max(1, (int) ($filters['per_page'] ?? 15)), 1);
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 15)));
        $radius = (int) round((float) ($filters['radius'] ?? $settings->default_radius_km));
        $radius = max($settings->min_radius_km, min($settings->max_radius_km, $radius));

        $centerLat = $filters['latitude'] ?? $tasker->latitude;
        $centerLng = $filters['longitude'] ?? $tasker->longitude;
        if ($centerLat === null || $centerLng === null) {
            return new Paginator([], 0, $perPage, $page);
        }

        $skillNames = $this->taskerSkillNames($tasker);
        $categoryIds = $this->taskerCategoryIds($tasker);
        $savedOnly = filter_var($filters['saved_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $distanceSql = '(6371 * acos(cos(radians(?)) * cos(radians(tasks.latitude)) * cos(radians(tasks.longitude) - radians(?)) + sin(radians(?)) * sin(radians(tasks.latitude))))';
        $urgencySql = "case tasks.urgency when 'high' then 0 when 'medium' then 1 else 2 end";

        $query = Task::query()
            ->with(['client:id,name,rating', 'category:id,name_ar,name_en,name_translations'])
            ->withCount('applications')
            ->select('tasks.*')
            ->selectRaw("$distanceSql as distance_km", [$centerLat, $centerLng, $centerLat])
            ->leftJoin('tasker_task_preferences as ttp', function ($join) use ($tasker) {
                $join->on('ttp.task_id', '=', 'tasks.id')
                    ->where('ttp.tasker_id', '=', $tasker->id);
            })
            ->where('tasks.status', 'open')
            ->whereNull('tasks.assigned_tasker_id')
            ->where('tasks.is_remote', false)
            ->whereNotNull('tasks.latitude')
            ->whereNotNull('tasks.longitude')
            ->where('tasks.client_id', '!=', $tasker->id)
            ->whereNull('ttp.dismissed_at')
            ->whereDoesntHave('applications', function ($q) use ($tasker) {
                $q->where('tasker_id', $tasker->id);
            })
            ->havingRaw("$distanceSql <= ?", [$centerLat, $centerLng, $centerLat, $radius]);

        if (! empty($categoryIds)) {
            $query->whereIn('tasks.category_id', $categoryIds);
        }

        if (! empty($skillNames)) {
            $query->where(function ($q) use ($skillNames) {
                $q->whereNull('tasks.required_skills');
                foreach ($skillNames as $skillName) {
                    $q->orWhereJsonContains('tasks.required_skills', $skillName);
                }
            });
        }

        if ($savedOnly) {
            $query->where('ttp.is_saved', true);
        }

        $tasks = $query
            ->orderBy('distance_km')
            ->orderByRaw($urgencySql)
            ->orderBy('tasks.created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $clientIds = collect($tasks->items())
            ->pluck('client_id')
            ->filter()
            ->unique()
            ->values();

        $clientRatings = $this->clientRatings($clientIds);
        $preferences = $this->preferencesFor($tasker, collect($tasks->items())->pluck('id'));

        $tasks->getCollection()->transform(function (Task $task) use ($clientRatings, $preferences) {
            $pref = $preferences->get($task->id);
            $task->setAttribute('distance_km', round((float) ($task->distance_km ?? 0), 2));
            $task->setAttribute('client_rating', (float) ($clientRatings[$task->client_id] ?? 0));
            $task->setAttribute('is_saved', (bool) ($pref?->is_saved ?? false));
            return $task;
        });

        return $tasks;
    }

    public function saveTask(User $tasker, Task $task): TaskerTaskPreference
    {
        return TaskerTaskPreference::query()->updateOrCreate(
            ['tasker_id' => $tasker->id, 'task_id' => $task->id],
            ['is_saved' => true, 'dismissed_at' => null]
        );
    }

    public function unsaveTask(User $tasker, Task $task): void
    {
        TaskerTaskPreference::query()
            ->where('tasker_id', $tasker->id)
            ->where('task_id', $task->id)
            ->update(['is_saved' => false]);
    }

    public function dismissTask(User $tasker, Task $task): TaskerTaskPreference
    {
        return TaskerTaskPreference::query()->updateOrCreate(
            ['tasker_id' => $tasker->id, 'task_id' => $task->id],
            ['dismissed_at' => now()]
        );
    }

    /**
     * @return array<int, float>
     */
    private function clientRatings(Collection $clientIds): array
    {
        if ($clientIds->isEmpty()) {
            return [];
        }

        return Review::query()
            ->approved()
            ->whereIn('reviewee_id', $clientIds->all())
            ->selectRaw('reviewee_id, avg(rating) as avg_rating')
            ->groupBy('reviewee_id')
            ->pluck('avg_rating', 'reviewee_id')
            ->map(fn ($rating) => round((float) $rating, 2))
            ->all();
    }

    /**
     * @return Collection<int, TaskerTaskPreference>
     */
    private function preferencesFor(User $tasker, Collection $taskIds): Collection
    {
        if ($taskIds->isEmpty()) {
            return collect();
        }

        return TaskerTaskPreference::query()
            ->where('tasker_id', $tasker->id)
            ->whereIn('task_id', $taskIds->all())
            ->get()
            ->keyBy('task_id');
    }

    /**
     * @return list<string>
     */
    private function taskerSkillNames(User $tasker): array
    {
        $names = $tasker->skills()
            ->pluck('skills.name')
            ->filter()
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $fallback = collect($tasker->skills ?? [])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return ! empty($names) ? $names : $fallback;
    }

    /**
     * @return list<int>
     */
    private function taskerCategoryIds(User $tasker): array
    {
        return $tasker->skills()
            ->pluck('skills.category_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
