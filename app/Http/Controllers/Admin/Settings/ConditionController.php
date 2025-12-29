<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\Condition;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConditionController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('conditions','can_view')) abort(403);
            return $next($request);
        })->except(['create','store','edit','update','destroy']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('conditions','can_create')) abort(403);
            return $next($request);
        })->only(['create','store']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('conditions','can_update')) abort(403);
            return $next($request);
        })->only(['edit','update']);

        $this->middleware(function ($request, $next) {
            if (!auth()->user()->hasPermission('conditions','can_delete')) abort(403);
            return $next($request);
        })->only(['destroy']);
    }

    public function index()
    {
        $conditions = Condition::orderBy('id','desc')->paginate(15);
        return view('admin.settings.conditions.index', compact('conditions'));
    }

    public function create() { return redirect()->route('admin.conditions.index'); }

    public function store(Request $request)
    {
        $validated = $request->validate(['name'=>'required|string|max:50|unique:conditions,name']);
        $condition = Condition::create($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Condition created successfully.','condition'=>$condition]);
        }

        return redirect()->route('admin.conditions.index')->with('success','Condition created successfully.');
    }

    public function edit(Condition $condition) { return redirect()->route('admin.conditions.index'); }

    public function update(Request $request, Condition $condition)
    {
        $validated = $request->validate(['name'=>['required','string','max:50', Rule::unique('conditions')->ignore($condition->id)]]);
        $condition->update($validated);

        if ($request->expectsJson() || $request->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Condition updated successfully.','condition'=>$condition]);
        }

        return redirect()->route('admin.conditions.index')->with('success','Condition updated successfully.');
    }

    public function destroy(Condition $condition)
    {
        $condition->delete();

        if (request()->expectsJson() || request()->has('ajax')) {
            return response()->json(['success'=>true,'message'=>'Condition deleted successfully.']);
        }

        return redirect()->route('admin.conditions.index')->with('success','Condition deleted successfully.');
    }
}
