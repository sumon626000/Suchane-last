<?php

namespace App\Support;

use App\Models\Application;
use Illuminate\Support\Facades\DB;
use stdClass;

class EbtPolicy
{
    /** @var array<string, mixed> */
    public readonly array $documents;

    /** @var array<string, mixed> */
    public readonly array $fields;

    /** @var array<string, int> */
    public readonly array $stipends;

    public readonly ?string $ageReference;

    public function __construct(public readonly stdClass $version, public readonly stdClass $offering, array $snapshot)
    {
        $this->documents = json_decode($version->document_rules, true, flags: JSON_THROW_ON_ERROR);
        $this->fields = json_decode($version->field_rules ?? '{}', true, flags: JSON_THROW_ON_ERROR);
        $this->stipends = $snapshot['stipends'] ?? (json_decode($offering->stipend_rules ?? '{}', true) ?? []);
        $this->ageReference = $snapshot['age_reference_date'] ?? $offering->age_reference_date;
    }

    public static function forApplication(Application $application): self
    {
        $version = DB::table('admission_form_versions')->where('admission_session_id', $application->admission_session_id)
            ->find($application->admission_form_version_id);
        $offering = DB::table('admission_offerings as ao')->join('admission_sessions as s', 's.id', '=', 'ao.admission_session_id')
            ->join('branches as b', 'b.id', '=', 'ao.branch_id')->join('courses as c', 'c.id', '=', 'ao.course_id')
            ->where('ao.id', $application->admission_offering_id)->where('s.id', $application->admission_session_id)
            ->first(['ao.*', 's.age_reference_date', 's.title_bn as session_bn', 's.title_en as session_en',
                'b.name_bn as branch_bn', 'b.name_en as branch_en', 'c.title_bn as course_bn', 'c.title_en as course_en']);
        abort_unless($version && $offering, 404);

        return new self($version, $offering, $application->admission_snapshot ?? []);
    }

    /** @return list<string> */
    public function identities(): array
    {
        return ($this->documents['identity_document'] ?? 'nid') === 'nid_or_birth' ? ['nid', 'birth_registration'] : ['nid'];
    }

    public function needsBank(?string $gender): bool
    {
        return $gender !== null && ($this->documents['bank_required_for_stipend'] ?? true)
            && ($this->stipends[$gender] ?? 0) > 0;
    }

    /**
     * @return array<string, array{width:?int,height:?int,condition:string}>
     */
    public function slots(): array
    {
        $slots = [
            'photo' => ['width' => 300, 'height' => 300, 'condition' => 'always'],
            'signature' => ['width' => 100, 'height' => 80, 'condition' => 'always'],
        ];
        $identities = ($this->documents['identity_sides'] ?? 'single') === 'front_back' ? ['nid_front', 'nid_back'] : ['nid'];
        foreach ($identities as $kind) {
            $slots[$kind] = ['width' => null, 'height' => null, 'condition' => 'nid'];
        }
        if (in_array('birth_registration', $this->identities(), true)) {
            $slots['birth_registration'] = ['width' => null, 'height' => null, 'condition' => 'birth_registration'];
        }
        if ($this->documents['education_document'] ?? false) {
            $slots['education'] = ['width' => null, 'height' => null, 'condition' => 'always'];
        }
        if (($this->documents['passport_submission'] ?? 'physical') === 'online') {
            $slots['passport'] = ['width' => null, 'height' => null, 'condition' => 'overseas'];
        }
        if (($this->documents['citizenship_submission'] ?? 'physical') === 'online') {
            $slots['citizenship'] = ['width' => null, 'height' => null, 'condition' => 'always'];
        }

        return $slots;
    }

    /** @param array<string,mixed> $data @return list<string> */
    public function requiredKinds(array $data): array
    {
        return array_keys(array_filter($this->slots(), fn (array $slot): bool => match ($slot['condition']) {
            'always' => true,
            'overseas' => ($data['overseas_work'] ?? false) === true,
            default => $slot['condition'] === ($data['identity_type'] ?? 'nid'),
        }));
    }
}
