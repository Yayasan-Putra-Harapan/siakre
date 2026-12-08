<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchoolUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArchiveFolder extends Model
{
    use BelongsToSchoolUnit, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'school_unit_id',
        'parent_id',
        'name',
        'description',
        'color',
    ];

    /**
     * Operator who exclusively owns this archive folder.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Optional parent folder inside this operator's drive.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Child folders inside this folder.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /**
     * Archived files stored directly inside this folder.
     */
    public function files(): HasMany
    {
        return $this->hasMany(ArchiveFile::class, 'archive_folder_id')->latest();
    }

    /**
     * Ordered ancestor chain ending at this folder (cycle-safe for UI breadcrumbs).
     *
     * @return list<self>
     */
    public function breadcrumbTrail(): array
    {
        $trail = [];
        $seenIds = [];
        $cursor = $this;

        while ($cursor !== null && ! in_array($cursor->id, $seenIds, true)) {
            $seenIds[] = $cursor->id;
            array_unshift($trail, $cursor);
            $cursor = $cursor->parent_id ? self::find($cursor->parent_id) : null;
        }

        return $trail;
    }
}
