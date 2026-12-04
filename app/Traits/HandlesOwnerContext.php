<?php

namespace App\Traits;

use App\Models\Owner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HandlesOwnerContext
{
    /**
     * Resolve the authenticated Owner tenant or fail safely.
     */
    protected function owner(): Owner
    {
        $owner = current_owner();
        abort_unless($owner !== null, 403, 'Owner tenant account required.');

        return $owner;
    }

    /**
     * Guarantee strict multi-tenant isolation for an Owner-scoped model.
     */
    protected function authorizeOwnerRecord(Model $record): void
    {
        $ownerId = $this->owner()->id;
        abort_unless((int) ($record->owner_id ?? 0) === $ownerId, 403, 'Unauthorized tenant access.');
    }

    /**
     * Generate a unique URL slug optionally scoped per owner tenant.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function generateUniqueSlug(
        string $modelClass,
        string $source,
        ?int $ownerId = null,
        ?int $ignoreId = null,
        bool $withTrashed = false
    ): string {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $counter = 1;

        while (true) {
            $query = $withTrashed && method_exists($modelClass, 'withTrashed')
                ? $modelClass::withTrashed()
                : $modelClass::query();

            $query->where('slug', $slug);

            if ($ownerId !== null) {
                $query->where('owner_id', $ownerId);
            }

            if ($ignoreId !== null) {
                $query->where('id', '!=', $ignoreId);
            }

            if (! $query->exists()) {
                return $slug;
            }

            $slug = $base . '-' . $counter++;
        }
    }
}
