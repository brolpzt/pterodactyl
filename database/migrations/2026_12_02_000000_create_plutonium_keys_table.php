<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plutonium_keys', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 32);
            $table->text('key_value');
            $table->string('key_hash', 64)->unique();
            $table->string('status', 16)->default('available');
            $table->boolean('is_demo')->default(false);
            $table->unsignedInteger('server_id')->nullable();
            $table->string('note', 191)->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
            $table->index(['mode', 'status', 'is_demo']);
        });

        // Hide keys from the client panel and allow empty values so the pool can fill them.
        if (Schema::hasTable('egg_variables')) {
            DB::table('egg_variables')
                ->whereIn('env_variable', ['PLUTONIUM_KEY', 'PLUTONIUM_SERVER_KEY'])
                ->update([
                    'user_viewable' => 0,
                    'user_editable' => 0,
                    'rules' => 'nullable|string|max:128',
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plutonium_keys');
    }
};
