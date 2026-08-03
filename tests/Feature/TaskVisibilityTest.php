<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskVisibilityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_is_redirected_away_from_task_listing(): void
    {
        $response = $this->get(localized_route('tasks.index'));

        $response->assertRedirect(localized_route('login'));
    }

    #[Test]
    public function client_only_sees_their_own_tasks_on_task_listing(): void
    {
        $client = User::factory()->client()->create();
        $ownedTask = Task::factory()->create([
            'client_id' => $client->id,
            'title' => 'Owned client task',
        ]);
        $otherTask = Task::factory()->create([
            'title' => 'Other client task',
        ]);

        $response = $this->actingAs($client)->get(localized_route('tasks.index'));

        $response->assertOk();
        $response->assertSee($ownedTask->title);
        $response->assertDontSee($otherTask->title);
    }

    #[Test]
    public function tasker_only_sees_published_open_tasks_on_task_listing(): void
    {
        $tasker = User::factory()->tasker()->create();
        $openTask = Task::factory()->create([
            'title' => 'Open published task',
            'status' => 'open',
        ]);
        $assignedTask = Task::factory()->create([
            'title' => 'Assigned task',
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($tasker)->get(localized_route('tasks.index'));

        $response->assertOk();
        $response->assertSee($openTask->title);
        $response->assertDontSee($assignedTask->title);
    }

    #[Test]
    public function client_cannot_view_another_clients_task_detail(): void
    {
        $client = User::factory()->client()->create();
        $otherTask = Task::factory()->create();

        $response = $this->actingAs($client)->get(localized_route('tasks.show', $otherTask->id));

        $response->assertRedirect(localized_route('tasks.my'));
    }

    #[Test]
    public function tasker_can_view_published_task_detail(): void
    {
        $tasker = User::factory()->tasker()->create();
        $task = Task::factory()->create([
            'status' => 'open',
        ]);

        $response = $this->actingAs($tasker)->get(localized_route('tasks.show', $task->id));

        $response->assertOk();
        $response->assertSee($task->title);
    }

    #[Test]
    public function api_requires_authentication_for_task_listing(): void
    {
        Task::factory()->create();

        $response = $this->getJson('/api/v1/tasks');

        $response->assertUnauthorized();
    }

    #[Test]
    public function api_client_can_view_published_task_catalog(): void
    {
        $client = User::factory()->client()->create();
        Sanctum::actingAs($client);

        Task::factory()->create(['status' => 'open']);

        $response = $this->getJson('/api/v1/tasks');

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    #[Test]
    public function api_tasker_only_receives_open_tasks(): void
    {
        $tasker = User::factory()->tasker()->create();
        Sanctum::actingAs($tasker);

        $openTask = Task::factory()->create([
            'title' => 'Open API task',
            'status' => 'open',
        ]);
        Task::factory()->create([
            'title' => 'Completed API task',
            'status' => 'completed',
        ]);

        $response = $this->getJson('/api/v1/tasks');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $openTask->id, 'title' => 'Open API task']);
        $response->assertJsonMissing(['title' => 'Completed API task']);
    }

    #[Test]
    public function api_client_receives_owned_tasks_from_my_tasks_endpoint(): void
    {
        $client = User::factory()->client()->create();
        Sanctum::actingAs($client);

        $ownedTask = Task::factory()->create([
            'client_id' => $client->id,
            'title' => 'Owned API task',
        ]);
        Task::factory()->create([
            'title' => 'Other API task',
        ]);

        $response = $this->getJson('/api/v1/my-tasks');

        $response->assertOk();
        $response->assertJsonPath('data.data.0.id', $ownedTask->id);
        $response->assertJsonMissing(['title' => 'Other API task']);
    }

    #[Test]
    public function api_tasker_is_forbidden_from_client_private_task_endpoint(): void
    {
        $tasker = User::factory()->tasker()->create();
        Sanctum::actingAs($tasker);

        Task::factory()->create();

        $response = $this->getJson('/api/v1/my-tasks');

        $response->assertForbidden();
    }
}
