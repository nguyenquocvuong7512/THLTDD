<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('shops', 'image_url')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->string('image_url', 500)->nullable()->after('pickup_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('shops', 'image_url')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->dropColumn('image_url');
            });
        }
    }
};
