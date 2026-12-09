<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (!Schema::hasColumn('reviews', 'admin_reply')) {
                $table->text('admin_reply')->nullable()->after('status');
            }
            if (!Schema::hasColumn('reviews', 'replied_by')) {
                $table->foreignId('replied_by')->nullable()->after('admin_reply')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('reviews', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('replied_by');
            }
        });

        Schema::table('order_feedbacks', function (Blueprint $table): void {
            if (!Schema::hasColumn('order_feedbacks', 'admin_reply')) {
                $table->text('admin_reply')->nullable()->after('status');
            }
            if (!Schema::hasColumn('order_feedbacks', 'replied_by')) {
                $table->foreignId('replied_by')->nullable()->after('admin_reply')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('order_feedbacks', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('replied_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (Schema::hasColumn('reviews', 'replied_by')) {
                $table->dropConstrainedForeignId('replied_by');
            }
            if (Schema::hasColumn('reviews', 'replied_at')) {
                $table->dropColumn('replied_at');
            }
            if (Schema::hasColumn('reviews', 'admin_reply')) {
                $table->dropColumn('admin_reply');
            }
        });

        Schema::table('order_feedbacks', function (Blueprint $table): void {
            if (Schema::hasColumn('order_feedbacks', 'replied_by')) {
                $table->dropConstrainedForeignId('replied_by');
            }
            if (Schema::hasColumn('order_feedbacks', 'replied_at')) {
                $table->dropColumn('replied_at');
            }
            if (Schema::hasColumn('order_feedbacks', 'admin_reply')) {
                $table->dropColumn('admin_reply');
            }
        });
    }
};
