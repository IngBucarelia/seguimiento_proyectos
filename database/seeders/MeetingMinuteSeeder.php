<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class MeetingMinuteSeeder extends Seeder
{
    /**
     * Seed initial example meeting minutes.
     */
    public function run(): void
    {
        $admin = User::query()
            ->where('email', 'admin@revision.local')
            ->firstOrFail();

        $projects = Project::query()
            ->whereIn('code', ['CF', 'PW'])
            ->get()
            ->keyBy('code');

        $year = Carbon::today()->year;
        $projectMeetingDate = Carbon::today()->subDays(3)->toDateString();
        $generalMeetingDate = Carbon::today()->subDay()->toDateString();

        MeetingMinute::query()->firstOrCreate(
            ['code' => sprintf('ACT-MIN-%d-0001', $year)],
            [
                'project_id' => $projects->get('CF')?->id,
                'title' => 'Reunión de levantamiento y situación en planta',
                'meeting_date' => $projectMeetingDate,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'location_or_link' => 'Planta / Campo — Sala de reuniones',
                'attendees' => [
                    ['name' => 'Administrador del Sistema', 'role' => 'Gerencia de Proyectos'],
                    ['name' => 'Laura Méndez', 'role' => 'Responsable de Compras'],
                    ['name' => 'Carlos Rivas', 'role' => 'Supervisor de Operaciones'],
                ],
                'agenda' => "1. Revisión del estado actual del proceso de compra de fruto.\n2. Validación de proveedores y documentación pendiente.\n3. Definición de responsables y próximos hitos.",
                'notes' => "Se realizó un recorrido por la planta para verificar el estado de recepción y almacenamiento.\nSe identificó que dos proveedores aún tienen pendiente la entrega de documentación legal y certificados de calidad.",
                'agreements' => "1. Completar el expediente documental de proveedores antes del cierre de la semana.\n2. Programar una visita de verificación a la planta para validar condiciones de entrega.\n3. Mantener actualizado el estatus del proyecto en el seguimiento semanal.",
                'action_items' => [
                    [
                        'description' => 'Consolidar expediente documental de proveedores aprobados.',
                        'responsible' => 'Laura Méndez',
                        'due_date' => Carbon::today()->addDays(5)->toDateString(),
                        'converted_task_id' => null,
                    ],
                    [
                        'description' => 'Coordinar visita de verificación a planta con el equipo de operaciones.',
                        'responsible' => 'Carlos Rivas',
                        'due_date' => Carbon::today()->addDays(8)->toDateString(),
                        'converted_task_id' => null,
                    ],
                ],
                'created_by' => $admin->id,
            ],
        );

        MeetingMinute::query()->firstOrCreate(
            ['code' => sprintf('ACT-MIN-%d-0002', $year)],
            [
                'project_id' => null,
                'title' => 'Reunión general de coordinación operativa',
                'meeting_date' => $generalMeetingDate,
                'start_time' => '15:00',
                'end_time' => '16:00',
                'location_or_link' => 'Google Meet',
                'attendees' => [
                    ['name' => 'Administrador del Sistema', 'role' => 'Gerencia de Proyectos'],
                    ['name' => 'María Fernanda López', 'role' => 'Recursos Humanos'],
                    ['name' => 'José Martínez', 'role' => 'Administración'],
                ],
                'agenda' => "1. Seguimiento a acuerdos de la semana anterior.\n2. Prioridades operativas del equipo.\n3. Varios.",
                'notes' => "Se revisaron los pendientes generales de las áreas y se confirmó el calendario de entregas internas para la próxima semana.\nNo se presentaron bloqueos críticos.",
                'agreements' => "1. Cada área enviará su reporte semanal antes del viernes.\n2. Se definirá el calendario de capacitaciones internas en la próxima reunión.",
                'action_items' => [
                    [
                        'description' => 'Enviar reporte semanal consolidado de cada área.',
                        'responsible' => 'José Martínez',
                        'due_date' => Carbon::today()->addDays(4)->toDateString(),
                        'converted_task_id' => null,
                    ],
                ],
                'created_by' => $admin->id,
            ],
        );
    }
}
