<?php

namespace Database\Seeders;

use App\Enums\BoardType;
use App\Models\Board;
use Illuminate\Database\Seeder;

/**
 * Creates the fixed boards, commissions and lists. Safe to run repeatedly.
 */
class BoardsSeeder extends Seeder
{
    /** @var array<string, array{0: BoardType, 1: string}> slug => [type, name] */
    private const BOARDS = [
        'yonetim-kurulu' => [BoardType::Board, 'Yönetim Kurulu'],
        'denetim-kurulu' => [BoardType::Board, 'Denetim Kurulu'],
        'istisare-kurulu' => [BoardType::Board, 'İstişare Kurulu'],
        'burs-komisyonu' => [BoardType::Commission, 'Burs Komisyonu'],
        'kadin-komisyonu' => [BoardType::Commission, 'Kadın Komisyonu'],
        'genc-mumder' => [BoardType::Commission, 'Genç MÜMDER'],
        'rektorlerimiz' => [BoardType::List, 'Rektörlerimiz'],
    ];

    public function run(): void
    {
        $order = 1;

        foreach (self::BOARDS as $slug => [$type, $name]) {
            // Existing rows keep any name or order edited in the panel; trashed ones are left trashed.
            Board::withTrashed()->firstOrCreate(
                ['slug' => $slug],
                ['type' => $type, 'name' => $name, 'sort_order' => $order],
            );

            $order++;
        }
    }
}
