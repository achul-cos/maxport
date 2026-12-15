<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    protected $table = 'product_categories';
    protected $fillable = ['slug','name','description','icon','sort_order'];
    public function products(): HasMany { return $this->hasMany(ProductCatalogItem::class, 'category_id'); }
}
