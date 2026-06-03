<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if (! app()->runningUnitTests() || $user->organizations()->exists()) {
                return;
            }

            $organization = $this->resolveTestingOrganization();

            $user->organizations()->attach($organization->id, [
                'role' => $user->role === 'admin' ? 'owner' : $user->role,
            ]);
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'client',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withoutOrganization(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->organizations()->detach();
        });
    }

    private function resolveTestingOrganization(): Organization
    {
        $sessionOrganizationId = session()->get('organization_id');

        if (is_numeric($sessionOrganizationId)) {
            $organization = Organization::query()
                ->whereKey((int) $sessionOrganizationId)
                ->where('is_active', true)
                ->first();

            if ($organization) {
                return $organization;
            }
        }

        return Organization::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first() ?: Organization::firstOrCreate(
                ['slug' => 'testing-organization'],
                [
                    'name' => 'Testing Organization',
                    'is_active' => true,
                ]
            );
    }
}
