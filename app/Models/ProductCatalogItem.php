<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCatalogItem extends Model
{
    protected $table = 'product_catalog_items';
    protected $fillable = ['category_id','slug','name','description','heading_hint','questions','is_active','sort_order'];
    protected function casts(): array { return ['questions'=>'array','is_active'=>'boolean']; }
    public function category(): BelongsTo { return $this->belongsTo(ProductCategory::class, 'category_id'); }
    public function rules(): HasMany { return $this->hasMany(ProductHsRule::class, 'product_id'); }
}
