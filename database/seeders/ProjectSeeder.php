<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed the initial projects.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'admin@revision.local')
            ->value('id');

        $projects = [
            [
                'code' => 'PW',
                'name' => 'Página Web',
                'description' => 'Diseño, desarrollo y publicación del sitio web institucional.',
                'status' => Project::STATUS_ACTIVE,
                'color' => '#2563eb',
            ],
            [
                'code' => 'CF',
                'name' => 'Compra Fruto',
                'description' => 'Gestión y seguimiento del proceso de compra de fruto.',
                'status' => Project::STATUS_ACTIVE,
                'color' => '#059669',
            ],
            [
                'code' => 'RD',
                'name' => 'Revisión Desempeño',
                'description' => 'Proceso de evaluación y revisión del desempeño del equipo.',
                'status' => Project::STATUS_ACTIVE,
                'color' => '#7c3aed',
            ],
        ];

        foreach ($projects as $project) {
            Project::query()->firstOrCreate(
                ['code' => $project['code']],
                [
                    'name' => $project['name'],
                    'description' => $project['description'],
                    'status' => $project['status'],
                    'color' => $project['color'],
                    'created_by' => $creatorId,
                ],
            );
        }
    }
}
