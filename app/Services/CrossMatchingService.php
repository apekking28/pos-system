<?php

namespace App\Services;

use App\Models\{Document, DocumentMatch, MatchingRule, CrossMatchingAudit, Transaction, Purchase, StockMovement};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CrossMatchingService
{
    protected array $matchingStrategies = [
        'transaction' => 'matchTransaction',
        'purchase' => 'matchPurchase',
        'stock_movement' => 'matchStockMovement',
    ];

    public function processDocument(Document $document): array
    {
        try {
            return DB::transaction(function () use ($document) {
                $this->logAudit($document, null, null, 'uploaded', 'Document uploaded successfully', 'info');

                $matchingResults = [];
                $applicableRules = $this->getApplicableRules($document);

                foreach ($applicableRules as $rule) {
                    $result = $this->applyMatchingRule($document, $rule);
                    $matchingResults[] = $result;
                }

                // Update document status based on results
                $this->updateDocumentStatus($document, $matchingResults);

                return [
                    'success' => true,
                    'document_id' => $document->id,
                    'matches_found' => count($matchingResults),
                    'results' => $matchingResults,
                ];
            });
        } catch (Exception $e) {
            Log::error("Document processing failed", [
                'document_id' => $document->id,
                'error' => $e->getMessage()
            ]);
            $this->logAudit($document, null, null, 'validation_failed', $e->getMessage(), 'error');
            throw $e;
        }
    }

    protected function getApplicableRules(Document $document): \Illuminate\Database\Eloquent\Collection
    {
        return MatchingRule::active()
            ->where('document_type_id', $document->document_type_id)
            ->orderByDesc('priority_order')
            ->get();
    }

    protected function applyMatchingRule(Document $document, MatchingRule $rule): array
    {
        $strategy = $this->matchingStrategies[$rule->target_entity] ?? null;
        
        if (!$strategy) {
            throw new Exception("No matching strategy for entity: {$rule->target_entity}");
        }

        $matches = $this->$strategy($document, $rule);
        
        $rule->incrementUsage();
        $this->logAudit($document, null, $rule->id, 'rule_applied', "Rule {$rule->code} applied", 'info');

        return [
            'rule_id' => $rule->id,
            'rule_code' => $rule->code,
            'matches_count' => $matches->count(),
            'matches' => $matches,
        ];
    }

    protected function matchTransaction(Document $document, MatchingRule $rule): \Illuminate\Database\Eloquent\Collection
    {
        $conditions = $rule->match_conditions;
        $query = Transaction::query();

        // Apply conditions based on rule configuration
        if (isset($conditions['date_range'])) {
            $days = $conditions['date_range'] ?? 7;
            $query->whereBetween('transaction_date', [
                $document->document_date->copy()->subDays($days),
                $document->document_date->copy()->addDays($days),
            ]);
        }

        if (isset($conditions['amount_match']) && $conditions['amount_match']) {
            $tolerance = $rule->tolerance_percentage / 100;
            $minAmount = $document->amount * (1 - $tolerance);
            $maxAmount = $document->amount * (1 + $tolerance);
            $query->whereBetween('total_price', [$minAmount, $maxAmount]);
        }

        if (isset($conditions['reference_match']) && $document->external_reference) {
            $query->where('transaction_number', 'like', '%' . $document->external_reference . '%');
        }

        $transactions = $query->get();
        $matches = collect();

        foreach ($transactions as $transaction) {
            $match = $this->createDocumentMatch($document, $transaction, $rule);
            $matches->push($match);
        }

        return $matches;
    }

    protected function matchPurchase(Document $document, MatchingRule $rule): \Illuminate\Database\Eloquent\Collection
    {
        $conditions = $rule->match_conditions;
        $query = Purchase::query();

        if (isset($conditions['date_range'])) {
            $days = $conditions['date_range'] ?? 7;
            $query->whereBetween('purchase_date', [
                $document->document_date->copy()->subDays($days),
                $document->document_date->copy()->addDays($days),
            ]);
        }

        if (isset($conditions['amount_match']) && $conditions['amount_match']) {
            $tolerance = $rule->tolerance_percentage / 100;
            $minAmount = $document->amount * (1 - $tolerance);
            $maxAmount = $document->amount * (1 + $tolerance);
            $query->whereBetween('total_price', [$minAmount, $maxAmount]);
        }

        if (isset($conditions['reference_match']) && $document->external_reference) {
            $query->where('purchase_number', 'like', '%' . $document->external_reference . '%');
        }

        $purchases = $query->get();
        $matches = collect();

        foreach ($purchases as $purchase) {
            $match = $this->createDocumentMatch($document, $purchase, $rule);
            $matches->push($match);
        }

        return $matches;
    }

    protected function matchStockMovement(Document $document, MatchingRule $rule): \Illuminate\Database\Eloquent\Collection
    {
        // Implement stock movement matching logic
        $conditions = $rule->match_conditions;
        $query = StockMovement::query();

        // Add matching conditions for stock movements
        if (isset($conditions['date_range'])) {
            $days = $conditions['date_range'] ?? 7;
            $query->whereBetween('created_at', [
                $document->document_date->copy()->subDays($days),
                $document->document_date->copy()->addDays($days),
            ]);
        }

        $movements = $query->get();
        $matches = collect();

        foreach ($movements as $movement) {
            $match = $this->createDocumentMatch($document, $movement, $rule);
            $matches->push($match);
        }

        return $matches;
    }

    protected function createDocumentMatch(Document $document, $entity, MatchingRule $rule): DocumentMatch
    {
        $documentAmount = $document->amount;
        $entityAmount = $this->getEntityAmount($entity);
        
        $discrepancy = abs($documentAmount - $entityAmount);
        $confidenceScore = $this->calculateConfidenceScore($document, $entity, $rule);
        
        $matchStatus = $this->determineMatchStatus($documentAmount, $entityAmount, $rule);

        $match = DocumentMatch::create([
            'document_id' => $document->id,
            'matchable_type' => get_class($entity),
            'matchable_id' => $entity->id,
            'matched_amount' => $entityAmount,
            'discrepancy_amount' => $discrepancy,
            'match_status' => $matchStatus,
            'confidence_score' => $confidenceScore,
            'matched_by' => auth()->id(),
            'matching_method' => 'automatic',
            'matching_rule_id' => $rule->id,
            'matched_at' => now(),
        ]);

        $this->logAudit($document, $match->id, $rule->id, 'matched', 
            "Matched with {$match->matchable_type}:{$match->matchable_id}", 
            $matchStatus === 'discrepancy' ? 'warning' : 'info'
        );

        return $match;
    }

    protected function getEntityAmount($entity): float
    {
        return match(get_class($entity)) {
            Transaction::class => $entity->total_price,
            Purchase::class => $entity->total_price,
            StockMovement::class => $entity->quantity * $entity->product->buy_price ?? 0,
            default => 0,
        };
    }

    protected function calculateConfidenceScore(Document $document, $entity, MatchingRule $rule): int
    {
        $score = 50; // Base score

        // Amount matching
        $documentAmount = $document->amount;
        $entityAmount = $this->getEntityAmount($entity);
        $amountDiff = abs($documentAmount - $entityAmount) / max($documentAmount, $entityAmount);
        
        if ($amountDiff < 0.01) $score += 30; // Perfect amount match
        elseif ($amountDiff < 0.05) $score += 20; // Close amount match
        elseif ($amountDiff < 0.10) $score += 10; // Acceptable amount match

        // Date proximity
        $entityDate = $this->getEntityDate($entity);
        $daysDiff = abs($document->document_date->diffInDays($entityDate));
        
        if ($daysDiff === 0) $score += 20; // Same day
        elseif ($daysDiff <= 1) $score += 15; // Within 1 day
        elseif ($daysDiff <= 3) $score += 10; // Within 3 days
        elseif ($daysDiff <= 7) $score += 5;  // Within 7 days

        // Reference matching
        if ($document->external_reference && str_contains($this->getEntityReference($entity), $document->external_reference)) {
            $score += 10;
        }

        return min($score, 100);
    }

    protected function getEntityDate($entity): \Illuminate\Support\Carbon
    {
        return match(get_class($entity)) {
            Transaction::class => $entity->transaction_date,
            Purchase::class => $entity->purchase_date,
            StockMovement::class => $entity->created_at,
            default => now(),
        };
    }

    protected function getEntityReference($entity): string
    {
        return match(get_class($entity)) {
            Transaction::class => $entity->transaction_number,
            Purchase::class => $entity->purchase_number,
            StockMovement::class => $entity->id,
            default => '',
        };
    }

    protected function determineMatchStatus(float $documentAmount, float $entityAmount, MatchingRule $rule): string
    {
        if ($documentAmount == $entityAmount) {
            return 'exact';
        }

        if ($rule->isWithinTolerance($documentAmount, $entityAmount)) {
            return 'partial';
        }

        return 'discrepancy';
    }

    protected function updateDocumentStatus(Document $document, array $matchingResults): void
    {
        $totalMatches = array_sum(array_column($matchingResults, 'matches_count'));
        
        if ($totalMatches === 0) {
            $document->status = 'unmatched';
        } elseif ($totalMatches === 1) {
            $document->status = 'matched';
            $document->matched_at = now();
        } else {
            $document->status = 'partial_match';
        }

        $document->save();
    }

    public function manualMatch(Document $document, $entity, int $userId, ?string $notes = null): DocumentMatch
    {
        return DB::transaction(function () use ($document, $entity, $userId, $notes) {
            $entityAmount = $this->getEntityAmount($entity);
            $discrepancy = abs($document->amount - $entityAmount);

            $match = DocumentMatch::create([
                'document_id' => $document->id,
                'matchable_type' => get_class($entity),
                'matchable_id' => $entity->id,
                'matched_amount' => $entityAmount,
                'discrepancy_amount' => $discrepancy,
                'match_status' => $discrepancy > 0 ? 'discrepancy' : 'exact',
                'confidence_score' => 100, // Manual matches get full confidence
                'matched_by' => $userId,
                'matching_method' => 'manual',
                'reconciliation_notes' => $notes,
                'matched_at' => now(),
            ]);

            $document->status = 'matched';
            $document->matched_at = now();
            $document->save();

            $this->logAudit($document, $match->id, null, 'manual_override', 
                "Manual match created by user {$userId}", 'info'
            );

            return $match;
        });
    }

    public function unmatchDocument(Document $document, int $userId): bool
    {
        return DB::transaction(function () use ($document, $userId) {
            $document->documentMatches()->delete();
            
            $document->status = 'unmatched';
            $document->matched_at = null;
            $document->save();

            $this->logAudit($document, null, null, 'unmatched', 
                "Document unmatched by user {$userId}", 'warning'
            );

            return true;
        });
    }

    protected function logAudit(Document $document, ?int $matchId, ?int $ruleId, string $action, string $details, string $severity): void
    {
        CrossMatchingAudit::create([
            'document_id' => $document->id,
            'document_match_id' => $matchId,
            'matching_rule_id' => $ruleId,
            'action' => $action,
            'action_details' => $details,
            'severity' => $severity,
            'performed_by' => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    public function generateReconciliationReport(\DateTime $startDate, \DateTime $endDate): array
    {
        $documents = Document::whereBetween('document_date', [$startDate, $endDate])->get();
        
        $matched = $documents->where('status', 'matched')->count();
        $unmatched = $documents->where('status', 'unmatched')->count();
        $discrepancies = $documents->where('status', 'discrepancy')->count();
        $partialMatches = $documents->where('status', 'partial_match')->count();

        $totalDiscrepancyAmount = DocumentMatch::whereHas('document', function ($q) use ($startDate, $endDate) {
            $q->whereBetween('document_date', [$startDate, $endDate]);
        })->sum('discrepancy_amount');

        return [
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
            'summary' => [
                'total_documents' => $documents->count(),
                'matched' => $matched,
                'unmatched' => $unmatched,
                'discrepancies' => $discrepancies,
                'partial_matches' => $partialMatches,
                'match_rate' => $documents->count() > 0 ? round(($matched / $documents->count()) * 100, 2) : 0,
            ],
            'financial' => [
                'total_discrepancy_amount' => $totalDiscrepancyAmount,
                'average_discrepancy' => $discrepancies > 0 ? $totalDiscrepancyAmount / $discrepancies : 0,
            ],
        ];
    }
}
