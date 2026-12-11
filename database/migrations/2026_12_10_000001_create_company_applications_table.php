<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_applications', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 150);
            $table->string('country', 100);
            $table->string('industry', 100);
            $table->string('contact_name', 120);
            $table->string('job_title', 100);
            $table->string('email', 190);
            $table->string('phone', 40);
            $table->text('notes')->nullable();
            $table->timestamp('terms_accepted_at');
            $table->string('status', 20)->default('pending')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_applications');
    }
};
