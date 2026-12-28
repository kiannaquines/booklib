<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use App\Models\Books;
use App\Models\BookCategory;

class BookController extends Controller
{
    public function index()
    {
        $books = Books::with('category')->withInventoryCounts()->get()->map(function ($book) {
            return [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'category' => $book->category ? $book->category->name : 'N/A',
                'category_id' => $book->category_id,
                'image' => $book->image ? asset('storage/' . $book->image) : null,
                'description' => $book->description,
                'status' => $book->status,
                ...$book->inventoryCounts(),
                'created_at' => $book->created_at->format('d/m/Y h:i:s A'),
                'updated_at' => $book->updated_at->format('d/m/Y h:i:s A'),
            ];
        });

        return Inertia::render('modules/books', [
            'books' => $books,
        ]);
    }

    public function create()
    {
        $categories = BookCategory::all()->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
            ];
        });

        return Inertia::render('modules/create/create-book', [
            'categories' => $categories,
        ]);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'nullable|exists:book_categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'description' => 'nullable|string',
            'status' => 'required|string|in:Available,Unavailable',
            'total_quantity' => 'required|integer|min:0|max:2147483647',
        ]);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('books', 'public');
            $data['image'] = $imagePath;
        }

        Books::create($data);

        return redirect()->route('books.index')->with('success', 'Book created successfully');
    }

    public function edit(string $id)
    {

        if (!$id) {
            return back()->with('error', 'Book identifier not found');
        }

        $book = Books::find($id);

        if (!$book) {
            return back()->with('error', 'Book not found');
        }

        $categories = BookCategory::all()->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
            ];
        });

        return Inertia::render('modules/update/update-book', [
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'category_id' => $book->category_id,
                'image' => $book->image ? asset('storage/' . $book->image) : null,
                'description' => $book->description,
                'status' => $book->status,
                ...$book->inventoryCounts(),
            ],
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'nullable|exists:book_categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'remove_image' => 'sometimes|boolean',
            'description' => 'nullable|string',
            'status' => 'required|string|in:Available,Unavailable',
            'total_quantity' => 'required|integer|min:0|max:2147483647',
        ]);

        DB::transaction(function () use ($request, $id, $data) {
            $book = Books::query()->lockForUpdate()->findOrFail($id);
            if ((int) $data['total_quantity'] < $book->allocatedQuantity()) {
                throw ValidationException::withMessages(['total_quantity' => 'Quantity cannot be lower than the number of reserved and borrowed copies.']);
            }
            unset($data['image'], $data['remove_image']);
            if ($request->hasFile('image') || $request->boolean('remove_image')) {
                $oldImage = $book->image;
                $data['image'] = $request->hasFile('image') ? $request->file('image')->store('books', 'public') : null;
                if ($oldImage) {
                    DB::afterCommit(fn () => \Storage::disk('public')->delete($oldImage));
                }
            }
            $book->update($data);
        });

        return redirect()->route('books.index')->with('success', 'Book updated successfully');
    }

    public function destroy(string $id)
    {
        if (!$id) {
            return back()->with('error', 'Book identifier not found');
        }

        $book = Books::find($id);

        if (!$book) {
            return back()->with('error', 'Book not found');
        }

        DB::transaction(function () use ($id) {
            $book = Books::query()->lockForUpdate()->findOrFail($id);
            if ($book->allocatedQuantity() > 0) {
                throw ValidationException::withMessages(['book' => 'Resolve outstanding reservations before deleting this book.']);
            }
            $book->delete();
            if ($book->image) {
                DB::afterCommit(fn () => \Storage::disk('public')->delete($book->image));
            }
        });

        return redirect()->route('books.index')->with('success', 'Book deleted successfully');
    }
}
