<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCatalogItem;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Akun contoh untuk mencoba chat. Hanya untuk mesin lokal. */
class DemoChatSeeder extends Seeder
{
    public function run(): void
    {
        if (! in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
            $this->command?->error('DemoChatSeeder hanya boleh dijalankan di lokal.');

            return;
        }

        $exporter = User::firstOrCreate(['email' => 'exporter@demo.test'], ['name' => 'Demo Exporter', 'password' => 'password', 'role' => User::ROLE_EXPORTER]);
        User::firstOrCreate(['email' => 'buyer@demo.test'], ['name' => 'Demo Buyer', 'password' => 'password', 'role' => User::ROLE_BUYER]);

        if (! $exporter->products()->exists()) {
            $exporter->products()->create([
                'product_type_id' => ProductCatalogItem::where('slug', 'usb-c-cable')->value('id'),
                'name' => 'USB-C Cable 1 m', 'description' => 'Contoh produk untuk mencoba chat.',
                'quantity' => 5000, 'unit' => 'PCS', 'price' => 1.5, 'currency' => 'USD', 'moq' => 500,
                'status' => Product::COMPLETED, 'current_step' => 3,
            ]);
        }
    }
}
