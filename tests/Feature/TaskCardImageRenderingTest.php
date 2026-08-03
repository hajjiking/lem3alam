<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskCardImageRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_primary_image_url_accessor_supports_relative_and_absolute_paths(): void
    {
        $relativeTask = Task::factory()->make([
            'images' => ['task_images/example-photo.jpg'],
        ]);

        $absoluteTask = Task::factory()->make([
            'images' => ['https://cdn.example.com/tasks/example-photo.jpg'],
        ]);

        $emptyTask = Task::factory()->make([
            'images' => [],
        ]);

        $this->assertSame(Storage::url('task_images/example-photo.jpg'), $relativeTask->primary_image_url);
        $this->assertSame('https://cdn.example.com/tasks/example-photo.jpg', $absoluteTask->primary_image_url);
        $this->assertNull($emptyTask->primary_image_url);
    }

    public function test_home_and_tasker_task_listing_render_lazy_loaded_task_images(): void
    {
        $task = $this->createTaskWithPhoto();
        $tasker = User::factory()->tasker()->create();

        $homeResponse = $this->get(route('home', ['locale' => 'ar']));
        $homeResponse->assertOk();
        $homeResponse->assertSee('task-card-media', false);
        $homeResponse->assertSee('task-card-media__placeholder', false);
        $homeResponse->assertSee('task-card-media__image', false);
        $homeResponse->assertSee('loading="lazy"', false);
        $homeResponse->assertSee('decoding="async"', false);
        $homeResponse->assertSee('onerror="this.remove()"', false);
        $homeResponse->assertSee($task->primary_image_url, false);

        $tasksResponse = $this->actingAs($tasker)->get(route('tasks.index', ['locale' => 'ar']));
        $tasksResponse->assertOk();
        $tasksResponse->assertSee('task-card-media', false);
        $tasksResponse->assertSee('task-card-media__placeholder', false);
        $tasksResponse->assertSee('task-card-media__image', false);
        $tasksResponse->assertSee('loading="lazy"', false);
        $tasksResponse->assertSee('decoding="async"', false);
        $tasksResponse->assertSee('onerror="this.remove()"', false);
        $tasksResponse->assertSee($task->primary_image_url, false);
    }

    public function test_category_task_cards_render_lazy_loaded_task_images(): void
    {
        $task = $this->createTaskWithPhoto();
        $category = $task->category()->firstOrFail();

        $response = $this->view('categories.show', [
            'category' => $category,
            'tasks' => Task::with(['client', 'category'])
                ->where('category_id', $category->id)
                ->where('status', 'open')
                ->paginate(12),
            'subcategories' => collect(),
        ]);

        $response->assertSee('task-card-media', false);
        $response->assertSee('task-card-media__placeholder', false);
        $response->assertSee('task-card-media__image', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('decoding="async"', false);
        $response->assertSee('onerror="this.remove()"', false);
        $response->assertSee($task->primary_image_url, false);
    }

    public function test_authenticated_task_card_pages_render_task_images(): void
    {
        $client = User::factory()->client()->create();
        $task = $this->createTaskWithPhoto([
            'client_id' => $client->id,
        ]);

        foreach ([
            route('tasks.my', ['locale' => 'ar']),
            route('dashboard.client', ['locale' => 'ar']),
        ] as $url) {
            $response = $this->actingAs($client)->get($url);

            $response->assertOk();
            $response->assertSee('task-card-media', false);
            $response->assertSee('task-card-media__placeholder', false);
            $response->assertSee('task-card-media__image', false);
            $response->assertSee('loading="lazy"', false);
            $response->assertSee('decoding="async"', false);
            $response->assertSee('onerror="this.remove()"', false);
            $response->assertSee($task->primary_image_url, false);
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTaskWithPhoto(array $overrides = []): Task
    {
        $category = $overrides['category_id'] ?? Category::factory()->create()->id;
        $client = $overrides['client_id'] ?? User::factory()->client()->create()->id;

        return Task::factory()->create(array_merge([
            'client_id' => $client,
            'category_id' => $category,
            'images' => ['task_images/example-photo.jpg'],
            'status' => 'open',
        ], $overrides));
    }
}
