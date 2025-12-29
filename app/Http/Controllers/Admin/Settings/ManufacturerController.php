<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Manufacturer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManufacturerController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('manufacturers', 'can_view')) abort(403);
            return $next($request);
        })->except(['create','store','edit','update','destroy']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('manufacturers', 'can_create')) abort(403);
            return $next($request);
        })->only(['create','store']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('manufacturers', 'can_update')) abort(403);
            return $next($request);
        })->only(['edit','update']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('manufacturers', 'can_delete')) abort(403);
            return $next($request);
        })->only(['destroy']);
    }

    public function index()
    {
        $manufacturers = Manufacturer::orderBy('id','desc')->paginate(15);
        return view('admin.settings.manufacturers.index', compact('manufacturers'));
    }

    public function create() { return redirect()->route('admin.manufacturers.index'); }

    public function store(Request $request)
    {
        $validated = $request->validate(['name'=>'required|string|max:200|unique:manufacturers,name']);
        $manufacturer = Manufacturer::create($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Manufacturer created successfully.','manufacturer'=>$manufacturer]);
        }

        return redirect()->route('admin.manufacturers.index')->with('success','Manufacturer created successfully.');
    }

    public function edit(Manufacturer $manufacturer) { return redirect()->route('admin.manufacturers.index'); }

    public function update(Request $request, Manufacturer $manufacturer)
    {
        $validated = $request->validate(['name'=>['required','string','max:200', Rule::unique('manufacturers')->ignore($manufacturer->id)]]);
        $manufacturer->update($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Manufacturer updated successfully.','manufacturer'=>$manufacturer]);
        }

        return redirect()->route('admin.manufacturers.index')->with('success','Manufacturer updated successfully.');
    }

    public function destroy(Manufacturer $manufacturer)
    {
        $manufacturer->delete();

        if (request()->expectsJson() || request()->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Manufacturer deleted successfully.']);
        }

        return redirect()->route('admin.manufacturers.index')->with('success','Manufacturer deleted successfully.');
    }
}
