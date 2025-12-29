<?php

// File: app/Imports/ProductExcelImport.php
// Handles chunked Excel import for large files in Laravel Excel v3.x

namespace App\Imports;

use App\Jobs\ProcessProductExcelImport; // Reference to job for processing
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow; // Uses first row as headers (assoc arrays)
use Maatwebsite\Excel\Concerns\SkipsOnFailure; // Optional: Skip bad rows
use Maatwebsite\Excel\Concerns\WithValidation; // Optional: Add validation if needed
use Maatwebsite\Excel\Validators\Failure; // For SkipsOnFailure

class ProductExcelImport implements ToCollection, WithChunkReading, WithHeadingRow, SkipsOnFailure
{
    private $job;
    private $attributes;
    private $englishLanguageId;
    private $regionId;
    private $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    private $seenSkus = []; // In-memory dedup across chunks (sequential processing)

    public function __construct(ProcessProductExcelImport $job, $attributes, $englishLanguageId, $regionId)
    {
        $this->job = $job;
        $this->attributes = $attributes;
        $this->englishLanguageId = $englishLanguageId;
        $this->regionId = $regionId;
    }

    /**
     * Chunk size: Process 1000 rows at a time.
     */
    public function chunkSize(): int
    {
        return 1000;
    }

    /**
     * Process each chunk's rows (called multiple times for large files).
     * WithHeadingRow: $rows are assoc arrays with header keys.
     */
    public function collection(Collection $rows)
    {
        // Convert to array for processing
        $chunk = $rows->toArray();

        // Filter out completely empty rows
        $chunk = array_filter($chunk, function ($row) {
            return !empty(array_filter($row, function ($value) {
                return trim((string) $value) !== '';
            }));
        });

        if (empty($chunk)) {
            return;
        }

        // Normalize keys (lowercase, underscores) if not already (WithHeadingRow uses raw headers)
        $normalizedChunk = [];
        foreach ($chunk as $row) {
            $normalizedRow = [];
            foreach ($row as $key => $value) {
                $normalizedKey = strtolower(str_replace(' ', '_', trim((string) $key)));
                $normalizedRow[$normalizedKey] = $value;
            }
            $normalizedChunk[] = $normalizedRow;
        }

        // Process via job (handles dedup, categorization, DB inserts)
        $this->job->processExcelChunk($normalizedChunk, $this->attributes, $this->englishLanguageId, $this->regionId, $this->stats, $this->seenSkus);
    }

    /**
     * Getter for aggregated stats (called by job after full import).
     */
    public function getStats()
    {
        return $this->stats;
    }

    /**
     * Optional: Handle validation failures (e.g., bad SKU).
     */
    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->stats['errors'][] = 'Row ' . $failure->row() . ': ' . implode(', ', $failure->errors());
        }
    }

    /**
     * Optional: Add rules for validation (e.g., SKU required).
     */
    public function rules(): array
    {
        return [
            'sku' => 'required|string|max:255',
            // Add more rules as needed, e.g., 'title' => 'string|max:500'
        ];
    }
}
