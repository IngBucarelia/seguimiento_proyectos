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
        Schema::create('delivery_acts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title', 180);
            $table->date('delivery_date')->index();
            $table->string('version_or_milestone', 80)->nullable();
            $table->text('summary')->nullable();
            $table->json('deliverables')->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->text('observations')->nullable();
            $table->string('delivered_by', 150)->nullable();
            $table->string('received_by', 150)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_acts');
    }
};
