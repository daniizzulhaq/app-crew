<?php

namespace App\Services;

use App\Support\ApplicantExperience;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ApplicantExperienceImporter
{
    public function read(UploadedFile $file): array
    {
        $workbook = null;
        try {
            $reader = new Xlsx;
            $info = $reader->listWorksheetInfo($file->getRealPath());
            if (count($info) !== 1 || $info[0]['totalRows'] > ApplicantExperience::MAX_ROWS + 1 || $info[0]['totalColumns'] > 7) {
                throw ValidationException::withMessages(['experience_file' => __('applicant_experience.invalid_layout')]);
            }
            $reader->setReadFilter(new class implements IReadFilter
            {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= ApplicantExperience::MAX_ROWS + 1 && in_array($columnAddress, range('A', 'G'), true);
                }
            });
            $workbook = $reader->load($file->getRealPath());
            $sheet = $workbook->getSheet(0);
            $headings = array_map(fn ($value) => trim((string) $value), $sheet->rangeToArray('A1:G1', null, false, false)[0]);
            if ($headings !== array_values(ApplicantExperience::COLUMNS)) {
                throw ValidationException::withMessages(['experience_file' => __('applicant_experience.invalid_headings')]);
            }

            $entries = [];
            for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                $entry = [];
                foreach (array_keys(ApplicantExperience::COLUMNS) as $index => $key) {
                    $cell = $sheet->getCell(chr(65 + $index).$row);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        throw ValidationException::withMessages(['experience_file' => __('applicant_experience.formula', ['row' => $row])]);
                    }
                    $value = $cell->getValue();
                    if (in_array($key, ['sign_on', 'sign_off'], true) && is_numeric($value)) {
                        $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
                    }
                    $value = trim((string) $value);
                    $entry[$key] = $value === '' ? null : $value;
                }
                if (count(array_filter($entry, fn ($value) => $value !== null))) {
                    $entries[] = $entry;
                }
            }
            if (! $entries) {
                throw ValidationException::withMessages(['experience_file' => __('applicant_experience.empty_file')]);
            }

            return Validator::make(['experience_entries' => $entries], ApplicantExperience::rules(), [], ApplicantExperience::attributes())
                ->validate()['experience_entries'];
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['experience_file' => __('applicant_experience.invalid_file')]);
        } finally {
            $workbook?->disconnectWorksheets();
        }
    }
}
