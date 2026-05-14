<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'category',
        'requires_validation',
        'is_active',
        'validation_rules',
    ];

    protected $casts = [
        'requires_validation' => 'boolean',
        'is_active' => 'boolean',
        'validation_rules' => 'array',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function matchingRules(): HasMany
    {
        return $this->hasMany(MatchingRule::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
