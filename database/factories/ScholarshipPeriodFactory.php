<?php

namespace Database\Factories;

use App\Models\ScholarshipPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Windows are spread out by a running counter so several periods never overlap (the model rejects overlaps).
 *
 * @extends Factory<ScholarshipPeriod>
 */
class ScholarshipPeriodFactory extends Factory
{
    protected $model = ScholarshipPeriod::class;

    private static int $sequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $opens = now()->startOfDay()->addDays(400 + 40 * self::$sequence++);

        return [
            'title' => $opens->year.' Burs Dönemi '.self::$sequence,
            'opens_at' => $opens,
            'closes_at' => $opens->copy()->addDays(30),
        ];
    }

    /**
     * Open right now (the previous test's windows are far away, so this never overlaps them).
     */
    public function current(): static
    {
        return $this->state(fn () => [
            'opens_at' => now()->subDays(5),
            'closes_at' => now()->addDays(25),
        ]);
    }

    /**
     * Already closed.
     */
    public function closed(): static
    {
        return $this->state(function (): array {
            $closes = now()->subDays(60 + 40 * self::$sequence);

            return ['opens_at' => $closes->copy()->subDays(30), 'closes_at' => $closes];
        });
    }
}
