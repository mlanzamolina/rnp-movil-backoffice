<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Priority;
use Illuminate\Support\Facades\Auth;
use App\Facades\UtilityFacades;


class PriorityController extends Controller
{
    public function index(Request $request)
    {
            $priority = Priority::where('created_by', Auth::user()->id)->get();
            return view('admin.priority.index', compact('priority'));

    }

    public function create()
    {
            return view('admin.priority.create');

    }

    public function store(Request $request)
    {
            $validation = [
                'name' => 'required|string|max:255',
                'content' => 'required|string|max:255',
            ];
            $priority = new Priority();
            $priority->name = $request->name;
            $priority->color = $request->color;
            $priority->created_by = UtilityFacades::creatorId();
            $priority->save();

            return redirect()->route('priority.index')->with('success', __('Priority created successfully'));

    }

    public function edit($id)
    {
            $priority = Priority::find($id);
            if ($priority) {
                return view('admin.priority.edit', compact('priority'));
            } else {
                return response()->json(['error' => 'Priority Not Found.'], 401);
            }
 
    }

    public function update(Request $request, $id)
    {
            $priority = Priority::find($id);
            $priority->name = $request->name;
            $priority->color = $request->color;
            $priority->save();
            return redirect()->route('priority.index')->with('success', __('Priority updated successfully'));
 
    }

    public function destroy($id)
    {
            $priority = Priority::find($id);
            if ($priority) {
                $priority->delete();
                return redirect()->back()->with('success', __('Priority Deleted Successfully'));
            } else {
                return redirect()->back()->with('error', 'Priority Not Found.');
            }

    }
}
