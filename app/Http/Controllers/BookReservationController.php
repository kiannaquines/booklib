<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\BookReservation;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Books;
use App\Models\StudySpace;
use Spatie\Permission\Models\Role;
use App\Services\InventoryReservations;

class BookReservationController extends Controller
{
    public function index()
    {
        $bookReservations = BookReservation::with('book', 'user')->get()->map(function ($bookReservation) {
            return [
                'id' => $bookReservation->id,
                'book' => $bookReservation->book->title,
                'book_id' => $bookReservation->book_id,
                'user' => $bookReservation->user->name,
                'user_id' => $bookReservation->user_id,
                'start_time' => $bookReservation->start_time->format('d/m/Y h:i:s A'),
                'end_time' => $bookReservation->end_time->format('d/m/Y h:i:s A'),
                'status' => $bookReservation->status,
                'created_at' => $bookReservation->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $bookReservation->updated_at->format('d/m/Y h:i:s A'),
            ];
        });

        return Inertia::render('modules/book-reservation', [
            'books' => $bookReservations,
        ]);
    }

    public function create()
    {

        $users = User::role('user')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
            ];
        });

        $books = Books::withInventoryCounts()->get()->map(function ($book) {
            return [
                'id' => $book->id,
                'title' => $book->title,
                'status' => $book->availabilityReason() ? 'Unavailable' : 'Available',
            ];
        });

        return Inertia::render('modules/create/create-book-reservation', [
            'users' => $users,
            'books' => $books,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'book_id' => 'required|exists:books,id',
            'status' => 'required|in:Pending,Approved,Rejected',
        ]);

        $data = array_merge($data, [
            'start_time' => now(),
            'end_time' => now()->addDays(3),
        ]);

        $bookReservation = BookReservation::where('user_id', $request->user_id)
            ->whereDate('created_at', now())
            ->exists();

        if ($bookReservation) {
            return back()->withErrors([
                'user_id' => 'User already have a book reservation today'
            ]);
        } else {
            app(InventoryReservations::class)->create(Books::class, 'book_id', $data);

            return redirect()->route('book-reservations.index')->with('success', 'Book reservation created successfully');
        }
    }

    public function edit(string $id)
    {

        if (!$id) {
            return back()->with('error', 'Book reservation identifier not found');
        }

        $bookReservation = BookReservation::select('id', 'user_id', 'book_id', 'status')->find($id);

        if (!$bookReservation) {
            return back()->with('error', 'Book reservation not found');
        }

        $users = User::role('user')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
            ];
        });

        $books = Books::withInventoryCounts()->get()->map(function ($book) {
            return [
                'id' => $book->id,
                'title' => $book->title,
                'status' => $book->availabilityReason() ? 'Unavailable' : 'Available',
            ];
        });



        return Inertia::render('modules/update/update-book-reservation', [
            'bookReservation' => $bookReservation,
            'users' => $users,
            'books' => $books,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'book_id' => 'required|exists:books,id',
            'status' => 'required|in:Pending,Approved,Rejected,Returned',
        ]);

        app(InventoryReservations::class)->update(Books::class, 'book_id', $id, $data);

        return redirect()->route('book-reservations.index')->with('success', 'Book reservation updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if (!$id) {
            return back()->with('error', 'Book reservation identifier not found');
        }

        $bookReservation = BookReservation::find($id);

        if (!$bookReservation) {
            return back()->with('error', 'Book reservation not found');
        }
        app(InventoryReservations::class)->delete(Books::class, 'book_id', $id, $request->user()->hasRole('admin') ? null : (int) $request->user()->id);

        if ($request->user()->hasRole('admin')) {
            return redirect()->route(route: 'book-reservations.index')->with('success', 'Book reservation deleted successfully');
        } else {
            return redirect()->route(route: 'student.myBookReservation')->with('success', 'Book reservation deleted successfully');
        }
    }
}
