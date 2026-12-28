<?php

use App\Models\Books;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Role::findOrCreate('admin');
    Role::findOrCreate('user');
    $this->librarian = User::factory()->create()->assignRole('admin');
    $this->student = User::factory()->create()->assignRole('user');
    $this->otherStudent = User::factory()->create()->assignRole('user');
});

dataset('inventory types', [
    'books' => [Books::class, 'book_id', 'book_id', 'books', 'book', ['title' => 'Physics', 'author' => 'A. Author']],
    'equipment' => [Equipment::class, 'equipment_id', 'equipment', 'equipments', 'equipment', ['name' => 'Laptop']],
]);

test('only librarians get stock counts and all reservation states update the inventory', function ($model, $foreignKey, $studentKey, $resource, $kind, $fields) {
    $item = $model::create([...$fields, 'status' => 'Available', 'total_quantity' => 2, 'last_reset_date' => now()->toDateString()]);
    $createRoute = "student.{$kind}ReservationCreate";
    $adminRoute = "{$kind}-reservations";

    $this->actingAs($this->student)->get(route("student.{$kind}Reservation"))->assertInertia(fn (Assert $page) => $page
        ->has("{$resource}.0", fn (Assert $entry) => $entry
            ->where('status', 'Available')->missing('available_quantity')->missing('total_quantity')
            ->missing('borrowed_quantity')->missing('reserved_quantity')->missing('available_slots')->etc())
    );
    $this->get(route("{$resource}.index"))->assertRedirect(route('student.myBookReservation'));

    $this->post(route($createRoute), [$studentKey => $item->id])->assertSessionHasNoErrors();
    $first = $item->reservations()->firstOrFail();
    expect($item->fresh()->inventoryCounts())->toMatchArray(['total_quantity' => 2, 'available_quantity' => 1, 'reserved_quantity' => 1, 'borrowed_quantity' => 0]);

    $this->actingAs($this->librarian)->put(route("{$adminRoute}.update", $first->id), [
        'user_id' => $this->student->id, $foreignKey => $item->id, 'status' => 'Approved',
    ])->assertSessionHasNoErrors();

    $this->post(route("{$adminRoute}.store"), ['user_id' => $this->otherStudent->id, $foreignKey => $item->id, 'status' => 'Pending'])->assertSessionHasNoErrors();
    $second = $item->reservations()->where('user_id', $this->otherStudent->id)->firstOrFail();
    $this->get(route("{$resource}.index"))->assertInertia(fn (Assert $page) => $page
        ->where("{$resource}.0.total_quantity", 2)->where("{$resource}.0.available_quantity", 0)
        ->where("{$resource}.0.reserved_quantity", 1)->where("{$resource}.0.borrowed_quantity", 1));

    $this->actingAs($this->student)->post(route($createRoute), [$studentKey => $item->id])->assertSessionHasErrors($foreignKey);
    $this->get(route("student.{$kind}Reservation"))->assertInertia(fn (Assert $page) => $page->where("{$resource}.0.availability_reason", 'Out of Stock'));
    $this->delete(route("{$adminRoute}.destroy", $first->id))->assertSessionHasErrors('status');
    $this->delete(route("{$adminRoute}.destroy", $second->id))->assertForbidden();

    $this->actingAs($this->librarian)->put(route("{$resource}.update", $item->id), [...$fields, 'status' => 'Available', 'total_quantity' => 1])->assertSessionHasErrors('total_quantity');
    $this->put(route("{$adminRoute}.update", $first->id), ['user_id' => $this->student->id, $foreignKey => $item->id, 'status' => 'Returned'])->assertSessionHasNoErrors();
    expect($item->fresh()->availableQuantity())->toBe(1);
    $this->actingAs($this->otherStudent)->delete(route("{$adminRoute}.destroy", $second->id))->assertSessionHasNoErrors();
    expect($item->fresh()->availableQuantity())->toBe(2);
})->with('inventory types');

