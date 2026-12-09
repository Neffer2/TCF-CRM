<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDetallesPagoToAnticiposTable extends Migration
{
    public function up()
    {
        Schema::table('anticipos', function (Blueprint $table) {
            $table->string('detalles_pago')->nullable();
        });
    }

    public function down()
    {
        Schema::table('anticipos', function (Blueprint $table) {
            $table->dropColumn('detalles_pago');
        });
    }
}
