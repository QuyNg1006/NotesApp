<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('note_font_size', 10)->default('medium');
            $table->string('note_color', 10)->default('default');
            $table->string('theme', 10)->default('light');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['note_font_size', 'note_color', 'theme']));
    }
};
