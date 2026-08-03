<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nearby_task_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('default_radius_km')->default(50);
            $table->unsignedInteger('min_radius_km')->default(5);
            $table->unsignedInteger('max_radius_km')->default(100);
            $table->unsignedInteger('refresh_interval_minutes')->default(15);
            $table->string('notification_min_urgency')->default('high');
            $table->boolean('notifications_enabled')->default(true);
            $table->timestamps();
        });

        DB::table('nearby_task_settings')->insert([
            'default_radius_km' => 50,
            'min_radius_km' => 5,
            'max_radius_km' => 100,
            'refresh_interval_minutes' => 15,
            'notification_min_urgency' => 'high',
            'notifications_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('nearby_task_settings');
    }
};

