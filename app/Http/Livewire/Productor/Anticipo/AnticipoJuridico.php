<?php

namespace App\Http\Livewire\Productor\Anticipo;

use App\Models\Anticipo as ModelAnticipo;
use App\Models\OrdenCompra;
use App\Services\SaldoAnticipoJuridico;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AnticipoJuridico extends Component
{
    public $detalles_pago;
    public $orden_compra, $porcentaje_anticipo, $total_anticipo, $justificacion_productor;
    public $orden, $queriedAnticipo;
    public $anticipo_id;
    public $search = '';

    private const TIPO_OC_JURIDICO = 1;   // valor de tipo_oc para jurídico
    private const OC_ESTADO_ANTICIPO = 1; // estado de OC que permite anticipo


    public function mount()
    {
        if ($this->anticipo_id) {
            $this->queriedAnticipo = ModelAnticipo::find($this->anticipo_id);
            $this->setData();
        }
    }

    public function render()
    {
        $ordenes = collect();

        // Solo se consulta la lista cuando se está creando (no al aprobar)
        if (! $this->queriedAnticipo) {
            $ordenes = $this->ordenesDisponibles();
        }

        $totalOrden = $this->orden ? $this->orden->ordenItems->sum('vtotal_oc') : 0;
        $totalAnticiposPrevios = $this->orden ? SaldoAnticipoJuridico::comprometido($this->orden) : 0;
        $saldoDisponible = max(0, round($totalOrden - $totalAnticiposPrevios, 2));

        return view('livewire.productor.anticipos.anticipo-juridico', compact(
            'ordenes', 'totalOrden', 'totalAnticiposPrevios', 'saldoDisponible'
        ));
    }

    public function setData()
    {
        if ($this->queriedAnticipo) {
            $this->orden_compra = $this->queriedAnticipo->oc_id;
            $this->orden = $this->cargarOrden($this->orden_compra);
            $this->detalles_pago = $this->queriedAnticipo->detalles_pago;
            $this->porcentaje_anticipo = $this->queriedAnticipo->porcentaje_anticipo;
            $this->total_anticipo = $this->queriedAnticipo->total_anticipo;
        }
    }

    private function cargarOrden($id)
    {
        if (! $id) {
            return null;
        }

        return OrdenCompra::with([
            'presupuesto.gestion.contacto',
            'presupuesto.presupuestoItems',
            'proveedor',
            'ordenItems',
            'anticipos',
        ])->find($id);
    }

    public function nuevoAnticipoJuridico()
    {
        $this->validate([
            'orden_compra'        => 'required|exists:ordenes_compra,id',
            'detalles_pago' => 'required|string|max:255',
            'porcentaje_anticipo' => 'required|numeric|min:0.01|max:100',
            'justificacion_productor' => 'required|string|max:500',
        ]);

        $productorId = Auth::id();

        DB::transaction(function () use ($productorId) {
            $orden = OrdenCompra::query()
                ->where('tipo_oc', self::TIPO_OC_JURIDICO)
                ->where('estado_id', self::OC_ESTADO_ANTICIPO)
                ->whereHas('presupuesto', fn ($q) => $q->where('productor', $productorId))
                ->lockForUpdate()
                ->findOrFail($this->orden_compra);

            $total = SaldoAnticipoJuridico::calcular($orden, $this->porcentaje_anticipo);
            ModelAnticipo::create([
                'oc_id' => $orden->id,
                'detalles_pago' => trim($this->detalles_pago),
                'porcentaje_anticipo' => $this->porcentaje_anticipo,
                'total_anticipo' => $total,
                'estado_id' => 3,
                'fecha_solicitud' => now(),
                'productor_id' => $productorId,
                'justificacion_productor' => $this->justificacion_productor,
            ]);
        });

        return redirect()->route('lista-anticipos')->with('success', 'Anticipo creado');
    }

    public function actualizarAnticipoJuridico()
    {
        $this->validate([
            'detalles_pago' => 'required|string|max:255',
            'porcentaje_anticipo' => 'required|numeric|min:0.01|max:100',
        ]);

        if ($this->queriedAnticipo) {
            DB::transaction(function () {
                $orden = OrdenCompra::lockForUpdate()->findOrFail($this->queriedAnticipo->oc_id);
                $total = SaldoAnticipoJuridico::calcular($orden, $this->porcentaje_anticipo, $this->queriedAnticipo->id);
                $this->queriedAnticipo->update([
                    'detalles_pago' => trim($this->detalles_pago),
                    'porcentaje_anticipo' => $this->porcentaje_anticipo,
                    'total_anticipo' => $total,
                    'estado_id' => 3,
                    'fecha_aprobacion' => now(),
                ]);
            });

            return redirect()->route('lista-anticipos-admin')->with('success', 'Anticipo aprobado');
        }
    }

    public function updatedOrdenCompra()
    {
        $this->orden = $this->cargarOrden($this->orden_compra);
        $this->updatedPorcentajeAnticipo();
    }

    public function updatedPorcentajeAnticipo()
    {
        if ($this->orden && $this->porcentaje_anticipo) {
            $this->total_anticipo = is_numeric($this->porcentaje_anticipo)
                ? round(($this->orden->ordenItems->sum('vtotal_oc') * $this->porcentaje_anticipo) / 100, 2)
                : null;
        } else {
            $this->total_anticipo = null;
        }
    }

    private function ordenesDisponibles()
    {
        return OrdenCompra::with(['presupuesto', 'proveedor'])
            ->where('tipo_oc', self::TIPO_OC_JURIDICO)
            ->where('estado_id', self::OC_ESTADO_ANTICIPO)
            ->whereHas('presupuesto', fn ($q) => $q->where('productor', Auth::id()))
            ->whereRaw('(SELECT COALESCE(SUM(a.total_anticipo), 0) FROM anticipos a WHERE a.oc_id = ordenes_compra.id AND a.estado_id NOT IN (6, 7)) < (SELECT COALESCE(SUM(i.vtotal_oc), 0) FROM oc_items i WHERE i.oc_id = ordenes_compra.id)')
            ->when($this->search, function ($query) {
                $s = '%' . trim($this->search) . '%';
                $query->where(function ($q) use ($s) {
                    $q->where('cod_oc', 'like', $s)
                      ->orWhere('gr', 'like', $s)
                      ->orWhereHas('presupuesto', function ($p) use ($s) {
                          $p->where('cod_cc', 'like', $s)
                            ->orWhereHas('gestion', fn ($g) => $g->where('nom_proyecto_cot', 'like', $s));
                      })
                      ->orWhereHas('proveedor', fn ($p) => $p->where('tercero', 'like', $s));
                });
            })
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
    }
}
