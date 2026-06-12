<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration
{
    public function up(): void
    {
        $path = database_path('data/Budget.xlsx');
        $zip = new \ZipArchive();

        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Unable to open database/data/Budget.xlsx.');
        }

        $sharedStrings = $this->sharedStrings($zip);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('The Budget workbook has no first worksheet.');
        }

        $sheet = simplexml_load_string($sheetXml);
        $sheet->registerXPathNamespace(
            'x',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        $rows = $sheet->xpath('//x:sheetData/x:row') ?: [];

        foreach (array_slice($rows, 1) as $row) {
            $values = $this->rowValues($row, $sharedStrings);

            if (
                empty($values['A'])
                || (int) ($values['F'] ?? 0) !== 2026
            ) {
                continue;
            }

            DB::table('budget_allocations')->insert([
                'department_name' => $this->clean($values['A']),
                'programme_name' => $this->clean($values['B'] ?? null),
                'sub_programme_name' => $this->clean($values['C'] ?? null),
                'item_description' => $this->clean($values['D'] ?? ''),
                'allocated_amount' => (float) ($values['E'] ?? 0),
                'financial_year' => 2026,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('budget_allocations')
            ->where('financial_year', 2026)
            ->delete();
    }

    private function sharedStrings(\ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $strings = simplexml_load_string($xml);
        $strings->registerXPathNamespace(
            'x',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

        return array_map(function ($item) use ($namespace) {
            $children = $item->children($namespace);

            if (isset($children->t)) {
                return (string) $children->t;
            }

            $text = '';

            foreach ($children->r as $run) {
                $text .= (string) $run->children($namespace)->t;
            }

            return $text;
        }, $strings->xpath('//x:si') ?: []);
    }

    private function rowValues(\SimpleXMLElement $row, array $strings): array
    {
        $row->registerXPathNamespace(
            'x',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );
        $values = [];

        foreach ($row->xpath('./x:c') ?: [] as $cell) {
            $reference = (string) $cell['r'];
            preg_match('/^[A-Z]+/', $reference, $matches);
            $column = $matches[0] ?? '';
            $type = (string) $cell['t'];
            $raw = (string) $cell->children(
                'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
            )->v;
            $values[$column] = $type === 's'
                ? ($strings[(int) $raw] ?? '')
                : $raw;
        }

        return $values;
    }

    private function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/_x000D_\s*/', ' ', $value);
        $clean = preg_replace('/\s+/', ' ', $clean);

        return trim($clean);
    }
};
