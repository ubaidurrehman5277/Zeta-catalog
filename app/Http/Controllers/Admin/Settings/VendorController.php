<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VendorController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('vendors', 'can_view')) abort(403);
            return $next($request);
        })->except(['create','store','edit','update','destroy']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('vendors', 'can_create')) abort(403);
            return $next($request);
        })->only(['create','store']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('vendors', 'can_update')) abort(403);
            return $next($request);
        })->only(['edit','update']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('vendors', 'can_delete')) abort(403);
            return $next($request);
        })->only(['destroy']);
    }

    public function index()
    {
        $vendors = Vendor::orderBy('id','desc')->paginate(15);
        return view('admin.settings.vendors.index', compact('vendors'));
    }

    public function create() { return redirect()->route('admin.vendors.index'); }

    public function store(Request $request)
    {
        $validated = $request->validate(['name'=>'required|string|max:200|unique:vendors,name']);
        $vendor = Vendor::create($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Vendor created successfully.','vendor'=>$vendor]);
        }

        return redirect()->route('admin.vendors.index')->with('success','Vendor created successfully.');
    }

    public function edit(Vendor $vendor) { return redirect()->route('admin.vendors.index'); }

    public function update(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'name'=>['required','string','max:200', Rule::unique('vendors')->ignore($vendor->id)],
        ]);
        $vendor->update($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Vendor updated successfully.','vendor'=>$vendor]);
        }

        return redirect()->route('admin.vendors.index')->with('success','Vendor updated successfully.');
    }

    public function destroy(Vendor $vendor)
    {
        $vendor->delete();
        if (request()->expectsJson() || request()->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Vendor deleted successfully.']);
        }
        return redirect()->route('admin.vendors.index')->with('success','Vendor deleted successfully.');
    }
}
