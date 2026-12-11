<?php

namespace App\Http\Livewire\Productor\Anticipo;

use App\Models\Anticipo as ModelAnticipo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\OrdenCompra;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use App\Models\TipoOrdenCompra;
use Illuminate\Support\Facades\DB;

class AnticipoNatural extends Component
{
    private const TIPO_OC_NATURAL    = 2;
    private const TIPO_OC_EMPLEADO   = 4;
    private const OC_ESTADO_ANTICIPO = 3;
    private const ANTICIPO_RECHAZADO = 6;

    public $detalles_pago;
    public $orden_compra, $porcentaje_anticipo, $total_anticipo, $justificacion_productor;
    public $orden, $queriedAnticipo;
    public $anticipo_id;
    public $search = '';
    public $tipo_oc = self::TIPO_OC_NATURAL;

    public function mount()
    {
        if ($this->anticipo_id) {
            $this->queriedAnticipo = ModelAnticipo::with('ordenCompra')->find($this->anticipo_id);

            // Si el anticipo es de otro tipo, este componente no lo carga
            if (!in_array((int) $this->queriedAnticipo?->ordenCompra?->tipo_oc, $this->tiposPermitidos(), true)) {
                $this->queriedAnticipo = null;
                return;
            }

            $this->setData();
        } elseif (request()->filled('orden_id')) {
            $this->orden_compra = request('orden_id');
            $this->updatedOrdenCompra();
        }
    }

    public function render()
    {
        $ordenes = $this->queriedAnticipo ? collect() : $this->ordenesDisponibles();
        $tipos   = TipoOrdenCompra::whereIn('id', $this->tiposPermitidos())->get();

        $this->orden = $this->cargarOrden($this->orden_compra);
        $totalOrden  = $this->orden ? $this->orden->ordenItems->sum('vtotal_oc') : 0;

        return view('livewire.productor.anticipos.anticipo-natural', compact('ordenes', 'totalOrden', 'tipos'));
    }

    private function tiposPermitidos(): array
    {
        return [self::TIPO_OC_NATURAL, self::TIPO_OC_EMPLEADO];
    }

    private function ordenesParaCrearAnticipo()
    {
        return OrdenCompra::where('tipo_oc', $this->tipo_oc)
            ->where('estado_id', self::OC_ESTADO_ANTICIPO)
            ->whereHas('naturalInfo', fn ($n) => $n->where('productor_id', Auth::id())
                ->when((int) $this->tipo_oc === self::TIPO_OC_NATURAL, fn ($q) => $q->where('terminos', 1)));
    }

