<?php

namespace Tests\Feature;

use App\Http\Livewire\Com\Presupuesto\Presupuesto;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PresupuestoComercialCerradoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('base_comerciales', function (Blueprint $table) {
            $table->integer('id_gestion');
            $table->integer('id_estado');
        });
        Schema::create('presupuesto_proyecto', function (Blueprint $table) {
            $table->id();
            $table->integer('id_gestion');
        });
        DB::table('base_comerciales')->insert(['id_gestion' => 10, 'id_estado' => 1]);
        Auth::shouldReceive('user')->andReturn((object) ['rol' => 2]);
    }

    public function test_abrir_una_gestion_cerrada_sin_presupuesto_no_crea_uno()
    {
        $componente = new Presupuesto();
        $componente->id_gestion = 10;
        $componente->mount();
        $this->assertNull($componente->presupuesto);
        $this->assertSame(0, DB::table('presupuesto_proyecto')->count());
    }

    public function test_cerrar_la_base_bloquea_las_acciones_de_una_pantalla_abierta()
    {
        DB::table('base_comerciales')->update(['id_estado' => 2]);
        $componente = new Presupuesto();
        $componente->id_gestion = 10;
        DB::table('base_comerciales')->update(['id_estado' => 1]);

        foreach ([
            'new_item' => [], 'new_event' => [], 'actionEdit' => [],
            'deleteItem' => [1], 'changeDisponibilidad' => [1], 'updateOrden' => [[1]],
            'updateInfoFactura' => [], 'aprobacion' => [], 'updateCentro' => [],
            'validacionLiderComercial' => [], 'validacionGerencia' => [],
            'rechazar' => [], 'marcarComoVisto' => [],
        ] as $accion => $argumentos) {
            try {
                $componente->$accion(...$argumentos);
                $this->fail("Se permitió ejecutar $accion.");
            } catch (HttpException $error) {
                $this->assertSame(403, $error->getStatusCode(), $accion);
            }
        }
    }
}
