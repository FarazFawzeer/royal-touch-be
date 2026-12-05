<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Base data every install needs. Safe to run more than once.
 * Demo products / orders live in DemoDataSeeder (php artisan db:seed --class=DemoDataSeeder).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Owner',
                'password' => 'password', // hashed by the model cast — change after first login
                'type' => 'Super Admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Setting::put([]); // clear the settings cache

        foreach (['Rent', 'Salaries', 'Electricity & water', 'Internet & phone', 'Delivery & courier', 'Packaging',
            'Advertising & social media', 'Transport', 'Shop supplies', 'Bank charges', 'Other'] as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }
    }
}
