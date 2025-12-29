<?php

namespace App\Http\Controllers\Admin\ImportExportLocking;

use App\Http\Controllers\Controller;
use App\Services\Import\LockImportOrchestratorService;
use Illuminate\Http\Request;
use App\Models\Region;
use App\Models\Attribute;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class ImportExportLockController extends Controller
{
    protected $lockOrchestrator;

    public function __construct(LockImportOrchestratorService $lockOrchestrator)
    {
        $this->lockOrchestrator = $lockOrchestrator;
    }

    /**
     * Show full lock import form
     */
    public function fullIndex()
    {
        $regions = Region::where('status', 1)->get();
        return view('admin.import-export-lock.full', compact('regions'));
    }

    /**
     * Handle full lock import
     */
    public function fullImport(Request $request)
    {
        Log::info('Full Import Request Received', $request->all());

        $request->validate([
            'region_id' => 'required|exists:data_regions,id',
            'action' => 'required|in:lock,unlock',
            'file' => 'required|file|mimes:text/csv,csv,xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:10240',
            'on_behalf' => 'boolean',
            'on_behalf_user_id' => 'nullable|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        try {
            $options = $request->only(['on_behalf', 'on_behalf_user_id', 'subject', 'message']);

            $result = $this->lockOrchestrator->fullLockFromUpload(
                $request->file('file'),
                $request->region_id,
                $request->action,
                auth()->id(),
                $options
            );

            Log::info('Full lock job dispatched successfully');

            return redirect()->route('admin.import-export-lock.full')
                ->with('success', $result['message']);

        } catch (\Exception $e) {
            Log::error('Full lock import queuing failed: ' . $e->getMessage(), [
                'region_id' => $request->region_id,
                'action' => $request->action,
                'user_id' => auth()->id()
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Download sample full lock CSV
     */
    public function downloadSampleFull()
    {
        $sampleData = [
            ['sku', 'is_locked'],
            ['EXAMPLE-SKU-001', 1],
            ['EXAMPLE-SKU-002', 0],
        ];

        $csvContent = collect($sampleData)
            ->map(fn($row) => implode(',', $row))
            ->implode("\n");

        return Response::streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'full_product_lock_sample.csv');
    }

    /**
     * Show field lock import form
     */
    public function fieldIndex()
    {
        $regions = Region::where('status', 1)->get();
        $attributes = Attribute::where('is_enabled', 1)->get();

        return view('admin.import-export-lock.field', compact('regions', 'attributes'));
    }

    /**
     * Handle field lock import
     */
    public function fieldImport(Request $request)
    {
        Log::info('Field Import Request Received', $request->all());

        $request->validate([
            'region_id' => 'required|exists:data_regions,id',
            'action' => 'required|in:lock,unlock',
            'file' => 'required|file|mimes:text/csv,csv,xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:10240',
            'on_behalf' => 'boolean',
            'on_behalf_user_id' => 'nullable|exists:users,id',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string',
        ]);

        try {
            $options = $request->only(['on_behalf', 'on_behalf_user_id', 'subject', 'message']);

            $result = $this->lockOrchestrator->fieldLockFromUpload(
                $request->file('file'),
                $request->region_id,
                $request->action,
                auth()->id(),
                $options
            );

            Log::info('Field lock job dispatched successfully');

            return redirect()->route('admin.import-export-lock.field')
                ->with('success', $result['message']);

        } catch (\Exception $e) {
            Log::error('Field lock import queuing failed: ' . $e->getMessage(), [
                'region_id' => $request->region_id,
                'action' => $request->action,
                'user_id' => auth()->id()
            ]);

            return redirect()->back()
                ->withInput()
                ->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Download sample field lock CSV
     */
    public function downloadSampleField()
    {
        $sampleData = [
            ['sku', 'attribute_code', 'is_locked'],
            ['EXAMPLE-SKU-001', 'color', 1],
            ['EXAMPLE-SKU-001', 'size', 0],
            ['EXAMPLE-SKU-002', 'material', 1],
        ];

        $csvContent = collect($sampleData)
            ->map(fn($row) => implode(',', $row))
            ->implode("\n");

        return Response::streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, 'field_level_lock_sample.csv');
    }
}
