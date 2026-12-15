<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DailyLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DailyLogSeeder extends Seeder
{
    /**
     * Seed a realistic recent week of daily logs for the admin user.
     */
    public function run(): void
    {
        $admin = User::query()
            ->where('email', 'admin@revision.local')
            ->firstOrFail();

        $projects = Project::query()
            ->whereIn('code', ['PW', 'CF', 'RD'])
            ->get()
            ->keyBy('code');

        $tasks = [
            'PW-01' => ['project' => 'PW', 'title' => 'Maquetación de la portada'],
            'CF-02' => ['project' => 'CF', 'title' => 'Validación de proveedores'],
            'RD-01' => ['project' => 'RD', 'title' => 'Entrevistas de desempeño'],
        ];

        $taskModels = [];

        foreach ($tasks as $code => $taskData) {
            $taskModels[$code] = Task::query()->firstOrCreate(
                ['code' => $code],
                [
                    'project_id' => $projects->get($taskData['project'])?->id,
                    'title' => $taskData['title'],
                ],
            );
        }

        $weekStart = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $workingDate = $weekStart->toDateString();
        $nonWorkingDate = $weekStart->copy()->addDay()->toDateString();

        DB::transaction(function () use ($admin, $projects, $taskModels, $workingDate, $nonWorkingDate): void {
            $workingLog = DailyLog::query()->updateOrCreate(
                [
                    'user_id' => $admin->id,
                    'date' => $workingDate,
                ],
                [
                    'yesterday_summary' => 'Cierre de pendientes de la semana anterior y revisión del tablero de proyectos.',
                    'today_plan' => 'Completar entregables de los proyectos prioritarios y validar avances con el equipo.',
                    'impediments' => 'Sin impedimentos relevantes; se requiere confirmación de un proveedor.',
                    'is_non_working_day' => false,
                    'non_working_reason' => null,
                ],
            );

            $workingLog->items()->delete();

            $workingLog->items()->createMany([
                [
                    'project_id' => $projects->get('PW')?->id,
                    'task_id' => $taskModels['PW-01']->id,
                    'start_time' => '07:30',
                    'end_time' => '10:00',
                    'minutes' => 150,
                    'activity' => 'Revisión y maquetación de la portada del sitio web institucional.',
                ],
                [
                    'project_id' => $projects->get('CF')?->id,
                    'task_id' => $taskModels['CF-02']->id,
                    'start_time' => '10:15',
                    'end_time' => '13:00',
                    'minutes' => 165,
                    'activity' => 'Validación de documentación y seguimiento con proveedores de fruto.',
                ],
                [
                    'project_id' => $projects->get('RD')?->id,
                    'task_id' => $taskModels['RD-01']->id,
                    'start_time' => '14:00',
                    'end_time' => '16:45',
                    'minutes' => 165,
                    'activity' => 'Entrevistas de revisión de desempeño y registro de acuerdos.',
                ],
            ]);

            $nonWorkingLog = DailyLog::query()->updateOrCreate(
                [
                    'user_id' => $admin->id,
                    'date' => $nonWorkingDate,
                ],
                [
                    'yesterday_summary' => null,
                    'today_plan' => null,
                    'impediments' => null,
                    'is_non_working_day' => true,
                    'non_working_reason' => 'Día Festivo Nacional',
                ],
            );

            $nonWorkingLog->items()->delete();
        });
    }
}
