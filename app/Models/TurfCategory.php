<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TurfCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'icon',
        'default_max_players',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'default_max_players' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function turfs(): BelongsToMany
    {
        return $this->belongsToMany(Turf::class, 'turf_category_turf')->withTimestamps();
    }

    /**
     * Seed baseline sports categories for a newly created Owner tenant when none exist.
     */
    public static function ensureDefaultsForOwner(Owner $owner)
    {
        if ($owner->categories()->exists()) {
            return $owner->categories()->where('is_active', true)->orderBy('name')->get();
        }

        $defaults = [
            ['name' => 'Box Cricket', 'slug' => 'box-cricket', 'icon' => 'bi-trophy', 'default_max_players' => 25, 'description' => 'Box & indoor cricket nets with turf wickets and boundary netting.'],
            ['name' => 'Cricket', 'slug' => 'cricket', 'icon' => 'bi-bullseye', 'default_max_players' => 25, 'description' => 'Full pitch & turf cricket sessions with up to 25 players allowed.'],
            ['name' => 'Football 5v5', 'slug' => 'football-5v5', 'icon' => 'bi-dribbble', 'default_max_players' => 14, 'description' => 'Fast-paced 5-a-side artificial turf pitch.'],
            ['name' => 'Football 7v7', 'slug' => 'football-7v7', 'icon' => 'bi-dribbble', 'default_max_players' => 18, 'description' => 'Mid-size 7-a-side floodlit football turf.'],
            ['name' => 'Futsal', 'slug' => 'futsal', 'icon' => 'bi-lightning-charge', 'default_max_players' => 12, 'description' => 'High-tempo indoor/outdoor futsal arena.'],
            ['name' => 'Badminton', 'slug' => 'badminton', 'icon' => 'bi-award', 'default_max_players' => 6, 'description' => 'Cushioned court sessions for singles and doubles.'],
        ];

        foreach ($defaults as $row) {
            static::firstOrCreate(
                ['owner_id' => $owner->id, 'slug' => $row['slug']],
                array_merge($row, ['owner_id' => $owner->id, 'is_active' => true])
            );
        }

        return $owner->categories()->where('is_active', true)->orderBy('name')->get();
    }
}
