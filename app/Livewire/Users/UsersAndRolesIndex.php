<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Models\User;
use App\Services\UserSignatureService;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class UsersAndRolesIndex extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(history: true, except: '')]
    public string $search = '';

    #[Url(as: 'role', history: true, except: 'all')]
    public string $roleFilter = 'all';

    #[Url(as: 'status', history: true, except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'tab', history: true, except: 'users')]
    public string $activeTab = 'users';

    public bool $showUserModal = false;

    public ?int $editingUserId = null;

    public bool $showDetailModal = false;

    public ?int $viewingUserId = null;

    public bool $showRoleModal = false;

    public ?int $editingRoleId = null;

    public string $name = '';

    public string $email = '';

    public string $jobTitle = '';

    public ?TemporaryUploadedFile $signature = null;

    public ?string $existingSignaturePath = null;

    public bool $removeSignature = false;

    public int $signatureInputKey = 0;

    public string $role = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $roleName = '';

    /**
     * @var array<int, string>
     */
    public array $selectedPermissions = [];

    protected UserSignatureService $signatureService;

    public function boot(UserSignatureService $signatureService): void
    {
        $this->signatureService = $signatureService;
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['users', 'roles'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->resetValidation();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->roleFilter = 'all';
        $this->statusFilter = 'all';
        $this->resetPage();
    }

    public function openCreateUserModal(): void
    {
        Gate::authorize('create', User::class);

        $this->resetUserForm();
        $this->showDetailModal = false;
        $this->viewingUserId = null;
        $this->role = $this->defaultRoleName();
        $this->showUserModal = true;
    }

    public function openEditUserModal(int $userId): void
    {
        $user = User::query()->with('roles:id,name')->findOrFail($userId);

        Gate::authorize('update', $user);

        $this->resetUserForm();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->jobTitle = (string) ($user->job_title ?? '');
        $this->existingSignaturePath = $user->signature_path;
        $this->role = (string) ($user->roles->first()?->name ?? $this->defaultRoleName());
        $this->showDetailModal = false;
        $this->viewingUserId = null;
        $this->showUserModal = true;
    }

    public function openDetailUserModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('view', $user);

        $this->resetValidation();
        $this->viewingUserId = $user->id;
        $this->showUserModal = false;
        $this->editingUserId = null;
        $this->showDetailModal = true;
    }

    public function updatedSignature(): void
    {
        $this->removeSignature = false;
        $this->resetValidation('signature');
    }

    public function clearSignatureUpload(): void
    {
        $this->signature = null;
        $this->signatureInputKey++;
        $this->resetValidation('signature');
    }

    public function saveUser(): void
    {
        $editingUser = $this->editingUserId !== null
            ? User::query()->findOrFail($this->editingUserId)
            : null;

        if ($editingUser !== null) {
            Gate::authorize('update', $editingUser);
        } else {
            Gate::authorize('create', User::class);
        }

        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->jobTitle = trim($this->jobTitle);
        $this->role = strtolower(trim($this->role));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($editingUser?->id),
            ],
            'jobTitle' => ['nullable', 'string', 'max:120'],
            'signature' => [
                'nullable',
                File::image()
                    ->extensions(['png', 'jpg', 'jpeg', 'webp'])
                    ->max(2 * 1024)
                    ->dimensions(Rule::dimensions()->maxWidth(2000)->maxHeight(1000)),
            ],
            'removeSignature' => ['boolean'],
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'password' => [
                $editingUser === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'name.required' => 'El nombre completo es obligatorio.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electrónico.',
            'jobTitle.max' => 'El cargo no puede superar los 120 caracteres.',
            'signature.image' => 'La firma debe ser una imagen válida.',
            'signature.extensions' => 'La firma debe estar en formato PNG, JPG, JPEG o WEBP.',
            'signature.max' => 'La firma no puede superar los 2 MB.',
            'signature.dimensions' => 'La firma no puede superar 2000 × 1000 píxeles.',
            'removeSignature.boolean' => 'La opción para quitar la firma no es válida.',
            'role.required' => 'Selecciona un rol para el usuario.',
            'role.exists' => 'El rol seleccionado no es válido.',
            'password.required' => 'La contraseña es obligatoria al crear un usuario.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        if (
            $editingUser !== null
            && (int) $editingUser->id === (int) Auth::id()
            && $editingUser->hasRole('admin')
            && $this->role !== 'admin'
        ) {
            $this->addError('role', 'No puedes quitarte tu propio rol de administrador.');

            return;
        }

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'job_title' => $this->jobTitle !== '' ? $this->jobTitle : null,
        ];

        if ($this->password !== '') {
            $data['password'] = $this->password;
        }

        $previousSignaturePath = $editingUser?->signature_path;
        $newSignaturePath = $this->signature !== null
            ? $this->signatureService->store($this->signature)
            : null;
        $shouldRemoveSignature = $newSignaturePath === null && $this->removeSignature;

        if ($newSignaturePath !== null) {
            $data['signature_path'] = $newSignaturePath;
        } elseif ($shouldRemoveSignature) {
            $data['signature_path'] = null;
        }

        try {
            $savedUser = DB::transaction(function () use ($editingUser, $data): User {
                if ($editingUser !== null) {
                    $editingUser->update($data);

                    if (! $editingUser->hasRole($this->role)) {
                        $editingUser->syncRoles([$this->role]);
                    }

                    return $editingUser;
                }

                $data['is_active'] = true;
                $user = User::query()->create($data);
                $user->assignRole($this->role);

                return $user;
            });
        } catch (Throwable $exception) {
            if ($newSignaturePath !== null) {
                $this->signatureService->delete($newSignaturePath);
            }

            throw $exception;
        }

        if (
            ($newSignaturePath !== null || $shouldRemoveSignature)
            && $previousSignaturePath !== null
            && $previousSignaturePath !== $newSignaturePath
        ) {
            $this->signatureService->delete($previousSignaturePath);
        }

        $message = $editingUser !== null
            ? "Usuario «{$savedUser->name}» actualizado correctamente."
            : "Usuario «{$savedUser->name}» creado correctamente.";

        $this->showUserModal = false;
        $this->resetUserForm();
        $this->resetPage();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function confirmToggleUserStatus(int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $action = $user->is_active ? 'deactivate' : 'reactivate';

        Gate::authorize($action, $user);

        $userName = e($user->name);

        if ($action === 'deactivate') {
            $title = '¿Desactivar usuario?';
            $text = "El usuario <strong>{$userName}</strong> perderá acceso al sistema de inmediato y se cerrarán sus sesiones activas. Todo su historial (proyectos, tareas, seguimientos y actas) se conservará intacto.";
            $confirmButtonText = 'Sí, desactivar';
            $icon = 'warning';
        } else {
            $title = '¿Reactivar usuario?';
            $text = "El usuario <strong>{$userName}</strong> recuperará el acceso al sistema con su rol actual.";
            $confirmButtonText = 'Sí, reactivar';
            $icon = 'question';
        }

        $this->dispatch(
            'confirm-toggle-user-status',
            id: $user->id,
            action: $action,
            title: $title,
            text: $text,
            confirmButtonText: $confirmButtonText,
            icon: $icon,
        );
    }

    #[On('confirmed-toggle-user-status')]
    public function toggleUserStatus(int|string|null $id = null, ?string $action = null): void
    {
        if (! is_numeric($id) || ! in_array($action, ['deactivate', 'reactivate'], true)) {
            return;
        }

        $user = User::query()->find((int) $id);

        if ($user === null) {
            $this->dispatch('toast', type: 'error', message: 'El usuario ya no existe en el sistema.');

            return;
        }

        Gate::authorize($action, $user);

        if ($action === 'deactivate') {
            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by' => Auth::id(),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $message = "Usuario «{$user->name}» desactivado correctamente.";
        } else {
            $user->forceFill([
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by' => null,
            ])->save();

            $message = "Usuario «{$user->name}» reactivado correctamente.";
        }

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function openCreateRoleModal(): void
    {
        Gate::authorize('create', Role::class);

        $this->resetRoleForm();
        $this->showRoleModal = true;
    }

    public function openEditRoleModal(int $roleId): void
    {
        $role = Role::query()->with('permissions:id,name')->findOrFail($roleId);

        Gate::authorize('update', $role);

        $this->resetRoleForm();
        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->selectedPermissions = $role->name === 'admin'
            ? $this->allPermissionNames()
            : $role->permissions->pluck('name')->values()->all();
        $this->showRoleModal = true;
    }

    public function saveRole(): void
    {
        $editingRole = $this->editingRoleId !== null
            ? Role::query()->findOrFail($this->editingRoleId)
            : null;

        if ($editingRole !== null) {
            Gate::authorize('update', $editingRole);
        } else {
            Gate::authorize('create', Role::class);
        }

        $isProtectedAdminRole = $editingRole?->name === 'admin';

        $this->roleName = $isProtectedAdminRole
            ? 'admin'
            : strtolower(trim($this->roleName));

        $this->validate([
            'roleName' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('roles', 'name')->ignore($editingRole?->id),
            ],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['string', Rule::in($this->allPermissionNames())],
        ], [
            'roleName.required' => 'El nombre del rol es obligatorio.',
            'roleName.max' => 'El nombre del rol no puede superar los 50 caracteres.',
            'roleName.regex' => 'El nombre del rol solo puede contener letras minúsculas, números y guiones bajos.',
            'roleName.unique' => 'Ya existe un rol registrado con este nombre.',
            'selectedPermissions.array' => 'Los permisos seleccionados no son válidos.',
            'selectedPermissions.*.in' => 'Uno de los permisos seleccionados no es válido.',
        ]);

        $selectedPermissions = $isProtectedAdminRole
            ? $this->allPermissionNames()
            : array_values(array_unique($this->selectedPermissions));

        DB::transaction(function () use ($editingRole, $selectedPermissions): void {
            if ($editingRole === null) {
                $role = Role::query()->create([
                    'name' => $this->roleName,
                    'guard_name' => 'web',
                ]);
            } else {
                $role = $editingRole;

                if ($role->name !== $this->roleName) {
                    $role->update(['name' => $this->roleName]);
                }
            }

            $permissions = collect($selectedPermissions)
                ->map(fn (string $permissionName): Permission => Permission::query()->firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]))
                ->all();

            $role->syncPermissions($permissions);
        });

        $message = $editingRole === null
            ? "Rol «{$this->roleName}» creado correctamente."
            : "Permisos del rol «{$this->roleName}» actualizados correctamente.";

        $this->showRoleModal = false;
        $this->resetRoleForm();

        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render(): View
    {
        $searchTerm = trim($this->search);
        $roleFilter = trim($this->roleFilter) !== '' ? trim($this->roleFilter) : 'all';
        $statusFilter = trim($this->statusFilter) !== '' ? trim($this->statusFilter) : 'all';

        $users = User::query()
            ->with(['roles:id,name', 'deactivatedBy:id,name'])
            ->when($searchTerm !== '', fn (Builder $query) => $query->search($searchTerm))
            ->when(
                $roleFilter !== 'all',
                fn (Builder $query) => $query->whereHas(
                    'roles',
                    fn (Builder $roleQuery) => $roleQuery->where('name', $roleFilter),
                ),
            )
            ->when($statusFilter === 'active', fn (Builder $query) => $query->active())
            ->when($statusFilter === 'inactive', fn (Builder $query) => $query->inactive())
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10);

        $stats = [
            'total' => User::query()->count(),
            'active' => User::query()->active()->count(),
            'inactive' => User::query()->inactive()->count(),
            'admins' => User::query()
                ->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', 'admin'))
                ->count(),
        ];

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        $availableRoles = Role::query()
            ->orderBy('name')
            ->pluck('name');

        $viewingUser = $this->viewingUserId !== null
            ? User::query()
                ->with(['roles:id,name', 'deactivatedBy:id,name'])
                ->withCount([
                    'createdProjects as projects_count',
                    'createdTasks as tasks_count',
                    'createdMeetingMinutes as meeting_minutes_count',
                    'createdDeliveryActs as delivery_acts_count',
                    'improvementSuggestions as improvements_count',
                    'dailyLogs as daily_logs_count',
                ])
                ->find($this->viewingUserId)
            : null;

        $signaturePreviewUrl = null;

        if ($this->showUserModal) {
            if ($this->signature !== null) {
                if (
                    in_array($this->signature->getMimeType(), ['image/png', 'image/jpeg', 'image/webp'], true)
                    && $this->signature->isPreviewable()
                ) {
                    $signaturePreviewUrl = $this->signature->temporaryUrl();
                }
            } elseif (! $this->removeSignature) {
                $signaturePreviewUrl = $this->signatureService->temporaryUrl($this->existingSignaturePath);
            }
        }

        $viewingSignatureUrl = $this->showDetailModal && $viewingUser !== null
            ? $this->signatureService->temporaryUrl($viewingUser->signature_path)
            : null;

        $hasActiveFilters = $searchTerm !== ''
            || $roleFilter !== 'all'
            || $statusFilter !== 'all';

        return view('livewire.users.users-and-roles-index', [
            'users' => $users,
            'stats' => $stats,
            'roles' => $roles,
            'availableRoles' => $availableRoles,
            'permissionGroups' => $this->permissionGroups(),
            'permissionLabels' => PermissionCatalog::labels(),
            'viewingUser' => $viewingUser,
            'signaturePreviewUrl' => $signaturePreviewUrl,
            'viewingSignatureUrl' => $viewingSignatureUrl,
            'hasActiveFilters' => $hasActiveFilters,
        ])->extends('layouts.app')->title('| Usuarios y Roles');
    }

    private function defaultRoleName(): string
    {
        if (Role::query()->where('name', 'colaborador')->exists()) {
            return 'colaborador';
        }

        return (string) (Role::query()->orderBy('name')->value('name') ?? '');
    }

    private function resetUserForm(): void
    {
        $this->resetValidation();
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->jobTitle = '';
        $this->signature = null;
        $this->existingSignaturePath = null;
        $this->removeSignature = false;
        $this->signatureInputKey++;
        $this->role = '';
        $this->password = '';
        $this->password_confirmation = '';
    }

    private function resetRoleForm(): void
    {
        $this->resetValidation();
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->selectedPermissions = [];
    }

    /**
     * Nombres de permisos disponibles: catálogo del sistema + permisos existentes en base de datos.
     *
     * @return array<int, string>
     */
    private function allPermissionNames(): array
    {
        return Permission::query()
            ->orderBy('name')
            ->pluck('name')
            ->merge(PermissionCatalog::names())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Grupos de permisos: primero los del catálogo del sistema y luego cualquier
     * permiso adicional registrado en base de datos que no esté en el catálogo.
     *
     * @return array<string, array<int, string>>
     */
    private function permissionGroups(): array
    {
        $groups = [];

        foreach (PermissionCatalog::groups() as $groupLabel => $permissions) {
            $groups[$groupLabel] = array_keys($permissions);
        }

        $knownPermissions = PermissionCatalog::names();

        $unknownPermissions = Permission::query()
            ->orderBy('name')
            ->pluck('name')
            ->reject(fn (string $name): bool => in_array($name, $knownPermissions, true))
            ->values()
            ->all();

        if ($unknownPermissions !== []) {
            $groups['Otros permisos'] = $unknownPermissions;
        }

        return $groups;
    }
}
