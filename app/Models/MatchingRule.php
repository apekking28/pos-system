<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatchingRule extends Model
{
    protected $fillable = [
        'name',
        'code',
        'document_type_id',
        'target_entity',
        'match_conditions',
        'tolerance_percentage',
        'priority',
        'require_approval',
        'is_active',
        'usage_count',
        'created_by',
    ];

    protected $casts = [
        'match_conditions' => 'array',
        'tolerance_percentage' => 'decimal:2',
        'require_approval' => 'boolean',
        'is_active' => 'boolean',
        'usage_count' => 'integer',
    ];

    protected $attributes = [
        'priority' => 'medium',
        'is_active' => true,
        'usage_count' => 0,
    ];

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documentMatches(): HasMany
    {
        return $this->hasMany(DocumentMatch::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByEntity($query, string $entity)
    {
        return $query->where('target_entity', $entity);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'critical']);
    }

    // Helper methods
    public function getPriorityOrderAttribute(): int
    {
        return [
            'low' => 1,
            'medium' => 2,
            'high' => 3,
            'critical' => 4,
        ][$this->priority] ?? 0;
    }

    public function incrementUsage(): bool
    {
        return $this->increment('usage_count');
    }

    public function getToleranceRangeAttribute(): array
    {
        $percentage = $this->tolerance_percentage / 100;
        return [
            'min' => 1 - $percentage,
            'max' => 1 + $percentage,
        ];
    }

    public function isWithinTolerance(float $amount1, float $amount2): bool
    {
        if ($this->tolerance_percentage == 0) {
            return $amount1 == $amount2;
        }

        $ratio = $amount2 / $amount1;
        $range = $this->tolerance_range;

        return $ratio >= $range['min'] && $ratio <= $range['max'];
    }
}
