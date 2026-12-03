<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('notes', function (Blueprint $table) {
            $table->timestamp('pinned_at')->nullable();
            $table->uuid('client_id')->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->unique(['user_id', 'client_id']);
            $table->index(['user_id', 'is_pinned', 'pinned_at']);
        });
        DB::table('notes')->where('is_pinned', true)->update(['pinned_at' => DB::raw('updated_at')]);
    }
    public function down(): void {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'client_id']);
            $table->dropIndex(['user_id', 'is_pinned', 'pinned_at']);
            $table->dropColumn(['pinned_at', 'client_id', 'revision']);
        });
    }
};
