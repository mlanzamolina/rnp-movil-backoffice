<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StatusTicket;
use Illuminate\Support\Facades\Auth;
use App\Facades\UtilityFacades;


class StatusTicketController extends Controller
{
    public function index(Request $request)
    {
            $statusTicket = StatusTicket::get();
            return view('admin.statustickets.index', compact('statusTicket'));

    }

    public function create()
    {
            return view('admin.statustickets.create');

    }

    public function store(Request $request)
    {
            $validation = [
                'name' => 'required|string|max:255',
                'content' => 'required|string|max:255',
            ];
            $statusTicket = new StatusTicket();
            $statusTicket->name = $request->name;
            $statusTicket->color = $request->color;
            $statusTicket->created_by = UtilityFacades::creatorId();
            $statusTicket->save();
            return redirect()->route('statustickets.index')->with('success', __('Status Ticket created successfully'));

    }

    public function edit($id)
    {
            $statusTicket = StatusTicket::find($id);
            if ($statusTicket) {
                return view('admin.statustickets.edit', compact('statusTicket'));
            } else {
                return response()->json(['error' => 'Status Ticket Not Found.'], 401);
            }
 
    }

    public function update(Request $request, $id)
    {
            $statusTicket = StatusTicket::find($id);
            $statusTicket->name = $request->name;
            $statusTicket->color = $request->color;
            $statusTicket->save();
            return redirect()->route('statustickets.index')->with('success', __('Status Ticket updated successfully'));
 
    }

    public function destroy($id)
    {
            $statusTicket = StatusTicket::find($id);
            if ($statusTicket) {
                $statusTicket->delete();
                return redirect()->back()->with('success', __('Status Ticket Deleted Successfully'));
            } else {
                return redirect()->back()->with('error', 'Status Ticket Not Found.');
            }

    }
}
