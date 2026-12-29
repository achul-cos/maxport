<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Event;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_and_exporter_chat_in_one_room(): void
    {
        Event::fake([MessageSent::class]);
        $exporter = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        // Klik dua kali tetap satu percakapan.
        $this->actingAs($buyer)->get(route('messages.create'))->assertOk()->assertSee($exporter->name);
        $this->actingAs($buyer)->post(route('messages.with', $exporter))->assertRedirect();
        $this->actingAs($buyer)->post(route('messages.with', $exporter))->assertRedirect();
        $this->assertSame(1, Conversation::count());
        $conversation = Conversation::firstOrFail();

        $this->actingAs($buyer)->postJson(route('messages.send', $conversation), ['body' => 'Halo'])->assertCreated();
        Event::assertDispatched(MessageSent::class);
        $this->assertSame(1, $exporter->unreadMessagesCount());

        $this->actingAs($exporter)->getJson(route('messages.index'))->assertJsonPath('items.0.preview', 'Halo')->assertJsonPath('items.0.unread', 1);

        // Percakapan lama bisa punya konteks produk; hanya pemiliknya yang bisa membukanya.
        $product = $exporter->products()->create([
            'name' => 'Kopi Toraja', 'unit' => 'KG', 'currency' => 'USD', 'hs_code' => '0901.11', 'status' => Product::COMPLETED,
        ]);
        $conversation->update(['product_id' => $product->id]);
        $this->actingAs($exporter)->get(route('messages.show', $conversation))->assertOk()
            ->assertSee('Kopi Toraja')->assertSee('HS 0901.11')->assertSee('View Product');
        $this->actingAs($buyer)->get(route('messages.show', $conversation))->assertOk()
            ->assertSee('Kopi Toraja')->assertDontSee('View Product');
        $this->assertSame(0, $exporter->unreadMessagesCount());
        $this->actingAs($exporter)->getJson(route('messages.updates', $conversation))->assertJsonPath('messages.0.body', 'Halo');
    }

    public function test_access_is_limited_by_role_and_participation(): void
    {
        $exporter = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $outsider = User::factory()->create(['role' => 'buyer']);
        $conversation = Conversation::create(['buyer_id' => $buyer->id, 'exporter_id' => $exporter->id]);

        $this->actingAs($outsider)->get(route('messages.show', $conversation))->assertForbidden();
        $this->actingAs($outsider)->getJson(route('messages.updates', $conversation))->assertForbidden();
        $this->actingAs($outsider)->postJson(route('messages.send', $conversation), ['body' => 'x'])->assertForbidden();
        $this->actingAs($buyer)->postJson(route('messages.send', $conversation), ['body' => '   '])->assertUnprocessable();
        $this->actingAs($buyer)->get(route('products.index'))->assertForbidden();
        $this->actingAs($buyer)->get(route('products.create'))->assertForbidden();
        $this->actingAs($exporter)->get(route('messages.create'))->assertForbidden();
        $this->actingAs($buyer)->get(route('dashboard'))->assertRedirect(route('messages.index'));
        $this->actingAs($buyer)->get(route('messages.create'))->assertOk();
    }

    public function test_registration_stores_the_chosen_role(): void
    {
        $this->post('/register', [
            'name' => 'B', 'email' => 'b@example.com', 'role' => 'buyer',
            'password' => 'password123!', 'password_confirmation' => 'password123!',
        ]);

        $this->assertSame('buyer', User::firstOrFail()->role);
    }
}
