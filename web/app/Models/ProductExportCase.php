<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductExportCase extends Model
{
    use HasUuids;
    protected $table = 'product_export_cases';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['user_id','product_id','product_name','product_description','technical_answers','exporter_information','shipment_information','classification_result','status','current_step','classified_at','backend_engine','backend_dataset_hash'];
    protected function casts(): array {
        return [
            'technical_answers'=>'array',
            'exporter_information'=>'encrypted:array',
            'shipment_information'=>'encrypted:array',
            'classification_result'=>'array',
            'classified_at'=>'datetime',
        ];
    }
    public function product(): BelongsTo { return $this->belongsTo(ProductCatalogItem::class, 'product_id'); }
}
