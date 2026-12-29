<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCatalogItem;
use App\Models\User;
use App\Services\Products\ProductImageProcessor;
use Database\Seeders\HsIdentificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HsIdentificationSeeder::class);
        $this->user = User::factory()->create();
    }

    private function draft(string $slug = 'lan-cable'): Product
    {
        $type = ProductCatalogItem::where('slug', $slug)->firstOrFail();
        $this->actingAs($this->user)->post(route('products.store'), ['product_type_id' => $type->id])->assertSessionHasNoErrors();

        return $this->user->products()->latest('id')->firstOrFail();
    }

    private function information(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Cat6 Cable 10 m',
            'technical' => ['connector_present' => 'yes', 'telecom_use' => 'yes', 'underwater' => 'no', 'insulation_material' => 'plastic', 'rated_voltage_v' => 50],
            'quantity' => 1000, 'unit' => 'PCS', 'price' => '2.50', 'currency' => 'USD', 'moq' => 100,
            'net_weight_kg' => 120.5, 'gross_weight_kg' => 130, 'packaging_type' => 'karton',
            'length_cm' => '', 'width_cm' => '', 'height_cm' => '',
        ], $overrides);
    }

    public function test_four_steps_end_on_the_detail_page_with_the_hs_code(): void
    {
        $this->actingAs($this->user)->get(route('products.create'))->assertOk()->assertSee('Category &amp; Type', false);
        $product = $this->draft();

        // Langkah 3 dan 4 belum bisa dibuka sebelum langkah 2 selesai.
        $this->get(route('products.images', $product))->assertRedirect(route('products.information', $product));
        $this->put(route('products.images.finish', $product))->assertRedirect(route('products.information', $product));
        $this->get(route('products.description', $product))->assertRedirect(route('products.information', $product));
        $this->get(route('products.information', $product))->assertOk()->assertDontSee('Buyer')->assertDontSee('NPWP');
        $this->put(route('products.information.update', $product), $this->information())
            ->assertSessionHasNoErrors()->assertRedirect(route('products.description', $product));
        $this->get(route('products.description', $product))->assertOk();
        $this->put(route('products.description.update', $product), ['description' => 'Network cable for offices.'])
            ->assertSessionHasNoErrors()->assertRedirect(route('products.images', $product));
        $this->assertSame('draft', $product->refresh()->status);
        $this->assertSame(route('products.images', $product), $product->resumeUrl());

        // Gambar opsional.
        $this->get(route('products.images', $product))->assertOk()->assertSee('Skip &amp; Add Product', false);
        $this->put(route('products.images.finish', $product))->assertRedirect(route('products.show', $product));

        $product->refresh();
        $this->assertSame('completed', $product->status);
        $this->assertSame(1000, $product->quantity);
        $this->assertMatchesRegularExpression('/^8544\d{4}$/', $product->hs_code);
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee($product->hsLabel())->assertSee('HS Code candidate')->assertSee('Network cable for offices.');
    }

    public function test_every_available_product_type_opens_its_information_form(): void
    {
        foreach (ProductCatalogItem::where('is_active', true)->pluck('slug') as $slug) {
            $this->get(route('products.information', $this->draft($slug)))->assertOk()->assertSee('Technical specifications');
        }
    }

    public function test_quantity_must_be_a_whole_number(): void
    {
        $product = $this->draft();

        foreach (['10.5', '0', '-3', 'abc'] as $quantity) {
            $this->put(route('products.information.update', $product), $this->information(['quantity' => $quantity]))
                ->assertSessionHasErrors('quantity');
        }
        $this->assertNull($product->fresh()->quantity);
    }

    public function test_weights_and_dimensions_are_checked(): void
    {
        $product = $this->draft();

        $this->put(route('products.information.update', $product), $this->information(['gross_weight_kg' => 1, 'length_cm' => 10]))
            ->assertSessionHasErrors(['gross_weight_kg', 'length_cm']);
    }

    public function test_product_without_a_candidate_can_be_saved_and_asks_for_review(): void
    {
        $product = $this->draft();
        $answers = $this->information()['technical'];
        $this->put(route('products.information.update', $product), $this->information(['technical' => ['underwater' => 'yes'] + $answers]))
            ->assertSessionHasNoErrors();
        $this->put(route('products.description.update', $product), ['description' => 'Submarine cable.']);
        $this->put(route('products.images.finish', $product));

        $this->assertNull($product->fresh()->hs_code);
        $this->get(route('products.show', $product))->assertOk()->assertSee('HS review needed')->assertSee('Review Specifications');
        $this->get(route('products.index', ['status' => 'review']))->assertOk()->assertSee($product->fresh()->name);
        $this->get(route('dashboard'))->assertOk()->assertSee('has no HS Code candidate yet');
    }

    public function test_reviewed_hs_code_survives_edits_that_keep_the_specifications(): void
    {
        $product = $this->draft();
        $this->put(route('products.information.update', $product), $this->information());
        $product->refresh()->update([
            'status' => 'completed',
            'hs_code' => '85444299',
            'classification_result' => ['hs_code_8' => '85444299', 'review_required' => false, 'status' => 'verified'],
        ]);

        $this->put(route('products.information.update', $product), $this->information(['quantity' => 5]))
            ->assertRedirect(route('products.show', $product));

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertTrue($product->fresh()->hsVerified());
    }

    public function test_changing_the_type_resets_the_classification(): void
    {
        $product = $this->draft();
        $this->put(route('products.information.update', $product), $this->information());
        $this->put(route('products.description.update', $product), ['description' => 'Cable text.']);

        $other = ProductCatalogItem::where('slug', 'power-cable')->firstOrFail();
        $this->get(route('products.type', $product))->assertOk()->assertSee('clears the technical specifications');
        $this->put(route('products.type.update', $product), ['product_type_id' => $other->id])
            ->assertRedirect(route('products.information', $product));

        $product->refresh();
        $this->assertSame('draft', $product->status);
        $this->assertNull($product->hs_code);
        $this->assertNull($product->technical_answers);
    }

    private function readyForImages(): Product
    {
        if (! extension_loaded('gd') || ! extension_loaded('exif')) {
            $this->markTestSkipped('Butuh ekstensi gd dan exif.');
        }
        config(['filesystems.documents_disk' => 'local']);
        Storage::fake('local');
        $product = $this->draft();
        $this->put(route('products.information.update', $product), $this->information());
        $this->put(route('products.description.update', $product), ['description' => 'Cable text.']);

        return $product->refresh();
    }

    public function test_images_become_watermarked_webp_and_belong_to_the_owner(): void
    {
        $product = $this->readyForImages();
        $this->post(route('products.images.store', $product), ['images' => [
            UploadedFile::fake()->image('wide.jpg', 3000, 1500),
            UploadedFile::fake()->image('small.png', 400, 600),
        ]])->assertSessionHasNoErrors()->assertRedirect(route('products.images', $product));

        [$wide, $small] = $product->images()->get()->all();
        $this->assertSame($wide->id, $product->coverImage->id);
        $size = getimagesizefromstring(Storage::disk('local')->get($wide->path));
        $this->assertSame([1920, 960, 'image/webp'], [$size[0], $size[1], $size['mime']]);
        // Gambar kecil tidak diperbesar.
        $this->assertSame([400, 600], array_slice(getimagesizefromstring(Storage::disk('local')->get($small->path)), 0, 2));

        $this->get(route('products.images', $product))->assertOk()->assertSee('2 of 8 images');
        $this->get(route('products.images.show', [$product, $wide]))->assertOk();
        $this->put(route('products.images.finish', $product));
        $this->get(route('products.show', $product))->assertOk()->assertSee(route('products.images.show', [$product, $small]));
        $this->get(route('products.index'))->assertOk()->assertSee(route('products.images.show', [$product, $wide]));

        // Gambar tidak bisa dibuka lewat produk lain, dan pengguna lain ditolak.
        $this->get(route('products.images.show', [$this->draft(), $wide]))->assertNotFound();
        $this->actingAs(User::factory()->create());
        $this->get(route('products.images.show', [$product, $wide]))->assertNotFound();
        $this->delete(route('products.images.destroy', [$product, $wide]))->assertNotFound();
        $this->post(route('products.images.store', $product))->assertNotFound();

        $this->actingAs($this->user)->delete(route('products.images.destroy', [$product, $wide]));
        Storage::disk('local')->assertMissing($wide->path);
        $this->assertSame($small->id, $product->fresh()->coverImage->id);
        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
        Storage::disk('local')->assertMissing($small->path);
    }

    public function test_a_product_holds_at_most_eight_images(): void
    {
        $product = $this->readyForImages();
        $files = fn (int $n) => ['images' => array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg", 50, 50), range(1, $n))];

        $this->post(route('products.images.store', $product), $files(9))->assertSessionHasErrors('images');
        $this->post(route('products.images.store', $product), $files(6))->assertSessionHasNoErrors();
        $this->post(route('products.images.store', $product), $files(3))->assertSessionHasErrors('images');
        $this->assertSame(6, $product->images()->count());
        $this->post(route('products.images.store', $product), $files(2))->assertSessionHasNoErrors();
        $this->assertSame(8, $product->images()->count());
        $this->get(route('products.images', $product))->assertOk()->assertDontSee('Add images');
    }

    public function test_invalid_images_are_rejected_without_leaving_files(): void
    {
        $product = $this->readyForImages();
        $good = UploadedFile::fake()->image('ok.jpg', 50, 50);
        $broken = UploadedFile::fake()->createWithContent('broken.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR\0\0\0\x0a\0\0\0\x0a\x08\x02\0\0\0");

        $this->post(route('products.images.store', $product), [])->assertSessionHasErrors('images');
        $this->post(route('products.images.store', $product), ['images' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]])->assertSessionHasErrors('images.0');
        $this->post(route('products.images.store', $product), ['images' => [UploadedFile::fake()->image('big.jpg')->size(10241)]])->assertSessionHasErrors('images.0');
        $this->post(route('products.images.store', $product), ['images' => [$good, $broken]])->assertSessionHasErrors('images');

        $this->assertSame(0, $product->images()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('products'));
    }

    public function test_watermark_is_centered_white_at_twenty_percent_with_a_see_through_island(): void
    {
        if (! extension_loaded('gd') || ! extension_loaded('exif')) {
            $this->markTestSkipped('Butuh ekstensi gd dan exif.');
        }
        $file = tempnam(sys_get_temp_dir(), 'wm');
        $black = imagecreatetruecolor(1920, 1920);
        imagepng($black, $file);
        $image = imagecreatefromstring((new ProductImageProcessor)->toWebp($file));
        unlink($file);

        $gray = fn (int $x, int $y) => imagecolorat($image, $x, $y) & 0xFF;
        // Logo 960x256 mulai di (480, 832).
        $this->assertEqualsWithDelta(51, $gray(490, 1080), 4);   // kotak ikon: 20% putih
        $this->assertLessThan(5, $gray(660, 1020));             // pulau: tembus pandang
        $this->assertLessThan(5, $gray(960, 700));              // di luar logo
    }

    public function test_product_table_offers_view_and_delete(): void
    {
        $product = $this->draft();
        $delete = 'aria-label="Delete '.$product->name.'"';
        $this->get(route('products.index'))->assertOk()->assertSee('View details')->assertSee($delete, false);

        $product->documents()->create([
            'user_id' => $this->user->id, 'document_type' => 'commercial_invoice', 'data' => [], 'source_snapshot' => [],
        ]);
        $this->get(route('products.index'))->assertOk()->assertDontSee($delete, false)->assertSee('cannot be deleted');
    }

    public function test_other_exporters_cannot_open_or_change_a_product(): void
    {
        $product = $this->draft();
        $this->actingAs(User::factory()->create());

        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('products.information', $product))->assertNotFound();
        $this->put(route('products.information.update', $product), $this->information())->assertNotFound();
        $this->put(route('products.description.update', $product), ['description' => 'Hijack'])->assertNotFound();
        $this->get(route('products.images', $product))->assertNotFound();
        $this->put(route('products.images.finish', $product))->assertNotFound();
        $this->delete(route('products.destroy', $product))->assertNotFound();
    }

    public function test_product_with_documents_cannot_be_deleted(): void
    {
        $product = $this->draft();
        $document = $product->documents()->create([
            'user_id' => $this->user->id, 'document_type' => 'commercial_invoice', 'data' => [], 'source_snapshot' => [],
        ]);

        $this->delete(route('products.destroy', $product))->assertSessionHasErrors('product');
        $this->assertModelExists($product);

        $document->delete();
        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
        $this->assertModelMissing($product);
    }

    public function test_business_profile_belongs_to_the_user_and_is_encrypted(): void
    {
        $profile = [
            'business_name' => 'CV Batam Sejahtera', 'business_address' => 'Batam',
            'identity_type' => 'NIB', 'identity_number' => '1234567890123',
            'contact_email' => 'export@batam.example', 'contact_phone' => '+62 812 0000 0000',
        ];

        $this->actingAs($this->user)->get(route('business.edit'))->assertOk();
        $this->put(route('business.update'), ['identity_number' => '123'] + $profile)->assertSessionHasErrors('identity_number');
        $this->put(route('business.update'), $profile)->assertSessionHasNoErrors();
        $this->put(route('business.update'), ['business_name' => 'PT Baru'] + $profile)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('exporter_profiles', 1);
        $this->assertDatabaseMissing('exporter_profiles', ['identity_number' => '1234567890123']);
        $this->assertSame('PT Baru', $this->user->fresh()->exporterProfile->business_name);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get(route('business.edit'))->assertForbidden();
    }

    public function test_dashboard_works_empty_and_with_products(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->assertSee('New Product')->assertSee('No products yet')->assertDontSee('New Export');
        $this->draft();
        $this->get(route('dashboard'))->assertOk()->assertSee('is still a draft')->assertSee('Cables &amp; Wires', false);
        $this->get('/history')->assertRedirect('/products');
    }
}
