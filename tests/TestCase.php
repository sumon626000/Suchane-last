<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function asVerifiedOffice(User $user): static
    {
        $user->forceFill(['office_mfa_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 'office_mfa_last_step' => 0])->save();

        return $this->actingAs($user->refresh(), 'office')->withSession(['office_auth_version' => $user->auth_version]);
    }
}
