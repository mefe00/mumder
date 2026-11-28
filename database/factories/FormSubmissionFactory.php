<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentType;
use App\Enums\FormSubmissionType;
use App\Models\ConsentText;
use App\Models\FormSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    protected $model = FormSubmission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake('tr_TR')->name();
        $email = fake()->unique()->safeEmail();

        return [
            'type' => FormSubmissionType::Contact,
            'email' => $email,
            'data' => [
                'name' => $name,
                'email' => $email,
                'phone' => null,
                'subject' => fake()->randomElement(['genel', 'burs', 'uyelik', 'basin', 'diger']),
                'message' => fake('tr_TR')->paragraph(),
            ],
            'status' => ApplicationStatus::New,
            'consent_text_id' => ConsentText::factory()->published(),
            'consented_at' => now(),
        ];
    }

    public function donation(): static
    {
        return $this->state(function (array $attributes): array {
            $email = $attributes['email'];

            return [
                'type' => FormSubmissionType::Donation,
                'consent_text_id' => ConsentText::factory()->published()->ofType(ConsentType::Donation),
                'data' => [
                    'name' => fake('tr_TR')->name(),
                    'email' => $email,
                    'phone' => null,
                    'amount' => fake()->randomElement([250, 500, 1000]),
                    'period' => fake()->randomElement(['tek', 'aylik', 'yillik']),
                    'project' => 'Burs Ver',
                    'message' => null,
                    'hide_name' => false,
                ],
            ];
        });
    }
}
