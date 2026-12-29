<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Produk milik eksportir: satu data untuk identifikasi HS, dan dokumen ekspor. */
class Product extends Model
{
    use HasUuids;

    public const DRAFT = 'draft';

    public const COMPLETED = 'completed';

    public const UNITS = ['PCS', 'KG', 'BOX', 'SET', 'CARTON', 'UNIT'];

    public const CURRENCIES = ['USD', 'SGD', 'IDR'];

    public const MAX_IMAGES = 8;

    public const MAX_IMAGE_KB = 10240;

    public const PACKAGING = [
        'karton' => 'Carton',
        'palet' => 'Pallet',
        'peti' => 'Crate',
        'karung' => 'Sack',
        'lainnya' => 'Other',
    ];

    protected $fillable = [
        'user_id', 'product_type_id', 'name', 'description', 'technical_answers',
        'quantity', 'unit', 'moq', 'price', 'currency',
        'net_weight_kg', 'gross_weight_kg', 'packaging_type', 'length_cm', 'width_cm', 'height_cm',
        'hs_code', 'classification_result', 'classified_at', 'backend_engine', 'backend_dataset_hash',
        'status', 'current_step',
    ];

    // Data lama sebelum penyatuan produk; lihat migrasi unify_products.
    protected $hidden = ['exporter_information', 'shipment_information'];

    protected function casts(): array
    {
        return [
            'technical_answers' => 'array',
            'classification_result' => 'array',
            'classified_at' => 'datetime',
            'quantity' => 'integer',
            'moq' => 'integer',
            'net_weight_kg' => 'float',
            'gross_weight_kg' => 'float',
            'length_cm' => 'float',
            'width_cm' => 'float',
            'height_cm' => 'float',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ProductCatalogItem::class, 'product_type_id');
    }

    public function exporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ExportDocument::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('id');
    }

    /** Gambar pertama, dipakai sebagai sampul. */
    public function coverImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->oldestOfMany();
    }

    /** Lengkap, tetapi belum punya kandidat HS Code. */
    public function scopeNeedsHsReview(Builder $query): Builder
    {
        return $query->where('status', self::COMPLETED)->whereNull('hs_code');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
        $digits = str_replace('.', '', $term);

        return $query->where(fn (Builder $q) => $q
            ->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$like])
            ->when(ctype_digit($digits), fn (Builder $q) => $q->orWhereRaw("REPLACE(hs_code, '.', '') LIKE ?", [$digits.'%'])));
    }

    public function isCompleted(): bool
    {
        return $this->status === self::COMPLETED;
    }

    public function readyForDescription(): bool
    {
        return $this->product_type_id !== null && $this->technical_answers !== null && $this->quantity !== null;
    }

    public function readyForImages(): bool
    {
        return $this->isCompleted() || ($this->readyForDescription() && filled($this->description));
    }

    /** Kode hasil review, bukan sekadar kandidat dari aturan. */
    public function hsVerified(): bool
    {
        return ! empty($this->classification_result['hs_code_8'])
            && ! ($this->classification_result['review_required'] ?? true);
    }

    public function hsLabel(): ?string
    {
        return $this->hs_code !== null && preg_match('/^\d{8}$/', $this->hs_code)
            ? substr($this->hs_code, 0, 4).'.'.substr($this->hs_code, 4, 2).'.'.substr($this->hs_code, 6, 2)
            : $this->hs_code;
    }

    public function priceLabel(): string
    {
        return $this->price === null
            ? 'Price on request'
            : $this->currency.' '.number_format((float) $this->price, 2).' / '.$this->unit;
    }

    /** @return array{0: string, 1: string} teks dan warna badge */
    public function statusBadge(): array
    {
        return match (true) {
            ! $this->isCompleted() => ['Draft', 'neutral'],
            $this->hs_code === null => ['HS review needed', 'danger'],
            $this->hsVerified() => ['HS verified', 'success'],
            default => ['HS candidate', 'warning'],
        };
    }

    /** Halaman untuk melanjutkan draft. */
    public function resumeUrl(): string
    {
        return match (true) {
            $this->product_type_id === null => route('products.type', $this),
            $this->current_step >= 4 && $this->readyForImages() => route('products.images', $this),
            $this->current_step >= 3 && $this->readyForDescription() => route('products.description', $this),
            default => route('products.information', $this),
        };
    }
}
