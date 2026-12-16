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
        Schema::create('software_requirement_specs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('source_meeting_minute_id')->nullable()->constrained('meeting_minutes')->nullOnDelete();
            $table->string('title', 200);
            $table->string('subtitle', 220)->nullable();
            $table->string('version', 20)->default('V.1.0');
            $table->string('status', 20)->default('draft')->index();
            $table->date('issue_date');
            $table->string('organization', 180)->default('Palmas Oleaginosas Bucarelia S.A.S. NIT 860.009.787-9');
            $table->string('responsible_area', 150)->default('Gestión Informática');
            $table->string('source_document_label', 200)->nullable();
            $table->string('project_team', 255)->nullable();
            $table->string('author_name', 180)->nullable();
            $table->string('target_platform', 255)->nullable();
            $table->longText('introduction_background')->nullable();
            $table->text('system_purpose')->nullable();
            $table->json('specific_objectives')->nullable();
            $table->text('scope_summary')->nullable();
            $table->json('scope_modules')->nullable();
            $table->json('exclusions')->nullable();
            $table->longText('architecture_description')->nullable();
            $table->json('lifecycle_states')->nullable();
            $table->json('general_functions')->nullable();
            $table->json('user_roles')->nullable();
            $table->json('functional_requirements')->nullable();
            $table->json('non_functional_requirements')->nullable();
            $table->json('business_rules')->nullable();
            $table->json('technical_annex_entities')->nullable();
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
        Schema::dropIfExists('software_requirement_specs');
    }
};
