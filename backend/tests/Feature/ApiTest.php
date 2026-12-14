<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\BudgetWeek;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register()
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'username']]);
    }

    public function test_user_can_login_and_logout()
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'username' => 'loginuser',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'login' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['token', 'user']);

        $token = $response->json('token');

        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
                               ->postJson('/api/logout');

        $logoutResponse->assertStatus(200);
    }

    public function test_admin_can_view_users_list_and_non_admin_cannot()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)->getJson('/api/admin/users');
        $response->assertStatus(200);

        $response2 = $this->actingAs($user)->getJson('/api/admin/users');
        $response2->assertStatus(403);
    }

    public function test_user_isolation_on_transactions()
    {
        $category = Category::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user1->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user2)->getJson('/api/transactions/' . $transaction->id);
        $response->assertStatus(403);
    }

    public function test_user_can_update_settings()
    {
        $user = User::factory()->create([
            'opening_cash' => 100,
            'currency' => 'IDR',
        ]);

        $response = $this->actingAs($user)->patchJson('/api/settings', [
            'opening_cash' => 500,
            'currency' => 'USD',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'opening_cash' => '500.00',
                     'currency' => 'USD',
                 ]);
    }

    public function test_user_can_show_and_upsert_weekly_budgets()
    {
        $user = User::factory()->create();
        $weekStart = '2026-12-14';

        $response = $this->actingAs($user)->getJson('/api/budgets/' . $weekStart);
        $response->assertStatus(200)
                 ->assertJson([
                     'week_start' => $weekStart,
                     'starting_cash' => 0,
                     'budget_entries' => [],
                 ]);

        $putResponse = $this->actingAs($user)->putJson('/api/budgets/' . $weekStart, [
            'starting_cash' => 1250.00,
            'budget_entries' => [
                [
                    'entry_date' => '2026-12-14',
                    'type' => 'expense',
                    'description' => 'Groceries',
                    'amount' => 150.00,
                ]
            ]
        ]);

        $putResponse->assertStatus(200)
                    ->assertJson([
                        'week_start' => $weekStart,
                        'starting_cash' => '1250.00',
                    ]);

        $this->assertDatabaseHas('budget_weeks', [
            'user_id' => $user->id,
            'week_start' => $weekStart . ' 00:00:00',
            'starting_cash' => 1250.00,
        ]);

        $this->assertDatabaseHas('budget_entries', [
            'description' => 'Groceries',
            'amount' => 150.00,
        ]);
    }
}
