<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->string('hs_code', 12)->nullable();
            $table->string('location')->nullable();
        });

        // Satu ruang chat per pasangan buyer-eksportir. Ruang lama yang terpecah
        // per produk digabung; produk terakhir yang dibahas jadi konteksnya.
        $pairs = DB::table('conversations')
            ->select('buyer_id', 'exporter_id')
            ->groupBy('buyer_id', 'exporter_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($pairs as $pair) {
            $rooms = DB::table('conversations')
                ->where('buyer_id', $pair->buyer_id)
                ->where('exporter_id', $pair->exporter_id)
                ->orderBy('id')
                ->get();

            $keep = $rooms->first();
            $others = $rooms->skip(1)->pluck('id')->all();
            $latest = $rooms->sortByDesc(fn ($room) => $room->last_message_at ?? $room->created_at)->first();

            DB::table('messages')->whereIn('conversation_id', $others)->update(['conversation_id' => $keep->id]);
            DB::table('conversations')->whereIn('id', $others)->delete();
            DB::table('conversations')->where('id', $keep->id)->update([
                'listing_id' => $latest->listing_id,
                'last_message_at' => $rooms->max('last_message_at'),
            ]);
        }

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique(['buyer_id', 'listing_id']);
            $table->unique(['buyer_id', 'exporter_id']);
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique(['buyer_id', 'exporter_id']);
            $table->unique(['buyer_id', 'listing_id']);
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['hs_code', 'location']);
        });
    }
};
