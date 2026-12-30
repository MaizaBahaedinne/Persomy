<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 20);                 // question, support, change, billing, other
            $t->string('subject', 150);
            $t->string('status', 20)->default('open');  // open, in_progress, answered, closed
            $t->dateTime('last_message_at');
            $t->dateTime('client_read_at')->nullable(); // dernière lecture par le client
            $t->dateTime('closed_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
            $t->index(['status', 'last_message_at']);
        });
        Schema::create('client_request_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_request_id')->constrained()->cascadeOnDelete();
            $t->string('author_type', 10);              // client, staff
            $t->foreignId('client_account_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_request_messages');
        Schema::dropIfExists('client_requests');
    }
};
