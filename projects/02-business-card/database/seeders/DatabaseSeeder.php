<?php

namespace Database\Seeders;

use App\Enums\CardTheme;
use App\Enums\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // A user on the free plan, with one card
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $card = $user->cards()->create([
            'slug' => 'zoe-bronte',
            'full_name' => 'Zoë Brontë',
            'title' => 'Founder & UX Designer',
            'company' => 'Brontë Design Studio',
            'bio' => 'I design simple, useful digital products for small businesses.',
            'phone' => '+1 212 555 0147',
            'email' => 'zoe@example.com',
            'website' => 'https://example.com',
            'address' => 'Brooklyn, NY',
            'theme' => CardTheme::Classic,
        ]);
        $card->links()->createMany([
            ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/example', 'sort_order' => 0],
            ['label' => 'Instagram', 'url' => 'https://instagram.com/example', 'sort_order' => 1],
            ['label' => 'Portfolio', 'url' => 'https://example.com/portfolio', 'sort_order' => 2],
        ]);

        // A user on the Pro plan, with two cards to show off the themes
        $pro = User::factory()->create([
            'name' => 'Pro User',
            'email' => 'pro@example.com',
            'plan' => Plan::Pro,
        ]);
        $pro->cards()->create([
            'slug' => 'marcus-lee',
            'full_name' => 'Marcus Lee',
            'title' => 'Software Developer',
            'company' => 'Lee Software',
            'bio' => 'I build SaaS products with Laravel and React.',
            'phone' => '+1 415 555 0132',
            'email' => 'marcus@example.com',
            'website' => 'https://example.dev',
            'theme' => CardTheme::Night,
        ])->links()->createMany([
            ['label' => 'GitHub', 'url' => 'https://github.com/example', 'sort_order' => 0],
            ['label' => 'X', 'url' => 'https://x.com/example', 'sort_order' => 1],
        ]);
        $pro->cards()->create([
            'slug' => 'lee-software',
            'full_name' => 'Lee Software',
            'title' => 'Web and Mobile App Development',
            'phone' => '+1 415 555 0100',
            'email' => 'hello@example.dev',
            'website' => 'https://example.dev',
            'address' => 'San Francisco, CA',
            'theme' => CardTheme::Ocean,
        ]);
    }
}
