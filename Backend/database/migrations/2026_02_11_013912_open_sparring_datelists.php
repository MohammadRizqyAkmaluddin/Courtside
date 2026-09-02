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
       Schema::create('open_sparring_datelists', function(Blueprint $table) {
            $table->id();
            $table->foreignId('open_sparring_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->engine = 'InnoDB';
       });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
