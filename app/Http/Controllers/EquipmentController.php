<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Equipment;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentController extends Controller
{
    public function index()
    {
        $equipments = Equipment::withInventoryCounts()->get()->map(function ($equipment) {
            return [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'image' => $equipment->image ? asset('storage/' . $equipment->image) : null,
                'description' => $equipment->description,
                'status' => $equipment->status,
                ...$equipment->inventoryCounts(),
                'created_at' => $equipment->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $equipment->updated_at->format('d/m/Y h:i:s A'),
            ];
        });
        return Inertia::render('modules/equipment', [
            'equipments' => $equipments,
        ]);
    }

    public function create()
    {
        return Inertia::render('modules/create/create-equipment');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'status' => 'required|string|in:Available,Unavailable',
            'total_quantity' => 'required|integer|min:0|max:2147483647',
        ]);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('equipments', 'public');
            $data['image'] = $imagePath;
        }

        Equipment::create($data);

        return redirect()->route('equipments.index')->with('success', 'Equipment created successfully');
    }

    public function edit(string $id)
    {
        if (!$id) {
            return back()->with('error', 'Equipment identifier not found');
        }

        $equipment = Equipment::find($id);

        if (!$equipment) {
            return back()->with('error', 'Equipment not found');
        }

        return Inertia::render('modules/update/update-equipment', [
            'equipment' => [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'image' => $equipment->image ? asset('storage/' . $equipment->image) : null,
                'description' => $equipment->description,
                'status' => $equipment->status,
                ...$equipment->inventoryCounts(),
            ],
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_image' => 'sometimes|boolean',
            'description' => 'nullable|string',
            'status' => 'required|string|in:Available,Unavailable',
            'total_quantity' => 'required|integer|min:0|max:2147483647',
        ]);

        DB::transaction(function () use ($request, $id, $data) {
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($id);
            if ((int) $data['total_quantity'] < $equipment->allocatedQuantity()) {
                throw ValidationException::withMessages(['total_quantity' => 'Quantity cannot be lower than the number of reserved and borrowed units.']);
            }
            unset($data['image'], $data['remove_image']);
            if ($request->hasFile('image') || $request->boolean('remove_image')) {
                $oldImage = $equipment->image;
                $data['image'] = $request->hasFile('image') ? $request->file('image')->store('equipments', 'public') : null;
                if ($oldImage) {
                    DB::afterCommit(fn () => \Storage::disk('public')->delete($oldImage));
                }
            }
            $equipment->update($data);
        });

        return redirect()->route('equipments.index')->with('success', 'Equipment updated successfully');
    }

    public function destroy(string $id)
    {
        if (!$id) {
            return back()->with('error', 'Equipment identifier not found');
        }

        $equipment = Equipment::find($id);

        if (!$equipment) {
            return back()->with('error', 'Equipment not found');
        }

        DB::transaction(function () use ($id) {
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($id);
            if ($equipment->allocatedQuantity() > 0) {
                throw ValidationException::withMessages(['equipment' => 'Resolve outstanding reservations before deleting this equipment.']);
            }
            $equipment->delete();
            if ($equipment->image) {
                DB::afterCommit(fn () => \Storage::disk('public')->delete($equipment->image));
            }
        });

        return redirect()->route('equipments.index')->with('success', 'Equipment deleted successfully');
    }
}
