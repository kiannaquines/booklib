<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\HasInventory;

class Books extends Model
{
    use HasFactory, HasInventory;
    protected $table = 'books';

    protected $fillable = [
        'title',
        'author',
        'category_id',
        'image',
        'description',
        'status',
        'total_quantity',
        'max_slots',
        'reserved_today',
        'last_reset_date',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_reset_date' => 'date',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'category_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class, 'book_id');
    }
}
