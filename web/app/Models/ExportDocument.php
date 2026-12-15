<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A generated export document (draft). Owned by one user and linked to the
 * ProductExportCase it was created from. It stores its own copy of the data,
 * so editing a document never changes the product identification data.
 */
class ExportDocument extends Model
{
    use HasUuids;

    protected $table = 'export_documents';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id', 'product_export_case_id', 'document_type', 'document_number',
        'document_date', 'status', 'data', 'source_snapshot',
        'file_disk', 'file_path', 'file_format', 'file_size', 'revision', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'data'            => 'encrypted:array',
            'source_snapshot' => 'encrypted:array',
            'document_date'   => 'date',
            'generated_at'    => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exportCase(): BelongsTo
    {
        return $this->belongsTo(ProductExportCase::class, 'product_export_case_id');
    }
}
