<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->string('role')->default('accountant')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'owner')->exists()) {
            throw new RuntimeException('Platform owner accounts must be removed before rolling back this migration.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
            $table->enum('role', ['admin', 'accountant', 'viewer'])->default('accountant')->change();
        });
    }
};