<?php

namespace App\Models;

use App\Support\PortalSection;
use Database\Factories\PortalEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kind', 'slug', 'title_bn', 'title_en', 'body_bn', 'body_en',
    'destination_url', 'details', 'position', 'published_at', 'archived_at',
])]
class PortalEntry extends Model
{
    /** @use HasFactory<PortalEntryFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => PortalSection::class,
            'details' => 'array',
            'published_at' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<PortalAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(PortalAsset::class)->orderBy('position')->orderBy('id');
    }

    /** @param Builder<PortalEntry> $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now())->whereNull('archived_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now()) && $this->archived_at === null;
    }
}
