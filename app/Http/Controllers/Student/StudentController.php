<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BookReservation;
use App\Models\User;
use App\Models\EquipmentReservation;
use App\Models\Equipment;
use App\Models\StudySpace;
use App\Models\Books;
use App\Models\SeatReservation;
use Illuminate\Support\Facades\Cache;
use App\Services\InventoryReservations;

use App\Http\Controllers\Controller;

class StudentController extends Controller
{
    const MAX_DAILY_RESERVATIONS = 25;

    protected function userId(): int
    {
        return request()->user()->id;
    }

    protected function canMakeReservation(string $type): bool
    {
        $userId = $this->userId();
        $today = now()->toDateString();
        $cacheKey = "reservations_{$type}_{$userId}_{$today}";
        
        $count = Cache::get($cacheKey, 0);
        
        return $count < self::MAX_DAILY_RESERVATIONS;
    }

    protected function incrementReservationCount(string $type): void
    {
        $userId = $this->userId();
        $today = now()->toDateString();
        $cacheKey = "reservations_{$type}_{$userId}_{$today}";
        
        $count = Cache::get($cacheKey, 0);
        Cache::put($cacheKey, $count + 1, now()->endOfDay());
    }

    protected function getRemainingReservations(string $type): int
    {
        $userId = $this->userId();
        $today = now()->toDateString();
        $cacheKey = "reservations_{$type}_{$userId}_{$today}";
        
        $count = Cache::get($cacheKey, 0);
        
        return max(0, self::MAX_DAILY_RESERVATIONS - $count);
    }

    public function myBookReservation()
    {
        $myBookReservations = BookReservation::where('user_id', $this->userId())->get()->map(function ($myBookReservation) {
            return [
                'id' => $myBookReservation->id,
                'book' => $myBookReservation->book->title,
                'book_id' => $myBookReservation->book_id,
                'user' => $myBookReservation->user->name,
                'user_id' => $myBookReservation->user_id,
                'start_time' => $myBookReservation->start_time->format('d/m/Y h:i:s A'),
                'end_time' => $myBookReservation->end_time->format('d/m/Y h:i:s A'),
                'status' => $myBookReservation->status,
                'created_at' => $myBookReservation->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $myBookReservation->updated_at->format('d/m/Y h:i:s A'),
            ];
        });

        return Inertia::render('student/my-book-reservation', [
            'myBookReservations' => $myBookReservations,
        ]);
    }

    public function myEquipmentReservation()
    {
        $myEquipmentReservations = EquipmentReservation::where('user_id', $this->userId())->get()->map(function ($myEquipmentReservation) {
            return [
                'id' => $myEquipmentReservation->id,
                'equipment' => $myEquipmentReservation->equipment->name,
                'equipment_id' => $myEquipmentReservation->equipment_id,
                'user' => $myEquipmentReservation->user->name,
                'user_id' => $myEquipmentReservation->user_id,
                'start_time' => $myEquipmentReservation->start_time->format('d/m/Y h:i:s A'),
                'end_time' => $myEquipmentReservation->end_time->format('d/m/Y h:i:s A'),
                'status' => $myEquipmentReservation->status,
                'created_at' => $myEquipmentReservation->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $myEquipmentReservation->updated_at->format('d/m/Y h:i:s A'),
            ];
        });
        return Inertia::render('student/my-equipment-reservation', [
            'myEquipmentReservations' => $myEquipmentReservations,
        ]);
    }

    public function mySeatReservation()
    {
        $reservations = SeatReservation::with(['space', 'user'])->where('user_id', $this->userId())->get()->map(function ($reservation) {
            return [
                'id' => $reservation->id,
                'seat' => $reservation->space->seat_number,
                'user' => $reservation->user->name,
                'start_time' => $reservation->start_time ? $reservation->start_time->format('d/m/Y h:i:s A') : null,
                'end_time' => $reservation->end_time ? $reservation->end_time->format('d/m/Y h:i:s A') : null,
                'duration' => '2 hours',
                'created_at' => $reservation->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $reservation->updated_at->format('d/m/Y h:i:s A'),
            ];
        });

        return Inertia::render('student/my-seat-reservation', [
            'mySeatReservations' => $reservations,
        ]);
    }

