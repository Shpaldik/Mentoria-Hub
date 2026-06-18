<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lesson_contents')) {
            return;
        }

        DB::table('lesson_contents')
            ->where('type', 'code')
            ->where(function ($query) {
                $query
                    ->whereIn('title', ['Шаблон практики', 'Практический шаблон'])
                    ->orWhere('code_language', 'text');
            })
            ->delete();
    }

    public function down(): void
    {
        //
    }
};
