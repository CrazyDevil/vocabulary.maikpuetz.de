<?php

namespace App\Services;

use App\LearningDay;
use App\Word;
use Carbon\Carbon;

class LearningDayService
{
    public function createFor(Carbon $date): LearningDay
    {
        $learningDay = LearningDay::firstOrCreate([
            'date' => $date->toDateString(),
        ]);

        /*
         * If today's words already exist,
         * don't generate them again.
         */
        if ($learningDay->words()->exists()) {
            return $learningDay->load('words');
        }

        /*
         * Get yesterday's words.
         */
        $yesterday = LearningDay::whereDate(
                'date',
                $date->copy()->subDay()
            )
            ->with('words')
            ->first();

        /*
         * The last four words from yesterday.
         */
        $previousWords = $yesterday
            ? $yesterday->words
                ->sortBy('pivot.position')
                ->take(-4)
            : collect();

        /*
         * Find words already introduced to this user.
         */
        $usedWordIds = LearningDay::with('words:id')
            ->get()
            ->flatMap(
                fn ($day) => $day->words->pluck('id')
            )
            ->unique();

        /*
         * First day = 5 new words.
         * Following days = 1 new word.
         */
        $numberOfNewWords = $previousWords->isEmpty()
            ? 5
            : 1;

        $newWords = Word::whereNotIn('id', $usedWordIds)
            ->inRandomOrder()
            ->limit($numberOfNewWords)
            ->get();

        if ($newWords->count() < $numberOfNewWords) {
            throw new \RuntimeException(
                'Not enough unused vocabulary words available.'
            );
        }

        /*
         * First day:
         *
         * 5 completely new words.
         */
        if ($previousWords->isEmpty()) {

            foreach ($newWords as $position => $word) {
                $learningDay->words()->attach($word->id, [
                    'position' => $position + 1,
                    'is_new' => true,
                ]);
            }

            /*
             * Following days:
             *
             * 4 previous words
             * +
             * 1 new word
             */
        } else {

            foreach ($previousWords as $position => $word) {
                $learningDay->words()->attach($word->id, [
                    'position' => $position + 1,
                    'is_new' => false,
                ]);
            }

            $learningDay->words()->attach(
                $newWords->first()->id,
                [
                    'position' => 5,
                    'is_new' => true,
                ]
            );
        }

        return $learningDay->load('words');
    }
}
