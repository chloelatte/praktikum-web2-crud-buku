<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->text('cover')->nullable()->change();
            $table->string('cover_public_id')->nullable();
        });

        Schema::table('galeries', function (Blueprint $table) {
            $table->text('foto')->change();
            $table->string('foto_public_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('cover_public_id');
        });

        Schema::table('galeries', function (Blueprint $table) {
            $table->dropColumn('foto_public_id');
        });
    }
};
