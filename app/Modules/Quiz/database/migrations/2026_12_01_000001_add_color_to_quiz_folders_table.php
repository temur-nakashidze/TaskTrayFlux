<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_folders', function (Blueprint $table): void {
            $table->string('color')->default('slate')->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_folders', function (Blueprint $table): void {
            $table->dropColumn('color');
        });
    }
};
