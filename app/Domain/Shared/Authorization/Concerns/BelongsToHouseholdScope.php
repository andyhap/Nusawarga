<?php

namespace App\Domain\Shared\Authorization\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Scope query dan helper kepemilikan KK untuk model yang memiliki kolom `household_id`.
 *
 * @template TModel of Model
 */
trait BelongsToHouseholdScope
{
    public function ownerHouseholdId(): ?int
    {
        $value = $this->getAttribute('household_id');

        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeForHousehold(Builder $query, int $householdId): Builder
    {
        return $query->where($query->qualifyColumn('household_id'), $householdId);
    }

    /**
     * Batasi hasil query hanya untuk data milik KK akun yang sedang login.
     * Bila akun belum terhubung KK, kembalikan hasil kosong (fail-closed) sehingga
     * `firstOrFail()` menghasilkan HTTP 404.
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        if ($user->household_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $this->scopeForHousehold($query, $user->household_id);
    }

    /**
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeVisibleTo(Builder $query, User $user, bool $canViewAll = false): Builder
    {
        if ($canViewAll) {
            return $query;
        }

        return $this->scopeOwnedBy($query, $user);
    }
}
