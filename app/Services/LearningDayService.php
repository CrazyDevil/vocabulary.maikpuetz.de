<?php

namespace App\Services;

use App\LearningDay;
use App\Word;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class LearningDayService
{
    public function createFor(CarbonInterface $date): LearningDay
    {
        /*
         * The date cast writes a full datetime, so an exact match on the
         * date string only works on drivers that truncate it. whereDate()
         * compares the date part on every driver.
         */
        $learningDay = LearningDay::whereDate('date', $date)->first()
            ?? LearningDay::create([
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
         *
         * Both sortBy() and take() keep the original keys, so values() resets
         * them - the keys are used as positions when attaching below.
         */
        $previousWords = $yesterday
            ? $yesterday->words
                ->sortBy('pivot.position')
                ->take(-4)
                ->values()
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
         * The previous words keep positions 1-4, the new words fill the
         * remaining positions.
         *
         * This runs in one transaction, so a failure can't leave the day
         * half filled - the check at the top would treat it as complete.
         */
        DB::transaction(function () use ($learningDay, $previousWords, $newWords) {
            foreach ($previousWords as $position => $word) {
                $learningDay->words()->attach($word->id, [
                    'position' => $position + 1,
                    'is_new' => false,
                ]);
            }

            foreach ($newWords as $index => $word) {
                $learningDay->words()->attach($word->id, [
                    'position' => $previousWords->count() + $index + 1,
                    'is_new' => true,
                ]);
            }
        });

        return $learningDay->load('words');
    }
}
