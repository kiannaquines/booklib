<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;
use App\Models\EquipmentReservation;
use App\Models\StudySpace;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Inertia\Inertia;
use App\Services\InventoryReservations;

class EquipmentReservationController extends Controller
{
    public function index()
    {
        $equipmentReservations = EquipmentReservation::with('equipment', 'user')->get()->map(function ($equipmentReservation) {
            return [
                'id' => $equipmentReservation->id,
                'equipment' => $equipmentReservation->equipment->name,
                'equipment_id' => $equipmentReservation->equipment_id,
                'user' => $equipmentReservation->user->name,
                'user_id' => $equipmentReservation->user_id,
                'start_time' => $equipmentReservation->start_time->format('d/m/Y h:i:s A'),
                'end_time' => $equipmentReservation->end_time->format('d/m/Y h:i:s A'),
                'status' => $equipmentReservation->status,
                'created_at' => $equipmentReservation->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $equipmentReservation->updated_at->format('d/m/Y h:i:s A'),
            ];
        });
        return Inertia::render('modules/equipment-reservation', [
            'equipmentReservations' => $equipmentReservations,
        ]);
    }

    public function create()
    {
        $equipments = Equipment::withInventoryCounts()->get()->map(function ($row) {
            return [
                'id' => $row->id,
                'name' => $row->name,
                'status' => $row->availabilityReason() ? 'Unavailable' : 'Available',
            ];
        });

        $users = User::role('user')->get()->map(function ($row) {
            return [
                'id' => $row->id,
                'name' => $row->name,
            ];
        });

        return Inertia::render('modules/create/create-equipment-reservation', [
            'equipments' => $equipments,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'equipment_id' => 'required|exists:equipments,id',
            'status' => 'required|in:Pending,Approved,Rejected',
        ]);

        $data = array_merge($data, [
            'start_time' => now(),
            'end_time' => now()->addDays(3),
        ]);

        $equipmentReservation = EquipmentReservation::where('user_id', '=', $request->user_id)
            ->whereDate('created_at', now())
            ->exists();

        if ($equipmentReservation) {
            return back()->withErrors([
                'user_id' => 'User already have a equipment reservation today'
            ]);
        } else {
            app(InventoryReservations::class)->create(Equipment::class, 'equipment_id', $data);

            return redirect()->route('equipment-reservations.index')->with('success', 'Equipment reservation created successfully');
        }
    }


    public function edit(string $id)
    {

        if (!$id) {
            return back()->with('error', 'Equipment reservation identifier not found');
        }

        $equipmentReservation = EquipmentReservation::select('id', 'user_id', 'status', 'equipment_id')->find($id);

        if (!$equipmentReservation) {
            return back()->with('error', 'Equipment reservation not found');
        }

        $equipments = Equipment::withInventoryCounts()->get()->map(function ($row) {
            return [
                'id' => $row->id,
                'name' => $row->name,
                'status' => $row->availabilityReason() ? 'Unavailable' : 'Available',
            ];
        });

        $users = User::role('user')->get()->map(function ($row) {
            return [
                'id' => $row->id,
                'name' => $row->name,
            ];
        });

        return Inertia::render('modules/update/update-equipment-reservation', [
            'equipmentReservation' => $equipmentReservation,
            'equipments' => $equipments,
            'users' => $users,
        ]);
    }

    public function update(Request $request, string $id)
    {
        if (!$id) {
            return back()->with('error', 'Equipment reservation identifier not found');
        }

        $equipmentReservation = EquipmentReservation::find($id);

        if (!$equipmentReservation) {
            return back()->with('error', 'Equipment reservation not found');
        }

        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'equipment_id' => 'required|exists:equipments,id',
            'status' => 'required|in:Pending,Approved,Rejected,Returned',
        ]);

        app(InventoryReservations::class)->update(Equipment::class, 'equipment_id', $id, $data);

        return redirect()->route('equipment-reservations.index')->with('success', 'Equipment reservation updated successfully');
    }


    public function destroy(Request $request, string $id)
    {
        if (!$id) {
            return back()->with('error', 'Equipment reservation identifier not found');
        }

        $equipmentReservation = EquipmentReservation::find($id);

        if (!$equipmentReservation) {
            return back()->with('error', 'Equipment reservation not found');
        }

        app(InventoryReservations::class)->delete(Equipment::class, 'equipment_id', $id, $request->user()->hasRole('admin') ? null : (int) $request->user()->id);

        if ($request->user()->hasRole('admin')) {
            return redirect()->route('equipment-reservations.index')->with('success', 'Equipment reservation deleted successfully');
        } else {
            return redirect()->route('student.myEquipmentReservation')->with('success', 'Equipment reservation deleted successfully');
        }
    }
}
