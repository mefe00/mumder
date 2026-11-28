<?php

use App\Enums\BoardType;
use App\Models\Board;
use Database\Seeders\BoardsSeeder;

it('creates the seven fixed boards and stays at seven when run twice', function () {
    $this->seed(BoardsSeeder::class);
    $this->seed(BoardsSeeder::class);

    expect(Board::query()->count())->toBe(7)
        ->and(Board::query()->pluck('type', 'slug')->map->value->all())->toBe([
            'yonetim-kurulu' => 'kurul',
            'denetim-kurulu' => 'kurul',
            'istisare-kurulu' => 'kurul',
            'burs-komisyonu' => 'komisyon',
            'kadin-komisyonu' => 'komisyon',
            'genc-mumder' => 'komisyon',
            'rektorlerimiz' => 'liste',
        ]);

    expect(Board::query()->where('slug', 'genc-mumder')->value('name'))->toBe('Genç MÜMDER')
        ->and(Board::query()->ordered()->first()->slug)->toBe('yonetim-kurulu');
});

it('keeps panel edits and trashed boards when run again', function () {
    $this->seed(BoardsSeeder::class);

    Board::query()->where('slug', 'burs-komisyonu')->update(['name' => 'Burs Komisyonumuz']);
    Board::query()->where('slug', 'rektorlerimiz')->firstOrFail()->delete();

    $this->seed(BoardsSeeder::class);

    expect(Board::withTrashed()->count())->toBe(7)
        ->and(Board::query()->where('slug', 'burs-komisyonu')->value('name'))->toBe('Burs Komisyonumuz')
        ->and(Board::onlyTrashed()->count())->toBe(1)
        ->and(Board::query()->where('type', BoardType::Commission)->count())->toBe(3);
});
