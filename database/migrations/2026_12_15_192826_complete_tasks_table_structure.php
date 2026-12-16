<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Cambiar project_id a cascadeOnDelete
            $table->dropForeign(['project_id']);
            $table->foreignId('project_id')->change()->constrained('projects')->cascadeOnDelete();

            // Aumentar longitud del código
            $table->string('code', 25)->change();

            // Agregar índice a priority si no existe
            if (! $this->hasIndex('tasks', 'tasks_priority_index')) {
                $table->index('priority');
            }

            // Agregar campos faltantes
            if (! Schema::hasColumn('tasks', 'due_date')) {
                $table->date('due_date')->nullable()->after('priority');
            }

            if (! Schema::hasColumn('tasks', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('tasks', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        // Actualizar valores de status si existen datos antiguos
        DB::table('tasks')->where('status', 'open')->update(['status' => 'pending']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'deleted_at')) {
                $table->dropSoftDeletes();
            }

            if (Schema::hasColumn('tasks', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }

            if (Schema::hasColumn('tasks', 'due_date')) {
                $table->dropColumn('due_date');
            }

            if ($this->hasIndex('tasks', 'tasks_priority_index')) {
                $table->dropIndex('tasks_priority_index');
            }
        });
    }

    /**
     * Check if an index exists on a table.
     */
    private function hasIndex(string $table, string $index): bool
    {
        $indexes = DB::select("SHOW INDEX FROM {$table}");

        foreach ($indexes as $idx) {
            if ($idx->Key_name === $index) {
                return true;
            }
        }

        return false;
    }
};
