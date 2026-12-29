<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 : projets (liés au client et au devis accepté), jalons, tâches et temps passé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();                  // PRJ-2027-0001 (séquence « project »)
            $t->string('name', 200);
            $t->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $t->foreignId('quote_id')->nullable()->constrained('quotes')->nullOnDelete();
            $t->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 12)->default('planned');      // planned | active | on_hold | completed | cancelled
            $t->date('start_date')->nullable();
            $t->date('due_date')->nullable();
            $t->decimal('budget_amount', 15, 3)->nullable();   // HT
            $t->char('currency', 3);
            $t->decimal('budget_hours', 8, 2)->nullable();
            $t->text('description')->nullable();
            $t->boolean('client_visible')->default(false);     // visible dans l'espace client (phase 5)
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('milestones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $t->string('title', 200);
            $t->date('due_date')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $t->foreignId('milestone_id')->nullable()->constrained('milestones')->nullOnDelete();
            $t->string('title', 200);
            $t->text('description')->nullable();
            $t->string('status', 12)->default('todo');         // todo | in_progress | review | done
            $t->string('priority', 8)->default('normal');      // low | normal | high | urgent
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('due_date')->nullable();
            $t->decimal('estimate_hours', 7, 2)->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['project_id', 'status']);
            $t->index(['assignee_id', 'status']);
        });

        Schema::create('time_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $t->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->date('worked_on');
            $t->decimal('hours', 5, 2);
            $t->string('note', 500)->nullable();
            $t->timestamps();
            $t->index(['project_id', 'worked_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('projects');
    }
};
