<?php

namespace Database\Seeders;

use App\Models\Listing;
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

        if (! Listing::where('user_id', $exporter->id)->exists()) {
            $listing = new Listing(['name' => 'USB-C Cable 1 m', 'description' => 'Contoh produk untuk mencoba chat.', 'price' => 1.5, 'moq' => 500, 'unit' => 'pcs']);
            $listing->user_id = $exporter->id;
            $listing->save();
        }
    }
}
