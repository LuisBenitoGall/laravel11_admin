<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class CrmContactWorkbook
{
    private function __construct(private readonly array $rows)
    {
    }

    public static function read(UploadedFile $file): self
    {
        return new self(IOFactory::load($file->getRealPath())->getActiveSheet()->toArray());
    }

    public function dataRowCount(): int
    {
        return max(0, count($this->rows) - 1);
    }

    /** @return \Generator<int, array> Filas originales por número de Excel. */
    public function records(): \Generator
    {
        $headers = array_map(static fn ($cell) => is_string($cell) ? trim($cell) : '', $this->rows[0]);
        $columns = array_flip($headers);
        $expected = [
            'name', 'surname', 'user_email', 'user_nif', 'user_phone1', 'user_phone2',
            'position', 'department', 'observations', 'company', 'company_nif',
            'company_city', 'company_postal_code', 'company_street', 'company_phone',
            'company_email', 'account', 'contact_type', 'contact_subtype',
        ];
        $columns += array_fill_keys($expected, null);

        foreach ($this->rows as $index => $row) {
            if ($index === 0) {
                continue;
            }

            $record = [];
            foreach ($columns as $name => $column) {
                $record[$name] = $column === null ? '' : ($row[$column] ?? '');
            }
            yield $index + 1 => $record;
        }
    }
}
