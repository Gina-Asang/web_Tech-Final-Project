<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Checks whether document metadata and service-image visibility are installed.
 */
class PortfolioSchema
{
    public static function isAvailable(): bool
    {
        if (! Schema::hasTable('portfolio_items') || ! Schema::hasTable('service_images')) {
            return false;
        }

        $portfolioColumns = Schema::getColumnListing('portfolio_items');
        $serviceImageColumns = Schema::getColumnListing('service_images');

        return ! array_diff(
            ['item_type', 'issuing_organization', 'obtained_at', 'document_path', 'document_mime', 'image_disk'],
            $portfolioColumns
        ) && in_array('portfolio_is_public', $serviceImageColumns, true);
    }
}
