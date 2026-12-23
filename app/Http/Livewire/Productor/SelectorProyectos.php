<?php

namespace App\Http\Livewire\Productor;

use App\Models\Año;
use App\Models\PresupuestoProyecto;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SelectorProyectos extends Component
{
    public $proyectos = [];
    public $proyectoId;

    public function mount()
    {
        $ultimoAño = Año::orderByDesc('description')->first();
        $fechaInicio = $ultimoAño?->Meses()
            ->whereNotNull('f_inicio')
            ->orderBy('f_inicio')
            ->value('f_inicio');

        abort_if($fechaInicio === null, 500, 'No se configuró la fecha de inicio del último año.');

        // Guardar datos simples evita volver a consultar modelos al hidratar Livewire.
        $this->proyectos = PresupuestoProyecto::select('id', 'id_gestion', 'cod_cc', 'estado_id')
            ->with(['gestion:id,nom_proyecto_cot', 'presupuestoItems'])
            ->withCount(['baseComercial as bases_cerradas_count' => function ($query) {
                $query->where('id_estado', 1);
            }])
            ->withCount('ordenesJuridicasPendientes as ordenes_pendientes_count')
            ->where('productor', Auth::id())
            ->where('fecha_cc', '>=', $fechaInicio)
            ->whereHas('baseComercial')
            ->orderByDesc('id')
            ->get()
            ->filter(function ($proyecto) {
                if (!$proyecto->bases_cerradas_count) {
                    return true;
                }

                // La última OC debe seguir visible hasta llegar a contabilidad o ser anulada.
                return (int) $proyecto->estado_id === 1
                    && ($proyecto->ordenes_pendientes_count > 0
                        || $proyecto->presupuestoItems->contains(fn ($item) => $item->tieneSaldoParaOrdenCompra()));
            })
            ->map(function ($proyecto) {
                return [
                    'id' => $proyecto->id,
                    'codigo' => $proyecto->cod_cc,
                    'nombre' => $proyecto->gestion->nom_proyecto_cot ?? 'Proyecto sin nombre',
                ];
            })->values()->all();

        $this->proyectoId = $this->proyectos[0]['id'] ?? null;
    }

    public function seleccionarProyecto($id)
    {
        foreach ($this->proyectos as $proyecto) {
            if ((string) $proyecto['id'] === (string) $id) {
                $this->proyectoId = $proyecto['id'];
                return;
            }
        }
    }

    public function render()
    {
        $seleccionado = collect($this->proyectos)->firstWhere('id', $this->proyectoId);
        return view('livewire.productor.selector-proyectos', compact('seleccionado'));
    }
}