    public function bookReservation()
    {
        $books = Books::withInventoryCounts()->get()->map(function ($book) {
            $reason = $book->availabilityReason();
            return [
                'id' => $book->id,
                'title' => $book->title,
                'status' => $reason ? 'Unavailable' : 'Available',
                'author' => $book->author,
                'image' => $book->image ? asset('storage/' . $book->image) : null,
                'description' => $book->description,
                'availability_reason' => $reason,
            ];
        });
        return Inertia::render('student/book-reservation', [
            'books' => $books,
            'remainingReservations' => $this->getRemainingReservations('book'),
        ]);
    }

    public function equipmentReservation()
    {
        $equipments = Equipment::withInventoryCounts()->get()->map(function ($equipment) {
            $reason = $equipment->availabilityReason();
            return [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'status' => $reason ? 'Unavailable' : 'Available',
                'image' => $equipment->image ? asset('storage/' . $equipment->image) : null,
                'description' => $equipment->description,
                'availability_reason' => $reason,
            ];
        });
        return Inertia::render('student/equipment-reservation', [
            'equipments' => $equipments,
            'remainingReservations' => $this->getRemainingReservations('equipment'),
        ]);
    }

    public function seatReservation()
    {
        $spaces = StudySpace::get()->map(function ($space) {
            return [
                'id' => $space->id,
                'status' => $space->status,
                'seat' => $space->seat_number
            ];
        });
        return Inertia::render('student/seat-reservation', [
            'spaces' => $spaces,
            'remainingReservations' => $this->getRemainingReservations('seat'),
        ]);
    }

    public function bookReservationCreate(Request $request)
    {
        if (!$this->canMakeReservation('book')) {
            return back()->withErrors([
                'limit' => 'You have reached the maximum limit of ' . self::MAX_DAILY_RESERVATIONS . ' book reservations per day. Please try again tomorrow.'
            ]);
        }

        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        app(InventoryReservations::class)->create(Books::class, 'book_id', [
            'user_id' => $this->userId(),
            'book_id' => $request->book_id,
            'start_time' => now(),
            'end_time' => now()->addDays(3),
            'status' => 'Pending',
        ]);

        $this->incrementReservationCount('book');

        return redirect()->route('student.myBookReservation')->with(['success' => 'You have successfully reserved the book.']);
    }

