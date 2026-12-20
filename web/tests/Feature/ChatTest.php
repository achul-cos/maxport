<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_exporter_uploads_and_buyer_chats_about_the_product(): void
    {
        Storage::fake(config('filesystems.documents_disk'));
        Event::fake([MessageSent::class]);
        $exporter = User::factory()->create(['role' => 'exporter']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($exporter)->get(route('listings.create'))->assertOk();
        $this->actingAs($exporter)->post(route('listings.store'), [
            'name' => 'Kopi Gayo', 'description' => 'Arabika', 'unit' => 'kg',
            'image' => UploadedFile::fake()->image('kopi.jpg'),
        ])->assertRedirect();
        $listing = Listing::firstOrFail();
        $this->actingAs($exporter)->get(route('listings.index'))->assertOk()->assertSee('Kopi Gayo');

        $this->actingAs($buyer)->get(route('catalog.index', ['q' => 'kopi']))->assertOk()->assertSee('Kopi Gayo');
        $this->actingAs($buyer)->get(route('catalog.show', $listing))->assertOk()->assertSee('Contact Exporter');
        $this->actingAs($buyer)->get(route('catalog.image', $listing))->assertOk();

        // Klik dua kali tetap satu percakapan.
        $this->actingAs($buyer)->post(route('messages.about', $listing))->assertRedirect();
        $this->actingAs($buyer)->post(route('messages.about', $listing))->assertRedirect();
        $this->assertSame(1, Conversation::count());
        $conversation = Conversation::firstOrFail();

        // Produk lain dari eksportir yang sama tetap memakai ruang yang sama,
        // hanya konteks produknya yang berganti.
        $other = new Listing(['name' => 'Kopi Toraja', 'description' => 'Robusta', 'unit' => 'kg', 'hs_code' => '0901.11']);
        $other->user_id = $exporter->id;
        $other->save();
        $this->actingAs($buyer)->post(route('messages.about', $other))->assertRedirect(route('messages.show', $conversation));
        $this->assertSame(1, Conversation::count());
        $this->assertSame($other->id, $conversation->fresh()->listing_id);

        // Eksportir lain = ruang lain.
        $rival = User::factory()->create(['role' => 'exporter']);
        $rivalListing = new Listing(['name' => 'Teh', 'description' => 'Hitam', 'unit' => 'kg']);
        $rivalListing->user_id = $rival->id;
        $rivalListing->save();
        $this->actingAs($buyer)->post(route('messages.about', $rivalListing));
        $this->assertSame(2, Conversation::count());

        $this->actingAs($buyer)->postJson(route('messages.send', $conversation), ['body' => 'Halo'])->assertCreated();
        Event::assertDispatched(MessageSent::class);
        $this->assertSame(1, $exporter->unreadMessagesCount());

        $this->actingAs($exporter)->get(route('messages.index'))->assertOk()->assertSee('Halo');
        $this->actingAs($exporter)->getJson(route('messages.index'))->assertJsonPath('items.0.preview', 'Halo')->assertJsonPath('items.0.unread', 1);
        $this->assertSame(1, $exporter->unreadMessagesCount());
        $this->actingAs($exporter)->get(route('messages.show', $conversation))->assertOk()->assertSee('Kopi Toraja')->assertSee('HS 0901.11');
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
        $this->actingAs($buyer)->get(route('listings.create'))->assertForbidden();
        $this->actingAs($buyer)->get(route('products.create'))->assertForbidden();
        $this->actingAs($exporter)->get(route('messages.create'))->assertForbidden();
        $this->actingAs($buyer)->get(route('dashboard'))->assertRedirect(route('catalog.index'));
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
