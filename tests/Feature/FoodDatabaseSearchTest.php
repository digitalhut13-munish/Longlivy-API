<?php

namespace Tests\Feature;

use App\Models\ExternalFood;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FoodDatabaseSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_200_not_500(): void
    {
        Sanctum::actingAs(User::factory()->create());

        ExternalFood::create([
            'source' => 'open_food_facts',
            'source_id' => '123',
            'name' => 'Schokolade',
            'brand' => 'Test Brand',
            'search_text' => 'schokolade test brand',
            'nutrients' => ['calories' => 500],
            'units' => [],
            'attribution' => null,
        ]);

        $this->getJson('/api/v1/food-database/search?q=Schokolade&page=1&per_page=20&lang=en')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.foods.0.name', 'Schokolade');
    }

    public function test_search_returns_empty_results_when_no_match(): void
    {
        Sanctum::actingAs(User::factory()->create());

        ExternalFood::create([
            'source' => 'open_food_facts',
            'source_id' => '123',
            'name' => 'Schokolade',
            'brand' => 'Test Brand',
            'search_text' => 'schokolade test brand',
            'nutrients' => ['calories' => 500],
            'units' => [],
            'attribution' => null,
        ]);

        $this->getJson('/api/v1/food-database/search?q=nonexistentxyz&page=1&per_page=20&lang=en')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.foods', [])
            ->assertJsonPath('data.meta.total', 0);
    }

    public function test_search_rejects_single_character_term(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/food-database/search?q=a')
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }
}
