<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Word extends Model
{
    protected $guarded = [];



    public function learningDays(): BelongsToMany
    {
        return $this->belongsToMany(
            related: LearningDay::class,
            table: 'learning_day_words'
        )->withPivot(columns: [
            'position',
            'is_new',
        ]);
    }
}