    private function ordenesDisponibles()
    {
        return $this->ordenesParaCrearAnticipo()
            ->with(['proveedor', 'presupuesto', 'ordenItems.itemPresupuesto.presupuesto', 'naturalInfo'])
            ->whereDoesntHave('anticipos', fn ($q) => $q->where('estado_id', '!=', self::ANTICIPO_RECHAZADO))
            ->when($this->search, function ($query) {
                $s = '%' . trim($this->search) . '%';
                $query->where(function ($q) use ($s) {
                    $q->where('cod_oc', 'like', $s)
                      ->orWhere('id', 'like', $s)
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

    private function cargarOrden($id)
    {
        if (! $id) {
            return null;
        }

        return OrdenCompra::with([
            'presupuesto.gestion.contacto',
            'presupuesto.presupuestoItems',
            'proveedor',
            'ordenItems.itemPresupuesto.presupuesto.gestion.contacto',
            'ordenItems.itemPresupuesto.presupuesto.presupuestoItems',
            'anticipos',
            'naturalInfo',
        ])->whereIn('tipo_oc', $this->tiposPermitidos())
            ->whereHas('naturalInfo', fn ($n) => $n->where('productor_id', Auth::id()))
            ->find($id);
    }

    public function setData()
    {
        $this->orden_compra        = $this->queriedAnticipo->oc_id;
        $this->orden               = $this->cargarOrden($this->orden_compra);
        $this->detalles_pago = $this->queriedAnticipo->detalles_pago;
        $this->porcentaje_anticipo = $this->queriedAnticipo->porcentaje_anticipo;
        $this->total_anticipo      = $this->queriedAnticipo->total_anticipo;
        $this->tipo_oc             = $this->orden?->tipo_oc ?? self::TIPO_OC_NATURAL;
    }

    public function nuevoAnticipoNatural()
    {
        $this->validate([
            'orden_compra' => [
                'required',
                'exists:ordenes_compra,id',
                Rule::unique('anticipos', 'oc_id')
                    ->where(fn ($q) => $q->where('estado_id', '!=', self::ANTICIPO_RECHAZADO)),
            ],
            'detalles_pago' => 'required|string|max:255',
            'porcentaje_anticipo' => 'required|numeric|min:1|max:100',
            'tipo_oc'             => ['required', Rule::in($this->tiposPermitidos())],
            'justificacion_productor' => 'required|string|max:500',
        ]);

        DB::transaction(function () {
            $orden = $this->ordenesParaCrearAnticipo()->lockForUpdate()->find($this->orden_compra);
            if (! $orden) {
                throw ValidationException::withMessages([
                    'orden_compra' => (int) $this->tipo_oc === self::TIPO_OC_NATURAL
                        ? 'Selecciona una orden de compra disponible con el contrato firmado.'
                        : 'Selecciona una orden de compra disponible.',
                ]);
            }

            abort_if($orden->anticipos()->where('estado_id', '!=', self::ANTICIPO_RECHAZADO)->exists(), 409);
            $total = ($orden->ordenItems->sum('vtotal_oc') * $this->porcentaje_anticipo) / 100;

            ModelAnticipo::create([
                'oc_id'               => $orden->id,
                'detalles_pago' => trim($this->detalles_pago),
                'porcentaje_anticipo' => $this->porcentaje_anticipo,
                'total_anticipo'      => $total,
                'estado_id'           => 3,
                'fecha_solicitud'     => now(),
                'justificacion_productor' => $this->justificacion_productor ?? null,
                'productor_id'        => Auth::id(),
            ]);
        });

        return redirect()->route('lista-anticipos')->with('success', 'Anticipo creado');
    }

    public function actualizarAnticipoNatural()
    {
        $this->validate([
            'detalles_pago' => 'required|string|max:255',
            'porcentaje_anticipo' => 'required|numeric|min:1|max:100',
            'tipo_oc'             => ['required', Rule::in($this->tiposPermitidos())],
        ]);

        if ($this->queriedAnticipo) {
            $orden = OrdenCompra::with('ordenItems')->findOrFail($this->queriedAnticipo->oc_id);
            $total = ($orden->ordenItems->sum('vtotal_oc') * $this->porcentaje_anticipo) / 100;

            DB::transaction(function () use ($orden, $total) {

                $this->queriedAnticipo->update([
                    'detalles_pago' => trim($this->detalles_pago),
                    'porcentaje_anticipo' => $this->porcentaje_anticipo,
                    'total_anticipo'      => $total,
                    'estado_id'           => 3,
                    'fecha_aprobacion'    => now(),
                    'justificacion_productor' => $this->justificacion_productor,
                ]);
            });

            return redirect()->route('lista-anticipos-admin')->with('success', 'Anticipo aprobado');
        }
    }

    public function updatedOrdenCompra()
    {
        $this->orden = $this->cargarOrden($this->orden_compra);
        // Al elegir una OC, el desplegable refleja su tipo actual (natural por defecto)
        $this->tipo_oc = $this->orden?->tipo_oc ?? self::TIPO_OC_NATURAL;
        $this->updatedPorcentajeAnticipo();
    }

    public function updatedPorcentajeAnticipo()
    {
        $this->total_anticipo = ($this->orden && $this->porcentaje_anticipo)
            ? ($this->orden->ordenItems->sum('vtotal_oc') * $this->porcentaje_anticipo) / 100
            : null;
    }
}   
