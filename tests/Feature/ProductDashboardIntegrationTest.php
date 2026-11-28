<?php

namespace Tests\Feature;

use App\Models\ProductCatalogItem;
use App\Models\User;
use Database\Seeders\ProductCatalogSeeder;
use Database\Seeders\ProductHsCandidateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDashboardIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_a_new_product_classification(): void
    {
        $this->seed(ProductCatalogSeeder::class);
        $this->seed(ProductHsCandidateSeeder::class);

        $user = User::factory()->create([
            'name' => 'Demo Example',
        ]);

        $this->actingAs($user);

        $product = ProductCatalogItem::where(
            'slug',
            'electric-kettle'
        )->firstOrFail();

        $this->post(
            route('products.store'),
            ['product_id' => $product->id]
        )->assertRedirect(
            route('products.show', 1)
        );

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, Demo')
            ->assertSee('Recent Classification Activity')
            ->assertSee('Electric Kettle')
            ->assertSee('Draft');
    }

    public function test_unauthenticated_user_cannot_access_classification_history(): void
    {
        $this->get(route('history.index'))
            ->assertRedirect(route('login'));
    }
}
