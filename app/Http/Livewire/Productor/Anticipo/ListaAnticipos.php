<?php

namespace App\Http\Livewire\Productor\Anticipo;

use App\Models\Anticipo;
use App\Models\Estados_Anticipo;
use App\Models\OrdenCompra;
use App\Services\SaldoAnticipoJuridico;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use App\Exports\AnticipoOrdenes;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListaAnticipos extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $estado = '';
    public $tipo = '';
    public $fechaDesde = '';
    public $fechaHasta = '';
    public $porPagina = 15;
    public $estados = [];
    public $anticipo_id;

    // Propiedades para el modal de detalle / edición
    public $selectedAnticipo = null;
    public $orden = null;
    public $detalles_pago;
    public $porcentaje_anticipo;
    public $total_anticipo;
    public $showModal = false;

    protected $rules = [
        'detalles_pago' => 'required|string|max:255',
        'porcentaje_anticipo' => 'required|numeric|min:1|max:100',
    ];

    public function render()
    {
        $ordenes = $this->listaAnticipos();

        $totalOrden = $this->orden ? $this->orden->ordenItems->sum('vtotal_oc') : 0;

        return view('livewire.productor.anticipos.lista-anticipos', compact('totalOrden', 'ordenes'));
    }

    public function mount($anticipo_id = null)
    {
        $this->anticipo_id = $anticipo_id;
        $this->estados = Estados_Anticipo::orderBy('id')->get()->map(function ($estado) {
            return [
                'id' => $estado->id,
                'nombre' => $estado->description ?? $estado->descripction ?? $estado->codigo ?? ('Estado ' . $estado->id),
            ];
        })->all();
    }

    public function listaAnticipos()
    {
        $busqueda = trim((string) $this->search);
        $porPagina = in_array((int) $this->porPagina, [15, 30, 50], true) ? (int) $this->porPagina : 15;

        return Anticipo::with([
                'ordenCompra.tipo',
                'ordenCompra.presupuesto',
                'estado'
            ])
            ->whereHas('ordenCompra', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('tipo_oc', 1)
                        ->where('productor_id', auth()->id());
                })
                ->orWhere(function ($sub) {
                    $sub->where('tipo_oc', 2)
                        ->whereHas('naturalInfo', fn ($n) => $n->where('productor_id', auth()->id()));
                })
                ->orWhere(function ($sub) {
                    $sub->where('tipo_oc', 4)
                        ->whereHas('naturalInfo', fn ($n) => $n->where('productor_id', auth()->id()));
                });
            })
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $s = '%' . $busqueda . '%';
                $query->where(function ($q) use ($s) {
                    $q->where('id', 'like', $s)
                      ->orWhereHas('ordenCompra', fn ($q) => $q->where('cod_oc', 'like', $s)->orWhere('id', 'like', $s))
                      ->orWhereHas('ordenCompra.presupuesto', fn ($p) => $p->where('cod_cc', 'like', $s));
                });
            })
            ->when($this->estado !== '' && $this->estado !== null, fn ($q) => $q->where('estado_id', $this->estado))
            ->when($this->tipo !== '' && $this->tipo !== null, function ($q) {
                $q->whereHas('ordenCompra', fn ($orden) => $orden->where('tipo_oc', $this->tipo));
            })
            ->when($this->fechaDesde, fn ($q) => $q->whereDate('created_at', '>=', $this->fechaDesde))
            ->when($this->fechaHasta, fn ($q) => $q->whereDate('created_at', '<=', $this->fechaHasta))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($porPagina);
    }

    public function updated($property)
    {
        if (in_array($property, ['search', 'estado', 'tipo', 'fechaDesde', 'fechaHasta', 'porPagina'], true)) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros()
    {
        $this->reset(['search', 'estado', 'tipo', 'fechaDesde', 'fechaHasta', 'porPagina']);
        $this->resetPage();
    }

    // Carga los datos del anticipo y la orden de compra asociada con sus items
    public function verDetalle($id)
    {
        $this->selectedAnticipo = Anticipo::with(['ordenCompra', 'estado'])->find($id);

        if ($this->selectedAnticipo) {
            $this->orden = $this->cargarOrden($this->selectedAnticipo->oc_id);
            $this->detalles_pago = $this->selectedAnticipo->detalles_pago;
            $this->porcentaje_anticipo = $this->selectedAnticipo->porcentaje_anticipo;
            $this->total_anticipo = $this->selectedAnticipo->total_anticipo;

            $this->showModal = true;
            $this->dispatchBrowserEvent('open-modal-detalle');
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

    // Recalcula en tiempo real según la suma de vtotal_oc de ordenItems
    public function updatedPorcentajeAnticipo()
    {
        if ($this->orden && $this->porcentaje_anticipo && is_numeric($this->porcentaje_anticipo)) {
            $baseCalculo = $this->orden->ordenItems->sum('vtotal_oc');
            $this->total_anticipo = ($baseCalculo * $this->porcentaje_anticipo) / 100;
        } else {
            $this->total_anticipo = null;
        }
    }

    // Reenvía a validación con el cálculo recalculado en servidor
    public function reenviarValidacion()
    {
        $esJuridico = (int) $this->selectedAnticipo?->ordenCompra?->tipo_oc === 1;
        $this->validate([
            'detalles_pago' => 'required|string|max:255',
            'porcentaje_anticipo' => $esJuridico ? 'required|numeric|min:0.01|max:100' : 'required|numeric|min:1|max:100',
        ]);

        if ($this->selectedAnticipo && $this->selectedAnticipo->estado_id == 6) {
            if ($esJuridico) {
                DB::transaction(function () {
                    $orden = OrdenCompra::lockForUpdate()->findOrFail($this->selectedAnticipo->oc_id);
                    $total = SaldoAnticipoJuridico::calcular($orden, $this->porcentaje_anticipo, $this->selectedAnticipo->id);
                    $this->selectedAnticipo->aprobadores_formato = null;
                    $this->selectedAnticipo->update([
                        'detalles_pago' => trim($this->detalles_pago),
                        'porcentaje_anticipo' => $this->porcentaje_anticipo,
                        'total_anticipo' => $total,
                        'estado_id' => 3,
                    ]);
                });
                $this->cerrarModal();
                session()->flash('message', 'El anticipo fue actualizado y reenviado a controller');
                return;
            }
            // Se recalcura el total en servidor por seguridad antes de actualizar
            $orden = OrdenCompra::with('ordenItems')->find($this->selectedAnticipo->oc_id);
            $baseCalculo = $orden ? $orden->ordenItems->sum('vtotal_oc') : 0;
            $totalCalculado = ($baseCalculo * $this->porcentaje_anticipo) / 100;

            $this->selectedAnticipo->aprobadores_formato = null;
            $this->selectedAnticipo->update([
                'detalles_pago' => trim($this->detalles_pago),
                'porcentaje_anticipo' => $this->porcentaje_anticipo,
                'total_anticipo'      => $totalCalculado,
                'estado_id'           => 3,
            ]);

            $this->cerrarModal();
            session()->flash('message', 'El anticipo fue actualizado y reenviado a controller');
        }
    }

    public function cerrarModal()
    {
        $this->showModal = false;
        $this->selectedAnticipo = null;
        $this->orden = null;
        $this->porcentaje_anticipo = null;
        $this->total_anticipo = null;
        $this->dispatchBrowserEvent('close-modal-detalle');
    }

    /**
     * Método invocado desde la vista para descargar la factura/orden de anticipo.
     * 
     * @param int $anticipoId
     * @return StreamedResponse
     */
    public function exportarAnticipoPdf(int $anticipoId)
    {
        return AnticipoOrdenes::downloadPdf($anticipoId);
    }
}
