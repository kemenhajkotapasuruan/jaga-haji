<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MultiSheetWorkbookImport implements WithMultipleSheets
{
    /**
     * @param array<int|string, BaseSheetImport> $sheetImporters
     */
    public function __construct(protected array $sheetImporters) {}

    public function sheets(): array
    {
        return $this->sheetImporters;
    }
}
