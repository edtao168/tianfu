<?php
// database/migrations/xxxx_xx_xx_xxxxxx_create_category_templates_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. 建立乾淨的範本表
        Schema::create('category_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                  ->nullable()
                  ->constrained('category_templates')
                  ->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('expense');
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('parent_id');
            $table->index('type');
        });

        // 2. 搬遷 shop 1 的 is_default 分類
        $defaults = DB::table('categories')
            ->where('shop_id', 1)
            ->where('is_default', true)
            ->orderByRaw('parent_id IS NOT NULL')
            ->orderBy('id')
            ->get();

        $idMap = [];

        foreach ($defaults as $row) {
            $newParentId = null;
            if ($row->parent_id !== null) {
                if (!isset($idMap[$row->parent_id])) {
                    continue;
                }
                $newParentId = $idMap[$row->parent_id];
            }

            $newId = DB::table('category_templates')->insertGetId([
                'parent_id'  => $newParentId,
                'name'       => $row->name,
                'type'       => $row->type,
                'icon'       => $row->icon,
                'sort_order' => $row->sort_order,
                'is_active'  => $row->is_active,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $idMap[$row->id] = $newId;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_templates');
    }
};