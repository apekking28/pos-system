<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DocumentMatch extends Model
{
    protected $fillable = [
        'document_id',
        'matchable_type',
        'matchable_id',
        'matched_amount',
        'discrepancy_amount',
        'match_status',
        'confidence_score',
        'matched_by',
        'matching_method',
        'matching_rule_id',
        'reconciliation_notes',
        'matched_at',
    ];

    protected $casts = [
        'matched_amount' => 'decimal:2',
        'discrepancy_amount' => 'decimal:2',
        'confidence_score' => 'integer',
        'matched_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function matcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function matchingRule(): BelongsTo
    {
        return $this->belongsTo(MatchingRule::class);
    }

    public function matchable(): MorphTo
    {
        return $this->morphTo();
    }

    // Scopes
    public function scopeExactMatch($query)
    {
        return $query->where('match_status', 'exact');
    }

    public function scopePartialMatch($query)
    {
        return $query->where('match_status', 'partial');
    }

    public function scopeDiscrepancy($query)
    {
        return $query->where('match_status', 'discrepancy');
    }

    public function scopeHighConfidence($query)
    {
        return $query->where('confidence_score', '>=', 80);
    }

    public function scopeByMethod($query, string $method)
    {
        return $query->where('matching_method', $method);
    }

    // Helper methods
    public function isExactMatch(): bool
    {
        return $this->match_status === 'exact';
    }

    public function hasDiscrepancy(): bool
    {
        return $this->match_status === 'discrepancy' || $this->discrepancy_amount > 0;
    }

    public function getConfidenceLevelAttribute(): string
    {
        if ($this->confidence_score >= 90) return 'very_high';
        if ($this->confidence_score >= 80) return 'high';
        if ($this->confidence_score >= 60) return 'medium';
        return 'low';
    }

    public function getMatchStatusTextAttribute(): string
    {
        return [
            'exact' => 'Exact Match',
            'partial' => 'Partial Match',
            'discrepancy' => 'Discrepancy Found',
            'manual' => 'Manual Match',
        ][$this->match_status] ?? 'Unknown';
    }
}
