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
        Schema::table('posts', function (Blueprint $table) {
            // Add sections column for blog builder
            $table->json('sections')->nullable()->after('content');
            
            // Add SEO fields
            $table->string('meta_title')->nullable()->after('sections');
            $table->text('meta_description')->nullable()->after('meta_title');
            
            // Add scheduling support
            $table->timestamp('scheduled_at')->nullable()->after('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['sections', 'meta_title', 'meta_description', 'scheduled_at']);
        });
    }
};
