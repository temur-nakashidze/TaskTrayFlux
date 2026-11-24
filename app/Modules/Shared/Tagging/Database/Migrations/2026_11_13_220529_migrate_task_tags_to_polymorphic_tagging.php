<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TASK_TYPE = 'App\\Modules\\Task\\Models\\Task';

    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->string('module')->default('task');
            $table->dropUnique('tags_user_id_name_unique');
            $table->unique(['user_id', 'module', 'name']);
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->id();
            $table->morphs('taggable');
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tag_id', 'taggable_type', 'taggable_id']);
        });

        $taskAttachments = DB::table('task_tag')
            ->select('tag_id')
            ->selectRaw('? as taggable_type', [self::TASK_TYPE])
            ->selectRaw('task_id as taggable_id')
            ->addSelect('created_at', 'updated_at');

        DB::table('taggables')->insertUsing(
            ['tag_id', 'taggable_type', 'taggable_id', 'created_at', 'updated_at'],
            $taskAttachments,
        );

        Schema::drop('task_tag');
    }

    public function down(): void
    {
        if (DB::table('tags')->where('module', '!=', 'task')->exists()
            || DB::table('taggables')->where('taggable_type', '!=', self::TASK_TYPE)->exists()) {
            throw new RuntimeException('Cannot roll back Tagging while non-Task tags or attachments exist.');
        }

        Schema::create('task_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['task_id', 'tag_id']);
        });

        DB::table('task_tag')->insertUsing(
            ['task_id', 'tag_id', 'created_at', 'updated_at'],
            DB::table('taggables')
                ->where('taggable_type', self::TASK_TYPE)
                ->selectRaw('taggable_id as task_id')
                ->addSelect('tag_id', 'created_at', 'updated_at'),
        );

        Schema::drop('taggables');

        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique('tags_user_id_module_name_unique');
            $table->dropColumn('module');
            $table->unique(['user_id', 'name']);
        });
    }
};
