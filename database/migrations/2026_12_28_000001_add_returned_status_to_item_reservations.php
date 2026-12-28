<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['book_reservation', 'equipment_reservation'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Returned'])->default('Pending')->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['book_reservation', 'equipment_reservation'] as $table) {
            DB::table($table)->where('status', 'Returned')->update(['status' => 'Rejected']);
            Schema::table($table, function (Blueprint $table) {
                $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->change();
            });
        }
    }
};
