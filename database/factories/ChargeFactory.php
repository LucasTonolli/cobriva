<?php

namespace Database\Factories;

use App\Enums\ChargeChannel;
use App\Enums\ChargeFinancialStatus;
use App\Enums\PixKeyType;
use App\Models\Charge;
use App\Models\Contact;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
{
    /**
     * Define the model's default state: a pending charge due in a week, sent at 09:00 tomorrow.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $timezone = (string) config('app.display_timezone');

        return [
            'contact_id' => Contact::factory(),
            'channel' => ChargeChannel::WhatsApp,
            'amount_cents' => fake()->numberBetween(1_000, 50_000),
            'description' => fake()->sentence(3),
            'due_date' => now($timezone)->addWeek()->toDateString(),
            'send_date' => now($timezone)->addDay()->toDateString(),
            'send_slot' => '09:00',
            'financial_status' => ChargeFinancialStatus::Pending,
        ];
    }

    /**
     * Calculate the schedule and the Pix payload, as saving through the interface does.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Charge $charge): void {
            $charge->schedule();
            $charge->refreshPix(Setting::factory()->make());
        });
    }

    /**
     * A pending charge not yet due (the default state, named for datasets).
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'financial_status' => ChargeFinancialStatus::Pending,
        ]);
    }

    /**
     * A charge sent by e-mail (RN16).
     */
    public function email(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => ChargeChannel::Email,
        ]);
    }

    /**
     * A charge with its own Pix key instead of the default one (RN20).
     */
    public function withSpecificPixKey(): static
    {
        return $this->state(fn (array $attributes) => [
            'pix_key_type' => PixKeyType::Email,
            'pix_key' => 'outra@example.com',
        ]);
    }

    /**
     * A pending charge past its due date.
     */
    public function overdue(): static
    {
        $timezone = (string) config('app.display_timezone');

        return $this->state(fn (array $attributes) => [
            'due_date' => now($timezone)->subDay()->toDateString(),
        ]);
    }

    /**
     * A charge marked as paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'financial_status' => ChargeFinancialStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    /**
     * A canceled charge.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes) => [
            'financial_status' => ChargeFinancialStatus::Canceled,
            'canceled_at' => now(),
        ]);
    }
}
