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
        // if (Schema::hasColumn('illimi_classes', 'academic_session')) {
        //     Schema::table('illimi_classes', function (Blueprint $table) {
        //         $table->dropColumn('academic_session');
        //     });
        // }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('illimi_classes', function (Blueprint $table) {
            //
        });
    }
};
