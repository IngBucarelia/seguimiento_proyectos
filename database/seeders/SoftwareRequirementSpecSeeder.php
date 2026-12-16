<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MeetingMinute;
use App\Models\Project;
use App\Models\SoftwareRequirementSpec;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SoftwareRequirementSpecSeeder extends Seeder
{
    /**
     * Seed a complete example ERS document for the CF project.
     */
    public function run(): void
    {
        $project = Project::query()->where('code', 'CF')->first();

        if ($project === null) {
            return;
        }

        $adminId = User::query()
            ->where('email', 'admin@revision.local')
            ->value('id');

        $year = (int) Carbon::today()->year;

        $sourceMinute = MeetingMinute::query()
            ->where('code', sprintf('ACT-MIN-%d-0001', $year))
            ->first();

        SoftwareRequirementSpec::query()->firstOrCreate(
            ['code' => sprintf('ERS-%d-0001', $year)],
            [
                'project_id' => $project->id,
                'source_meeting_minute_id' => $sourceMinute?->id,
                'title' => 'Sistema de Asignaciones de Cosecha — Compra de Fruto',
                'subtitle' => 'Especificación de Requisitos de Software (ERS) para la gestión y asignación de cosechas de proveedores de fruto',
                'version' => 'V.1.0',
                'status' => SoftwareRequirementSpec::STATUS_APPROVED,
                'issue_date' => Carbon::today()->subDays(2)->toDateString(),
                'organization' => SoftwareRequirementSpec::DEFAULT_ORGANIZATION,
                'responsible_area' => SoftwareRequirementSpec::DEFAULT_RESPONSIBLE_AREA,
                'source_document_label' => $sourceMinute !== null
                    ? sprintf('%s · %s', $sourceMinute->code, $sourceMinute->title)
                    : 'Levantamiento en planta — Proceso de compra de fruto',
                'project_team' => 'Gestión Informática, Responsable de Compras, Supervisor de Operaciones, Auxiliar de Báscula',
                'author_name' => 'Ingeniero de Desarrollo — Gestión Informática',
                'target_platform' => 'Aplicación web Laravel 12 + MySQL (PWA), accesible desde red interna',
                'introduction_background' => "Actualmente, Palmas Oleaginosas Bucarelia S.A.S. realiza la asignación de cosechas a los proveedores de fruto mediante registros manuales en hojas de cálculo y llamadas telefónicas. Este proceso genera reprocesos, pérdida de trazabilidad entre la validación documental del proveedor, la asignación de la cosecha y la recepción en planta, y dificulta el control de los cupos diarios de recepción.\n\nComo resultado del levantamiento realizado en planta, se identificó la necesidad de contar con un sistema interno que centralice el expediente de proveedores, programe las asignaciones de cosecha por fecha y turno, registre la recepción en báscula y genere indicadores confiables para la toma de decisiones de compras y operaciones.",
                'system_purpose' => 'El sistema de Asignaciones de Cosecha tiene como propósito controlar de forma integral el proceso de compra de fruto: desde la validación documental de proveedores hasta la programación de cosechas, la recepción en báscula y el cierre del ciclo con la generación de reportes operativos. Busca reducir errores de registro, asegurar el cumplimiento documental de los proveedores y dar visibilidad en tiempo real de los cupos y entregas del día.',
                'specific_objectives' => [
                    'Centralizar el expediente documental y el estado de validación de cada proveedor de fruto.',
                    'Programar y asignar cosechas por proveedor, fecha y turno, controlando los cupos diarios de recepción en planta.',
                    'Registrar la recepción de fruto en báscula y conciliar cantidades asignadas contra cantidades recibidas.',
                    'Generar reportes e indicadores de cumplimiento de proveedores, asignaciones y recepción diaria.',
                    'Alertar vencimientos documentales y asignaciones pendientes de confirmación o cierre.',
                ],
                'scope_summary' => 'El sistema cubre la gestión de proveedores de fruto, la programación y asignación de cosechas, el registro de recepción en báscula y la consulta de reportes operativos. Opera en la red interna de la empresa con acceso por roles diferenciados para compras, operaciones y báscula.',
                'scope_modules' => [
                    [
                        'module' => 'Proveedores de fruto',
                        'scope_description' => 'Registro de proveedores, carga y control documental (documentos legales y certificados de calidad), estado de validación y alertas de vencimiento.',
                    ],
                    [
                        'module' => 'Asignación de cosecha',
                        'scope_description' => 'Programación de cosechas por proveedor, fecha y turno; asignación de cupos diarios; confirmación, reprogramación y cancelación de asignaciones.',
                    ],
                    [
                        'module' => 'Recepción en báscula',
                        'scope_description' => 'Registro de ingreso de vehículos, peso bruto/tara/neto, asociación con la asignación del día y cierre de la recepción.',
                    ],
                    [
                        'module' => 'Reportes e indicadores',
                        'scope_description' => 'Reporte diario de asignaciones y recepción, cumplimiento por proveedor, estado documental y exportación a CSV/Excel.',
                    ],
                ],
                'exclusions' => [
                    'El sistema no realizará pagos a proveedores ni integración con el ERP contable en esta primera versión.',
                    'No incluye la gestión de inventarios de fruto en proceso ni la programación de transporte de terceros.',
                    'No contempla notificaciones por correo masivo a proveedores externos; las alertas son internas por rol.',
                ],
                'architecture_description' => "El sistema se construye como una aplicación web monolítica con Laravel 12 y MySQL, bajo una arquitectura MVC con interfaces reactivas (Livewire 3) y diseño Liquid Glass:\n\n- Capa de presentación: componentes Livewire y vistas Blade con Tailwind CSS, con modales de vidrio para crear, ver y editar registros sin cambiar de página.\n- Capa de negocio: modelos Eloquent, políticas de autorización por rol (admin) y validaciones en servidor.\n- Capa de datos: base de datos MySQL con migraciones versionadas, relaciones con integridad referencial y borrado lógico (soft deletes) en documentos maestros.\n\nLa aplicación se despliega en el servidor interno (XAMPP/Apache) y puede instalarse como PWA en equipos de planta para consulta rápida. Los documentos formales (actas y ERS) cuentan con vista imprimible lista para PDF desde el navegador.",
                'lifecycle_states' => [
                    [
                        'state' => 'Solicitud registrada',
                        'responsible' => 'Responsable de Compras',
                        'description' => 'Se registra la solicitud de asignación de cosecha del proveedor para una fecha y turno determinados.',
                    ],
                    [
                        'state' => 'En validación documental',
                        'responsible' => 'Responsable de Compras',
                        'description' => 'Se verifica que el proveedor cuenta con documentación vigente; si falta algún documento, la asignación queda bloqueada.',
                    ],
                    [
                        'state' => 'Asignada',
                        'responsible' => 'Supervisor de Operaciones',
                        'description' => 'La asignación se confirma y consume el cupo diario de recepción de planta para el turno indicado.',
                    ],
                    [
                        'state' => 'Recibida / Cerrada',
                        'responsible' => 'Auxiliar de Báscula',
                        'description' => 'Se registra el ingreso en báscula, se concilian cantidades y la asignación queda cerrada con su reporte.',
                    ],
                ],
                'general_functions' => [
                    'Registrar y consultar proveedores de fruto con su expediente documental.',
                    'Programar asignaciones de cosecha por fecha, turno y cupo diario.',
                    'Controlar el estado de cada asignación: registrada, validada, asignada, recibida y cerrada.',
                    'Registrar la recepción en báscula y conciliar lo asignado contra lo recibido.',
                    'Generar alertas de vencimiento documental y de asignaciones sin cierre.',
                    'Consultar reportes diarios y por proveedor, con exportación a CSV/Excel.',
                ],
                'user_roles' => [
                    [
                        'role_name' => 'Administrador del Sistema',
                        'scope_route' => 'Todos los módulos (Proyectos, Tareas, Seguimiento, Actas, ERS)',
                        'responsibilities' => 'Administra proyectos, documentos ERS, actas y usuarios; aprueba versiones de la especificación y configura el sistema.',
                    ],
                    [
                        'role_name' => 'Responsable de Compras',
                        'scope_route' => 'Proveedores, Asignación de cosecha, Reportes',
                        'responsibilities' => 'Gestiona proveedores y su documentación, programa asignaciones de cosecha y hace seguimiento al cumplimiento.',
                    ],
                    [
                        'role_name' => 'Supervisor de Operaciones',
                        'scope_route' => 'Asignación de cosecha, Recepción en báscula, Reportes',
                        'responsibilities' => 'Confirma asignaciones según cupos de planta, supervisa la recepción diaria y revisa desviaciones.',
                    ],
                    [
                        'role_name' => 'Auxiliar de Báscula',
                        'scope_route' => 'Recepción en báscula',
                        'responsibilities' => 'Registra el ingreso de vehículos y los pesos de recepción, y cierra cada asignación recibida.',
                    ],
                ],
                'functional_requirements' => [
                    [
                        'code' => 'RF-01',
                        'name' => 'Registro y validación de proveedores',
                        'description' => 'El sistema debe permitir registrar proveedores de fruto con sus datos básicos y controlar el estado de su expediente documental (vigente, pendiente, vencido).',
                        'priority' => SoftwareRequirementSpec::PRIORITY_HIGH,
                    ],
                    [
                        'code' => 'RF-02',
                        'name' => 'Programación de asignaciones de cosecha',
                        'description' => 'El sistema debe permitir programar asignaciones de cosecha por proveedor, fecha y turno, indicando el cupo asignado en toneladas.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_HIGH,
                    ],
                    [
                        'code' => 'RF-03',
                        'name' => 'Control de cupos diarios de recepción',
                        'description' => 'El sistema debe validar que la suma de cupos asignados por día no supere la capacidad diaria de recepción configurada para planta.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_HIGH,
                    ],
                    [
                        'code' => 'RF-04',
                        'name' => 'Registro de recepción en báscula',
                        'description' => 'El sistema debe registrar peso bruto, tara y neto de cada vehículo, asociándolo a la asignación correspondiente del día.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
                    ],
                    [
                        'code' => 'RF-05',
                        'name' => 'Reportes de asignaciones y recepción',
                        'description' => 'El sistema debe generar el reporte diario de asignaciones, recepción y cumplimiento por proveedor, con exportación a CSV.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
                    ],
                ],
                'non_functional_requirements' => [
                    [
                        'code' => 'RNF-01',
                        'name' => 'Seguridad y control de acceso',
                        'description' => 'El sistema debe autenticar usuarios y restringir cada módulo según el rol asignado; solo el administrador gestiona proyectos, actas y documentos ERS.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_HIGH,
                    ],
                    [
                        'code' => 'RNF-02',
                        'name' => 'Disponibilidad en red interna',
                        'description' => 'El sistema debe estar disponible en la red interna de la empresa durante el horario operativo de planta, con tiempos de respuesta menores a 3 segundos por consulta.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_HIGH,
                    ],
                    [
                        'code' => 'RNF-03',
                        'name' => 'Trazabilidad y auditoría',
                        'description' => 'El sistema debe conservar el historial de creación y modificación de documentos y asignaciones, aplicando borrado lógico en registros maestros.',
                        'priority' => SoftwareRequirementSpec::PRIORITY_MEDIUM,
                    ],
                ],
                'business_rules' => [
                    [
                        'code' => 'RN-01',
                        'name' => 'Proveedor con expediente vigente',
                        'definition' => 'Solo se puede asignar cosecha a proveedores cuyo expediente documental esté vigente y validado; con documentos vencidos la asignación se bloquea.',
                    ],
                    [
                        'code' => 'RN-02',
                        'name' => 'Cupo diario máximo de planta',
                        'definition' => 'La sumatoria de cupos asignados por día no puede superar la capacidad diaria de recepción definida por Operaciones.',
                    ],
                    [
                        'code' => 'RN-03',
                        'name' => 'Cierre de asignación con recepción',
                        'definition' => 'Una asignación solo puede cerrarse cuando tiene registrada su recepción en báscula con peso neto mayor a cero.',
                    ],
                    [
                        'code' => 'RN-04',
                        'name' => 'Tolerancia de recepción',
                        'definition' => 'Si la cantidad recibida difiere de la asignada en más del 10 %, la asignación requiere revisación y novedad registrada por el Supervisor.',
                    ],
                ],
                'technical_annex_entities' => [
                    [
                        'entity' => 'proveedores',
                        'attributes' => 'id, nombre, nit, contacto, estado_validacion, fecha_vencimiento_documento, created_at, updated_at, deleted_at',
                        'function' => 'Almacena los proveedores de fruto y el estado de su expediente documental.',
                    ],
                    [
                        'entity' => 'asignaciones_cosecha',
                        'attributes' => 'id, proveedor_id, fecha, turno, cupo_toneladas, estado, created_by, created_at, updated_at',
                        'function' => 'Programa y controla las asignaciones de cosecha por proveedor, fecha y turno.',
                    ],
                    [
                        'entity' => 'recepciones_bascula',
                        'attributes' => 'id, asignacion_id, placa_vehiculo, peso_bruto, tara, peso_neto, hora_ingreso, observaciones',
                        'function' => 'Registra la recepción de fruto en báscula asociada a cada asignación.',
                    ],
                ],
                'created_by' => $adminId,
            ],
        );
    }
}
