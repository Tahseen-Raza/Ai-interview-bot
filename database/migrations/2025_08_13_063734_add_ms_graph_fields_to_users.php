<?php
// database/migrations/xxxx_add_ms_graph_fields_to_users.php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->text('ms_access_token')->nullable();
            $t->text('ms_refresh_token')->nullable();
            $t->timestamp('ms_expires_at')->nullable();
            $t->string('ms_timezone')->nullable()->default('Asia/Karachi');
            $t->string('ms_calendar_id')->nullable(); // optional
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn([
                'ms_access_token','ms_refresh_token','ms_expires_at',
                'ms_timezone','ms_calendar_id'
            ]);
        });
    }
};
