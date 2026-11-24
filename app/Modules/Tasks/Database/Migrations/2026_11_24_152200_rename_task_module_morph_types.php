<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TRAYABLE_TYPE_RENAMES = [
        'App\\Modules\\Task\\Models\\Project' => 'App\\Modules\\Tasks\\Models\\Project',
        'App\\Modules\\Task\\Models\\Shelf' => 'App\\Modules\\Tasks\\Models\\Shelf',
        'App\\Modules\\Task\\Models\\Workbench' => 'App\\Modules\\Tasks\\Models\\Workbench',
    ];

    private const TAGGABLE_TYPE_RENAMES = [
        'App\\Modules\\Task\\Models\\Task' => 'App\\Modules\\Tasks\\Models\\Task',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TRAYABLE_TYPE_RENAMES as $oldType => $newType) {
            DB::table('trays')
                ->where('trayable_type', $oldType)
                ->update(['trayable_type' => $newType]);
        }

        foreach (self::TAGGABLE_TYPE_RENAMES as $oldType => $newType) {
            DB::table('taggables')
                ->where('taggable_type', $oldType)
                ->update(['taggable_type' => $newType]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::TRAYABLE_TYPE_RENAMES as $oldType => $newType) {
            DB::table('trays')
                ->where('trayable_type', $newType)
                ->update(['trayable_type' => $oldType]);
        }

        foreach (self::TAGGABLE_TYPE_RENAMES as $oldType => $newType) {
            DB::table('taggables')
                ->where('taggable_type', $newType)
                ->update(['taggable_type' => $oldType]);
        }
    }
};
