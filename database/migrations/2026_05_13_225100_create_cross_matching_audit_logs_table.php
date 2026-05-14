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
        Schema::create('cross_matching_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->nullable();
            $table->foreignId('document_match_id')->nullable();
            $table->foreignId('matching_rule_id')->nullable();
            $table->enum('action', ['uploaded', 'matched', 'unmatched', 'discrepancy_found', 'manual_override', 'rule_applied', 'validation_failed', 'approved', 'rejected']);
            $table->text('action_details')->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->enum('severity', ['info', 'warning', 'error', 'critical'])->default('info');
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at');

            $table->index('document_id');
            $table->index('action');
            $table->index('severity');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cross_matching_audit_logs');
    }
};
