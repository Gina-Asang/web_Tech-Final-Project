<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add category presentation and approval state without changing category
     * identities or service foreign keys.
     */
    public function up(): void
    {
        // A unique name index prevents concurrent submissions from creating
        // duplicate labels. Stop before any schema change if old duplicate data
        // would make that index unsafe to add.
        $hasDuplicateNames = DB::table('categories')
            ->selectRaw('LOWER(name) as normalized_name')
            ->groupByRaw('LOWER(name)')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateNames) {
            throw new \RuntimeException(
                'Resolve case-insensitive duplicate category names before applying this migration.'
            );
        }

        Schema::table('categories', function (Blueprint $table) {
            // Existing rows default to active; the following update preserves
            // categories that were already hidden by the legacy is_active flag.
            $table->string('status', 20)->default('active')->after('is_active');
            $table->string('icon_name', 50)->default('shapes')->after('status');
            $table->unique('name', 'categories_name_unique');
            $table->index('status', 'categories_status_index');
        });

        DB::table('categories')
            ->where('is_active', false)
            ->update(['status' => 'inactive']);

        // Give known legacy categories their closest existing Lucide icon.
        // Names and service associations stay untouched.
        $legacyIcons = [
            'Hair & Beauty' => 'scissors',
            'Home Repairs' => 'house',
            'Catering & Cooking' => 'chef-hat',
            'Tailoring & Fashion' => 'shirt',
            'Cleaning Services' => 'sparkles',
            'Graphic Design' => 'shapes',
            'Tutoring' => 'graduation-cap',
            'Web Development' => 'laptop',
            'Photography' => 'camera',
            'Accounting & Bookkeeping' => 'briefcase-business',
        ];

        foreach ($legacyIcons as $name => $iconName) {
            DB::table('categories')
                ->where('name', $name)
                ->update(['icon_name' => $iconName]);
        }
    }

    /**
     * Remove only the columns and indexes introduced above.
     *
     * Category rows and their service relationships are never deleted.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_name_unique');
            $table->dropIndex('categories_status_index');
            $table->dropColumn(['status', 'icon_name']);
        });
    }
};
