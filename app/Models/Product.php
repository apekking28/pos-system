<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'sku', 'name', 'description', 'buy_price', 'sell_price', 'stock', 'min_stock', 'barcode', 'image', 'is_active'])]
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'buy_price' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (empty($product->sku)) {
                $product->sku = $product->generateSKU();
            }
            if (empty($product->barcode)) {
                $product->barcode = $product->generateBarcode();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    public function getProfitAttribute(): float
    {
        return (float) ($this->sell_price - $this->buy_price);
    }

    public function getProfitMarginAttribute(): float
    {
        if ($this->buy_price == 0) return 0;
        return (float) (($this->sell_price - $this->buy_price) / $this->buy_price) * 100;
    }

    public function generateSKU(): string
    {
        $category = $this->category;
        $categoryCode = $category ? strtoupper(substr($category->name, 0, 3)) : 'GEN';
        
        $timestamp = now()->format('ymd');
        $random = strtoupper(Str::random(3));
        
        return "{$categoryCode}{$timestamp}{$random}";
    }

    public function generateBarcode(): string
    {
        // Generate EAN-13 compatible barcode
        $countryCode = '62'; // Indonesia
        $manufacturerCode = str_pad($this->id % 10000, 4, '0', STR_PAD_LEFT);
        $productCode = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        
        $barcodeWithoutChecksum = $countryCode . $manufacturerCode . $productCode;
        
        // Ensure we have exactly 12 digits before checksum
        if (strlen($barcodeWithoutChecksum) < 12) {
            $barcodeWithoutChecksum = str_pad($barcodeWithoutChecksum, 12, '0', STR_PAD_RIGHT);
        } elseif (strlen($barcodeWithoutChecksum) > 12) {
            $barcodeWithoutChecksum = substr($barcodeWithoutChecksum, 0, 12);
        }
        
        $checksum = $this->calculateEAN13Checksum($barcodeWithoutChecksum);
        
        return $barcodeWithoutChecksum . $checksum;
    }

    private function calculateEAN13Checksum(string $code): int
    {
        if (strlen($code) < 12) {
            return 0;
        }
        
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            if (!isset($code[$i])) {
                return 0;
            }
            $digit = (int) $code[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }
        $remainder = $sum % 10;
        return ($remainder === 0) ? 0 : 10 - $remainder;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image) {
            return asset('storage/' . $this->image);
        }
        return asset('images/no-product-image.png');
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->sell_price, 0, ',', '.');
    }

    public function getFormattedBuyPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->buy_price, 0, ',', '.');
    }
}
