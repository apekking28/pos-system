<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('document_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->nullable();
            $table->string('matchable_type');
            $table->unsignedBigInteger('matchable_id');
            $table->decimal('matched_amount', 12, 2)->default(0);
            $table->decimal('discrepancy_amount', 12, 2)->default(0);
            $table->enum('match_status', ['exact', 'partial', 'discrepancy', 'manual']);
            $table->integer('confidence_score')->default(0);
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('matching_method', ['automatic', 'manual', 'rule_based', 'ai_assisted'])->default('automatic');
            $table->foreignId('matching_rule_id')->nullable();
            $table->text('reconciliation_notes')->nullable();
            $table->timestamp('matched_at');
            $table->timestamps();

            $table->index(['matchable_type', 'matchable_id']);
            $table->index('document_id');
            $table->index('match_status');
            $table->index('matched_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_matches');
    }
};
