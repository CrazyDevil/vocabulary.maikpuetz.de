<?php

use App\LearningDay;
use App\Word;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'learning_day_words', callback: function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(model: LearningDay::class);
            $table->foreignIdFor(model: Word::class);
            $table->tinyInteger(column: 'position');
            $table->boolean(column: 'is_new');

            $table->unique(columns: ['learning_day_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'learning_day_words');
    }
};
