<?php

namespace App\Http\Controllers\Admin\CsvConverter;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ConversionHistory;
use App\Jobs\ConvertCsvJob;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class CsvConverterController extends Controller
{
    public function index()
    {
        $conversions = ConversionHistory::recent(20)->get(); // Last 20 for the user
        return view('admin.csv-converter.index', compact('conversions'));
    }

    public function convert(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:1048576', // Increased to 256MB
        ]);

        $inputFilename = $request->file('csv_file')->store('temp', 'local');
        $inputPath = storage_path('app/' . $inputFilename);

        // Create history record
        $conversion = ConversionHistory::create([
            'user_id' => auth()->id(),
            'input_filename' => $inputFilename,
            'output_filename' => null,  // Explicitly set to null
            'status' => 'pending',
        ]);

        // Dispatch job
        ConvertCsvJob::dispatch($conversion);

        return redirect()->route('admin.csv-converter.index')
            ->with('success', "Conversion queued! ID: {$conversion->id}. Check back or notifications for completion.");
    }

    public function download($id)
    {
        $conversion = ConversionHistory::where('id', $id)->where('user_id', auth()->id())->firstOrFail();

        if ($conversion->status !== 'completed') {
            abort(404, 'Conversion not completed.');
        }

        $outputPath = storage_path('app/temp/' . $conversion->output_filename);

        if (!file_exists($outputPath)) {
            abort(404, 'File not found.');
        }

        return response()->download($outputPath, basename($outputPath))
            ->deleteFileAfterSend(true);
    }

    public function history()
    {
        $conversions = ConversionHistory::recent(50)->paginate(20);
        return view('admin.csv-converter.history', compact('conversions'));
    }
}
