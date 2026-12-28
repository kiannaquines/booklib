<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryReservations
{
    private const ACTIVE = ['Pending', 'Approved'];

    public function create(string $itemClass, string $foreignKey, array $data): Model
    {
        return DB::transaction(function () use ($itemClass, $foreignKey, $data) {
            $item = $itemClass::query()->lockForUpdate()->findOrFail($data[$foreignKey]);
            if (in_array($data['status'], self::ACTIVE, true)) {
                $this->ensureAvailable($item, $foreignKey);
                $item->recordReservationSlot();
            }

            return $item->reservations()->create($data);
        }, 3);
    }

    public function update(string $itemClass, string $foreignKey, int|string $id, array $data, ?int $studentId = null): void
    {
        DB::transaction(function () use ($itemClass, $foreignKey, $id, $data, $studentId) {
            $reservation = (new $itemClass)->reservations()->getRelated()->newQuery()->lockForUpdate()->findOrFail($id);
            if ($studentId !== null) {
                abort_unless((int) $reservation->user_id === $studentId, 403);
                if ($reservation->status !== 'Pending') {
                    throw ValidationException::withMessages(['status' => 'Only pending reservations can be changed by students.']);
                }
            }

            $oldId = (int) $reservation->{$foreignKey};
            $newId = (int) ($data[$foreignKey] ?? $oldId);
            $oldStatus = $reservation->status;
            $newStatus = $data['status'] ?? $oldStatus;
            $items = $itemClass::query()->whereKey(array_unique([$oldId, $newId]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $item = $items->get($newId);
            abort_unless($item, 404);

            if ($newStatus === 'Returned' && (!in_array($oldStatus, ['Approved', 'Returned'], true) || $oldId !== $newId || (int) ($data['user_id'] ?? $reservation->user_id) !== (int) $reservation->user_id)) {
                throw ValidationException::withMessages(['status' => 'Only an approved reservation can be marked returned, without changing its item or borrower.']);
            }

            if (in_array($newStatus, self::ACTIVE, true) && ($oldId !== $newId || !in_array($oldStatus, self::ACTIVE, true))) {
                $this->ensureAvailable($item, $foreignKey);
                $item->recordReservationSlot();
            }

            $reservation->update($data);
        }, 3);
    }

    public function delete(string $itemClass, string $foreignKey, int|string $id, ?int $studentId = null): void
    {
        DB::transaction(function () use ($itemClass, $foreignKey, $id, $studentId) {
            $reservation = (new $itemClass)->reservations()->getRelated()->newQuery()->lockForUpdate()->findOrFail($id);
            if ($studentId !== null) {
                abort_unless((int) $reservation->user_id === $studentId, 403);
            }
            if ($reservation->status === 'Approved') {
                throw ValidationException::withMessages(['status' => 'An approved item must be marked returned by a librarian before deletion.']);
            }

            $itemClass::query()->lockForUpdate()->findOrFail($reservation->{$foreignKey});
            $reservation->delete();
        }, 3);
    }

    private function ensureAvailable(Model $item, string $foreignKey): void
    {
        if ($reason = $item->availabilityReason()) {
            throw ValidationException::withMessages([$foreignKey => $reason . '. Please choose another item or try again later.']);
        }
    }
}
