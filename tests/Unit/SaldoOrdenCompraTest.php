<?php

namespace Tests\Unit;

use App\Models\ItemPresupuesto;
use App\Models\PresupuestoProyecto;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

class SaldoOrdenCompraTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Se requiere SQLite para esta prueba.');
        }

        $this->db = new Capsule;
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->db->setAsGlobal();
        $this->db->bootEloquent();
        $schema = $this->db->schema();
        $schema->create('ordenes_compra', function (Blueprint $table) {
            $table->id();
            $table->integer('estado_id');
            $table->integer('presupuesto_id')->nullable();
            $table->integer('tipo_oc')->nullable();
        });
        $schema->create('oc_items', function (Blueprint $table) {
            $table->id();
            $table->integer('oc_id');
            $table->integer('item_id');
            $table->decimal('cant_oc');
            $table->decimal('vtotal_oc');
        });
    }

    public function test_solo_las_ordenes_no_anuladas_consumen_saldo(): void
    {
        $this->db->table('ordenes_compra')->insert([
            ['id' => 1, 'estado_id' => 1],
            ['id' => 2, 'estado_id' => 6],
            ['id' => 3, 'estado_id' => 8],
        ]);
        $this->db->table('oc_items')->insert([
            ['oc_id' => 1, 'item_id' => 10, 'cant_oc' => 3, 'vtotal_oc' => 30],
            ['oc_id' => 2, 'item_id' => 10, 'cant_oc' => 8, 'vtotal_oc' => 80],
            ['oc_id' => 3, 'item_id' => 10, 'cant_oc' => 2, 'vtotal_oc' => 20],
        ]);
        $item = new ItemPresupuesto;
        $item->forceFill(['cantidad' => 5, 'dia' => 2, 'otros' => 1, 'v_total' => 100, 'disponible' => 1]);
        $item->id = 10;

        $this->assertSame(['cantidad' => 5.0, 'valor' => 50.0], $item->saldoParaOrdenCompra());
        $this->assertSame(['cantidad' => 8.0, 'valor' => 80.0], $item->saldoParaOrdenCompra(1));
        $this->assertTrue($item->tieneSaldoParaOrdenCompra());
        $item->cantidad = 2;
        $this->assertFalse($item->tieneSaldoParaOrdenCompra());
        $item->cantidad = 5;
        $item->evento = 1;
        $this->assertFalse($item->tieneSaldoParaOrdenCompra());
        $item->evento = 0;
        $item->disponible = 0;
        $this->assertFalse($item->tieneSaldoParaOrdenCompra());
    }

    public function test_una_oc_juridica_permanece_pendiente_hasta_contabilidad_o_anulacion(): void
    {
        $this->db->table('ordenes_compra')->insert([
            ['presupuesto_id' => 10, 'tipo_oc' => 1, 'estado_id' => 1],
            ['presupuesto_id' => 10, 'tipo_oc' => 1, 'estado_id' => 4],
            ['presupuesto_id' => 10, 'tipo_oc' => 1, 'estado_id' => 5],
            ['presupuesto_id' => 10, 'tipo_oc' => 1, 'estado_id' => 6],
            ['presupuesto_id' => 10, 'tipo_oc' => 2, 'estado_id' => 1],
        ]);
        $presupuesto = new PresupuestoProyecto;
        $presupuesto->id = 10;
        $this->assertSame(2, $presupuesto->ordenesJuridicasPendientes()->count());

        $this->db->table('ordenes_compra')->where('tipo_oc', 1)->whereIn('estado_id', [1, 4])->update(['estado_id' => 5]);
        $this->assertSame(0, $presupuesto->ordenesJuridicasPendientes()->count());
    }
}