test('stock increases and image stays unchanged when a librarian edits an item', function ($model, $foreignKey, $studentKey, $resource, $kind, $fields) {
    Storage::fake('public');
    $this->actingAs($this->librarian)->post(route("{$resource}.store"), [
        ...$fields, 'status' => 'Available', 'total_quantity' => 2,
        'image' => UploadedFile::fake()->image('item.png'),
        'available_quantity' => 999, 'reserved_today' => 999,
    ])->assertSessionHasNoErrors();
    $item = $model::firstOrFail();
    $image = $item->image;
    expect($image)->not->toBeNull();
    expect($item->availableQuantity())->toBe(2);
    expect((int) $item->reserved_today)->toBe(0);

    $this->put(route("{$resource}.update", $item->id), [
        ...$fields, 'status' => 'Available', 'total_quantity' => 5, 'image' => null,
    ])->assertSessionHasNoErrors();
    expect($item->fresh()->image)->toBe($image);
    expect($item->fresh()->availableQuantity())->toBe(5);
    Storage::disk('public')->assertExists($image);

    $this->post(route("{$resource}.update", $item->id), [
        ...$fields, '_method' => 'PUT', 'status' => 'Available', 'total_quantity' => 5,
        'image' => UploadedFile::fake()->image('replacement.png'), 'remove_image' => '0',
    ])->assertSessionHasNoErrors();
    $replacement = $item->fresh()->image;
    expect($replacement)->not->toBe($image);
    Storage::disk('public')->assertExists($replacement);

    $this->post(route("{$resource}.update", $item->id), [
        ...$fields, '_method' => 'PUT', 'status' => 'Available', 'total_quantity' => 5, 'remove_image' => '1',
    ])->assertSessionHasNoErrors();
    expect($item->fresh()->image)->toBeNull();
})->with('inventory types');

test('a pending reservation can be moved and rejected without leaking stock', function ($model, $foreignKey, $studentKey, $resource, $kind, $fields) {
    $first = $model::create([...$fields, 'status' => 'Available', 'total_quantity' => 1]);
    $second = $model::create([...$fields, 'status' => 'Available', 'total_quantity' => 1]);
    $empty = $model::create([...$fields, 'status' => 'Available', 'total_quantity' => 0]);
    $this->actingAs($this->student)->post(route("student.{$kind}ReservationCreate"), [$studentKey => $first->id])->assertSessionHasNoErrors();
    $reservation = $first->reservations()->firstOrFail();
    $updateRoute = 'student.update' . ucfirst($kind) . 'Reservation';

    $this->put(route($updateRoute, $reservation->id), [$studentKey => $empty->id])->assertSessionHasErrors($foreignKey);
    expect($first->fresh()->availableQuantity())->toBe(0);
    $this->put(route($updateRoute, $reservation->id), [$studentKey => $second->id])->assertSessionHasNoErrors();
    expect($first->fresh()->availableQuantity())->toBe(1);
    expect($second->fresh()->availableQuantity())->toBe(0);
    $this->actingAs($this->otherStudent)->put(route($updateRoute, $reservation->id), [$studentKey => $first->id])->assertForbidden();
    $this->actingAs($this->librarian)->put(route("{$kind}-reservations.update", $reservation->id), [
        'user_id' => $this->student->id, $foreignKey => $second->id, 'status' => 'Rejected',
    ])->assertSessionHasNoErrors();
    expect($second->fresh()->availableQuantity())->toBe(1);
})->with('inventory types');

test('midnight resets daily slots but never returns borrowed inventory', function ($model, $foreignKey, $studentKey, $resource, $kind, $fields) {
    $item = $model::create([...$fields, 'status' => 'Available', 'total_quantity' => 3, 'max_slots' => 1]);
    $this->actingAs($this->student)->post(route("student.{$kind}ReservationCreate"), [$studentKey => $item->id])->assertSessionHasNoErrors();
    expect($item->fresh()->availableSlots())->toBe(0);
    $this->post(route("student.{$kind}ReservationCreate"), [$studentKey => $item->id])->assertSessionHasErrors($foreignKey);
    $this->travel(1)->days();
    expect($item->fresh()->availableSlots())->toBe(1);
    expect($item->fresh()->availableQuantity())->toBe(2);
    $this->post(route("student.{$kind}ReservationCreate"), [$studentKey => $item->id])->assertSessionHasNoErrors();
    expect($item->fresh()->availableQuantity())->toBe(1);
    expect($item->fresh()->availableSlots())->toBe(0);
    $this->travelBack();
})->with('inventory types');
