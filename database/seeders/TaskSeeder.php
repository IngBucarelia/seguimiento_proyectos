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
                'code' => 'PW-01',
                'project' => 'PW',
                'title' => 'Maquetación de la portada',
                'description' => 'Construir la portada principal del sitio web institucional con el diseño responsive aprobado.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'code' => 'PW-02',
                'project' => 'PW',
                'title' => 'Integración del formulario de contacto',
                'description' => 'Conectar el formulario de contacto con el correo institucional y validar el envío de mensajes.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_COMPLETED,
                'completed_at' => Carbon::today()->subDays(3)->setTime(16, 30),
            ],
            [
                'code' => 'PW-03',
                'project' => 'PW',
                'title' => 'Revisión de accesibilidad responsive',
                'description' => 'Validar contraste, navegación por teclado y adaptación de las vistas principales en dispositivos móviles.',
                'priority' => Task::PRIORITY_LOW,
                'status' => Task::STATUS_OPEN,
                'completed_at' => null,
            ],
            [
                'code' => 'CF-01',
                'project' => 'CF',
                'title' => 'Consolidar expediente documental de proveedores',
                'description' => 'Reunir documentos legales y certificados de calidad vigentes de los proveedores de fruto.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_OPEN,
                'completed_at' => null,
            ],
            [
                'code' => 'CF-02',
                'project' => 'CF',
                'title' => 'Validación de proveedores',
                'description' => 'Verificar el cumplimiento documental y las condiciones de recepción de los proveedores de fruto.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'code' => 'RD-01',
                'project' => 'RD',
                'title' => 'Entrevistas de desempeño',
                'description' => 'Coordinar y documentar las entrevistas de revisión de desempeño del equipo.',
                'priority' => Task::PRIORITY_MEDIUM,
                'status' => Task::STATUS_IN_PROGRESS,
                'completed_at' => null,
            ],
            [
                'code' => 'RD-02',
                'project' => 'RD',
                'title' => 'Entrega de matriz de evaluación',
                'description' => 'Publicar la matriz de evaluación por competencias y el manual de uso para líderes de área.',
                'priority' => Task::PRIORITY_HIGH,
                'status' => Task::STATUS_COMPLETED,
                'completed_at' => Carbon::today()->subDay()->setTime(11, 15),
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
