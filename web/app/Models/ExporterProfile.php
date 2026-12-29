<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Data usaha milik satu pengguna; dipakai untuk mengisi semua dokumen ekspornya. */
class ExporterProfile extends Model
{
    protected $fillable = [
        'business_name', 'business_address',
        'identity_type', 'identity_number', 'contact_email', 'contact_phone',
    ];

    protected function casts(): array
    {
        return [
            'business_name' => 'encrypted',
            'business_address' => 'encrypted',
            'identity_number' => 'encrypted',
            'contact_email' => 'encrypted',
            'contact_phone' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return collect(['business_name', 'business_address', 'identity_type', 'identity_number', 'contact_email', 'contact_phone'])
            ->every(fn (string $key) => filled($this->{$key}));
    }
}
