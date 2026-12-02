<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIdentityCollisionsTable extends Migration
{
    public function up()
    {
        Schema::create('identity_collisions', function (Blueprint $table) {
            $table->id();
            $table->string('id_name')->index();
            $table->string('id_value')->nullable()->index();
            $table->unsignedBigInteger('attempted_identity_id')->nullable()->index();
            $table->string('attempted_first_name')->nullable();
            $table->string('attempted_last_name')->nullable();
            $table->unsignedBigInteger('conflicting_identity_id')->index();
            $table->json('new_unique_ids')->nullable();
            $table->json('existing_unique_ids')->nullable();
            $table->timestamp('last_occurred_at')->useCurrent();
            $table->timestamps();
            $table->unique(['id_name', 'id_value']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('identity_collisions');
    }
}