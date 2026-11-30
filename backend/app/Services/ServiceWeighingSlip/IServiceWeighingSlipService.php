<?php

namespace App\Services\ServiceWeighingSlip;

use App\Models\ServiceWeighingSlip;

interface IServiceWeighingSlipService
{
    /**
     * Search service weighing slips
     * @param array $filters
     * @return array
     */
    public function search(array $filters): array;

    /**
     * Get service weighing slip by id
     * @param int $id
     * @return ServiceWeighingSlip|null
     */
    public function getById(int $id): ?ServiceWeighingSlip;

    /**
     * Delete service weighing slip
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Export service weighing slips to Excel
     * @param array $filters
     * @return string
     */
    public function export(array $filters): string;

    /**
     * Get list as options for dropdown
     * @return array
     */
    public function listAsOptions(): array;

    /**
     * Export Excel template for import
     * @return string
     */
    public function exportExcelTemplate(): string;

    /**
     * Read data from Excel file (for preview)
     * @param mixed $file
     * @return array
     */
    public function readExcelData($file): array;

    /**
     * Validate import data
     * @param int $planId
     * @param array $data
     * @return array
     */
    public function validateImportData(int $planId, array $data): array;

    /**
     * Import validated data
     * @param int $planId
     * @param array $data
     * @return int
     */
    public function importValidatedData(int $planId, array $data): int;
}
