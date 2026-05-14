<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrossMatchingAudit extends Model
{
    protected $table = 'cross_matching_audit_logs';

    protected $fillable = [
        'document_id',
        'document_match_id',
        'matching_rule_id',
        'action',
        'action_details',
        'before_state',
        'after_state',
        'severity',
        'performed_by',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'before_state' => 'array',
        'after_state' => 'array',
    ];

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s';

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function documentMatch(): BelongsTo
    {
        return $this->belongsTo(DocumentMatch::class);
    }

    public function matchingRule(): BelongsTo
    {
        return $this->belongsTo(MatchingRule::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    // Scopes
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeErrors($query)
    {
        return $query->where('severity', 'error');
    }

    public function scopeWarnings($query)
    {
        return $query->where('severity', 'warning');
    }

    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // Helper methods
    public function getSeverityIconAttribute(): string
    {
        return [
            'info' => 'ℹ️',
            'warning' => '⚠️',
            'error' => '❌',
            'critical' => '🚨',
        ][$this->severity] ?? '📝';
    }

    public function getActionTextAttribute(): string
    {
        return [
            'uploaded' => 'Document Uploaded',
            'matched' => 'Document Matched',
            'unmatched' => 'Document Unmatched',
            'discrepancy_found' => 'Discrepancy Found',
            'manual_override' => 'Manual Override',
            'rule_applied' => 'Matching Rule Applied',
            'validation_failed' => 'Validation Failed',
            'approved' => 'Match Approved',
            'rejected' => 'Match Rejected',
        ][$this->action] ?? 'Unknown Action';
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }
}
