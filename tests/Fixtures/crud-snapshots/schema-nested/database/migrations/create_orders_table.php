<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->integer('quantity')->default(1);
            $table->json('tags')->default('[]');
            $table->text('note')->nullable();
            $table->decimal('total', 10, 2);
            $table->string('status', 64);
            $table->softDeletes();
            $table->index(['status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