    public function seatReservationCreate(Request $request)
    {
        if (!$this->canMakeReservation('seat')) {
            return back()->withErrors([
                'limit' => 'You have reached the maximum limit of ' . self::MAX_DAILY_RESERVATIONS . ' seat reservations per day. Please try again tomorrow.'
            ]);
        }

        $request->validate([
            'seat' => 'required|exists:study_space,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $startTime = now();
        $endTime = now()->addHours(2); // Maximum stay is 2 hours

        SeatReservation::create([
            'user_id' => $this->userId(),
            'reserved_seat' => $request->seat,
            'reason' => $request->reason,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);

        StudySpace::where('id', $request->seat)->update(['status' => 'In Use']);

        $this->incrementReservationCount('seat');

        return redirect()->route('student.mySeatReservation')->with(['success' => 'You have successfully reserved the seat for 2 hours.']);
    }

    public function equipmentReservationCreate(Request $request)
    {
        if (!$this->canMakeReservation('equipment')) {
            return back()->withErrors([
                'limit' => 'You have reached the maximum limit of ' . self::MAX_DAILY_RESERVATIONS . ' equipment reservations per day. Please try again tomorrow.'
            ]);
        }

        $request->validate([
            'equipment' => 'required|exists:equipments,id',
        ]);

        app(InventoryReservations::class)->create(Equipment::class, 'equipment_id', [
            'user_id' => $this->userId(),
            'equipment_id' => $request->equipment,
            'start_time' => now(),
            'end_time' => now()->addDays(3),
            'status' => 'Pending',
        ]);

        $this->incrementReservationCount('equipment');

        return redirect()->route('student.myEquipmentReservation')->with(['success' => 'You have successfully reserved the equipment.']);
    }

    public function editBookReservation(string $id)
    {
        $bookReservation = BookReservation::where('user_id', $this->userId())->findOrFail($id);
        abort_unless($bookReservation->status === 'Pending', 403);
        return Inertia::render('student/update/edit-book-reservation', [
            'bookReservation' => [
                'id' => $bookReservation->id,
                'book_id' => $bookReservation->book_id,
            ],
            'books' => Books::withInventoryCounts()->get()->map(function ($book) {
                return [
                    'id' => $book->id,
                    'title' => $book->title,
                    'status' => $book->availabilityReason() ? 'Unavailable' : 'Available',
                    'author' => $book->author,
                    'image' => $book->image ? asset('storage/' . $book->image) : null,
                    'description' => $book->description,
                ];
            }),
        ]);
    }

    public function editSeatReservation(string $id)
    {
        $seatReservation = SeatReservation::findOrFail($id);
        return Inertia::render('student/update/edit-seat-reservation', [
            'seatReservation' => [
                'id' => $seatReservation->id,
                'reserved_seat' => $seatReservation->reserved_seat,
                'reason' => $seatReservation->reason,
            ],
            'spaces' => StudySpace::all()->map(function ($space) {
                return [
                    'id' => $space->id,
                    'seat' => $space->seat_number,
                    'status' => $space->status,
                ];
            }),
        ]);
    }
    public function editEquipmentReservation(string $id)
    {
        $equipmentReservation = EquipmentReservation::where('user_id', $this->userId())->findOrFail($id);
        abort_unless($equipmentReservation->status === 'Pending', 403);
        return Inertia::render('student/update/edit-equipment-reservation', [
            'equipmentReservation' => [
                'id' => $equipmentReservation->id,
                'equipment_id' => $equipmentReservation->equipment_id,
            ],
            'equipments' => Equipment::withInventoryCounts()->get()->map(function ($equipment) {
                return [
                    'id' => $equipment->id,
                    'name' => $equipment->name,
                    'status' => $equipment->availabilityReason() ? 'Unavailable' : 'Available',
                    'image' => $equipment->image ? asset('storage/' . $equipment->image) : null,
                    'description' => $equipment->description,
                ];
            }),
        ]);
    }

    public function updateBookReservation(Request $request, string $id)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        app(InventoryReservations::class)->update(Books::class, 'book_id', $id, [
            'book_id' => $request->book_id,
        ], $this->userId());

        return redirect()->route('student.myBookReservation')->with(['success' => 'You have successfully updated the book reservation.']);
    }

    public function updateSeatReservation(Request $request, string $id)
    {
        $request->validate([
            'seat' => 'required|exists:study_space,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $seatReservation = SeatReservation::findOrFail($id);
        $seatReservation->update([
            'reserved_seat' => $request->seat,
            'reason' => $request->reason,
        ]);

        StudySpace::where('id', $request->seat)->update(['status' => 'In Use']);

        return redirect()->route('student.mySeatReservation')->with(['success' => 'You have successfully updated the seat reservation.']);
    }

    public function updateEquipmentReservation(Request $request, string $id)
    {
        $request->validate([
            'equipment' => 'required|exists:equipments,id',
        ]);

        app(InventoryReservations::class)->update(Equipment::class, 'equipment_id', $id, [
            'equipment_id' => $request->equipment,
        ], $this->userId());

        return redirect()->route('student.myEquipmentReservation')->with(['success' => 'You have successfully updated the equipment reservation.']);
    }
}
