<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\ProfileValidationRules;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use ProfileValidationRules;

    /**
     * Validate and create a merchant together with their store.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $whatsapp = $input['whatsapp'] ?? null;
        $input['whatsapp'] = is_string($whatsapp) ? preg_replace('/\D/', '', $whatsapp) : null;

        Validator::make($input, [
            'store_name' => ['required', 'string', 'max:255'],
            // Rule::unique also counts soft deleted stores, like the database index does.
            'slug' => ['bail', 'required', 'string', 'regex:'.Store::SLUG_REGEX, Rule::notIn([...Store::RESERVED_SLUGS, DemoStoreSeeder::SLUG]), Rule::unique(Store::class)],
            'whatsapp' => ['required', 'digits_between:10,11'],
            'email' => $this->emailRules(),
            'password' => ['required', 'string', Password::default()],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['store_name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->store()->create([
                'name' => $input['store_name'],
                'slug' => $input['slug'],
                'whatsapp' => $input['whatsapp'],
            ]);

            return $user;
        });
    }
}
