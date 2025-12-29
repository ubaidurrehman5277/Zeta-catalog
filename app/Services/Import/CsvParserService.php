<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Log;

/**
 * Handles CSV/Excel parsing and validation
 */
class CsvParserService
{
    /**
     * Read and normalize CSV headers
     */
    public function getHeaders(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if (!$handle) {
            throw new \Exception('Unable to open CSV file');
        }

        try {
            $headers = fgetcsv($handle);

            if ($headers === false) {
                throw new \Exception('Empty CSV file or unable to read headers');
            }

            return $this->normalizeHeaders($headers);

        } finally {
            fclose($handle);
        }
    }

    /**
     * Validate headers against required columns
     */
    public function validateHeaders(array $headers, array $required = ['sku']): bool
    {
        foreach ($required as $column) {
            if (!in_array($column, $headers)) {
                throw new \Exception("Missing required column: {$column}");
            }
        }
        return true;
    }

    /**
     * Count total rows in CSV (excluding header)
     */
    public function countRows(string $filePath): int
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return 0;
        }

        try {
            fgetcsv($handle); // Skip header
            $count = 0;
            while (fgetcsv($handle) !== false) {
                $count++;
            }
            return $count;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Read CSV file in chunks
     *
     * @param string $filePath
     * @param callable $callback Function to process each chunk
     * @param int $chunkSize
     */
    public function readInChunks(string $filePath, callable $callback, int $chunkSize = 50): void
    {
        $handle = fopen($filePath, 'r');

        if (!$handle) {
            throw new \Exception('Unable to open CSV file');
        }

        try {
            $headers = $this->normalizeHeaders(fgetcsv($handle));
            $chunk = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                // Pad row to match header length
                $paddedRow = array_pad($row, count($headers), '');
                $data = array_combine($headers, $paddedRow);

                $chunk[] = [
                    'data' => $data,
                    'row_number' => $rowNumber
                ];

                // Process chunk when size reached
                if (count($chunk) >= $chunkSize) {
                    $callback($chunk, $headers, $rowNumber);
                    $chunk = [];
                }
            }

            // Process final chunk
            if (!empty($chunk)) {
                $callback($chunk, $headers, $rowNumber);
            }

        } finally {
            fclose($handle);
        }
    }

    /**
     * Normalize headers (lowercase, replace spaces with underscores)
     */
    public function normalizeHeaders(array $headers): array
    {
        return array_map(function ($header) {
            if ($header === null) return '';
            $normalized = strtolower(trim($header));
            return str_replace(' ', '_', $normalized);
        }, $headers);
    }

    /**
     * Extract column value from row data
     */
    public function getValue(array $data, string $column, $default = null)
    {
        return trim($data[$column] ?? $default);
    }
}
