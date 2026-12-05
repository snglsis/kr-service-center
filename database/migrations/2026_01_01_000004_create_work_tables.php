<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('service_requests')->restrictOnDelete();
            $table->foreignId('executor_id')->constrained('users')->restrictOnDelete();
            $table->text('description');
            $table->text('recommendation')->nullable();
            $table->timestamp('diagnosed_at');
        });

        Schema::create('work_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('request_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('service_requests')->restrictOnDelete();
            $table->foreignId('work_type_id')->constrained('work_types')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->string('approval_status', 30)->default('PENDING');
            $table->timestamp('approved_at')->nullable();
            $table->index(['request_id', 'approval_status']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('service_requests')->restrictOnDelete();
            $table->foreignId('executor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 30)->default('active');
            // Дорівнює request_id для активного призначення, NULL для історичних.
            // Унікальний індекс допускає багато NULL, тому активне призначення може бути лише одне.
            $table->unsignedBigInteger('active_request_id')->nullable()->unique();
        });

        Schema::create('request_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('service_requests')->restrictOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('changed_at');
            $table->text('comment')->nullable();
            $table->index(['request_id', 'changed_at']);
        });

        Schema::create('execution_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('service_requests')->restrictOnDelete();
            $table->foreignId('executor_id')->constrained('users')->restrictOnDelete();
            $table->text('result_description');
            $table->timestamp('performed_at');
            $table->text('notes')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['execution_results', 'request_status_history', 'assignments', 'request_works', 'work_types', 'diagnoses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
