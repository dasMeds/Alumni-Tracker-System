<?php

declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validation;
use App\Models\Alumni;
use App\Services\SettingsService;

final class AlumniValidator
{
    /**
     * Validates administrative create/update payload for an alumnus.
     *
     * @return array<int, string>
     */
    public static function validateAdminRecord(array $input, ?int $ignoreAlumniId = null): array
    {
        $errors = [];

        $lrn = Validation::clean($input['lrn'] ?? '');
        if (!Validation::isValidLrn($lrn)) {
            $errors[] = 'LRN is required and must be a valid 12-digit DepEd Learner Reference Number.';
        } else {
            $existing = Alumni::findByLrn($lrn);
            if ($existing !== null && (int) $existing['alumni_id'] !== (int) $ignoreAlumniId) {
                $errors[] = "Duplicate LRN detected: {$lrn} is already registered to {$existing['full_name']}.";
            }
        }

        $firstName = Validation::clean($input['first_name'] ?? '');
        $lastName = Validation::clean($input['last_name'] ?? '');
        $fullName = Validation::clean($input['full_name'] ?? '');
        if ($fullName === '' && ($firstName === '' || $lastName === '')) {
            $errors[] = 'Graduate first name and last name (or full name) are required.';
        }

        $batchYear = $input['batch_year'] ?? '';
        if (!Validation::isValidYear($batchYear, 1995, (int) date('Y') + 5)) {
            $errors[] = 'Batch year must be a valid graduation/completion year.';
        }

        $exitLevel = Validation::clean($input['exit_level'] ?? '');
        if (!Validation::isValidExitLevel($exitLevel)) {
            $errors[] = 'Exit level must be either JHS_Completer or SHS_Graduate.';
        }

        if ($exitLevel === 'SHS_Graduate') {
            $strand = Validation::clean($input['shs_strand'] ?? '');
            if ($strand === '') {
                $errors[] = 'SHS Strand is required for Senior High School Graduates.';
            } else {
                $validCodes = array_column(SettingsService::strands(false), 'strand_code');
                if ($validCodes !== [] && !in_array($strand, $validCodes, true)) {
                    $errors[] = "Unknown SHS strand code: {$strand}.";
                }
            }
        }

        $email = Validation::clean($input['email'] ?? '');
        if ($email !== '') {
            if (!Validation::isValidEmail($email)) {
                $errors[] = 'Email address format is invalid.';
            } else {
                $existingEmail = Alumni::findByEmail($email);
                if ($existingEmail !== null && (int) $existingEmail['alumni_id'] !== (int) $ignoreAlumniId) {
                    $errors[] = "Email address {$email} is already linked to another alumni record.";
                }
            }
        }

        $phone = Validation::clean($input['contact_no'] ?? '');
        if (!Validation::isValidPhone($phone)) {
            $errors[] = 'Contact number may contain only digits, spaces, +, -, and parentheses (7 to 25 chars).';
        }

        if ($ignoreAlumniId === null) {
            $password = (string) ($input['password'] ?? '');
            if ($password !== '' && str_len($password) < 8) {
                $errors[] = 'Initial password must be at least 8 characters long.';
            }
        }

        return $errors;
    }

    /**
     * Validates graduate self-service profile updates.
     *
     * @return array<int, string>
     */
    public static function validateSelfProfile(array $input, int $alumniId): array
    {
        $errors = [];

        $email = Validation::clean($input['email'] ?? '');
        if ($email !== '') {
            if (!Validation::isValidEmail($email)) {
                $errors[] = 'Please provide a valid email address.';
            } else {
                $existing = Alumni::findByEmail($email);
                if ($existing !== null && (int) $existing['alumni_id'] !== $alumniId) {
                    $errors[] = 'That email address is already registered to another graduate.';
                }
            }
        }

        $phone = Validation::clean($input['contact_no'] ?? '');
        if (!Validation::isValidPhone($phone)) {
            $errors[] = 'Please enter a valid mobile or contact number.';
        }

        $birthDate = Validation::clean($input['birth_date'] ?? '');
        if ($birthDate !== '' && !Validation::isValidDate($birthDate)) {
            $errors[] = 'Birth date must follow YYYY-MM-DD format.';
        }

        return $errors;
    }
}
