@extends('pdf.layouts.corporate')

@section('pdfTitle', 'ERS '.$spec->code.' '.$spec->version.' — '.$spec->title)

@section('content')
    @php
        $project = $spec->project;
        $sourceMinute = $spec->sourceMeetingMinute;
        $creator = $spec->creator;
        $issueDate = $spec->issue_date?->format('d/m/Y') ?? '—';

        $listValues = static function (mixed $values): array {
            if (! is_array($values)) {
                return [];
            }

            $result = [];

            foreach ($values as $value) {
                $text = is_array($value) ? (string) ($value['value'] ?? '') : (string) $value;

                if (trim($text) !== '') {
                    $result[] = $text;
                }
            }

            return $result;
        };

        $rowList = static function (mixed $rows): array {
            return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
        };

        $priorityClass = static function (mixed $priority): string {
            return match (strtolower(trim((string) $priority))) {
                'alta', 'high', 'h' => 'badge-danger',
                'baja', 'low', 'b' => 'badge-low',
                default => 'badge-warning',
            };
        };

        $specificObjectives = $listValues($spec->specific_objectives);
        $exclusions = $listValues($spec->exclusions);
        $generalFunctions = $listValues($spec->general_functions);
        $scopeModules = $rowList($spec->scope_modules);
        $lifecycleStates = $rowList($spec->lifecycle_states);
        $userRoles = $rowList($spec->user_roles);
        $functionalRequirements = $rowList($spec->functional_requirements);
        $nonFunctionalRequirements = $rowList($spec->non_functional_requirements);
        $businessRules = $rowList($spec->business_rules);
        $technicalAnnexEntities = $rowList($spec->technical_annex_entities);
    @endphp

    <div class="doc-title-box">
        <div class="doc-kicker">Análisis y especificación de requisitos de software</div>
        <h1>{{ $spec->title }}</h1>
        <p class="doc-subtitle">{{ $project ? $project->name : $spec->code.' · '.$spec->version }}</p>
        @if(filled($spec->subtitle))
            <p class="doc-note">{{ $spec->subtitle }}</p>
        @endif
    </div>

    <table class="meta-table">
        <thead>
            <tr>
                <th>Campo</th>
                <th>Detalle del documento</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th>Código</th>
                <td class="mono">{{ $spec->code }}</td>
            </tr>
            <tr>
                <th>Versión</th>
                <td>{{ $spec->version }}</td>
            </tr>
            <tr>
                <th>Estado</th>
                <td><span class="badge badge-{{ $spec->status_variant }}">{{ $spec->status_label }}</span></td>
            </tr>
            <tr>
                <th>Fecha de emisión</th>
                <td>{{ $issueDate }}</td>
            </tr>
            <tr>
                <th>Proyecto</th>
                <td>{{ $project ? $project->code.' · '.$project->name : '—' }}</td>
            </tr>
            <tr>
                <th>Organización</th>
                <td>{{ filled($spec->organization) ? $spec->organization : '—' }}</td>
            </tr>
            <tr>
                <th>Área responsable</th>
                <td>{{ filled($spec->responsible_area) ? $spec->responsible_area : '—' }}</td>
            </tr>
            <tr>
                <th>Documento origen</th>
                <td>{{ filled($spec->source_document_label) ? $spec->source_document_label : '—' }}</td>
            </tr>
            <tr>
                <th>Acta de reunión origen</th>
                <td>{{ $sourceMinute ? $sourceMinute->code.' · '.$sourceMinute->title.' ('.($sourceMinute->meeting_date?->format('d/m/Y') ?? '—').')' : '—' }}</td>
            </tr>
            <tr>
                <th>Equipo de proyecto</th>
                <td>{{ filled($spec->project_team) ? $spec->project_team : '—' }}</td>
            </tr>
            <tr>
                <th>Autor / Desarrollo</th>
                <td>{{ filled($spec->author_name) ? $spec->author_name : '—' }}</td>
            </tr>
            <tr>
                <th>Plataforma objetivo</th>
                <td>{{ filled($spec->target_platform) ? $spec->target_platform : '—' }}</td>
            </tr>
            <tr>
                <th>Creado por</th>
                <td>{{ $creator?->name ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section">
        <h2>1. Introducción y antecedentes</h2>
        @if(filled($spec->introduction_background))
            <p>{!! nl2br(e($spec->introduction_background)) !!}</p>
        @else
            <p class="empty">Sin contenido registrado en esta sección.</p>
        @endif
    </div>

    <div class="section">
        <h2>2. Propósito del sistema y objetivos específicos</h2>
        @if(filled($spec->system_purpose))
            <p>{!! nl2br(e($spec->system_purpose)) !!}</p>
        @endif
        @if($specificObjectives !== [])
            <h3>Objetivos específicos</h3>
            <ul>
                @foreach($specificObjectives as $objective)
                    <li>{{ $objective }}</li>
                @endforeach
            </ul>
        @elseif(! filled($spec->system_purpose))
            <p class="empty">Sin contenido registrado en esta sección.</p>
        @endif
    </div>

    <div class="section">
        <h2>3. Alcance del sistema</h2>
        @if(filled($spec->scope_summary))
            <p>{!! nl2br(e($spec->scope_summary)) !!}</p>
        @endif
        @if($scopeModules !== [])
            <h3>Módulos de alcance</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 28%">Módulo</th>
                        <th>Descripción del alcance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($scopeModules as $moduleRow)
                        <tr>
                            <td>{{ filled($moduleRow['module'] ?? null) ? $moduleRow['module'] : '—' }}</td>
                            <td>{{ filled($moduleRow['scope_description'] ?? null) ? $moduleRow['scope_description'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if($exclusions !== [])
            <h3>Exclusiones explícitas</h3>
            <ul>
                @foreach($exclusions as $exclusion)
                    <li>{{ $exclusion }}</li>
                @endforeach
            </ul>
        @elseif(! filled($spec->scope_summary) && $scopeModules === [])
            <p class="empty">Sin contenido registrado en esta sección.</p>
        @endif
    </div>

    <div class="section">
        <h2>4. Arquitectura operativa y ciclo de vida</h2>
        @if(filled($spec->architecture_description))
            <p>{!! nl2br(e($spec->architecture_description)) !!}</p>
        @endif
        @if($lifecycleStates !== [])
            <h3>Estados / ciclo de vida</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 24%">Estado</th>
                        <th style="width: 24%">Responsable</th>
                        <th>Descripción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lifecycleStates as $stateRow)
                        <tr>
                            <td>{{ filled($stateRow['state'] ?? null) ? $stateRow['state'] : '—' }}</td>
                            <td>{{ filled($stateRow['responsible'] ?? null) ? $stateRow['responsible'] : '—' }}</td>
                            <td>{{ filled($stateRow['description'] ?? null) ? $stateRow['description'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif(! filled($spec->architecture_description))
            <p class="empty">Sin contenido registrado en esta sección.</p>
        @endif
    </div>

    <div class="section">
        <h2>5. Funciones generales del sistema</h2>
        @if($generalFunctions !== [])
            <ul>
                @foreach($generalFunctions as $function)
                    <li>{{ $function }}</li>
                @endforeach
            </ul>
        @else
            <p class="empty">Sin contenido registrado en esta sección.</p>
        @endif
    </div>

    <div class="section">
        <h2>6. Roles de usuario</h2>
        @if($userRoles !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 24%">Rol</th>
                        <th style="width: 28%">Alcance / ruta</th>
                        <th>Responsabilidades</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($userRoles as $roleRow)
                        <tr>
                            <td>{{ filled($roleRow['role_name'] ?? null) ? $roleRow['role_name'] : '—' }}</td>
                            <td>{{ filled($roleRow['scope_route'] ?? null) ? $roleRow['scope_route'] : '—' }}</td>
                            <td>{{ filled($roleRow['responsibilities'] ?? null) ? $roleRow['responsibilities'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin roles de usuario registrados.</p>
        @endif
    </div>

    <div class="section">
        <h2>7. Requisitos funcionales (RF)</h2>
        @if($functionalRequirements !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 12%">Código</th>
                        <th style="width: 24%">Requisito</th>
                        <th>Descripción</th>
                        <th style="width: 12%">Prioridad</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($functionalRequirements as $rf)
                        <tr>
                            <td class="mono">{{ filled($rf['code'] ?? null) ? $rf['code'] : '—' }}</td>
                            <td>{{ filled($rf['name'] ?? null) ? $rf['name'] : '—' }}</td>
                            <td>{{ filled($rf['description'] ?? null) ? $rf['description'] : '—' }}</td>
                            <td><span class="badge {{ $priorityClass($rf['priority'] ?? null) }}">{{ filled($rf['priority'] ?? null) ? $rf['priority'] : '—' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin requisitos funcionales documentados.</p>
        @endif
    </div>

    <div class="section">
        <h2>8. Requisitos no funcionales (RNF)</h2>
        @if($nonFunctionalRequirements !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 12%">Código</th>
                        <th style="width: 24%">Requisito</th>
                        <th>Descripción</th>
                        <th style="width: 12%">Prioridad</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($nonFunctionalRequirements as $rnf)
                        <tr>
                            <td class="mono">{{ filled($rnf['code'] ?? null) ? $rnf['code'] : '—' }}</td>
                            <td>{{ filled($rnf['name'] ?? null) ? $rnf['name'] : '—' }}</td>
                            <td>{{ filled($rnf['description'] ?? null) ? $rnf['description'] : '—' }}</td>
                            <td><span class="badge {{ $priorityClass($rnf['priority'] ?? null) }}">{{ filled($rnf['priority'] ?? null) ? $rnf['priority'] : '—' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin requisitos no funcionales documentados.</p>
        @endif
    </div>

    <div class="section">
        <h2>9. Reglas de negocio (RN)</h2>
        @if($businessRules !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 12%">Código</th>
                        <th style="width: 28%">Regla</th>
                        <th>Definición</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($businessRules as $rule)
                        <tr>
                            <td class="mono">{{ filled($rule['code'] ?? null) ? $rule['code'] : '—' }}</td>
                            <td>{{ filled($rule['name'] ?? null) ? $rule['name'] : '—' }}</td>
                            <td>{{ filled($rule['definition'] ?? null) ? $rule['definition'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin reglas de negocio documentadas.</p>
        @endif
    </div>

    <div class="section">
        <h2>10. Anexo técnico — Entidades de datos</h2>
        @if($technicalAnnexEntities !== [])
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 22%">Entidad</th>
                        <th style="width: 40%">Atributos</th>
                        <th>Función</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($technicalAnnexEntities as $entityRow)
                        <tr>
                            <td class="mono">{{ filled($entityRow['entity'] ?? null) ? $entityRow['entity'] : '—' }}</td>
                            <td>{{ filled($entityRow['attributes'] ?? null) ? $entityRow['attributes'] : '—' }}</td>
                            <td>{{ filled($entityRow['function'] ?? null) ? $entityRow['function'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">Sin entidades en el anexo técnico.</p>
        @endif
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line">
                    <div class="signature-role">Elaboró</div>
                    <div class="signature-name">{{ $creator?->name ?? '—' }}</div>
                    <div class="signature-meta">Creado por</div>
                </div>
            </td>
            <td class="signature-cell-right">
                <div class="signature-line">
                    <div class="signature-role">Revisó / Aprobó</div>
                    <div class="signature-name">Nombre y firma</div>
                    <div class="signature-meta">Fecha: __________________</div>
                </div>
            </td>
        </tr>
    </table>
@endsection
