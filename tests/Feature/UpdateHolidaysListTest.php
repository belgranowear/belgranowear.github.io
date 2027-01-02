<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use LaravelZero\Framework\Commands\Command;

beforeEach(function () {
    Storage::fake();
    Sleep::fake();
    Http::preventStrayRequests();

    $this->currentYear = (int) date('Y');
    $this->nextYear = $this->currentYear + 1;
});

function holidaysResponse(int $year)
{
    return Http::response([
        [ 'fecha' => "{$year}-01-01", 'tipo' => 'inamovible', 'nombre' => 'Año nuevo' ],
    ]);
}

it('stores the holidays for the current and the next year', function () {
    Http::fake([
        "*/{$this->currentYear}" => holidaysResponse($this->currentYear),
        "*/{$this->nextYear}" => holidaysResponse($this->nextYear),
    ]);

    $this->artisan('app:update-holidays-list')->assertExitCode(Command::SUCCESS);

    Storage::assertExists("holidays_{$this->currentYear}.json");
    Storage::assertExists("holidays_{$this->nextYear}.json");
});

it('succeeds when the next year is not published yet', function () {
    Http::fake([
        "*/{$this->currentYear}" => holidaysResponse($this->currentYear),
        "*/{$this->nextYear}" => Http::response([ 'title' => 'Not Found' ], 404),
    ]);

    $this->artisan('app:update-holidays-list')->assertExitCode(Command::SUCCESS);

    Storage::assertExists("holidays_{$this->currentYear}.json");
    Storage::assertMissing("holidays_{$this->nextYear}.json");
    Http::assertSentCount(2);
});

it('fails when the current year is not available', function () {
    Http::fake([
        '*' => Http::response([ 'title' => 'Not Found' ], 404),
    ]);

    $this->artisan('app:update-holidays-list')->assertExitCode(Command::FAILURE);
});

it('fails when the next year request fails for another reason', function () {
    Http::fake([
        "*/{$this->currentYear}" => holidaysResponse($this->currentYear),
        "*/{$this->nextYear}" => Http::response('', 500),
    ]);

    $this->artisan('app:update-holidays-list')->assertExitCode(Command::FAILURE);
});
