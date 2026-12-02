<?php

namespace App\Models;

use Database\Factories\PortalAssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['storage_key', 'caption_bn', 'caption_en', 'alt_bn', 'alt_en', 'media_type', 'position'])]
class PortalAsset extends Model
{
    /** @use HasFactory<PortalAssetFactory> */
    use HasFactory;

    /** @return BelongsTo<PortalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(PortalEntry::class, 'portal_entry_id');
    }

    public function isImage(): bool
    {
        return in_array($this->media_type, ['image/jpeg', 'image/png', 'image/webp'], true);
    }
}
