<?php

use App\LearningDay;
use App\Services\LearningDayService;
use App\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

/**
 * @return Collection<int, Word>
 */
function createWords(int $count): Collection
{
    return collect(range(1, $count))->map(fn (int $number) => Word::create([
        'english' => "english-{$number}",
        'german' => "german-{$number}",
    ]));
}

function createDayWith(string $date, Collection $words): LearningDay
{
    $day = LearningDay::create(['date' => $date]);

    $words->values()->each(fn (Word $word, int $index) => $day->words()->attach($word->id, [
        'position' => $index + 1,
        'is_new' => $index === $words->count() - 1,
    ]));

    return $day->load('words');
}

test('a full previous day carries over four words and adds one new word', function () {
    $words = createWords(20);
    createDayWith('2026-08-22', $words->take(5));

    $today = app(LearningDayService::class)->createFor(Carbon\Carbon::parse('2026-08-23'));

    expect($today->words)->toHaveCount(5);

    $newWords = $today->words->filter(fn (Word $word) => (bool) $word->pivot->is_new);
    expect($newWords)->toHaveCount(1);

    expect($today->words->pluck('pivot.position')->all())->toBe([1, 2, 3, 4, 5]);
});

test('the carried over words are the last four of the previous day', function () {
    $words = createWords(20);
    $yesterday = createDayWith('2026-08-22', $words->take(5));

    $today = app(LearningDayService::class)->createFor(Carbon\Carbon::parse('2026-08-23'));

    $carried = $today->words->filter(fn (Word $word) => ! (bool) $word->pivot->is_new);

    expect($carried->pluck('id')->all())
        ->toBe($yesterday->words->slice(-4)->pluck('id')->values()->all());
});

test('the first ever day starts with five new words', function () {
    createWords(20);

    $today = app(LearningDayService::class)->createFor(Carbon\Carbon::parse('2026-08-23'));

    expect($today->words)->toHaveCount(5)
        ->and($today->words->every(fn (Word $word) => (bool) $word->pivot->is_new))->toBeTrue()
        ->and($today->words->pluck('pivot.position')->all())->toBe([1, 2, 3, 4, 5]);
});

test('a new word is never one that was used on an earlier day', function () {
    $words = createWords(6);
    createDayWith('2026-08-21', $words->take(5));
    createDayWith('2026-08-22', $words->take(5));

    $today = app(LearningDayService::class)->createFor(Carbon\Carbon::parse('2026-08-23'));

    $newWord = $today->words->first(fn (Word $word) => (bool) $word->pivot->is_new);

    expect($newWord->id)->toBe($words->last()->id);
});

test('calling it twice for the same day is idempotent', function () {
    $words = createWords(20);
    createDayWith('2026-08-22', $words->take(5));

    $service = app(LearningDayService::class);

    $first = $service->createFor(Carbon\Carbon::parse('2026-08-23'));
    $second = $service->createFor(Carbon\Carbon::parse('2026-08-23'));

    expect($second->id)->toBe($first->id)
        ->and($second->words->pluck('id')->all())->toBe($first->words->pluck('id')->all());
});
