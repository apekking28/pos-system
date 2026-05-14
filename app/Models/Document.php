<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'document_type_id',
        'document_number',
        'external_reference',
        'document_date',
        'amount',
        'currency',
        'status',
        'file_path',
        'file_name',
        'file_size',
        'file_mime_type',
        'extracted_text',
        'metadata',
        'uploaded_by',
        'matched_at',
        'notes',
    ];

    protected $casts = [
        'document_date' => 'date',
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'matched_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'pending',
        'currency' => 'IDR',
    ];

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function documentMatches(): HasMany
    {
        return $this->hasMany(DocumentMatch::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(CrossMatchingAudit::class);
    }

    public function matchable(): MorphMany
    {
        return $this->morphMany(DocumentMatch::class, 'matchable');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeMatched($query)
    {
        return $query->where('status', 'matched');
    }

    public function scopeByType($query, string $typeCode)
    {
        return $query->whereHas('documentType', function ($q) use ($typeCode) {
            $q->where('code', $typeCode);
        });
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('document_date', [$startDate, $endDate]);
    }

    // Helper methods
    public function isMatched(): bool
    {
        return in_array($this->status, ['matched', 'partial_match']);
    }

    public function hasDiscrepancy(): bool
    {
        return $this->status === 'discrepancy';
    }

    public function canBeMatched(): bool
    {
        return in_array($this->status, ['pending', 'unmatched']);
    }

    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    public function getFileUrlAttribute(): string
    {
        return $this->file_path ? asset('storage/' . $this->file_path) : '';
    }
}
