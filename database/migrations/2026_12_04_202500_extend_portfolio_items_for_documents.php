<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add document metadata and a visibility flag for reused service images.
     * Existing portfolio rows remain work-gallery items on the public disk.
     */
    public function up(): void
    {
        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->string('item_type', 32)->default('work')->after('title');
            $table->string('issuing_organization', 150)->nullable()->after('skill_category');
            $table->date('obtained_at')->nullable()->after('issuing_organization');
            $table->string('document_path')->nullable()->after('image_path');
            $table->string('document_mime', 100)->nullable()->after('document_path');
            $table->string('image_disk', 20)->default('public')->after('document_mime');
            $table->string('image_path')->nullable()->change();
        });

        Schema::table('service_images', function (Blueprint $table) {
            // Existing service photos remain visible in the provider portfolio
            // by default, matching the current public-profile behavior.
            $table->boolean('portfolio_is_public')->default(true)->after('sort_order');
            $table->index(['service_id', 'portfolio_is_public'], 'service_images_portfolio_visibility_index');
        });
    }

    /**
     * Refuse to remove portfolio metadata or private-file locations if any
     * non-legacy portfolio content has been saved since this migration.
     */
    public function down(): void
    {
        $hasExtendedPortfolioContent = DB::table('portfolio_items')
            ->where(function ($query) {
                $query->where('item_type', '!=', 'work')
                    ->orWhereNotNull('issuing_organization')
                    ->orWhereNotNull('obtained_at')
                    ->orWhereNotNull('document_path')
                    ->orWhereNotNull('document_mime')
                    ->orWhere('image_disk', '!=', 'public')
                    ->orWhereNull('image_path');
            })
            ->exists();

        $hasPrivatePortfolioImages = DB::table('service_images')
            ->where('portfolio_is_public', false)
            ->exists();

        if ($hasExtendedPortfolioContent || $hasPrivatePortfolioImages) {
            throw new \RuntimeException(
                'Portfolio documents or visibility choices exist. Preserve or export them before rolling back this migration.'
            );
        }

        Schema::table('service_images', function (Blueprint $table) {
            $table->dropIndex('service_images_portfolio_visibility_index');
            $table->dropColumn('portfolio_is_public');
        });

        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->dropColumn([
                'item_type',
                'issuing_organization',
                'obtained_at',
                'document_path',
                'document_mime',
                'image_disk',
            ]);
            $table->string('image_path')->nullable(false)->change();
        });
    }
};
