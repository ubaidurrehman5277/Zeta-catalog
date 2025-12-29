<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\FtpSource;
use App\Models\Region;
use Illuminate\Http\Request;
use App\Http\Requests\FtpSourceRequest;

class FtpSourceController extends Controller
{
    // public function index()
    // {
    //     $ftpSources = FtpSource::with('region')->paginate(15);
    //     $regions = Region::all();
    //     return view('admin.settings.ftp_sources.index', compact('ftpSources', 'regions'));
    // }

    public function index()
    {
        $ftpSources = FtpSource::with('region')->paginate(15);
        $regions = Region::all(); // This is needed for the modal select

        return view('admin.settings.ftp-sources.index', compact('ftpSources', 'regions'));
    }

    public function create()
    {
        $regions = Region::all();
        return view('admin.settings.ftp-sources.create', compact('regions'));
    }

    // public function store(FtpSourceRequest $request)
    // {
    //     $data = $request->validated();
    //     $ftp = FtpSource::create($data);
    //     $ftp->load('region');

    //     if ($request->expectsJson()) {
    //         return response()->json(['success' => true, 'ftp_source' => $ftp], 201);
    //     }

    //     return redirect()->route('admin.ftp-sources.index')->with('success', 'FTP Source created successfully.');
    // }
    public function store(FtpSourceRequest $request)
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $ftp = FtpSource::create($data);
        $ftp->load('region');

        return response()->json([
            "success" => true,
            "message" => "FTP Source created successfully.",
            "ftp_source" => $ftp
        ], 201);
    }

    public function edit(FtpSource $ftpSource)
    {
        $regions = Region::all();
        return view('admin.settings.ftp-sources.edit', ['ftpSource' => $ftpSource, 'regions' => $regions]);
    }

    // public function update(FtpSourceRequest $request, FtpSource $ftpSource)
    // {
    //     $ftpSource->update($request->validated());

    //     if ($request->expectsJson()) {
    //         return response()->json(['success' => true, 'ftp_source' => $ftpSource]);
    //     }

    //     return redirect()->route('admin.ftp-sources.index')->with('success', 'FTP Source updated successfully.');
    // }
    public function update(FtpSourceRequest $request, FtpSource $ftpSource)
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $ftpSource->update($data);

        $ftpSource->load('region');

        return response()->json([
            "success" => true,
            "message" => "FTP Source updated successfully.",
            "ftp_source" => $ftpSource
        ]);
    }

    // public function destroy(Request $request, FtpSource $ftpSource)
    // {
    //     $ftpSource->delete();

    //     if ($request->expectsJson()) {
    //         return response()->json(['success' => true]);
    //     }

    //     return redirect()->route('admin.ftp-sources.index')->with('success', 'FTP Source deleted successfully.');
    // }

    public function destroy(Request $request, FtpSource $ftpSource)
    {
        $ftpSource->delete();

        return response()->json([
            "success" => true,
            "message" => "FTP Source deleted successfully."
        ]);
    }
}
