<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('primary_contact')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('category');
            $table->string('stage');
            $table->string('priority_lane');
            $table->string('health')->default('GREEN');
            $table->string('health_reason')->nullable();
            $table->unsignedTinyInteger('strategic_importance')->default(50);
            $table->unsignedTinyInteger('priority_override')->nullable();
            $table->string('priority_override_reason')->nullable();
            $table->foreignUlid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->ulid('primary_next_action_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('target_date')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('stage_changed_at');
            $table->boolean('is_private')->default(true);
            $table->boolean('is_archived')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('stage');
            $table->index('priority_lane');
            $table->index('health');
            $table->index('last_activity_at');
        });

        Schema::create('actions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->string('type');
            $table->string('status')->default('OPEN');
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('effort_level')->default('UNKNOWN');
            $table->unsignedTinyInteger('cash_proximity')->default(0);
            $table->unsignedTinyInteger('revenue_impact')->default(0);
            $table->unsignedTinyInteger('recurring_protection')->default(0);
            $table->unsignedTinyInteger('urgency')->default(30);
            $table->unsignedTinyInteger('waiting_age')->default(0);
            $table->unsignedTinyInteger('strategic_importance')->default(50);
            $table->unsignedTinyInteger('priority_score')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->string('source')->default('MANUAL');
            $table->json('why_now')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
            $table->index('priority_score');
            $table->index(['project_id', 'is_primary']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreign('primary_next_action_id')
                ->references('id')
                ->on('actions')
                ->nullOnDelete();
        });

        Schema::create('waiting_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('waiting_for_type');
            $table->string('waiting_for_name');
            $table->timestamp('waiting_since');
            $table->timestamp('last_contact_at')->nullable();
            $table->timestamp('next_followup_at')->nullable();
            $table->timestamp('expected_response_at')->nullable();
            $table->unsignedInteger('followup_count')->default(0);
            $table->unsignedSmallInteger('stale_after_days')->default(5);
            $table->string('status')->default('OPEN');
            $table->timestamps();

            $table->index(['status', 'next_followup_at']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('contract_type');
            $table->unsignedBigInteger('gross_amount')->nullable();
            $table->unsignedBigInteger('tracked_net_amount')->nullable();
            $table->string('billing_cycle')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('next_billing_at')->nullable();
            $table->string('status')->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('revenue_opportunities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('type');
            $table->unsignedBigInteger('potential_one_off')->nullable();
            $table->unsignedBigInteger('potential_mrr')->nullable();
            $table->unsignedTinyInteger('probability')->default(50);
            $table->string('stage');
            $table->timestamp('expected_decision_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('stage');
        });

        Schema::create('receivables', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('description');
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->string('status')->default('EXPECTED');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_followup_at')->nullable();
            $table->timestamp('next_followup_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('receivable_id')->nullable()->constrained('receivables')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamp('paid_at');
            $table->string('payment_method')->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('confirmed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('financial_goals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('target_amount');
            $table->unsignedBigInteger('current_amount')->nullable();
            $table->date('target_date')->nullable();
            $table->string('visibility')->default('private');
            $table->timestamps();
        });

        Schema::create('ideas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('problem')->nullable();
            $table->string('target_user')->nullable();
            $table->text('evidence')->nullable();
            $table->unsignedBigInteger('potential_revenue')->nullable();
            $table->boolean('paying_customer_exists')->default(false);
            $table->boolean('requested_by_client')->default(false);
            $table->string('estimated_effort')->nullable();
            $table->boolean('reuses_existing_work')->default(false);
            $table->boolean('validated_demand')->default(false);
            $table->boolean('significant_cost_reduction')->default(false);
            $table->string('status')->default('CAPTURED');
            $table->text('activation_reason')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('project_decisions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->text('decision');
            $table->text('reason')->nullable();
            $table->foreignId('decided_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('decided_at');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('project_notes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('project_activity', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('type');
            $table->string('summary');
            $table->string('source')->default('SYSTEM');
            $table->timestamp('occurred_at');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'occurred_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('entity_type');
            $table->string('entity_id');
            $table->string('action');
            $table->json('before_jsonb')->nullable();
            $table->json('after_jsonb')->nullable();
            $table->string('source')->default('MANUAL');
            $table->timestamp('created_at')->useCurrent();
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX actions_one_primary_per_project ON actions (project_id) WHERE is_primary = true');
        } else {
            DB::statement('CREATE UNIQUE INDEX actions_one_primary_per_project ON actions (project_id) WHERE is_primary = 1');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('project_activity');
        Schema::dropIfExists('project_notes');
        Schema::dropIfExists('project_decisions');
        Schema::dropIfExists('ideas');
        Schema::dropIfExists('financial_goals');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('revenue_opportunities');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('waiting_items');
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['primary_next_action_id']);
        });
        Schema::dropIfExists('actions');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('clients');
    }
};
