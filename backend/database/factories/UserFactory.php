<?php

namespace Database\Factories;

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

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'individual',
            'account_type' => 'individual',
            'fName' => fake()->firstName(),
            'lName' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone_num' => '+974'.fake()->numerify('5#######'),
            'profile_url_slug' => Str::slug(fake()->unique()->userName()).'-'.Str::random(5),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => ['type' => 'super_admin']);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
