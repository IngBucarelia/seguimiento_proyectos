<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TaskSeeder extends Seeder
{
    /**
     * Seed initial example tasks across projects.
     */
    public function run(): void
    {
        $projects = Project::query()
            ->whereIn('code', ['PW', 'CF', 'RD'])
            ->get()
            ->keyBy('code');

        $tasks = [
            [
                'code' => 'PW-1',
                'project' => 'PW',
                'title' => 'Revisar cargue de políticas',
                'description' => 'Verificar que las políticas institucionales estén correctamente publicadas y accesibles en el sitio web.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_DONE,
                'completed_at' => Carbon::today()->subDays(5)->setTime(14, 30),
            ],
            [
                'code' => 'PW-2',
                'project' => 'PW',
                'title' => 'Actualización de módulos y optimización de carga en Página Web',
                'description' => 'Actualizar componentes, optimizar imágenes y mejorar tiempos de carga del sitio institucional.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'code' => 'CF-1',
                'project' => 'CF',
                'title' => 'Levantamiento en campo y análisis de Central Báscula',
                'description' => 'Realizar el análisis técnico en campo del sistema actual de la báscula y documentar los requerimientos.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_DONE,
                'completed_at' => Carbon::today()->subDays(10)->setTime(16, 0),
            ],
            [
                'code' => 'CF-2',
                'project' => 'CF',
                'title' => 'Desarrollo de aplicación Laravel para lectura de tarjetas NFC',
                'description' => 'Implementar el módulo de lectura y gestión de tarjetas NFC en la aplicación Laravel de la báscula.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'code' => 'RD-1',
                'project' => 'RD',
                'title' => 'Rediseño de módulos Zona de Gestación, Llamados de Atención y Novedades de Contrato',
                'description' => 'Rediseñar y mejorar la UX/UI de los módulos críticos del sistema de recursos humanos.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_REVIEW,
                'completed_at' => null,
            ],
        ];

        foreach ($tasks as $task) {
            $project = $projects->get($task['project']);

            if ($project === null) {
                continue;
            }

            Task::query()->firstOrCreate(
                ['code' => $task['code']],
                [
                    'project_id' => $project->id,
                    'title' => $task['title'],
                    'description' => $task['description'],
                    'priority' => $task['priority'],
                    'status' => $task['status'],
                    'completed_at' => $task['completed_at'],
                ],
            );
        }
    }
}
