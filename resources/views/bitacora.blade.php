@extends('layouts.carcasa')

@section('title', 'Bitácora')
@section('content')
    <div class="container-fluid px-4">
        <div class="row justify-content-center">
            <div class="col-md-12 mt-4">
                <div class="card">
                    <div class="card-header">
                        <p class="mb-0">
                            <b style="text-transform: uppercase">Bitácora de movimientos</b>
                            <br>
                            Quién hizo qué y cuándo en el sistema (solo SuperAdmin)
                        </p>
                    </div>
                    <div class="card-body">
                        {{-- Filtros --}}
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small mb-1" for="filtroUsuario">Usuario</label>
                                <select id="filtroUsuario" class="form-select form-select-sm filtro-bitacora">
                                    <option value="">Todos</option>
                                    @foreach ($usuarios as $usuario)
                                        <option value="{{ $usuario }}">{{ $usuario }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1" for="filtroModulo">Módulo</label>
                                <select id="filtroModulo" class="form-select form-select-sm filtro-bitacora">
                                    <option value="">Todos</option>
                                    @foreach ($modulos as $modulo)
                                        <option value="{{ $modulo }}">{{ $modulo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1" for="filtroAccion">Acción</label>
                                <select id="filtroAccion" class="form-select form-select-sm filtro-bitacora">
                                    <option value="">Todas</option>
                                    @foreach ($acciones as $accion)
                                        <option value="{{ $accion }}">{{ $accion }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1" for="filtroDesde">Desde</label>
                                <input type="date" id="filtroDesde" class="form-control form-control-sm filtro-bitacora">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small mb-1" for="filtroHasta">Hasta</label>
                                <input type="date" id="filtroHasta" class="form-control form-control-sm filtro-bitacora">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="button" id="limpiarFiltros" class="btn btn-sm btn-outline-secondary w-100"
                                    title="Quitar filtros">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>
                        </div>

                        <table id="tblbitacora" class="table table-striped dt-responsive nowrap border" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Módulo</th>
                                    <th>Acción</th>
                                    <th>Descripción</th>
                                    <th>Cambios</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detalle de cambios (antes → después) --}}
    <div class="modal fade" id="modalCambios" tabindex="-1" aria-labelledby="tituloCambios" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloCambios">Detalle del movimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1"><b id="cambiosAccion"></b> · <span id="cambiosDescripcion"></span></p>
                    <p class="small text-muted" id="cambiosQuien"></p>
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 30%">Campo</th>
                                <th style="width: 35%">Antes</th>
                                <th style="width: 35%">Después</th>
                            </tr>
                        </thead>
                        <tbody id="cambiosTabla"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        const idiomaBitacora = {
            "emptyTable": "No hay movimientos registrados",
            "info": "Mostrando _START_ a _END_ de _TOTAL_ movimientos",
            "infoEmpty": "Mostrando 0 a 0 de 0 movimientos",
            "infoFiltered": "(filtrado de _MAX_ en total)",
            "thousands": ",",
            "lengthMenu": "Mostrar _MENU_ movimientos",
            "loadingRecords": "Cargando...",
            "processing": "Procesando...",
            "search": "Buscar:",
            "zeroRecords": "Sin resultados encontrados",
            "paginate": {
                "first": "Primero",
                "last": "Último",
                "next": "Siguiente",
                "previous": "Anterior"
            }
        };

        // Color de la acción
        function claseAccion(accion) {
            if (/^(Registró|Inscribió|Agregó|Solicitó|Reactivó)/.test(accion)) return 'bg-success';
            if (/^(Dio de baja|Baja masiva|Eliminó|Quitó)/.test(accion)) return 'bg-danger';
            if (/^Registró pago/.test(accion)) return 'bg-success';
            if (/^(Inició|Cerró) sesión/.test(accion)) return 'bg-secondary';
            if (/^Descargó/.test(accion)) return 'bg-info text-dark';
            return 'bg-warning text-dark'; // Editó
        }

        const texto = DataTable.render.text(); // Escapa HTML de lo que capturaron los usuarios

        const tablaBitacora = $('#tblbitacora').DataTable({
            scrollX: true,
            serverSide: true,
            processing: true,
            searchDelay: 500,
            pageLength: 25,
            lengthMenu: [
                [25, 50, 100],
                [25, 50, 100]
            ],
            order: [
                [0, 'desc']
            ],
            language: idiomaBitacora,
            ajax: {
                url: '{{ route('bitacoraDatos') }}',
                data: function(d) {
                    d.usuario = $('#filtroUsuario').val();
                    d.modulo = $('#filtroModulo').val();
                    d.accion = $('#filtroAccion').val();
                    d.desde = $('#filtroDesde').val();
                    d.hasta = $('#filtroHasta').val();
                }
            },
            columns: [{
                    data: 'fecha'
                },
                {
                    data: 'usuario',
                    orderable: false,
                    render: texto
                },
                {
                    data: 'modulo',
                    orderable: false,
                    render: texto
                },
                {
                    data: 'accion',
                    orderable: false,
                    render: function(data, type) {
                        if (type !== 'display') return data;
                        return '<span class="badge ' + claseAccion(data) + '">' + $('<div>').text(data).html() + '</span>';
                    }
                },
                {
                    data: 'descripcion',
                    orderable: false,
                    render: texto
                },
                {
                    data: 'cambios',
                    orderable: false,
                    render: function(data, type) {
                        if (type !== 'display') return '';
                        if (!data || !data.length) return '<span class="text-muted">—</span>';
                        return '<button type="button" class="btn btn-sm btn-outline-primary btn-cambios" title="Ver cambios"' +
                            ' data-bs-toggle="modal" data-bs-target="#modalCambios">' +
                            '<i class="bi bi-eye"></i> ' + data.length + '</button>';
                    }
                }
            ]
        });

        // Filtros: recargar la tabla desde la primera página
        $('.filtro-bitacora').on('change', function() {
            tablaBitacora.ajax.reload();
        });
        $('#limpiarFiltros').on('click', function() {
            $('.filtro-bitacora').val('');
            tablaBitacora.ajax.reload();
        });

        // Detalle: antes → después (con .text() para no interpretar HTML capturado).
        // El modal lo abre Bootstrap con data-bs-toggle (Bootstrap viene de Vite y no existe "bootstrap" global);
        // este clic se ejecuta antes y llena el contenido.
        $('#tblbitacora').on('click', '.btn-cambios', function() {
            const fila = tablaBitacora.row($(this).closest('tr')).data();
            const vacio = '<span class="text-muted">—</span>';
            const $tabla = $('#cambiosTabla').empty();

            $('#cambiosAccion').text(fila.accion);
            $('#cambiosDescripcion').text(fila.descripcion);
            $('#cambiosQuien').text(fila.usuario + ' · ' + fila.fecha + (fila.ip ? ' · IP ' + fila.ip : ''));

            fila.cambios.forEach(function(c) {
                const $tr = $('<tr>');
                $tr.append($('<td>').text(c.campo));
                $tr.append(c.antes === null ? $('<td>').html(vacio) : $('<td>').text(c.antes));
                $tr.append(c.despues === null ? $('<td>').html(vacio) : $('<td>').text(c.despues));
                $tabla.append($tr);
            });
        });
    </script>
@endsection
