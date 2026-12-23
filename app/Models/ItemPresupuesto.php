<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemPresupuesto extends Model
{
    use HasFactory;
    protected $table = "items_presupuesto";

    // Las órdenes rechazadas/anuladas (estado 6) no consumen el presupuesto.
    public function saldoParaOrdenCompra($excluirOrdenId = null): array
    {
        $consumos = $this->consumidos()
            ->whereHas('OrdenCompra', function ($orden) {
                $orden->where(function ($estados) {
                    $estados->where('estado_id', '<>', 6)->orWhereNull('estado_id');
                });
            });

        if ($excluirOrdenId !== null) {
            $consumos->where('oc_id', '<>', $excluirOrdenId);
        }

        $totales = $consumos->selectRaw('COALESCE(SUM(cant_oc), 0) as cantidad, COALESCE(SUM(vtotal_oc), 0) as valor')->first();

        return [
            'cantidad' => max(0, (float) $this->cantidad * (float) $this->dia * (float) $this->otros - (float) $totales->cantidad),
            'valor' => max(0, (float) $this->v_total - (float) $totales->valor),
        ];
    }

    public function tieneSaldoParaOrdenCompra($excluirOrdenId = null): bool
    {
        if (!$this->disponible || $this->evento) {
            return false;
        }

        $saldo = $this->saldoParaOrdenCompra($excluirOrdenId);
        return $saldo['cantidad'] > 0 && $saldo['valor'] > 0;
    }

    public function mesDescription (){
        return $this->hasOne(Mes::class, 'id', 'mes');
    }

    public function consumidos(){
        return $this->hasMany(OcItem::class, 'item_id', 'id');
    }

    public function presto(){
        return $this->hasOne(PresupuestoProyecto::class, 'id', 'presupuesto_id');
    }

    // Proveedor no tiene relacion en base de datos porque se implementaron después de creado el modulo presupuestos.
    public function proveedorInfo(){
        return $this->hasOne(Proveedor::class, 'id', 'proveedor');
    }

    public function presupuesto()
    {
        return $this->belongsTo(PresupuestoProyecto::class, 'presupuesto_id', 'id');
    }


    // Obtiene el item que reconocen los productores
    public function displayItem(){
        foreach ($this->presto->presupuestoItems as $key => $item) {
            if ($this->id == $item->id){
                return $key+1;
            }
        }
    }
}
