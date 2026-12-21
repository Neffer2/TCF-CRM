<?php

namespace Tests\Feature;

use App\Models\Anticipo;
use App\Models\OrdenCompra;
use App\Services\SaldoAnticipoJuridico;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class SaldoAnticipoJuridicoTest extends TestCase
{
    private $resolverAnterior;
    private $facadeAnterior;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolverAnterior = Model::getConnectionResolver();
        $this->facadeAnterior = Facade::getFacadeApplication();
        $capsule = new Capsule;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->bootEloquent();
        $container = new Container;
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'es'), $container));
        Facade::setFacadeApplication($container);
        $schema = $capsule->getConnection()->getSchemaBuilder();

        $schema->create('ordenes_compra', function (Blueprint $table) {
            $table->id();
        });
        $schema->create('oc_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('oc_id');
            $table->decimal('vtotal_oc', 15, 2);
        });
        $schema->create('anticipos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('oc_id');
            $table->decimal('total_anticipo', 15, 2);
            $table->unsignedBigInteger('estado_id');
            $table->timestamps();
        });

        $capsule->getConnection()->table('ordenes_compra')->insert(['id' => 1]);
        $capsule->getConnection()->table('oc_items')->insert(['oc_id' => 1, 'vtotal_oc' => 10000000]);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->facadeAnterior);
        if ($this->resolverAnterior) {
            Model::setConnectionResolver($this->resolverAnterior);
        } else {
            Model::unsetConnectionResolver();
        }
        parent::tearDown();
    }

    public function test_varios_anticipos_respetan_el_valor_total_de_la_orden(): void
    {
        $orden = OrdenCompra::findOrFail(1);
        $primero = SaldoAnticipoJuridico::calcular($orden, 20);
        $this->assertEquals(2000000, $primero);
        Anticipo::create(['oc_id' => 1, 'total_anticipo' => $primero, 'estado_id' => 3]);

        $this->assertEquals(8000000, SaldoAnticipoJuridico::calcular($orden, 80));
        $this->expectException(ValidationException::class);
        SaldoAnticipoJuridico::calcular($orden, 80.01);
    }

    public function test_rechazados_y_anulados_no_consumen_saldo_y_la_edicion_excluye_el_registro_actual(): void
    {
        $orden = OrdenCompra::findOrFail(1);
        $actual = Anticipo::create(['oc_id' => 1, 'total_anticipo' => 2000000, 'estado_id' => 3]);
        Anticipo::create(['oc_id' => 1, 'total_anticipo' => 5000000, 'estado_id' => 6]);
        Anticipo::create(['oc_id' => 1, 'total_anticipo' => 5000000, 'estado_id' => 7]);

        $this->assertEquals(2000000, SaldoAnticipoJuridico::comprometido($orden));
        $this->assertEquals(10000000, SaldoAnticipoJuridico::calcular($orden, 100, $actual->id));
    }
}
