@if (Auth::user()->rol == 1 || Auth::user()->rol == 6)
    <div>
        <div class="card">
            <div class="card-header p-0 mx-3 mt-3 position-relative z-index-1">
                <div class="row">
                    <div class="col-md-12">
                        <h3 class="mb-0">Ordenes de compra</h3>
                        <p class="text-sm mb-0">Lista de ordenes de compra por revisar.</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-1">
                        <label for="año">Año:</label>
                        <select wire:model="año" class="form-control">
                            <option value="">Seleccionar</option>
                            @foreach ($años as $año)
                                <option value="{{ $año->id }}">{{ $año->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label for="comercial">COD OC:</label>
                        <input type="text" wire:model="cod_oc" class="form-control" placeholder="Código OC">
                    </div>
                    <div class="col-md-2">
                        <label for="comercial">Buscar:</label>
                        <input type="text" wire:model="cod_cc" class="form-control" placeholder="Centro de costos">
                    </div>
                    <div class="col-md-2">
                        <label for="comercial">Buscar:</label>
                        <input type="text" wire:model="documento" class="form-control" placeholder="Documento tercero">
                    </div>
                    <div class="col-md-2">
                        <label for="productor">Productor:</label>
                        <select id="productor" class="form-control" wire:model="productor">
                            <option value="">Seleccionar</option>
                            @foreach ($productores as $productor)
                                <option value="{{ $productor->id }}">{{ $productor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="estado">Estados:</label>
                        <select id="estado" class="form-control" wire:model="estado">
                            <option value="">Seleccionar</option>
                            @foreach ($estados as $estado)
                                <option value="{{ $estado->id }}">{{ $estado->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label for="Tipo">Tipo:</label>
                        <select id="Tipo" class="form-control" wire:model="tipo">
                            <option value="">Seleccionar</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id }}">{{ $tipo->description }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-items-center mb-0">
                    <thead>
                        <tr>
                            <th colspan="1" class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">DATOS DE PROYECTO</th>
                            <th colspan="6" class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">M&eacute;tricas</th>
                            <th colspan="2" class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ordenes as $orden)
                            @if ($orden->tipo_oc == 1)
                                <tr>
                                    <td style="width: 16rem;">
                                        <div class="d-flex px-2 py-1" title="{{ $orden->presupuesto->gestion->nom_proyecto_cot }}">
                                            <div>
                                                <img src="https://www.bullmarketing.com.co/wp-content/uploads/2022/04/cropped-favicon-bull-192x192.png" class="avatar avatar-sm me-3">
                                            </div>
                                            <div class="d-flex flex-column justify-content-center">
                                                @if (strlen($orden->presupuesto->gestion->nom_proyecto_cot) > 80)
                                                    <h6 class="mb-0 text-xs" >{{ substr($orden->presupuesto->gestion->nom_proyecto_cot, 0, 80) }}...</h6>
                                                @else
                                                    <h6 class="mb-0 text-xs" >{{ substr($orden->presupuesto->gestion->nom_proyecto_cot, 0, 80) }}</h6>
                                                @endif
                                                <p class="text-xs text-secondary mb-0">{{ $orden->presupuesto->gestion->contacto->empresa }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Tipo</p>
                                        <span class="badge badge-sm badge-primary">{{ (int) $orden->tipo_oc === 4 ? 'Empleado' : $orden->tipo->description }}</span>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Proveedor</p>
                                        <span class="text-xs text-secondary mb-0">{{ $orden->proveedor->tercero }}</span>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Centro de costos</p>
                                        <textarea disabled rows="1" class="text-xs text-secondary mb-0">{{ $orden->presupuesto->cod_cc }}</textarea>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Fecha env&iacute;o (producci&oacute;n)</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->fecha_envio_produccion }}</p>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Productor</p>
                                        <p class="text-xs text-secondary mb-0">
                                            @if ($orden->presupuesto->productor_info)
                                                {{ $orden->presupuesto->productor_info->name }}
                                            @else
                                                NO ASIGNADO
                                            @endif
                                        </p>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Comercial</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->presupuesto->gestion->comercial->name }}</p>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Estado</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->estado_oc->description }}</p>
                                    </td>
                                    <td class="d-flex align-items-center justify-content-center">
                                        <a class="btn bg-gradient-primary m-0 me-1 mb-1" href="{{ route('orden-juridica', ['orden' => $orden->id]) }}" target="_blank">Ver</a>
                                    </td>
                                </tr>
                            @elseif(in_array((int) $orden->tipo_oc, [2, 4], true))
                                <tr>
                                    <td style="width: 16rem;">
                                        <div class="d-flex px-2 py-1" title="Orden #{{ $orden->id }}">
                                            <div>
                                                <img src="https://www.bullmarketing.com.co/wp-content/uploads/2022/04/cropped-favicon-bull-192x192.png" class="avatar avatar-sm me-3">
                                            </div>
                                            <div class="d-flex flex-column justify-content-center">
                                                <h6 class="mb-0 text-xs" >Orden #{{ $orden->id }}</h6>
                                                <p class="text-xs text-secondary mb-0">{{ $orden->id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Tipo</p>
                                        <span class="badge badge-sm badge-info">{{ (int) $orden->tipo_oc === 4 ? 'Empleado' : $orden->tipo->description }}</span>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">{{ (int) $orden->tipo_oc === 4 ? 'Empleado' : 'Tercero' }}</p>
                                        <span class="text-xs text-secondary mb-0">{{ (int) $orden->tipo_oc === 4 ? ($orden->naturalInfo?->productor?->name ?? 'Sin empleado registrado') : trim(($orden->naturalInfo?->tercero?->nombre ?? '') . ' ' . ($orden->naturalInfo?->tercero?->apellido ?? '')) }}</span>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Fecha Generaci&oacute;n</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->created_at }}</p>
                                    </td>
                                    {{-- <td>
                                        <p class="text-xs font-weight-bold mb-0">Fecha Evidencias</p>
                                        @if (!$orden->evidencias->isEmpty()) <p class="text-xs text-secondary mb-0">{{ $orden->evidencias->last()->created_at }}</p> @endif
                                    </td> --}}
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Fecha env&iacute;o (producci&oacute;n)</p>
                                            <p class="text-xs text-secondary mb-0">{{ $orden->fecha_envio_produccion }}</p>
                                        </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0">Productor</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->naturalInfo->productor->name ?? 'N/A' }}</p>
                                    </td>
                                    <td colspan="2">
                                        <p class="text-xs font-weight-bold mb-0">Estado</p>
                                        <p class="text-xs text-secondary mb-0">{{ $orden->estado_oc->description }}
                                            @if ($orden->estado_oc->id == 2)
                                                <span class="badge badge-sm bg-gradient-warning">CONTROLLER</span>
                                            @elseif ($orden->estado_oc->id == 7)
                                                <span class="badge badge-sm bg-gradient-warning">TERCERO</span>
                                            @elseif ($orden->estado_oc->id == 5 && !($orden->cod_causal))
                                                <span class="badge badge-sm bg-gradient-warning">CONTABILIDAD</span>
                                            @elseif ($orden->estado_oc->id == 5 && $orden->cod_causal && !($orden->archivo_comprobante_pago))
                                                <span class="badge badge-sm bg-gradient-warning">TESORER&Iacute;A</span>
                                            @elseif ($orden->archivo_comprobante_pago)
                                                <span class="badge badge-sm bg-gradient-success">PAGADA</span>
                                            @endif
                                        </p>
                                    </td>
                                    <td class="d-flex align-items-center justify-content-center">
                                        <a class="btn bg-gradient-primary m-0 me-1 mb-1" href="{{ route('orden-natural', ['orden_id' => $orden->id]) }}" target="_blank">Ver</a>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                        <tr>
                            @php
                                $ordenesArray = $ordenes->toArray();
                                $registros_page = sizeof($ordenesArray['data']);
                                $total = $ordenesArray['total'];
                            @endphp
                            <td colspan="1" class="d-flex text-xs text-secondary mb-0">Mostrando {{ $registros_page }} registros de {{ $total }}.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mb-3 ms-2">
                {{ $ordenes->links() }}
            </div>
        </div>
    </div>
