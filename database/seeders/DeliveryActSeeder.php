<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DeliveryAct;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DeliveryActSeeder extends Seeder
{
    /**
     * Seed initial example delivery acts.
     */
    public function run(): void
    {
        $admin = User::query()
            ->where('email', 'admin@revision.local')
            ->firstOrFail();

        $webProject = Project::query()->where('code', 'PW')->firstOrFail();
        $performanceProject = Project::query()->where('code', 'RD')->firstOrFail();

        $year = Carbon::today()->year;

        DeliveryAct::query()->firstOrCreate(
            ['code' => sprintf('ACT-ENT-%d-0001', $year)],
            [
                'project_id' => $webProject->id,
                'title' => 'Entrega de módulos de seguimiento y documentación técnica',
                'delivery_date' => Carbon::today()->subDays(2)->toDateString(),
                'version_or_milestone' => 'v1.0 · Sprint 14',
                'summary' => "Entrega del paquete funcional con los módulos de Proyectos, Seguimiento Diario y Actas de Reunión, junto con la documentación técnica actualizada del repositorio.\nLa entrega incluye la configuración de referencia y las credenciales de prueba para validación del área usuaria.",
                'deliverables' => [
                    [
                        'name' => 'Repositorio GitHub actualizado',
                        'type' => 'Repositorio GitHub',
                        'notes' => 'Sincronización de la rama main con los commits de seguimiento diario, actas de reunión y correcciones de estilos Liquid Glass.',
                    ],
                    [
                        'name' => 'Documentación README.md',
                        'type' => 'Documentación README.md',
                        'notes' => 'Incluye requisitos de instalación, variables de entorno, ejecución de migraciones y guía de uso de los módulos.',
                    ],
                    [
                        'name' => 'Módulos de Proyectos y Seguimiento Diario',
                        'type' => 'Módulo / Código',
                        'notes' => 'CRUD en modales, tablero semanal con cálculo automático de horas y filtros reactivos.',
                    ],
                    [
                        'name' => 'Configuración de base de datos y seeders',
                        'type' => 'Configuración/BD',
                        'notes' => 'Migraciones, relaciones y datos iniciales de prueba para los módulos implementados.',
                    ],
                ],
                'acceptance_criteria' => "1. El sistema autentica correctamente al usuario administrador y protege las rutas por rol.\n2. Los módulos de Proyectos, Seguimiento Diario y Actas de Reunión permiten crear, editar, consultar y eliminar registros en modales.\n3. Las migraciones y seeders se ejecutan sin errores sobre una base de datos limpia.\n4. La documentación README.md permite levantar el proyecto siguiendo los pasos indicados.",
                'observations' => "Queda pendiente la validación visual final en los navegadores del equipo y la ejecución de la compilación de producción de assets (npm run build).\nEl módulo de Tareas y Mejoras continúa planificado para la siguiente iteración.",
                'delivered_by' => $admin->name,
                'received_by' => 'María Fernanda López — Gerencia de Proyectos',
                'status' => DeliveryAct::STATUS_ACCEPTED,
                'accepted_at' => now()->subDay(),
                'created_by' => $admin->id,
            ],
        );

        DeliveryAct::query()->firstOrCreate(
            ['code' => sprintf('ACT-ENT-%d-0002', $year)],
            [
                'project_id' => $performanceProject->id,
                'title' => 'Entrega de matriz de evaluación de desempeño',
                'delivery_date' => Carbon::today()->subDay()->toDateString(),
                'version_or_milestone' => 'v0.9 · Revisión previa',
                'summary' => 'Entrega preliminar de la matriz de evaluación por competencias y del manual de uso para líderes de área, previa a la validación con Recursos Humanos.',
                'deliverables' => [
                    [
                        'name' => 'Matriz de evaluación por competencias',
                        'type' => 'Documento / Hoja de cálculo',
                        'notes' => 'Consolida criterios, niveles de desempeño y ponderaciones por puesto.',
                    ],
                    [
                        'name' => 'Manual de uso para líderes',
                        'type' => 'Documento PDF',
                        'notes' => 'Guía práctica para calificar competencias y preparar la retroalimentación individual.',
                    ],
                ],
                'acceptance_criteria' => "1. La matriz incluye todas las competencias definidas por Recursos Humanos.\n2. Los porcentajes de ponderación suman 100% por cada perfil evaluado.\n3. El manual describe el proceso completo de evaluación y las fechas clave del ciclo.",
                'observations' => 'La versión definitiva se emitirá después de incorporar los comentarios de los líderes de área en la reunión de validación.',
                'delivered_by' => $admin->name,
                'received_by' => 'José Martínez — Administración',
                'status' => DeliveryAct::STATUS_DELIVERED,
                'created_by' => $admin->id,
            ],
        );
    }
}
