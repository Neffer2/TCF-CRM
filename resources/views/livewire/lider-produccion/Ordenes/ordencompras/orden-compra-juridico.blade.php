<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                
                <!-- Encabezado -->
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        @if($orden_compra && $orden_compra->archivo_remision)
                            <h5 class="mb-3">Detalle de Remision Juridica</h5>
                        @elseif($orden_compra && $orden_compra->archivo_cot)
                            <h5 class="mb-3">Detalle de Orden de Compra Juridica</h5>
                        @endif
                        <p class="text-sm mb-0">Visualización de información y gestión de aprobación / rechazo.</p>
                    </div>
                    <div>
                        <span class="badge bg-gradient-info text-sm">ID Orden: {{ $orden_compra->id ?? 'N/A' }}</span>
                    </div>
                </div>

                <div class="card-body">
                    
                    <!-- Alertas de error o éxito -->
                    @if (session()->has('success'))
                        <div class="alert alert-success text-white" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @error('customError')
                        <div class="alert alert-danger text-white" role="alert">
                            {{ $message }}
                        </div>
                    @enderror

                    <!-- Información General -->
                    <div class="row mb-4">
                        <!-- Proveedor -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-control-label text-xs font-weight-bold">Proveedor</label>
                                <input type="text" class="form-control" value="{{ $proveedor_nombre }}" disabled>
                            </div>
                        </div>

                        <!-- Fecha de Envío -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-control-label text-xs font-weight-bold">Fecha de Envío</label>
                                <input type="text" class="form-control" value="{{ $orden_compra->fecha_envio_produccion ?? 'N/A' }}" disabled>
                            </div>
                        </div>

                    </div>

                    <div class="mb-3">
                        @include('partials.orden-compra-adjuntos', ['orden' => $orden_compra, 'mostrarVistaPreviaOc' => true])
                    </div>

                    <hr class="horizontal dark">

                    <!-- Tabla de Ítems (Solo Lectura) -->
                    @if($orden_compra && $orden_compra->archivo_remision)
                        <h6 class="mb-3">Ítems de la Remision</h6>
                    @elseif($orden_compra && $orden_compra->archivo_cot)
                        <h6 class="mb-3">Items de la Orden de Compra</h6>
                    @endif
                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Ítem #</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Descripción</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Cant.</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Días</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Otros</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">V. Unitario</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">V. Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ocItems as $item)
                                    <tr>
                                        <td>
                                            <span class="text-xs font-weight-bold mb-0 ps-3">{{ $item['num_item'] }}</span>
                                        </td>
                                        <td>
                                            <span class="text-xs font-weight-bold mb-0">{{ $item['desc'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-xs font-weight-bold">{{ $item['cant'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-xs font-weight-bold">{{ $item['dias'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-xs font-weight-bold">{{ $item['otros'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-xs font-weight-bold">$ {{ number_format($item['vUnit'], 2) }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-xs font-weight-bold text-success">$ {{ number_format($item['vTotal'], 2) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-3">
                                            <span class="text-secondary text-sm">No hay ítems registrados en esta orden.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Total general -->
                    <div class="row mt-3">
                        <div class="col-12 text-end">
                            <h5>Total Orden: <span class="text-success">$ {{ number_format($totalOrden, 2) }}</span></h5>
                        </div>
                    </div>

                    <hr class="horizontal dark">

                    @if(!$orden_compra || !$orden_compra->archivo_remision || !$orden_compra->archivo_gr)
                        <div class="d-none d-md-block w-100">
                            <embed src="{{ route('orden-compra-lider.pdf', $orden_compra) }}" width="100%" height="900" type="application/pdf">
                        </div>
                    @else
                        <div class="d-none d-md-block">
                            <embed src="{{ route('orden-compra-gr-lider.pdf', $orden_compra) }}" width="100%" height="900" type="application/pdf" title="Vista previa del GR">
                        </div>
                    @endif

                    <!-- Sección de Aprobación o Rechazo -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-control-label text-xs font-weight-bold text-danger">Justificación de Rechazo (Obligatorio si se rechaza)</label>
                                <textarea wire:model.defer="justificacion_rechazo" class="form-control" rows="3" placeholder="Motivo por el cual se rechaza la orden..."></textarea>
                                @error('justificacion_rechazo') <span class="text-danger text-xs">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        @if(!$orden_compra->archivo_remision)
                            <div class="col-md-6">
                                <label>Justificación del Productor</label>
                                <textarea class="form-control" rows="3" disabled>{{ $orden_compra->justificacion_productor ?? 'N/A' }}</textarea>
                            </div>
                        @endif
                    </div>

                    <!-- Botones de Acción Final -->
                    @if($orden_compra && (int) $orden_compra->estado_id === 8 && $orden_compra->archivo_remision && $orden_compra->archivo_gr || $orden_compra && (int) $orden_compra->estado_id === 8 && $orden_compra->archivo_cuenta_cobro)
                        <div class="row mt-4">
                            <div class="col-12 d-flex justify-content-end gap-2">
                                <button type="button" wire:click="cambiarEstado(3)" class="btn bg-gradient-danger mb-0">
                                    <i class="fas fa-times me-1"></i> Rechazar GR
                                </button>
                                <button type="button" wire:click="cambiarEstado(1)" class="btn bg-gradient-success mb-0">
                                    <i class="fas fa-check me-1"></i> Aprobar GR y enviar a contabilidad
                                </button>
                            </div>
                        </div>
                    @elseif($orden_compra && (int) $orden_compra->estado_id === 8 && !$orden_compra->archivo_remision || $orden_compra && ()int) $orden_compra->estado_id === 8 && !$orden_compra->archivo_cuenta_cobro)
                        <div class="row mt-4">
                            <div class="col-12 d-flex justify-content-end gap-2">
                                <button type="button" wire:click="cambiarEstado(3)" class="btn bg-gradient-danger mb-0">
                                    <i class="fas fa-times me-1"></i> Rechazar Orden
                                </button>
                                <button type="button" wire:click="cambiarEstado(1)" class="btn bg-gradient-success mb-0">
                                    <i class="fas fa-check me-1"></i> Aprobar Orden
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
