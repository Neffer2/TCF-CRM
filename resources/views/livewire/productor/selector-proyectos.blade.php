<div class="selector-proyectos" x-data='{
    proyectos: @json($proyectos),
    buscar: "",
    orden: "recientes",
    pagina: 1,
    porPagina: 10,
    seleccionadoId: @json($proyectoId),
    get filtrados() {
        const texto = this.buscar.trim().toLocaleLowerCase();
        const lista = this.proyectos.filter(p =>
            (p.nombre + " " + (p.codigo ?? "")).toLocaleLowerCase().includes(texto)
        );
        return this.orden === "antiguos" ? lista.reverse() : lista;
    },
    get paginas() { return Math.max(1, Math.ceil(this.filtrados.length / this.porPagina)); },
    get visibles() { return this.filtrados.slice((this.pagina - 1) * this.porPagina, this.pagina * this.porPagina); },
    elegir(id) {
        if (this.seleccionadoId === id) return;
        this.$wire.seleccionarProyecto(id).then(() => { this.seleccionadoId = id; });
    }
}'>
    <style>
        .selector-proyectos .lista-proyectos { max-height: 65vh; overflow-y: auto; }
        .selector-proyectos .proyecto-opcion {
            width: 100%;
            text-align: left;
            border: 1px solid #dee2e6;
            border-radius: .75rem;
            background: #fff;
            padding: .9rem 1rem;
            color: #344054;
        }
        .selector-proyectos .proyecto-opcion:hover,
        .selector-proyectos .proyecto-opcion.activo {
            border-color: #b77912;
            background: #fff7e6;
        }
        .selector-proyectos .proyecto-opcion:focus-visible { outline: 2px solid #805500; }
        .selector-proyectos .codigo-proyecto { display: block; font-size: .75rem; color: #72500d; font-weight: 600; }
        .selector-proyectos .nombre-proyecto { display: block; font-size: .9rem; font-weight: 600; overflow-wrap: anywhere; }
        @media (max-width: 767.98px) {
            .selector-proyectos .lista-proyectos { max-height: 40vh; }
        }
    </style>
    <div class="card">
        <div class="card-body">
            <div class="mb-4">
                <h3 class="mb-1">Proyectos</h3>
                <p class="text-sm text-secondary mb-0">Selecciona un proyecto para consultar sus recursos.</p>
            </div>
            <div class="row g-4">
                <aside class="col-12 col-lg-4" wire:ignore>
                    <div class="mb-3">
                        <label for="buscar-proyecto" class="form-label">Buscar proyecto</label>
                        <input id="buscar-proyecto" type="search" class="form-control" placeholder="Nombre o centro de costos"
                            x-model="buscar" x-on:input="pagina = 1">
                    </div>
                    <div class="mb-3">
                        <label for="orden-proyectos" class="form-label">Ordenar por</label>
                        <select id="orden-proyectos" class="form-control" x-model="orden" x-on:change="pagina = 1">
                            <option value="recientes">Más recientes</option>
                            <option value="antiguos">Más antiguos</option>
                        </select>
                    </div>
                    <button type="button" class="btn btn-outline-secondary mb-3" x-show="buscar || orden !== 'recientes'"
                        x-on:click="buscar = ''; orden = 'recientes'; pagina = 1">Limpiar filtros</button>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0">Lista de proyectos</h5>
                        <span class="text-xs text-secondary" x-text="filtrados.length + ' en total'"></span>
                    </div>
                    <div class="lista-proyectos d-flex flex-column gap-2 pe-1">
                        <template x-for="proyecto in visibles" :key="proyecto.id">
                            <button type="button" class="proyecto-opcion" x-bind:class="{ activo: seleccionadoId === proyecto.id }"
                                x-bind:aria-pressed="seleccionadoId === proyecto.id" x-on:click="elegir(proyecto.id)">
                                <span class="codigo-proyecto" x-text="'Centro de costos ' + (proyecto.codigo ?? '')"></span>
                                <span class="nombre-proyecto" x-text="proyecto.nombre"></span>
                            </button>
                        </template>
                        <p class="text-sm text-secondary" x-show="filtrados.length === 0">No hay proyectos para mostrar.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-3" x-show="paginas > 1">
                        <button type="button" class="btn btn-outline-secondary mb-0" x-bind:disabled="pagina <= 1" x-on:click="pagina--">Anterior</button>
                        <span class="text-xs" x-text="pagina + ' de ' + paginas"></span>
                        <button type="button" class="btn btn-outline-secondary mb-0" x-bind:disabled="pagina >= paginas" x-on:click="pagina++">Siguiente</button>
                    </div>
                </aside>
                <section class="col-12 col-lg-8">
                    @if ($seleccionado)
                        <div class="card border shadow-none" wire:key="detalle-{{ $seleccionado['id'] }}">
                            <div class="card-header pb-0">
                                <h4 class="mb-1">{{ $seleccionado['nombre'] }}</h4>
                                <p class="text-sm text-secondary mb-0">Centro de costos: {{ $seleccionado['codigo'] }}</p>
                            </div>
                            <div class="card-body">
                                @livewire('productor.solicitar-recursos', ['id_presupuesto' => $seleccionado['id']], key('recursos-proyecto-'.$seleccionado['id']))
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</div>
