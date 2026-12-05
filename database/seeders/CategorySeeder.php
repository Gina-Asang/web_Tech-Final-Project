<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Adds the platform's initial service categories without resetting existing
 * category names or statuses.
 *
 * This seeder is safe to invoke by itself after its migration is approved.
 * It is not executed during development work in order to protect live data.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Home & Repairs', 'type' => 'informal', 'description' => 'Home maintenance, repairs and improvement work.', 'icon_name' => 'house'],
            ['name' => 'Cleaning Services', 'type' => 'informal', 'description' => 'Home, office and specialist cleaning.', 'icon_name' => 'sparkles'],
            ['name' => 'Beauty & Personal Care', 'type' => 'informal', 'description' => 'Hair, beauty and personal-care services.', 'icon_name' => 'scissors'],
            ['name' => 'Fashion & Design', 'type' => 'informal', 'description' => 'Fashion design, sewing and clothing alterations.', 'icon_name' => 'shirt'],
            ['name' => 'Photography & Videography', 'type' => 'formal', 'description' => 'Photography, filming and video production.', 'icon_name' => 'camera'],
            ['name' => 'Technology & IT', 'type' => 'formal', 'description' => 'Technology support, IT and software services.', 'icon_name' => 'laptop'],
            ['name' => 'Education & Tutoring', 'type' => 'formal', 'description' => 'Tutoring, lessons and educational support.', 'icon_name' => 'graduation-cap'],
            ['name' => 'Catering & Food', 'type' => 'informal', 'description' => 'Food preparation, baking and event catering.', 'icon_name' => 'chef-hat'],
            ['name' => 'Events & Entertainment', 'type' => 'informal', 'description' => 'Event planning, hosting and entertainment.', 'icon_name' => 'calendar-days'],
            ['name' => 'Transport & Delivery', 'type' => 'informal', 'description' => 'Passenger transport and delivery services.', 'icon_name' => 'truck'],
            ['name' => 'Automotive Services', 'type' => 'informal', 'description' => 'Vehicle maintenance, repair and related services.', 'icon_name' => 'car'],
            ['name' => 'Business & Professional Services', 'type' => 'formal', 'description' => 'Business, administrative and professional support.', 'icon_name' => 'briefcase-business'],
            ['name' => 'Health & Wellness', 'type' => 'formal', 'description' => 'Wellness, fitness and health-related services.', 'icon_name' => 'heart-pulse'],
            ['name' => 'Other', 'type' => 'informal', 'description' => 'Services that do not fit another listed category.', 'icon_name' => 'shapes'],
        ];

        foreach ($categories as $attributes) {
            // Look up case-insensitively and insert only when missing. Existing
            // categories and their activation/approval state are left unchanged.
            $existing = Category::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($attributes['name'])])
                ->first();

            if ($existing) {
                continue;
            }

            Category::create($attributes + [
                'is_active' => true,
                'status' => 'active',
            ]);
        }
    }
}
