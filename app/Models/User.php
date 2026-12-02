<?php

namespace App\Models;

use App\Support\SiteLanguage;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'username', 'mobile', 'preferred_locale'])]
#[Hidden(['password', 'remember_token', 'office_mfa_secret', 'office_mfa_last_step', 'auth_version', 'profile_photo_path'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function preferredLocale(): string
    {
        return (SiteLanguage::fromPreference($this->preferred_locale) ?? SiteLanguage::Bangla)->value;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'auth_version' => 'integer',
            'office_mfa_secret' => 'encrypted',
            'office_mfa_last_step' => 'integer',
            'primary_branch_id' => 'integer',
        ];
    }
}
