<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_uuid')->index();
            $table->string('event_type');          // page_view, click, scroll, exit_intent
            $table->string('page_url');
            $table->jsonb('attributes')->default('{}'); // flexible: scroll_depth, referrer, etc.
            $table->string('country', 2)->nullable();
            $table->string('device_type')->nullable();  // desktop, mobile, tablet
            $table->string('browser')->nullable();
            $table->string('os')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        // GIN index for JSON rule queries (added in Phase 5, scaffolded here)
        DB::statement('CREATE INDEX idx_visitor_attrs ON visitor_events USING GIN (attributes)');
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_events');
    }
};
