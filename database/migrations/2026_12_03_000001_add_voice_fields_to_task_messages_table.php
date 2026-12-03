<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_messages', function (Blueprint $table) {
            $table->text('message')->nullable()->change();
            $table->string('attachment_type')->nullable()->after('attachment_path');
            $table->string('attachment_mime')->nullable()->after('attachment_type');
            $table->unsignedInteger('attachment_duration')->nullable()->after('attachment_mime');
        });
    }

    public function down(): void
    {
        Schema::table('task_messages', function (Blueprint $table) {
            $table->dropColumn(['attachment_type', 'attachment_mime', 'attachment_duration']);
            $table->text('message')->nullable(false)->change();
        });
    }
};
