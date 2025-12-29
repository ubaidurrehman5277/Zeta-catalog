<?php
// Updated Job: ConvertCsvJob - Skip duplicate SKUs (keep first occurrence)

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Models\ConversionHistory;
use App\Notifications\CsvConversionCompleted;
use App\Notifications\CsvConversionFailed;

class ConvertCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $conversion;

    public function __construct(ConversionHistory $conversion)
    {
        $this->conversion = $conversion;
    }

    public function handle()
    {
        $inputFile = storage_path('app/' . $this->conversion->input_filename);
        $outputFilename = 'converted_' . $this->conversion->id . '_' . time() . '_' . uniqid() . '.csv';
        $outputPath = storage_path('app/temp/' . $outputFilename);

        // Update status to processing
        $this->conversion->update(['status' => 'processing']);

        // Ensure output directory exists
        File::ensureDirectoryExists(dirname($outputPath));

        try {
            Log::info('CSV Conversion started in queue', ['conversion_id' => $this->conversion->id, 'input' => $inputFile]);

            if (!file_exists($inputFile)) {
                throw new \Exception("Input file not found: {$inputFile}");
            }

            // Read input CSV headers
            $handle = fopen($inputFile, 'r');
            if (!$handle) {
                throw new \Exception("Cannot open input file: {$inputFile}");
            }

            $headers = fgetcsv($handle);
            if (!$headers) {
                throw new \Exception("Invalid CSV: No headers found.");
            }

            Log::info('Headers read', ['headers' => $headers, 'conversion_id' => $this->conversion->id]);

            // Map input column indices
            $skuIndex = array_search('sku', $headers);
            $nameIndex = array_search('name', $headers);
            $descriptionIndex = array_search('description', $headers);
            $metaTitleIndex = array_search('meta_title', $headers);
            $metaDescriptionIndex = array_search('meta_description', $headers);
            $urlKeyIndex = array_search('url_key', $headers);
            $weightIndex = array_search('weight', $headers);
            $additionalAttributesIndex = array_search('additional_attributes', $headers);

            if ($skuIndex === false || $nameIndex === false || $descriptionIndex === false ||
                $metaTitleIndex === false || $metaDescriptionIndex === false || $urlKeyIndex === false ||
                $weightIndex === false || $additionalAttributesIndex === false) {
                throw new \Exception("Required columns missing in input CSV. Found headers: " . implode(', ', $headers));
            }

            // Output headers
            $outputHeaders = [
                'sku',
                'Title',
                'Description',
                'Meta Title',
                'Meta Description',
                'URL Key',
                'Technical Details',
                'Weight',
                'Length',
                'Width',
                'Height',
                'EAN/GTIN'
            ];

            $outputHandle = fopen($outputPath, 'w');
            if (!$outputHandle) {
                throw new \Exception("Cannot create output file: {$outputPath}");
            }
            fputcsv($outputHandle, $outputHeaders);

            // Track processed SKUs to prevent duplicates
            $processedSkus = [];

            // Process rows
            $rowCount = 0;
            $validRowCount = 0;
            $skippedDuplicates = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rowCount++;
                if (count($row) < count($headers) || empty(trim($row[$skuIndex] ?? ''))) {
                    continue;
                }

                $sku = trim($row[$skuIndex] ?? '');

                // Skip if SKU is empty
                if (empty($sku)) {
                    continue;
                }

                // Check for duplicate SKU - skip if already processed
                if (isset($processedSkus[$sku])) {
                    $skippedDuplicates++;
                    Log::info('Skipped duplicate SKU', [
                        'conversion_id' => $this->conversion->id,
                        'sku' => $sku,
                        'row' => $rowCount
                    ]);
                    continue;
                }

                // Mark this SKU as processed
                $processedSkus[$sku] = true;

                $title = trim($row[$nameIndex] ?? '');
                $description = trim($row[$descriptionIndex] ?? '');
                $metaTitle = trim($row[$metaTitleIndex] ?? '');
                $metaDescription = trim($row[$metaDescriptionIndex] ?? '');
                $urlKey = trim($row[$urlKeyIndex] ?? '');
                $weight = trim($row[$weightIndex] ?? '');

                // Parse additional_attributes
                $additionalAttributes = trim($row[$additionalAttributesIndex] ?? '');
                $technicalDetails = '';
                $length = '';
                $width = '';
                $height = '';

                if (!empty($additionalAttributes)) {
                    $pairs = explode(',', $additionalAttributes);
                    $parsedData = [];
                    foreach ($pairs as $pair) {
                        if (strpos($pair, '=') !== false) {
                            list($key, $value) = explode('=', $pair, 2);
                            $key = trim($key);
                            $value = trim($value);
                            $parsedData[$key] = $value;
                        }
                    }

                    if (isset($parsedData['technical_details'])) {
                        $technicalDetails = $parsedData['technical_details'];
                    }

                    $length = $parsedData['ts_dimensions_length'] ?? '';
                    $width = $parsedData['ts_dimensions_width'] ?? '';
                    $height = $parsedData['ts_dimensions_height'] ?? '';
                }

                $outputRow = [
                    $sku,
                    $title,
                    $description,
                    $metaTitle,
                    $metaDescription,
                    $urlKey,
                    $technicalDetails,
                    $weight,
                    $length,
                    $width,
                    $height,
                    ''  // EAN/GTIN
                ];
                fputcsv($outputHandle, $outputRow);
                $validRowCount++;
            }

            fclose($handle);
            fclose($outputHandle);

            // Update conversion record
            $this->conversion->update([
                'status' => 'completed',
                'output_filename' => $outputFilename,
                'total_rows' => $rowCount,
                'valid_rows' => $validRowCount,
            ]);

            Log::info('CSV Conversion completed in queue', [
                'conversion_id' => $this->conversion->id,
                'total_rows' => $rowCount,
                'valid_rows' => $validRowCount,
                'skipped_duplicates' => $skippedDuplicates
            ]);

            // Notify user
            $this->conversion->user->notify(new CsvConversionCompleted($this->conversion));

            // Clean up input file
            if (file_exists($inputFile)) {
                unlink($inputFile);
            }

        } catch (\Exception $e) {
            $this->conversion->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('CSV Conversion failed in queue', ['conversion_id' => $this->conversion->id, 'error' => $e->getMessage()]);

            // Notify user of failure
            $this->conversion->user->notify(new CsvConversionFailed($this->conversion));
        }
    }
}
