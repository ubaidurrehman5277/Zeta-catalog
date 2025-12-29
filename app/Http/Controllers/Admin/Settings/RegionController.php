<?php
// Updated File: app/Http/Controllers/Admin/RegionController.php
namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Exception;
use Illuminate\Database\QueryException;

class RegionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $regions = Region::latest()->paginate(10);
        return view('admin.settings.regions.index', compact('regions'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.settings.regions.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $response = [
            'success' => false,
            'message' => 'An unexpected error occurred.'
        ];

        try {
            $request->validate([
                'code' => 'required|unique:regions,code|max:10',
                'name' => 'required|max:100',
                'status' => 'required|boolean',
                'email_to' => 'nullable|email|max:255',
                'cc' => 'nullable|string|max:1000',
                'measurement_system' => 'required|in:kg_cm,lbs_inches',
            ]);

            Region::create($request->all());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Region created successfully.']);
            }

            return redirect()->route('admin.settings.regions.index')->with('success', 'Region created successfully.');
        } catch (ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                throw $e;
            }
            throw $e;
        } catch (Exception $e) {
            $response['message'] = $e->getMessage() ?: 'Failed to create region. Please try again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($response, 500);
            }
            throw $e;
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Region $region)
    {
        return view('admin.settings.regions.edit', compact('region'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Region $region)
    {
        $response = [
            'success' => false,
            'message' => 'An unexpected error occurred.'
        ];

        try {
            $request->validate([
                'code' => 'required|max:10|unique:regions,code,' . $region->id,
                'name' => 'required|max:100',
                'status' => 'required|boolean',
                'email_to' => 'nullable|email|max:255',
                'cc' => 'nullable|string|max:1000',
                'measurement_system' => 'required|in:kg_cm,lbs_inches',
            ]);

            $region->update($request->all());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Region updated successfully.']);
            }

            return redirect()->route('admin.settings.regions.index')->with('success', 'Region updated successfully.');
        } catch (ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                throw $e;
            }
            throw $e;
        } catch (Exception $e) {
            $response['message'] = $e->getMessage() ?: 'Failed to update region. Please try again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($response, 500);
            }
            throw $e;
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Region $region)
    {
        $response = [
            'success' => false,
            'message' => 'An unexpected error occurred.'
        ];

        try {
            $region->delete();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Region deleted successfully.']);
            }

            return redirect()->route('admin.settings.regions.index')->with('success', 'Region deleted successfully.');
        } catch (QueryException $e) {
            // Handle database-specific errors like foreign key constraints
            $message = 'Cannot delete this region because it is referenced by other records (e.g., imports or related data). Please remove or reassign dependencies first.';
            if (stripos($e->getMessage(), 'foreign key') !== false) {
                $response['message'] = $message;
            } else {
                $response['message'] = $e->getMessage() ?: 'Failed to delete region due to database error.';
            }
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($response, 422);
            }
            return redirect()->route('admin.settings.regions.index')->with('error', $response['message']);
        } catch (Exception $e) {
            $response['message'] = $e->getMessage() ?: 'Failed to delete region. Please try again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json($response, 500);
            }
            throw $e;
        }
    }
}
