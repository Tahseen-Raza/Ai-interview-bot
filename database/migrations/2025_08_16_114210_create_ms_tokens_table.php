<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('ms_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('access_token');
            $t->text('refresh_token')->nullable();
            $t->timestamp('expires_at');
            $t->string('scope')->nullable();
            $t->string('tenant_id')->nullable();
            $t->timestamps();
        });
    }
    public function down() { Schema::dropIfExists('ms_tokens'); }
};
