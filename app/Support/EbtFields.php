<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EbtFields
{
    public const array Genders = ['male', 'female', 'third_gender'];

    public const array BloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const array AddressFields = ['village_bn', 'village_en', 'post_office_bn', 'post_office_en', 'district_id', 'upazila_id'];

    private const array BankFields = ['bank_name', 'bank_account', 'bank_branch'];

    public function __construct(private AccountAccess $access) {}

    /**
     * @param  array<string,mixed>  $input
     * @param  array<string,mixed>  $saved
     * @return array<string,mixed>
     */
    public function validate(array $input, array $saved, EbtPolicy $policy, bool $complete): array
    {
        if (isset($input['identity_type'], $saved['identity_type']) && $input['identity_type'] !== $saved['identity_type']
            && ! array_key_exists('identity_number', $input)) {
            unset($saved['identity_number']);
        }
        $input = array_replace_recursive(Arr::except($saved, ['geography', 'age']), $input);
        $input = $this->normalize($input);
        $gender = is_string($input['gender'] ?? null) ? $input['gender'] : null;
        $bankNeeded = $policy->needsBank($gender);
        if (! $bankNeeded) {
            $input = Arr::except($input, self::BankFields);
        }
        $presence = $complete ? 'required' : 'nullable';
        $rules = [
            'identity_type' => [$presence, Rule::in($policy->identities())],
            'identity_number' => [$presence, 'string', 'regex:/^[0-9]{1,30}$/D'],
            'email' => [$presence, 'email', 'max:120'],
            'mobile' => [$presence, 'string', 'regex:/^01[3-9]\d{8}$/D'],
            'blood_group' => ['nullable', Rule::in(self::BloodGroups)],
            'birth_date' => [$presence, 'date_format:Y-m-d', 'before_or_equal:'.today('Asia/Dhaka')->toDateString()],
            'nationality' => [$presence, 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:80'],
            'gender' => [$presence, Rule::in(self::Genders)],
            'disability' => [$presence, 'boolean'],
            'overseas_work' => [$presence, 'boolean'],
            'qualification' => [$presence, 'string', 'max:160'],
            'passing_year' => [$presence, 'integer', 'digits:4', 'between:1900,'.now('Asia/Dhaka')->year],
            'education_session' => [$presence, 'string', 'max:40'],
        ];
        foreach (['applicant', 'father', 'mother'] as $person) {
            $rules[$person.'_bn'] = [$presence, 'string', 'max:120', 'regex:/\p{Bengali}/u'];
            $rules[$person.'_en'] = [$presence, 'string', 'max:120', "regex:/^(?=.*\p{Latin})[\p{Latin}\p{M} .()'’\-]+$/uD"];
        }
        foreach (['present', 'permanent'] as $type) {
            $rules[$type] = [$presence, 'array:'.implode(',', self::AddressFields)];
            foreach (['village_bn', 'village_en', 'post_office_bn', 'post_office_en'] as $field) {
                $rules[$type.'.'.$field] = [$presence, 'string', 'max:160'];
            }
            $rules[$type.'.district_id'] = [$presence, 'integer', Rule::exists('districts', 'id')];
            $rules[$type.'.upazila_id'] = [$presence, 'integer', Rule::exists('upazilas', 'id')];
        }
        if ($bankNeeded) {
            $rules += [
                'bank_name' => [$presence, 'string', 'max:80'],
                'bank_account' => [$presence, 'string', 'regex:/^[0-9]{1,40}$/D'],
                'bank_branch' => [$presence, 'string', 'max:80'],
            ];
        }
        $labels = [];
        foreach (array_keys($rules) as $field) {
            $parts = explode('.', $field, 2);
            $labels[$field] = count($parts) === 1 ? __('ebt.'.$field) : __('ebt.'.$parts[0]).' · '.__('ebt.'.$parts[1]);
        }
        $data = Validator::make($input, $rules, [
            'mobile.regex' => __('ebt.mobile_invalid'), 'identity_number.regex' => __('ebt.identity_invalid'),
            'bank_account.regex' => __('ebt.bank_account_invalid'),
            'applicant_bn.regex' => __('ebt.bangla_name_invalid'), 'father_bn.regex' => __('ebt.bangla_name_invalid'),
            'mother_bn.regex' => __('ebt.bangla_name_invalid'),
            'applicant_en.regex' => __('ebt.english_name_invalid'), 'father_en.regex' => __('ebt.english_name_invalid'),
            'mother_en.regex' => __('ebt.english_name_invalid'),
        ], $labels)->validate();

        foreach (['disability', 'overseas_work'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = (bool) $data[$field];
            }
        }
        $data['geography'] = $this->geography($data);
        $data['age'] = $this->age($data['birth_date'] ?? null, $policy, $complete);
        if (isset($data['passing_year'])) {
            $data['passing_year'] = (int) $data['passing_year'];
        }

        return $data;
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    private function normalize(array $input): array
    {
        foreach (['applicant_en', 'father_en', 'mother_en'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = mb_strtoupper(trim($input[$field]));
            }
        }
        foreach (['identity_number', 'birth_date', 'passing_year', 'bank_account', 'education_session'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = LocalizedValues::normalizeDigits(trim($input[$field]));
            }
        }
        if (is_string($input['mobile'] ?? null)) {
            $input['mobile'] = $this->access->mobile($input['mobile']);
        }

        return $input;
    }

    /** @param array<string,mixed> $data @return array<string,array<string,string>> */
    private function geography(array $data): array
    {
        $locations = [];
        foreach (['present', 'permanent'] as $type) {
            $address = $data[$type] ?? [];
            if (! isset($address['district_id'], $address['upazila_id'])) {
                continue;
            }
            $place = DB::table('upazilas')->join('districts', 'districts.id', '=', 'upazilas.district_id')
                ->where('upazilas.id', $address['upazila_id'])->where('districts.id', $address['district_id'])
                ->first(['upazilas.name_bn as upazila_bn', 'upazilas.name_en as upazila_en',
                    'districts.name_bn as district_bn', 'districts.name_en as district_en']);
            if (! $place) {
                throw ValidationException::withMessages([$type.'.upazila_id' => __('catalogue.location_mismatch')]);
            }
            $locations[$type] = (array) $place;
        }

        return $locations;
    }

    private function age(?string $birth, EbtPolicy $policy, bool $complete): ?int
    {
        if ($birth === null) {
            return null;
        }
        if ($policy->ageReference === null) {
            if ($complete) {
                throw ValidationException::withMessages(['birth_date' => __('ebt.reference_needed')]);
            }

            return null;
        }
        $birthday = CarbonImmutable::parse($birth, 'Asia/Dhaka');
        $reference = CarbonImmutable::parse($policy->ageReference, 'Asia/Dhaka');
        if ($birthday->gt($reference)) {
            throw ValidationException::withMessages(['birth_date' => __('ebt.birth_after_reference')]);
        }
        $age = $birthday->diff($reference)->y;
        if ($complete && ((isset($policy->fields['min_age']) && $age < $policy->fields['min_age'])
            || (isset($policy->fields['max_age']) && $age > $policy->fields['max_age']))) {
            throw ValidationException::withMessages(['birth_date' => __('ebt.age_not_eligible')]);
        }

        return $age;
    }
}
