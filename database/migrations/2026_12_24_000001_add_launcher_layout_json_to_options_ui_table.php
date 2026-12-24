<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('options_ui') && !Schema::hasColumn('options_ui', 'launcher_layout_json')) {
            Schema::table('options_ui', function (Blueprint $table) {
                $table->longText('launcher_layout_json')->nullable()->after('accent_color');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('options_ui') && Schema::hasColumn('options_ui', 'launcher_layout_json')) {
            Schema::table('options_ui', function (Blueprint $table) {
                $table->dropColumn('launcher_layout_json');
            });
        }
    }
};
