<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Catálogo centralizado de permisos del sistema con etiquetas en español.
 */
final class PermissionCatalog
{
    /**
     * Permisos agrupados por módulo.
     *
     * @var array<string, array<string, string>>
     */
    private const GROUPS = [
        'Mejoras' => [
            'view_improvement_suggestions' => 'Ver propuestas de mejora',
            'submit_improvement_suggestions' => 'Enviar propuestas de mejora',
            'review_improvement_suggestions' => 'Revisar y aprobar propuestas de mejora',
            'convert_improvement_suggestions' => 'Convertir propuestas de mejora en tareas',
            'delete_improvement_suggestions' => 'Eliminar propuestas de mejora',
        ],
        'Proyectos' => [
            'view_projects' => 'Ver proyectos',
            'create_projects' => 'Crear proyectos',
            'edit_projects' => 'Editar proyectos',
            'delete_projects' => 'Eliminar proyectos',
            'generate_project_report' => 'Generar reporte PDF de proyectos',
        ],
        'Tareas' => [
            'view_tasks' => 'Ver tareas',
            'create_tasks' => 'Crear tareas',
            'edit_tasks' => 'Editar tareas',
            'delete_tasks' => 'Eliminar tareas',
        ],
        'Seguimiento diario' => [
            'view_daily_logs' => 'Ver seguimientos diarios',
            'create_daily_logs' => 'Registrar seguimientos diarios',
            'edit_daily_logs' => 'Editar seguimientos diarios',
            'delete_daily_logs' => 'Eliminar seguimientos diarios',
            'generate_daily_logs_report' => 'Generar reporte PDF de seguimiento',
        ],
        'Actas de reunión' => [
            'view_meeting_minutes' => 'Ver actas de reunión',
            'create_meeting_minutes' => 'Crear actas de reunión',
            'edit_meeting_minutes' => 'Editar actas de reunión',
            'delete_meeting_minutes' => 'Eliminar actas de reunión',
        ],
        'Actas de entrega' => [
            'view_delivery_acts' => 'Ver actas de entrega',
            'create_delivery_acts' => 'Crear actas de entrega',
            'edit_delivery_acts' => 'Editar actas de entrega',
            'delete_delivery_acts' => 'Eliminar actas de entrega',
        ],
        'Requisitos ERS' => [
            'view_requirement_specs' => 'Ver especificaciones ERS',
            'create_requirement_specs' => 'Crear especificaciones ERS',
            'edit_requirement_specs' => 'Editar especificaciones ERS',
            'delete_requirement_specs' => 'Eliminar especificaciones ERS',
        ],
        'Inteligencia artificial' => [
            'use_ai' => 'Usar el asistente de IA',
        ],
        'Administración' => [
            'view_users' => 'Ver usuarios',
            'create_users' => 'Crear usuarios',
            'edit_users' => 'Editar usuarios',
            'deactivate_users' => 'Desactivar y reactivar usuarios',
            'view_roles' => 'Ver roles y permisos',
            'create_roles' => 'Crear roles',
            'edit_roles' => 'Editar roles y permisos',
        ],
    ];

    /**
     * Grupos de permisos: etiqueta del módulo => [slug => etiqueta en español].
     *
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        return self::GROUPS;
    }

    /**
     * Mapa plano de permisos: slug => etiqueta en español.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::GROUPS as $permissions) {
            foreach ($permissions as $name => $label) {
                $labels[$name] = $label;
            }
        }

        return $labels;
    }

    /**
     * Lista de todos los nombres de permisos del catálogo.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::labels());
    }

    /**
     * Etiqueta en español de un permiso; si no está en el catálogo devuelve su slug.
     */
    public static function label(string $name): string
    {
        return self::labels()[$name] ?? $name;
    }
}
