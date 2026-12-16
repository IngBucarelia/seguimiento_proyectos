<?php

declare(strict_types=1);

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
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('requirement_spec_id')
                ->nullable()
                ->after('project_id')
                ->constrained('software_requirement_specs')
                ->nullOnDelete();
            $table->string('requirement_type', 20)->nullable()->after('requirement_spec_id');
            $table->string('requirement_code', 20)->nullable()->after('requirement_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requirement_spec_id');
            $table->dropColumn(['requirement_type', 'requirement_code']);
        });
    }
};
