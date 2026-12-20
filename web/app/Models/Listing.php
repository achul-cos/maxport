<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Listing extends Model
{
    protected $fillable = ['name', 'description', 'hs_code', 'location', 'price', 'moq', 'unit', 'image_path'];

    public function exporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
