<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $languages = Language::latest()->paginate(10);
        return view('admin.settings.languages.index', compact('languages'));
    }

    public function create()
    {
        return view('admin.settings.languages.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|unique:languages,code|max:10',
            'name' => 'required|max:100',
            'is_default' => 'boolean',
            'status' => 'boolean',
        ]);

        Language::create($request->all());

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Language created successfully.'
            ]);
        }

        return redirect()->route('admin.settings.languages.index')->with('success', 'Language created successfully.');
    }

    public function edit(Language $language)
    {
        return view('admin.settings.languages.edit', compact('language'));
    }

    public function update(Request $request, Language $language)
    {
        $request->validate([
            'code' => 'required|max:10|unique:languages,code,' . $language->id,
            'name' => 'required|max:100',
            'is_default' => 'boolean',
            'status' => 'boolean',
        ]);

        $language->update($request->all());

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Language updated successfully.'
            ]);
        }

        return redirect()->route('admin.settings.languages.index')->with('success', 'Language updated successfully.');
    }

    public function destroy(Request $request, Language $language)
    {
        $language->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Language deleted successfully.'
            ]);
        }

        return redirect()->route('admin.settings.languages.index')->with('success', 'Language deleted successfully.');
    }
}
