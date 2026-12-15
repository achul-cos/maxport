<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductHsRule extends Model
{
    protected $table = 'product_hs_rules';
    protected $fillable = ['product_id','hs_code','description','conditions','source_title','source_url','reference_edition','reviewed_by','reviewed_at','is_active'];
    protected function casts(): array { return ['conditions'=>'array','reviewed_at'=>'datetime','is_active'=>'boolean']; }
    public function product(): BelongsTo { return $this->belongsTo(ProductCatalogItem::class, 'product_id'); }
}