@elseif(Auth::user()->rol == 7)
    <div>
        <div class="card">
            <div class="card-header p-0 mx-3 mt-3 position-relative z-index-1">
                <div class="row">
                    <div class="col-md-12">
                        <h3 class="mb-0">Ordenes de compra</h3>
                        <p class="text-sm mb-0">Lista de ordenes de compra a proveedores naturales.</p>
                    </div>
                    {{-- <div class="col-md-4">
                        <label for="comercial">Buscar:</label>
                        <input type="text" wire:model="cod_cc" class="form-control" placeholder="Centro de costos">
                    </div> --}}
                    <div class="col-12 col-md-4 mt-2">
                        <label for="busqueda-orden-productor">Número de orden</label>
                        <input id="busqueda-orden-productor" type="text" wire:model.debounce.400ms="busquedaOrden" class="form-control" placeholder="ID o código OC">
                    </div>
                    <div class="col-12 col-md-4 mt-2">
                        <label for="nombre-tercero-productor">Nombre del tercero</label>
                        <input id="nombre-tercero-productor" type="text" wire:model.debounce.400ms="nombreTercero" class="form-control" placeholder="Nombre o apellido">
                    </div>
                    <div class="col-12 col-md-4 mt-2">
                        <label for="documento-tercero-productor">Documento del tercero</label>
                        <input id="documento-tercero-productor" type="text" wire:model.debounce.400ms="documentoTercero" class="form-control" placeholder="Número de documento">
                    </div>
                    <div class="col-12 col-md-3 mt-2">
                        <label for="anio-productor">Año:</label>
                        <select id="anio-productor" wire:model="año" class="form-control">
                            <option value="">Todos los años</option>
                            @foreach ($años as $año)
                                <option value="{{ $año->id }}">{{ $año->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3 mt-2">
                        <label for="filtro_fecha">Fecha:</label>
                        <select id="filtro_fecha" class="form-control" wire:model="fecha">
                            <option value="asc">M&aacute;s antiguos</option>
                            <option value="desc">M&aacute;s recientes</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 mt-2">
                        <label for="estado">Estados:</label>
                        <select id="estado" class="form-control" wire:model="estado">
                            <option value="">Seleccionar</option>
                            @foreach ($estados as $estado)
                                <option value="{{ $estado->id }}">{{ $estado->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3 mt-2 d-flex align-items-end">
                        <button type="button" wire:click="limpiarFiltrosProductor" class="btn btn-outline-secondary mb-0">Limpiar filtros</button>
                    </div>
                    <div class="col-12 mt-3">
                        <div class="d-flex flex-wrap gap-3">
                            <label class="d-flex align-items-center gap-2">
                                <input type="checkbox" wire:model="soloConEvidencias">
                                Con evidencias
                            </label>
                            <label class="d-flex align-items-center gap-2">
                                <input type="checkbox" wire:model="soloConContrato">
                                Con contrato firmado
                            </label>
                            <label class="d-flex align-items-center gap-2">
                                <input type="checkbox" wire:model="soloConNotificaciones">
                                Con notificaciones pendientes
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-items-center mb-0">
                    <thead>
                        <tr>
                            <th colspan="5" class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">DATOS DE PROYECTO</th>
                            <th colspan="2" class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">COMPARTIR</th>
                            <th colspan="1" class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ordenes as $key => $orden)
                            <tr>
                                <td style="width: 16rem;">
                                    <div class="d-flex px-2 py-1" title="Orden #{{ $orden->id }}">
                                        <div>
                                            <img src="https://www.bullmarketing.com.co/wp-content/uploads/2022/04/cropped-favicon-bull-192x192.png" class="avatar avatar-sm me-3">
                                        </div>
                                        <div class="d-flex flex-column justify-content-center">
                                            <h6 class="mb-0 text-xs" >Orden #{{ $orden->id }}</h6>
                                            <p class="text-xs text-secondary mb-0">{{ $orden->id }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="text-xs font-weight-bold mb-0">Tipo</p>
                                    <span class="badge badge-sm badge-info">{{ (int) $orden->tipo_oc === 4 ? 'Empleado' : $orden->tipo->description }}</span>
                                </td>
                                <td>
                                    <p class="text-xs font-weight-bold mb-0">{{ (int) $orden->tipo_oc === 4 ? 'Empleado' : 'Tercero' }}</p>
                                    <span class="text-xs text-secondary mb-0">{{ (int) $orden->tipo_oc === 4 ? ($orden->naturalInfo?->productor?->name ?? 'Sin empleado registrado') : trim(($orden->naturalInfo?->tercero?->nombre ?? '') . ' ' . ($orden->naturalInfo?->tercero?->apellido ?? '')) }}</span>
                                </td>
                                <td>
                                    <p class="text-xs font-weight-bold mb-0">Estado</p>
                                    <p class="text-xs text-secondary mb-0">{{ $orden->estado_oc->description }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-weight-bold mb-0">Fecha</p>
                                    <p class="text-xs text-secondary mb-0">{{ $orden->created_at }}</p>
                                </td>
                                <td>
                                    @if ((int) $orden->tipo_oc === 2)
                                    <a class="btn btn-success m-0 me-1 mb-1"
                                    href="https://wa.me/{{ $orden->naturalInfo->tercero->telefono ?? 'N/A'}}?text=¡Hola! Tu número de orden es: {{ $orden->id }}. Puedes seguir el estado de tu pago desde este enlace: {{ route('consulta-terceros') }}?orden={{ $orden->id }}. ¡Gracias por tus servicios y que tengas un día fabuloso! Bullmarketing.com.co"
                                    target="_blank">
                                        <i class="fa-brands fa-whatsapp"></i>
                                    </a>
                                    @endif
                                </td>
                                <td>
                                    @if ((int) $orden->tipo_oc === 2)
                                    <div x-data="init">
                                        <p class="text-xs font-weight-bold mb-0"><a href="#" @click="copyToClipboard('{{ route('consulta-terceros') }}?orden={{ $orden->id }}')">Copiar enlace</a></p>
                                    </div>
                                    @endif
                                </td>
                                <td class="d-flex align-items-center justify-content-center">
                                    <a class="btn bg-gradient-primary m-0 me-1 mb-1 position-relative" href="{{ route('orden-natural-prod', ['orden_id' => $orden->id]) }}">
                                        Ver
                                        @if ((!$orden->evidencias->isEmpty() || $orden->naturalInfo->contrato) && $orden->estado_id == 3)
                                            <span class="position-absolute top-0 start-100 translate-middle p-2 bg-danger border border-light rounded-circle">
                                                <span class="visually-hidden">New alerts</span>
                                            </span>
                                        @endif
                                    </a>
                                    @if ($orden->naturalInfo->contrato)
                                        <button type="button" class="btn bg-gradient-secondary m-0 ms-1 mb-1 position-relative" data-bs-toggle="collapse" data-bs-target="#collapse{{ $orden->naturalInfo->id }}" aria-expanded="false" aria-controls="collapse" >
                                            Consultar @if (!$orden->evidencias->isEmpty()) evidencias @else respuestas @endif

                                            @if (!$orden->evidencias->isEmpty() && $orden->estado_id == 3)
                                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                                    {{ $orden->evidencias->count() }}
                                                    <span class="visually-hidden">unread messages</span>
                                                </span>
                                            @endif
                                        </button>
                                    @endif
                                </td>
                            </tr>
                            @if ($orden->naturalInfo->contrato)
                                <tr>
                                    <td colspan="8">
                                        <div class="collapse" id="collapse{{ $orden->naturalInfo->id }}">
                                            <div class="card card-body px-3 py-0">
                                                <div class="table-responsive">
                                                    <table class="table align-items-center mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nombre</th>
                                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Cédula</th>
                                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Correo</th>
                                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tel&eacute;fono</th>
                                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Documentos</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr>
                                                                <td colspan="1">
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        {{ (int) $orden->tipo_oc === 4 ? ($orden->naturalInfo?->productor?->name ?? 'Sin empleado registrado') : trim(($orden->naturalInfo?->tercero?->nombre ?? '') . ' ' . ($orden->naturalInfo?->tercero?->apellido ?? '')) }}
                                                                    </p>
                                                                </td>
                                                                <td>
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        {{ $orden->naturalInfo->tercero->cedula }}
                                                                    </p>
                                                                </td>
                                                                <td>
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        {{ $orden->naturalInfo->tercero->correo }}
                                                                    </p>
                                                                </td>
                                                                <td>
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        {{ $orden->naturalInfo->tercero->telefono }}
                                                                    </p>
                                                                </td>
                                                                <td>
                                                                    <p class="text-xs text-secondary mb-0">
                                                                        <a href="{{ asset(str_replace('public', 'storage', $orden->naturalInfo->tercero->cert_bancaria)) }}" target="_blank">Certificaci&oacute;n Bancaria</a><br>
                                                                        <a href="{{ asset(str_replace('public', 'storage', $orden->naturalInfo->tercero->rut)) }}" target="_blank">RUT</a><br>
                                                                        <a href="{{ asset(str_replace('public', 'storage', $orden->naturalInfo->tercero->planilla_aportes)) }}" target="_blank">Planilla de Aportes</a><br>
                                                                        <a href="{{ asset(str_replace('public', 'storage', $orden->naturalInfo->contrato)) }}" target="_blank">Contrato</a><br>
                                                                        @if($orden?->archivo_orden_helisa)
                                                                            <a href="{{ asset(str_replace('public', 'storage', $orden->archivo_orden_helisa)) }}" target="_blank">Orden de compra</a><br>
                                                                        @else
                                                                            Sin Orden De Compra
                                                                        @endif
                                                                        @if($orden?->archivo_cuenta_cobro)
                                                                            <a href="{{ asset("storage/".($orden->archivo_cuenta_cobro)) }}" target="_blank">Ver cuenta de cobro</a>
                                                                        @else
                                                                            Sin archivo
                                                                        @endif
                                                                    </p>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                @if ($orden->evidencias)
                                                    <div class="table-responsive">
                                                        <table class="table align-items-center mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Fecha</th>
                                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Foto</th>
                                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Observaciones</th>
                                                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Fecha subida</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($orden->evidencias as $key => $evidencia)
                                                                    @if ($key < $orden->ordenItems->sum('cant_oc'))
                                                                        <tr>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->fecha_evidencia }}
                                                                                </p>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    <a href="{{ asset(str_replace("public", "storage", $evidencia->foto_evidencia)) }}" target="_blank">
                                                                                        <img src="{{ asset(str_replace("public", "storage", $evidencia->foto_evidencia)) }}" height="40">
                                                                                    </a>
                                                                                </p>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->observacion_evidencia }}
                                                                                </p>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->created_at }}
                                                                                </p>
                                                                            </td>
                                                                        </tr>
                                                                    @else
                                                                        <tr>
                                                                            <td class="position-relative">
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->fecha_evidencia }}
                                                                                </p>
                                                                                <span class="position-absolute top-0 start-100 translate-middle p-2 bg-danger border border-light rounded-circle">
                                                                                    <span class="visually-hidden">New alerts</span>
                                                                                </span>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    <a href="{{ asset(str_replace("public", "storage", $evidencia->foto_evidencia)) }}" target="_blank">
                                                                                        <img src="{{ asset(str_replace("public", "storage", $evidencia->foto_evidencia)) }}" height="40">
                                                                                    </a>
                                                                                </p>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->observacion_evidencia }}
                                                                                </p>
                                                                            </td>
                                                                            <td>
                                                                                <p class="text-xs text-secondary mb-0">
                                                                                    {{ $evidencia->created_at }}
                                                                                </p>
                                                                            </td>
                                                                        </tr>
                                                                    @endif
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-secondary py-4">No se encontraron órdenes con estos filtros.</td>
                            </tr>
                        @endforelse
                        <tr>
                            @php
                                $ordenesArray = $ordenes->toArray();
                                $registros_page = sizeof($ordenesArray['data']);
                                $total = $ordenesArray['total'];
                            @endphp
                            <td colspan="1" class="d-flex text-xs text-secondary mb-0">Mostrando {{ $registros_page }} registros de {{ $total }}.</td>
                            <td colspan="5" class="d-flex pt-0">{{ $ordenes->links() }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <script>
            function init() {
                return {
                    copyToClipboard(text) {
                        navigator.clipboard.writeText(text).then(() => {
                            alert('Enlace copiado');
                        }, (err) => {
                            console.error('Error al copiar el texto: ', err);
                        });
                    }
                }
            }
        </script>
    </div>
@endif
