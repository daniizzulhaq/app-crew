<?php

namespace App\Support;

class ApplicantExperience
{
    public const MAX_ROWS = 100;

    // Stable headings so the same workbook can be imported in either language.
    public const COLUMNS = [
        'vessel_name' => 'Vessel Name',
        'vessel_type' => 'Vessel Type',
        'company' => 'Company',
        'rank' => 'Rank',
        'gt_dwt' => 'GT/DWT',
        'sign_on' => 'Sign On',
        'sign_off' => 'Sign Off',
    ];

    public static function rules(): array
    {
        return [
            'experience_entries' => ['sometimes', 'array', 'max:'.self::MAX_ROWS],
            'experience_entries.*' => ['required', 'array:'.implode(',', array_keys(self::COLUMNS))],
            'experience_entries.*.vessel_name' => ['required', 'string', 'max:150'],
            'experience_entries.*.vessel_type' => ['nullable', 'string', 'max:100'],
            'experience_entries.*.company' => ['nullable', 'string', 'max:150'],
            'experience_entries.*.rank' => ['required', 'string', 'max:100'],
            'experience_entries.*.gt_dwt' => ['nullable', 'string', 'max:50'],
            'experience_entries.*.sign_on' => ['required', 'date_format:Y-m-d'],
            'experience_entries.*.sign_off' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:experience_entries.*.sign_on'],
        ];
    }

    public static function attributes(): array
    {
        $attributes = ['experience_entries' => __('applicant_experience.title')];
        foreach (self::COLUMNS as $key => $heading) {
            $attributes['experience_entries.*.'.$key] = __('applicant_experience.'.$key).' (:position)';
        }

        return $attributes;
    }
}
