<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEPARTMENT_CODES = [
        '001' => 'INS',
        '01' => 'HRA',
        '002' => 'FIN',
        '003' => 'PLN',
        '004' => 'ENG',
    ];

    private const DIVISION_CODES = [
        1 => 'DIV-I',
        2 => 'DIV-II',
        3 => 'DIV-III',
        4 => 'DIV-IV',
    ];

    public function up(): void
    {
        $path = database_path('data/ztc_employees.csv');
        $stream = fopen($path, 'r');

        if ($stream === false) {
            throw new \RuntimeException('Unable to open ZTC employee CSV.');
        }

        while (($row = fgetcsv($stream)) !== false) {
            $isDetailedExport = count($row) >= 37;
            $employeeNumber = $this->clean(
                $row[$isDetailedExport ? 21 : 0] ?? null
            );

            if (count($row) < 6 || $employeeNumber === null) {
                continue;
            }

            $departmentCode = $isDetailedExport
                ? trim((string) ($row[35] ?? ''))
                : '';
            $divisionCode = $isDetailedExport
                ? trim((string) ($row[36] ?? ''))
                : '';
            $targetDepartmentCode =
                self::DEPARTMENT_CODES[$departmentCode] ?? null;
            $departmentId = $targetDepartmentCode
                ? DB::table('departments')
                    ->where('code', $targetDepartmentCode)
                    ->value('id')
                : null;
            $divisionNumber = (int) ltrim(
                preg_replace('/\D/', '', $divisionCode),
                '0'
            );
            $targetDivisionCode =
                self::DIVISION_CODES[$divisionNumber] ?? null;
            $divisionId = $targetDivisionCode
                ? DB::table('divisions')
                    ->where('code', $targetDivisionCode)
                    ->value('id')
                : null;
            $jobTitle = $this->clean(
                $row[$isDetailedExport ? 34 : 5] ?? null
            );

            DB::table('employees')->updateOrInsert(
                ['employee_number' => $employeeNumber],
                [
                    'department_id' => $departmentId,
                    'division_id' => $divisionId,
                    'first_name' => $this->name(
                        $row[$isDetailedExport ? 23 : 2] ?? null
                    ),
                    'last_name' => $this->name(
                        $row[$isDetailedExport ? 22 : 1] ?? null
                    ),
                    'date_of_birth' => $isDetailedExport
                        ? $this->date($row[24] ?? null)
                        : null,
                    'date_of_engagement' => $isDetailedExport
                        ? $this->date($row[25] ?? null)
                        : null,
                    'nrc_number' => $isDetailedExport
                        ? $this->nullable($row[26] ?? null)
                        : null,
                    'social_security_number' =>
                        $isDetailedExport
                            ? $this->nullable($row[27] ?? null)
                            : null,
                    'leave_balance' => $isDetailedExport
                        ? $this->number($row[28] ?? null)
                        : null,
                    'gender' => $this->nullable(
                        $row[$isDetailedExport ? 29 : 3] ?? null
                    ),
                    'basic_rate' => $isDetailedExport
                        ? $this->number($row[30] ?? null)
                        : null,
                    'payroll_type' => $isDetailedExport
                        ? $this->nullable($row[31] ?? null)
                        : null,
                    'payment_method' => $isDetailedExport
                        ? $this->nullable($row[32] ?? null)
                        : null,
                    'grade' => $this->nullable(
                        $row[$isDetailedExport ? 33 : 4] ?? null
                    ),
                    'position' => $jobTitle,
                    'employee_type' => str_contains(
                        mb_strtolower((string) $jobTitle),
                        'council chairman'
                    ) ? 'councillor' : 'staff',
                    'source_department_code' => $departmentCode,
                    'source_division_code' => $divisionCode,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        fclose($stream);
    }

    public function down(): void
    {
        $path = database_path('data/ztc_employees.csv');
        $stream = fopen($path, 'r');
        $numbers = [];

        if ($stream === false) {
            return;
        }

        while (($row = fgetcsv($stream)) !== false) {
            $index = count($row) >= 37 ? 21 : 0;

            if (! empty($row[$index])) {
                $numbers[] = trim((string) $row[$index]);
            }
        }

        fclose($stream);
        DB::table('employees')->whereIn('employee_number', $numbers)->delete();
    }

    private function date(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('n/j/Y', $value)
                ->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function name(?string $value): string
    {
        return mb_convert_case(
            mb_strtolower($this->clean($value) ?? ''),
            MB_CASE_TITLE,
            'UTF-8'
        );
    }

    private function clean(?string $value): ?string
    {
        $value = preg_replace('/\s+/', ' ', trim((string) $value));

        return $value === '' ? null : $value;
    }

    private function nullable(?string $value): ?string
    {
        return $this->clean($value);
    }

    private function number(?string $value): ?float
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (float) $value : null;
    }
};
