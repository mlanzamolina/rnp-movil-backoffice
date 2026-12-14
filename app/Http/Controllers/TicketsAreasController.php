<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AreasTicket;
use Illuminate\Support\Facades\Auth;
use App\Facades\UtilityFacades;


class TicketsAreasController extends Controller
{
    public function index(Request $request)
    {
            $areasTicket = AreasTicket::get();
            return view('admin.ticketsareas.index', compact('areasTicket'));
    }

    public function create()
    { 
        if (\Auth::user()->can('create-ticketsareas')) {
            return view('admin.ticketsareas.create');
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create-ticketsareas')) {
            $validation = [
                'name' => 'required|string|max:255',
                'content' => 'required|string|max:255',
            ];
            $areasTicket = new AreasTicket();
            $areasTicket->name = $request->name;
            $areasTicket->created_by = UtilityFacades::creatorId();
            $areasTicket->save();
            return redirect()->route('ticketsareas.index')->with('success', __('Areas Ticket created successfully'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit-ticketsareas')) {
            $areasTicket = AreasTicket::find($id);
            if ($areasTicket) {
                return view('admin.ticketsareas.edit', compact('areasTicket'));
            } else {
                return response()->json(['error' => 'Areas Ticket Not Found.'], 401);
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit-ticketsareas')) {
            $areasTicket = AreasTicket::find($id);
            $areasTicket->name = $request->name;
            $areasTicket->save();
            return redirect()->route('ticketsareas.index')->with('success', __('Area Ticket updated successfully'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete-ticketsareas')) {
            $areasTicket = AreasTicket::find($id);
            if ($areasTicket) {
                $areasTicket->delete();
                return redirect()->back()->with('success', __('Areas Ticket Deleted Successfully'));
            } else {
                return redirect()->back()->with('error', 'Area Ticket Not Found.');
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }
}
