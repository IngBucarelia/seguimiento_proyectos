<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;

final class RecordVisibility
{
    /**
     * Restrict collaborator queries to records owned by the authenticated user.
     */
    public static function apply(
        Builder|QueryBuilder $query,
        string $ownerColumn = 'created_by',
        ?User $user = null,
    ): Builder|QueryBuilder {
        $user ??= Auth::user();

        if ($user === null || (! $user->hasRole('admin') && ! $user->hasRole('colaborador'))) {
            return $query->whereRaw('1 = 0');
        }

        if (! $user->hasRole('admin')) {
            $query->where($ownerColumn, $user->getKey());
        }

        return $query;
    }
}
