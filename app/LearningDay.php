<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LearningDay extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
    ];

    public function words(): BelongsToMany
    {
        return $this->belongsToMany(
            related: Word::class,
            table: 'learning_day_words'
        )->withPivot(columns: [
            'position',
            'is_new',
        ])->orderByPivot(column: 'position');
    }
}
