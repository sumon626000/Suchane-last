<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'applicant_id' => User::factory(),
            'submission_key' => (string) Str::uuid(),
            'status' => 'draft',
        ];
    }

    public function forOffering(int $offeringId, int $sessionId, int $formVersionId): static
    {
        return $this->state([
            'admission_offering_id' => $offeringId,
            'admission_session_id' => $sessionId,
            'admission_form_version_id' => $formVersionId,
        ]);
    }
}
