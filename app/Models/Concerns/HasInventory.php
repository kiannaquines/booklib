<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasInventory
{
    abstract public function reservations(): HasMany;

    public function scopeWithInventoryCounts(Builder $query): Builder
    {
        return $query->withCount([
            'reservations as reserved_quantity' => fn ($query) => $query->where('status', 'Pending'),
            'reservations as borrowed_quantity' => fn ($query) => $query->where('status', 'Approved'),
        ]);
    }

    public function allocatedQuantity(): int
    {
        if (array_key_exists('reserved_quantity', $this->getAttributes()) && array_key_exists('borrowed_quantity', $this->getAttributes())) {
            return (int) $this->reserved_quantity + (int) $this->borrowed_quantity;
        }

        return $this->reservations()->whereIn('status', ['Pending', 'Approved'])->count();
    }

    public function availableQuantity(): int
    {
        return max(0, (int) $this->total_quantity - $this->allocatedQuantity());
    }

    public function inventoryCounts(): array
    {
        if (!array_key_exists('reserved_quantity', $this->getAttributes()) || !array_key_exists('borrowed_quantity', $this->getAttributes())) {
            $this->loadCount([
                'reservations as reserved_quantity' => fn ($query) => $query->where('status', 'Pending'),
                'reservations as borrowed_quantity' => fn ($query) => $query->where('status', 'Approved'),
            ]);
        }

        return [
            'total_quantity' => (int) $this->total_quantity,
            'available_quantity' => $this->availableQuantity(),
            'reserved_quantity' => (int) $this->reserved_quantity,
            'borrowed_quantity' => (int) $this->borrowed_quantity,
        ];
    }

    public function availableSlots(): int
    {
        $reservedToday = $this->last_reset_date?->isToday() ? (int) $this->reserved_today : 0;

        return max(0, (int) $this->max_slots - $reservedToday);
    }

    public function availabilityReason(): ?string
    {
        if ($this->status !== 'Available') {
            return 'Unavailable';
        }
        if ($this->availableQuantity() === 0) {
            return 'Out of Stock';
        }
        if ($this->availableSlots() === 0) {
            return 'No Slots Available';
        }

        return null;
    }

    public function recordReservationSlot(): void
    {
        if (!$this->last_reset_date?->isToday()) {
            $this->forceFill(['reserved_today' => 0, 'last_reset_date' => now()->toDateString()])->save();
        }

        $this->increment('reserved_today');
    }
}
