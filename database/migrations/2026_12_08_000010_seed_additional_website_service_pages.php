<?php

use Database\Seeders\WebsitePageCmsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new WebsitePageCmsSeeder)->seedAdditionalServicePages();
    }

    public function down(): void
    {
        // Preserve service copy and any changes made in the page editor.
    }
};
