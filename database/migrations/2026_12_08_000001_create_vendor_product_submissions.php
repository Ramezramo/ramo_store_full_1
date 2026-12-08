<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vendor_product_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_id');
            $table->uuid('submission_key');
            $table->unsignedBigInteger('product_id');
            $table->timestamp('created_at');
            $table->unique(['vendor_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_product_submissions');
    }
};
