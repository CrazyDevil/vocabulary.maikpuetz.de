<?php

namespace App\Http\Controllers;

use App\Services\LearningDayService;
use App\Word;
use Illuminate\Http\JsonResponse;

class VocabularyController extends Controller
{
    public function today(
        LearningDayService $service
    ): JsonResponse {

        $learningDay = $service->createFor(
            date: now()
        );

        $words = $learningDay->words
            ->sortBy('pivot.position')
            ->map(function ($word) {

                /*
                 * Select 4 incorrect German answers.
                 */
                $wrongAnswers = Word::query()
                    ->where('id', '!=', $word->id)
                    ->inRandomOrder()
                    ->limit(4)
                    ->pluck('german');

                /*
                 * Combine correct + incorrect answers.
                 */
                $combos = collect([
                    [
                        'german' => $word->german,
                        'correct' => true,
                    ],
                ])->merge(
                    $wrongAnswers->map(fn ($german) => [
                        'german' => $german,
                        'correct' => false,
                    ])
                );

                return [
                    'english' => $word->english,
                    'combos' => $combos->values(),
                ];
            });

        return response()->json([
            'words' => $words->values(),
        ]);
    }
}
