<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAprobadoresFormatoToAnticiposTable extends Migration
{
    public function up()
    {
        Schema::table('anticipos', function (Blueprint $table) {
            $table->json('aprobadores_formato')->nullable();
        });
    }

    public function down()
    {
        Schema::table('anticipos', function (Blueprint $table) {
            $table->dropColumn('aprobadores_formato');
        });
    }
}
