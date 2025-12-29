<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use Illuminate\Http\Request;

class AttributeController extends Controller
{
    /**
     * Display a listing of attributes.
     */
    public function index()
    {
        $attributes = Attribute::orderBy('sort_order')->paginate(10);
        return view('admin.settings.attributes.index', compact('attributes'));
    }

    public function create()
    {
        return view('admin.settings.attributes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:100|unique:attributes,code',
            'backend_type' => 'required|in:varchar,text,int,decimal',
            'frontend_label' => 'required|string|max:255',
            'sort_order' => 'required|integer|min:0', // ✅ NEW FIELD
        ]);

        Attribute::create([
            'code' => $request->code,
            'backend_type' => $request->backend_type,
            'frontend_label' => $request->frontend_label,
            'sort_order' => $request->sort_order, // ✅ NEW FIELD
            'is_translatable' => $request->has('is_translatable') ? 1 : 0,
            'is_region_specific' => $request->has('is_region_specific') ? 1 : 0,
            'is_used_in_grid' => $request->has('is_used_in_grid') ? 1 : 0,
            'is_used_in_product_listing' => $request->has('is_used_in_product_listing') ? 1 : 0,
            'is_required' => $request->has('is_required') ? 1 : 0,
            'is_enabled' => $request->has('is_enabled') ? 1 : 0, // ✅ NEW FIELD
        ]);

        return redirect()->route('admin.settings.attributes.index')->with('success', 'Attribute created successfully.');
    }

    public function edit(Attribute $attribute)
    {
        return view('admin.settings.attributes.edit', compact('attribute'));
    }

    public function update(Request $request, Attribute $attribute)
    {
        $request->validate([
            'code' => 'required|string|max:100|unique:attributes,code,' . $attribute->id,
            'backend_type' => 'required|in:varchar,text,int,decimal',
            'frontend_label' => 'required|string|max:255',
            'sort_order' => 'required|integer|min:0', // ✅ NEW FIELD
        ]);

        $attribute->update([
            'code' => $request->code,
            'backend_type' => $request->backend_type,
            'frontend_label' => $request->frontend_label,
            'sort_order' => $request->sort_order, // ✅ NEW FIELD
            'is_translatable' => $request->has('is_translatable') ? 1 : 0,
            'is_region_specific' => $request->has('is_region_specific') ? 1 : 0,
            'is_used_in_grid' => $request->has('is_used_in_grid') ? 1 : 0,
            'is_used_in_product_listing' => $request->has('is_used_in_product_listing') ? 1 : 0,
            'is_required' => $request->has('is_required') ? 1 : 0,
            'is_enabled' => $request->has('is_enabled') ? 1 : 0, // ✅ NEW FIELD
        ]);

        return redirect()->route('admin.settings.attributes.index')->with('success', 'Attribute updated successfully.');
    }

    public function destroy(Attribute $attribute)
    {
        $attribute->delete();
        return redirect()->route('admin.settings.attributes.index')->with('success', 'Attribute deleted successfully.');
    }
}
