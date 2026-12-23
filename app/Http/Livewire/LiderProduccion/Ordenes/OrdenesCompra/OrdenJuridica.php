<?php

namespace App\Http\Livewire\LiderProduccion\Ordenes\OrdenesCompra;

use Livewire\Component;
use App\Models\OrdenCompra;
use App\Traits\Email;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

class OrdenJuridica extends Component {

    use Email;

    // Recibe el objeto OrdenCompra que pasa el componente padre / vista
    public $orden_compra;

    
    public $proveedor_nombre;
    public $justificacion_rechazo;
    public $observaciones_negociacion;

    public $ocItems = [];
    public $totalOrden = 0;

    // Se ejecuta al inicializar el componente
    public function mount($orden_compra = null)
    {
        if ($orden_compra) {
            $this->orden_compra = $orden_compra;
            $this->loadOrdenData();
        }
    }

    // Carga los datos de la orden y sus ítems para visualización
    public function loadOrdenData()
    {
        // Relación proveedor
        $this->proveedor_nombre = $this->orden_compra->proveedor->tercero ?? 'N/A';
        $this->justificacion_rechazo = $this->orden_compra->justificacion_rechazo;
        $this->observaciones_negociacion = $this->orden_compra->observaciones_negociacion;

        // Cargar los ítems de la orden
        foreach ($this->orden_compra->ordenItems as $item) {
            $subtotal = $item->vtotal_oc;
            $this->totalOrden += $subtotal;

            array_push($this->ocItems, [
                'num_item' => $item->num_item,
                'desc' => $item->desc_oc,
                'cant' => $item->cant_oc,
                'dias' => $item->dias_oc,
                'justificacion_productor' => $item->justificacion_productor ?? '',
                'otros' => $item->otros_oc,
                'vUnit' => $item->vunit_oc,
                'vTotal' => $subtotal
            ]);
        }
    }

    // Cambiar estado: Aprobar (1) o Rechazar (3 (editable nuevamente a productor))
    public function cambiarEstado($estado)
    {
        $mensaje = '';
        // La remisión identifica el flujo de GR, incluso si Controller lo rechazó
        // antes de que se generara el archivo del GR.
        $esRevisionGr = filled($this->orden_compra->archivo_remision);

        if ($estado == 1) {
            if ($esRevisionGr) {
                $this->orden_compra->refresh();
                abort_unless(
                    (int) $this->orden_compra->tipo_oc === 1
                    && (int) $this->orden_compra->estado_id === 8
                    && filled($this->orden_compra->archivo_remision)
                    && filled($this->orden_compra->archivo_gr),
                    403
                );

                $this->orden_compra->estado_id = 5; // Comprobado: continúa a contabilidad.
                $this->orden_compra->fecha_aprobacion = now();
                $this->orden_compra->save();

                $this->ocJuridicaGrAContabilidad($this->orden_compra);

                return redirect()->route('orden-compra')->with(
                    'success', 'GR aprobado y enviado a contabilidad.'
                );
            }

            try {
                DB::transaction(function () {
                    $orden = OrdenCompra::lockForUpdate()->findOrFail($this->orden_compra->id);
                    abort_unless((int) $orden->estado_id === 8 && (int) $orden->tipo_oc === 1, 403);

                    $orden->load([
                        'proveedor',
                        'presupuesto.gestion.contacto',
                        'presupuesto.presupuestoItems',
                        'ordenItems',
                    ]);
                    $orden->cod_oc = $orden->codigoOC();
                    $orden->registrarAprobadorFormato('lider_produccion', auth()->user());

                    $dompdf = new Dompdf(['enable_remote' => true]);
                    $html = View::make('exports.orden_compra_pdf', [
                        'orden' => $orden,
                        'esBorrador' => false,
                    ])->render();
                    $dompdf->loadHtml($html);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();

                    $ruta = 'public/ordenes_juridicas_helisa/orden_helisa_' . $orden->cod_oc . '_' . time() . '.pdf';
                    if (!Storage::put($ruta, $dompdf->output())) {
                        throw new \RuntimeException('No se pudo guardar el PDF de la OC.');
                    }

                    $orden->archivo_orden_helisa = $ruta;
                    $orden->fecha_aprobacion = now();
                    $orden->estado_id = 1;
                    $orden->save();
                    $this->orden_compra = $orden;
                });
            } catch (\Throwable $e) {
                report($e);
                $this->addError('customError', 'No se pudo aprobar la orden ni generar el PDF. Intenta de nuevo.');
                return;
            }

            $this->mailOrdenAprobada($this->orden_compra);
            $mensaje = 'Orden de compra APROBADA con éxito.';

        } elseif ($estado == 3) {
            // Rechazo del GR u OC: se devuelve al productor para corrección.
            $this->validate([
                'justificacion_rechazo' => 'required|string|max:1000',
            ]);

            $this->orden_compra->refresh();
            abort_unless((int) $this->orden_compra->tipo_oc === 1, 403);
            if ($esRevisionGr) {
                abort_unless(
                    (int) $this->orden_compra->estado_id === 8
                    && filled($this->orden_compra->archivo_remision),
                    403
                );
            } else {
                abort_unless((int) $this->orden_compra->estado_id === 8, 403);
            }

            $this->orden_compra->justificacion_rechazo = $this->justificacion_rechazo;
            $mensaje = $esRevisionGr ? 'GR rechazado y devuelto al productor.' : 'Orden de compra RECHAZADA.';
            $this->orden_compra->estado_id = 3;
            $this->orden_compra->save();
            $this->ocJuridicaRechazada($this->orden_compra, $esRevisionGr);
            return redirect()->route('orden-compra')->with('success', $mensaje);
        }

        return redirect()->route('orden-compra')->with('success', $mensaje);
    }

    public function render(){
        return view('livewire.lider-produccion.Ordenes.ordencompras.orden-compra-juridico');
    } 
}
