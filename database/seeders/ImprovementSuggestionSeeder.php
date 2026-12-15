<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ImprovementSuggestion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ImprovementSuggestionSeeder extends Seeder
{
    /**
     * Seed initial example improvement suggestions.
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

        $suggestions = [
            [
                'project' => 'PW',
                'title' => 'Optimizar la carga diferida de imágenes en la galería institucional',
                'description' => "Actualmente la galería de la página web carga todas las fotografías al abrir la vista principal, lo que incrementa el tiempo de respuesta en conexiones móviles.\nSe propone implementar carga diferida (lazy loading), compresión automática y formatos WebP para las imágenes publicadas.",
                'expected_benefit' => 'Reducir al menos un 40% el peso inicial de la página y mejorar la experiencia de navegación en dispositivos móviles.',
                'priority' => ImprovementSuggestion::PRIORITY_HIGH,
                'status' => ImprovementSuggestion::STATUS_PENDING,
                'admin_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
            [
                'project' => 'CF',
                'title' => 'Automatizar la lista de verificación documental de proveedores',
                'description' => "La validación de documentos legales y certificados de calidad de proveedores se realiza actualmente en hojas de cálculo separadas, lo que dificulta detectar documentos vencidos.\nSe propone centralizar una lista de verificación por proveedor con alertas de vencimiento y estado de aprobación.",
                'expected_benefit' => 'Disminuir el tiempo de revisión semanal y evitar la recepción de fruto de proveedores con documentación incompleta.',
                'priority' => ImprovementSuggestion::PRIORITY_MEDIUM,
                'status' => ImprovementSuggestion::STATUS_UNDER_REVIEW,
                'admin_notes' => 'Se está revisando el alcance con el área de Compras para confirmar los tipos de documento obligatorios.',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
            [
                'project' => 'RD',
                'title' => 'Incorporar encuesta breve de retroalimentación posterior a la evaluación',
                'description' => "Al finalizar el proceso de revisión de desempeño no se recoge la percepción de los líderes sobre la claridad del formulario ni la utilidad de la retroalimentación entregada.\nSe propone añadir una encuesta breve de tres preguntas al cierre de cada evaluación.",
                'expected_benefit' => 'Identificar oportunidades de mejora en el proceso y aumentar la participación en el siguiente ciclo de evaluación.',
                'priority' => ImprovementSuggestion::PRIORITY_LOW,
                'status' => ImprovementSuggestion::STATUS_APPROVED,
                'admin_notes' => 'Propuesta aprobada para integrarla en la planificación del próximo ciclo de evaluación.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => Carbon::now()->subDay(),
            ],
        ];

        foreach ($suggestions as $suggestion) {
            $project = $projects->get($suggestion['project']);

            if ($project === null) {
                continue;
            }

            ImprovementSuggestion::query()->firstOrCreate(
                [
                    'title' => $suggestion['title'],
                    'project_id' => $project->id,
                ],
                [
                    'user_id' => $admin->id,
                    'description' => $suggestion['description'],
                    'expected_benefit' => $suggestion['expected_benefit'],
                    'priority' => $suggestion['priority'],
                    'status' => $suggestion['status'],
                    'admin_notes' => $suggestion['admin_notes'],
                    'reviewed_by' => $suggestion['reviewed_by'],
                    'reviewed_at' => $suggestion['reviewed_at'],
                ],
            );
        }
    }
}
