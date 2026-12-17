<h1 class="page-header">Lista de deudas
    <a class="btn btn-primary" href="#clienteModal" class="btn btn-success" data-toggle="modal" data-target="#crudModal" data-c="cliente">+ Cliente</a>
    <a class="btn btn-primary pull-right" href="#deudaModal" class="btn btn-success" data-toggle="modal" data-target="#crudModal" data-c="deuda">Agregar</a>
</h1>
<ul id="tab-list" class="nav nav-tabs">
    <!-- <li id="deudores-tab" class=""><a href="#">Deudores</a></li> -->
    <li id="agrupados-tab" class="active"><a href="#">Por Cliente</a></li>
    <li id="pagados-tab" class=""><a href="#">Pagados</a></li>
    <!-- <li id="recibos-tab" class=""><a href="#">Recibos</a></li> -->
</ul>

<!--
  *************************************************************************
  *                                                                       *
  *   TABLA PARA DEUDORES *
  *                                                                       *
  *************************************************************************
-->
<div id="deudores-content" style="display: none;">
    <table id="deudores-table" class="table table-striped table-bordered display responsive nowrap datatable">
        <a class="btn btn-primary pull-right" href="#deudaModal" class="btn btn-success" data-toggle="modal" data-target="#crudModal" data-c="deuda">Agregar</a>
        <br><br><br>

        <thead>
            <tr style="background-color: black; color:#fff">
                <th></th>
                <th>Cliente</th>
                <th>Concepto</th>
                <th>Comprobante</th>
                <th>Monto</th>
                <th>Saldo</th>
                <th>Fecha</th>
                <th>Vencimiento</th>
                <th>Venta</th>
                <th></th>
            </tr>
        </thead>

        <!-- tbody para Deudores -->
        <tbody>
            <?php
            $suma = 0;
            $saldo = 0;
            foreach ($this->model->Listar() as $r) : ?>
                <tr class="click">
                    <td>
                        <div align="center"><a class="btn btn-primary " href="#cobrarModal" class="btn btn-success" data-toggle="modal" data-target="#cobrarModal" data-id="<?php echo $r->id; ?>">Cobrar</a></div>
                    </td>
                    <!-- ... resto de las columnas de la tabla para Deudores ... -->
                    <td><a class="btn btn-default" href="#rangoModal" class="btn btn-success" data-toggle="modal" data-target="#rangoModal" data-id="<?php echo $r->id_cliente; ?>"><?php echo $r->nombre; ?></a>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($r->concepto); ?>
                        <?php
                        $id_ade_str_tbl = !empty($r->id_adelanto) ? $r->id_adelanto : (!empty($r->id_presupuesto) ? $this->presupuesto->ObtenerIdAdelanto($r->id_presupuesto) : null);
                        if (!empty($id_ade_str_tbl)) :
                            $ids_tbl = array_map('trim', explode(',', $id_ade_str_tbl));
                            $partes_tbl = array();
                            foreach ($ids_tbl as $id_a_tbl) {
                                if (!empty($id_a_tbl)) {
                                    $ade_t = $this->adelanto->Obtener($id_a_tbl);
                                    if ($ade_t) {
                                        $txt_t = 'Gs. ' . number_format($this->adelanto->MontoEnPresupuesto($ade_t, $r->id_presupuesto ?? 0), 0, ',', '.');
                                        if (!empty($ade_t->fecha)) $txt_t .= ' (' . date('d/m/Y', strtotime($ade_t->fecha)) . ')';
                                        $partes_tbl[] = $txt_t;
                                    }
                                }
                            }
                            if (!empty($partes_tbl)) :
                                foreach ($partes_tbl as $part_t) : ?>
                                    <br><span class="label label-info" style="font-size: 11px; display: inline-block; margin-top: 2px;"><i class="fa fa-hand-holding-usd"></i> Adelanto: <?php echo $part_t; ?></span>
                                <?php endforeach;
                            endif;
                        endif;
                        ?>
                    </td>
                    <td><?php echo $r->nro_comprobante ? $r->nro_comprobante : '-'; ?></td>
                    <td style="padding-right:2px" align="right"><?php echo number_format($r->monto, 0, ",", ","); ?></td>
                    <td style="padding-right:2px" align="right"><?php echo number_format($r->saldo, 0, ",", ","); ?></td>
                    <td><?php echo date("d/m/Y H:i", strtotime($r->fecha)); ?></td>
                    <td><?php echo (date("Y", strtotime($r->vencimiento)) > 2000) ? date("d/m/Y", strtotime($r->vencimiento)) : ""; ?></td>
                    <td><?php echo $r->id_venta; ?></td>
                    <?php if ($r->id_venta) : ?>
                        <td>
                            <a href="#cobrosModal" class="btn btn-success" data-toggle="modal" data-target="#cobrosModal" data-id="<?php echo $r->id; ?>">Cobros</a>
                            <a href="#detallesModal" class="btn btn-default" data-toggle="modal" data-target="#detallesModal" data-id="<?php echo $r->id_venta; ?>">Venta</a>
                        </td>
                    <?php else : ?>
                        <td>
                            <a href="#cobrosModal" class="btn btn-success" data-toggle="modal" data-target="#cobrosModal" data-id="<?php echo $r->id; ?>">Cobros</a>
                            <a class="btn btn-warning edit" href="#crudModal" class="btn btn-success" data-toggle="modal" data-target="#crudModal" data-id="<?php echo $r->id; ?>" data-c="deuda">Editar</a>
                            <!-- <a class="btn btn-danger" onclick="javascript:return confirm('¿Seguro de eliminar este registro?');" href="?c=deuda&a=Eliminar&id=<?php //echo $r->id; 
                                                                                                                                                                    ?>">Eliminar</a> -->
                        </td>
                    <?php endif ?>
                </tr>
            <?php
                $suma += $r->monto;
                $saldo += $r->saldo;
            endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background-color: #666666; color:#fff">
                <td></td>
                <td></td>
                <td></td>
                <td style="padding-right:2px" align="right">TOTAL: </td>
                <td style="padding-right:2px" align="right"><?php echo number_format($suma, 0, ".", ","); ?></td>
                <td style="padding-right:2px" align="right"><?php echo number_format($saldo, 0, ".", ","); ?></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
        </tfoot>
    </table>

</div>

<!--
  *************************************************************************
  *                                                                       *
  *   VISTA AGRUPADA POR CLIENTE *
  *                                                                       *
  *************************************************************************
-->
<div id="agrupados-content">
    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4>Buscar Cliente</h4>
                </div>
                <div class="panel-body">
                    <input type="text" id="buscar-cliente" class="form-control" placeholder="Buscar cliente...">
                    <br>
                    <div id="lista-clientes" style="max-height: 400px; overflow-y: auto;">
                        <div id="clientes-loader" style="text-align: center; padding: 50px; display: none;">
                            <i class="fa fa-spinner fa-spin fa-2x"></i>
                            <p>Cargando clientes...</p>
                        </div>
                        <div id="clientes-container">
                            <!-- Lista de clientes se carga aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4 id="cliente-seleccionado-titulo">Selecciona un cliente</h4>
                </div>
                <div class="panel-body">
                    <div id="div-obs-cliente-deuda" class="alert alert-warning" style="display: none; border-left: 5px solid #f0ad4e; font-size: 15px; margin-bottom: 15px;">
                        <i class="fa fa-exclamation-triangle"></i> <strong>Observación del Cliente:</strong> <span id="txt-obs-cliente-deuda"></span>
                    </div>

                    <div id="detalle-cliente" style="display: none;">
                        <!-- Resumen del cliente -->
                        <div class="row">
                            <div class="col-md-6">
                                <h5><strong>Total Adeudado:</strong> <span id="total-adeudado" class="text-danger">0</span></h5>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Pago Total:</label>
                                    <div class="input-group">
                                        <!-- <input type="number" id="pago-total" class="form-control" placeholder="Cantidad a pagar"> -->
                                        <span class="input-group-btn">
                                            <!-- <button class="btn btn-success" id="pagar-total" type="button">Pago Simple</button> -->
                                            <button class="btn btn-info" id="pagar-total-multiple" type="button">Múltiples Métodos</button>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>

                        <!-- Tabla de deudas del cliente -->
                        <div id="deudas-cliente-container" class="table-responsive" style="overflow-x: auto;">
                            <!-- Deudas específicas del cliente -->
                        </div>

                        <!-- Panel de pagos múltiples registrados -->
                        <div class="panel panel-warning" style="margin-top: 20px;">
                            <div class="panel-heading">
                                <h5><i class="fa fa-history"></i> Pagos Múltiples Registrados</h5>
                            </div>
                            <div class="panel-body">
                                <div id="pagos-multiples-container">
                                    <div class="text-center text-muted">
                                        <i class="fa fa-info-circle"></i> Selecciona un cliente para ver sus pagos múltiples
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contenedor de Recibos Anulados -->
                        <div class="panel panel-danger" style="margin-top: 20px;">
                            <div class="panel-heading">
                                <h5><i class="fa fa-ban"></i> Recibos Anulados</h5>
                            </div>
                            <div class="panel-body">
                                <div id="recibos-anulados-pagados-container">
                                    <div class="text-center text-muted">
                                        <i class="fa fa-info-circle"></i> Selecciona un cliente para ver sus recibos anulados
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="mensaje-seleccionar" class="text-center" style="padding: 50px;">
                        <i class="fa fa-hand-pointer-o fa-3x text-muted"></i>
                        <p class="text-muted">Selecciona un cliente de la lista para ver sus deudas</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!--
  *************************************************************************
  *                                                                       *
  *   CONTENEDOR PARA TABLA PAGADOS (CARGADA DINÁMICAMENTE) *
  *                                                                       *
  *************************************************************************
-->
<div id="pagados-content" style="display: none;">
    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4>Buscar Cliente</h4>
                </div>
                <div class="panel-body">
                    <input type="text" id="buscar-cliente-pagados" class="form-control" placeholder="Buscar cliente...">
                    <br>
                    <div id="lista-clientes-pagados" style="max-height: 400px; overflow-y: auto;">
                        <div id="clientes-pagados-loader" style="text-align: center; padding: 50px; display: none;">
                            <i class="fa fa-spinner fa-spin fa-2x"></i>
                            <p>Cargando clientes...</p>
                        </div>
                        <div id="clientes-pagados-container">
                            <!-- Lista de clientes con pagos se carga aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4 id="cliente-pagados-titulo">Selecciona un cliente</h4>
                </div>
                <div class="panel-body">
                    <div id="detalle-pagados" style="display: none;">
                        <div class="panel panel-warning" style="margin-top: 0;">
                            <div class="panel-heading">
                                <h5><i class="fa fa-history"></i> Pagos Múltiples Registrados</h5>
                            </div>
                            <div class="panel-body">
                                <div id="pagos-multiples-pagados-container">
                                    <div class="text-center text-muted">
                                        <i class="fa fa-info-circle"></i> Selecciona un cliente para ver sus pagos múltiples
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-danger" style="margin-top: 20px;">
                            <div class="panel-heading">
                                <h5><i class="fa fa-ban"></i> Recibos Anulados</h5>
                            </div>
                            <div class="panel-body">
                                <div id="recibos-anulados-pagados2-container">
                                    <div class="text-center text-muted">
                                        <i class="fa fa-info-circle"></i> Selecciona un cliente para ver sus recibos anulados
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="mensaje-seleccionar-pagados" class="text-center" style="padding: 50px;">
                        <i class="fa fa-hand-pointer-o fa-3x text-muted"></i>
                        <p class="text-muted">Selecciona un cliente de la lista para ver sus pagos</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!--
  *************************************************************************
  *                                                                       *
  *   CONTENEDOR PARA RECIBOS *
  *                                                                       *
  *************************************************************************
-->
<div id="recibos-content" style="display: none;">
    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4>Buscar Cliente para Recibos</h4>
                </div>
                <div class="panel-body">
                    <input type="text" id="buscar-cliente-recibo" class="form-control" placeholder="Buscar cliente...">
                    <br>
                    <div id="lista-clientes-recibo" style="max-height: 400px; overflow-y: auto;">
                        <div id="clientes-recibo-loader" style="text-align: center; padding: 50px; display: none;">
                            <i class="fa fa-spinner fa-spin fa-2x"></i>
                            <p>Cargando clientes...</p>
                        </div>
                        <div id="clientes-recibo-container">
                            <!-- Lista de clientes para recibos se carga aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h4 id="cliente-recibo-titulo">Selecciona un cliente</h4>
                </div>
                <div class="panel-body">
                    <div id="recibos-lista-container">
                        <div class="text-center text-muted" style="padding: 50px;">
                            <i class="fa fa-receipt fa-3x"></i>
                            <p>Selecciona un cliente para ver sus recibos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
</div>
</div>
<?php include("view/crud-modal.php"); ?>
<?php include("view/deuda/cobrar-modal.php"); ?>
<?php include("view/venta/detalles-modal.php"); ?>
<?php include("view/deuda/cobros-modal.php"); ?>
<?php include("view/deuda/rango-modal.php"); ?>

<!-- Modal para cobro específico -->
<div class="modal fade" id="cobroEspecificoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Cobro Específico</h4>
            </div>
            <div class="modal-body">
                <div id="cobro-especifico-content">
                    <!-- Contenido del formulario de cobro específico -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para pago total múltiple -->
<div class="modal fade" id="pagoTotalMultipleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Pago Total con Múltiples Métodos</h4>
            </div>
            <div class="modal-body">
                <div id="pago-total-multiple-content">
                    <!-- Contenido del formulario de pago total múltiple -->
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $('#cobrarModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var id = button.data('id');
        if (id > 0) {
            var url = "?c=deuda&a=cobrarModal&id=" + id;
        } else {
            var url = "?c=deuda&a=cobrar";
        }
        $.ajax({

            url: url,
            method: "POST",
            data: id,
            cache: false,
            contentType: false,
            processData: false,
            success: function(respuesta) {
                $("#modal-body").html(respuesta);
            }

        })
    })
</script>

<script type="text/javascript">
    $(document).ready(function() {
        var pagadosCargados = false;
        var clientesCargados = false;
        var clienteSeleccionado = null;
        var clienteSeleccionadoNombre = null;
        var clienteSeleccionadoPagados = null;
        var clienteSeleccionadoPagadosNombre = null;
        var metodosPago = []; // Variable global para almacenar métodos de pago
        var tiposCambio = {
            USD: 7500,
            RS: 1400,
            GS: 1
        }; // Variable global para tipos de cambio

        // Funciones utilitarias globales
        function formatearNumero(numero) {
            if (!numero) return '0';
            return parseFloat(numero).toLocaleString('es-PY', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        function formatearFecha(fecha) {
            if (!fecha) return 'N/A';
            var date = new Date(fecha);
            return date.toLocaleDateString('es-ES') + ' ' + date.toLocaleTimeString('es-ES', {
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function verRecibo(grupoPagoId) {
            var url = '?c=deuda&a=generarReciboPDF&grupo_pago_id=' + grupoPagoId;
            window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes,toolbar=no,menubar=no,status=no');
        }

        function verReciboDinero(grupoPagoId) {
            var url = '?c=deuda&a=generarReciboDineroPDF&grupo_pago_id=' + grupoPagoId;
            window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes,toolbar=no,menubar=no,status=no');
        }

        function cargarSiguienteNumeroRecibo($input, $checkbox) {
            if (!$input || $input.length === 0) return;
            if ($checkbox && $checkbox.length && !$checkbox.is(':checked')) {
                $input.prop('disabled', true);
                return;
            }

            // Si ya tiene valor, no lo pisamos (para respetar cambios manuales)
            var actual = ($input.val() || '').trim();
            if (actual !== '') {
                $input.prop('disabled', false);
                return;
            }

            $.ajax({
                url: '?c=deuda&a=obtenerSiguienteNumeroRecibo',
                method: 'GET',
                cache: false,
                success: function(response) {
                    try {
                        var resultado = JSON.parse(response);
                        if (resultado && resultado.success && resultado.nro_recibo) {
                            $input.val(resultado.nro_recibo);
                        }
                    } catch (e) {
                        // No bloqueamos el flujo si falla el parseo
                    }
                    $input.prop('disabled', false);
                },
                error: function() {
                    $input.prop('disabled', false);
                }
            });
        }

        function imprimirRecibo(grupoPagoId) {
            var url = '?c=deuda&a=generarReciboPDF&grupo_pago_id=' + grupoPagoId;
            var ventana = window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes,toolbar=no,menubar=no,status=no');
            // El PDF se puede imprimir directamente desde el visor del navegador
        }

        function descargarRecibo(grupoPagoId) {
            var url = '?c=deuda&a=generarReciboPDF&grupo_pago_id=' + grupoPagoId + '&download=1';
            var link = document.createElement('a');
            link.href = url;
            link.download = 'Recibo_' + grupoPagoId + '.pdf';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function generarPDFAnuladoPagados(grupoPagoId) {
            var url = '?c=deuda&a=generarReciboPDF&grupo_pago_id=' + grupoPagoId + '&anulado=1';
            window.open(url, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes,toolbar=no,menubar=no,status=no');
        }

        // Cargar métodos de pago y tipos de cambio al inicio
        cargarMetodosPago();
        cargarTiposCambio();

        // Función para cargar tipos de cambio desde la base de datos
        function cargarTiposCambio() {
            $.ajax({
                url: '?c=deuda&a=obtenerTiposCambio',
                method: 'GET',
                cache: false,
                success: function(response) {
                    var resultado = JSON.parse(response);
                    if (resultado.success) {
                        tiposCambio = resultado.tipos_cambio;
                        // Actualizar los displays de tipos de cambio en la interfaz
                        actualizarDisplayTiposCambio();
                    }
                },
                error: function() {
                    console.error('Error al cargar tipos de cambio');
                }
            });
        }

        // Función para actualizar los displays de tipos de cambio
        function actualizarDisplayTiposCambio() {
            $('#tipo-cambio-usd').text(tiposCambio.USD);
            $('#tipo-cambio-rs').text(tiposCambio.RS);
            $('#tipo-cambio-usd-modal').text(tiposCambio.USD);
            $('#tipo-cambio-rs-modal').text(tiposCambio.RS);
        }

        // Función para cargar métodos de pago desde la base de datos
        function cargarMetodosPago() {
            $.ajax({
                url: '?c=deuda&a=obtenerMetodosPago',
                method: 'GET',
                cache: false,
                success: function(response) {
                    var resultado = JSON.parse(response);
                    if (resultado.success) {
                        metodosPago = resultado.metodos;
                    } else {
                        console.error('Error al cargar métodos de pago:', resultado.message);
                        // Fallback a métodos por defecto
                        metodosPago = [{
                                id: 1,
                                metodo: 'Efectivo'
                            },
                            {
                                id: 2,
                                metodo: 'Transferencia'
                            },
                            {
                                id: 3,
                                metodo: 'Cheque'
                            },
                            {
                                id: 4,
                                metodo: 'Tarjeta'
                            }
                        ];
                    }
                },
                error: function() {
                    console.error('Error al cargar métodos de pago');
                    // Fallback a métodos por defecto
                    metodosPago = [{
                            id: 1,
                            metodo: 'Efectivo'
                        },
                        {
                            id: 2,
                            metodo: 'Transferencia'
                        },
                        {
                            id: 3,
                            metodo: 'Cheque'
                        },
                        {
                            id: 4,
                            metodo: 'Tarjeta'
                        }
                    ];
                }
            });
        }

        // ================================
        // ADELANTOS A FAVOR DEL CLIENTE (para descontar en los cobros)
        // ================================
        function htmlPanelAdelantos(sufijo) {
            return `
                <div class="panel panel-warning" id="panel-adelantos-${sufijo}" style="display:none;">
                    <div class="panel-heading">
                        <h5 style="margin:0;"><i class="fa fa-hand-holding-usd"></i> Adelantos a favor del cliente
                            <small>(marque y elija cuánto usar; puede usar solo una parte)</small>
                        </h5>
                    </div>
                    <div class="panel-body" style="max-height: 200px; overflow-y: auto; padding-top: 5px; padding-bottom: 5px;">
                        <div id="lista-adelantos-${sufijo}"></div>
                    </div>
                </div>`;
        }

        // Carga los adelantos con saldo disponible del cliente.
        // Cada uno tiene un checkbox y un "monto a usar" (puede usarse solo una parte).
        // montoObjetivo: saldo a cubrir (para precargar el monto al marcar).
        function cargarAdelantosCliente(idCliente, sufijo, onChange, montoObjetivo) {
            var $panel = $('#panel-adelantos-' + sufijo);
            var $lista = $('#lista-adelantos-' + sufijo);
            $lista.empty();
            $panel.hide();
            if (!idCliente) return;

            $.ajax({
                url: '?c=deuda&a=adelantosPendientesCliente',
                method: 'GET',
                data: { id_cliente: idCliente },
                cache: false,
                dataType: 'json',
                success: function(resp) {
                    var lista = (resp && resp.adelantos) ? resp.adelantos : [];
                    if (!lista.length) return;

                    // Más antiguos primero
                    lista.sort(function(a, b) { return parseInt(a.id) - parseInt(b.id); });

                    lista.forEach(function(a) {
                        var monto = Math.round(parseFloat(a.monto) || 0);
                        var disponible = Math.round(parseFloat(a.saldo) || 0);
                        if (disponible <= 0) return;

                        var $chk = $('<input type="checkbox" class="adelanto-chk">').val(a.id);
                        var $input = $('<input type="number" class="form-control input-sm adelanto-monto" min="1" step="1" placeholder="Monto a usar" disabled>')
                            .attr('max', disponible)
                            .attr('data-disponible', disponible);

                        var detalle = (a.fecha ? new Date(a.fecha.replace(' ', 'T')).toLocaleDateString('es-ES') : '') +
                            (a.forma_pago ? ' · ' + a.forma_pago : '') +
                            (a.descripcion ? ' · ' + a.descripcion : '');
                        var textoDisp = 'Disponible: Gs. ' + formatearNumero(disponible) +
                            (disponible < monto ? ' (de Gs. ' + formatearNumero(monto) + ')' : '');

                        var $fila = $('<div class="row adelanto-item" style="margin-bottom: 6px;">')
                            .append($('<div class="col-xs-8">').append(
                                $('<div class="checkbox" style="margin: 4px 0;">').append(
                                    $('<label>').append($chk).append(' ')
                                        .append($('<strong>').text('Adelanto #' + a.id + ' — ' + textoDisp))
                                        .append($('<br>'))
                                        .append($('<small class="text-muted">').text(detalle))
                                )
                            ))
                            .append($('<div class="col-xs-4">').append($input));
                        $lista.append($fila);

                        $chk.on('change', function() {
                            if ($(this).is(':checked')) {
                                // Precargar con lo que falta cubrir (sin pasar el disponible)
                                var usado = adelantosSeleccionados(sufijo).total;
                                var falta = Math.max(0, Math.round((typeof montoObjetivo === 'function' ? montoObjetivo() : montoObjetivo) - usado));
                                $input.prop('disabled', false).val(Math.min(disponible, falta) || '').focus();
                            } else {
                                $input.val('').prop('disabled', true);
                            }
                            onChange();
                        });
                        $input.on('input change', onChange);
                    });

                    if ($lista.children().length) $panel.show();
                }
            });
        }

        // Celda "Métodos" de la lista de pagos: métodos con dinero + adelantos usados
        function htmlMetodosPago(pago) {
            var esc = function(t) { return $('<div>').text(t || '').html(); };
            var html = '';
            if (pago.metodos_dinero) {
                html += '<small>' + esc(pago.metodos_dinero) + '</small>';
            }
            if (pago.adelantos_usados) {
                pago.adelantos_usados.split(',').forEach(function(par) {
                    var partes = par.split(':');
                    html += (html ? '<br>' : '') +
                        '<span class="label label-info" style="font-size: 11px; display: inline-block; margin-top: 2px;" title="Descontado de un adelanto a favor del cliente (no genera ingreso)">' +
                        '<i class="fa fa-hand-holding-usd"></i> Adelanto #' + esc(partes[0]) + ': Gs. ' + formatearNumero(partes[1]) + '</span>';
                });
            }
            return html || ('<small>' + pago.cantidad_metodos + ' método(s)</small>');
        }

        // Adelantos marcados: { items: [{id, monto}], total: Gs, error: texto o '' }
        function adelantosSeleccionados(sufijo) {
            var items = [];
            var total = 0;
            var error = '';
            $('#lista-adelantos-' + sufijo + ' .adelanto-item').each(function() {
                var $chk = $(this).find('.adelanto-chk');
                if (!$chk.is(':checked')) return;
                var $input = $(this).find('.adelanto-monto');
                var monto = Math.round(parseFloat($input.val()) || 0);
                var disponible = parseFloat($input.attr('data-disponible')) || 0;
                if (monto > disponible) {
                    error = 'El monto a usar del adelanto #' + $chk.val() + ' supera su disponible (Gs. ' + formatearNumero(disponible) + ').';
                }
                if (monto > 0) {
                    items.push({ id: parseInt($chk.val()), monto: monto });
                    total += monto;
                }
            });
            return { items: items, total: total, error: error };
        }

        // Función para generar opciones de métodos de pago
        function generarOpcionesMetodos(seleccionado = '') {
            var opciones = '<option value="">Método</option>';
            metodosPago.forEach(function(metodo) {
                var selected = (metodo.metodo === seleccionado) ? 'selected' : '';
                opciones += `<option value="${metodo.metodo}" ${selected}>${metodo.metodo}</option>`;
            });
            return opciones;
        }

        // Maneja el evento de clic en las pestañas
        $('#tab-list li').click(function() {
            $('#tab-list li').removeClass('active');
            $(this).addClass('active');

            if ($(this).attr('id') === 'deudores-tab') {
                $('#deudores-content').show();
                $('#agrupados-content').hide();
                $('#pagados-content').hide();
                $('#recibos-content').hide();
            } else if ($(this).attr('id') === 'agrupados-tab') {
                $('#deudores-content').hide();
                $('#agrupados-content').show();
                $('#pagados-content').hide();
                $('#recibos-content').hide();

                if (!clientesCargados) {
                    cargarListaClientes();
                }
            } else if ($(this).attr('id') === 'pagados-tab') {
                $('#deudores-content').hide();
                $('#agrupados-content').hide();
                $('#pagados-content').show();
                $('#recibos-content').hide();

                if (!pagadosCargados) {
                    cargarListaClientesPagados();
                }
            } else if ($(this).attr('id') === 'recibos-tab') {
                $('#deudores-content').hide();
                $('#agrupados-content').hide();
                $('#pagados-content').hide();
                $('#recibos-content').show();

                cargarListaClientesRecibo();
            }
        });

        // Función para cargar la lista de clientes con deudas
        function cargarListaClientes() {
            $('#clientes-loader').show();
            $('#clientes-container').empty();

            $.ajax({
                url: '?c=deuda&a=cargarClientesConDeudas',
                method: 'GET',
                cache: false,
                success: function(response) {
                    $('#clientes-loader').hide();
                    $('#clientes-container').html(response);
                    clientesCargados = true;

                    // Manejar clic en cliente
                    $('.cliente-item').click(function() {
                        var idCliente = $(this).data('id');
                        var nombreCliente = $(this).data('nombre');
                        seleccionarCliente(idCliente, nombreCliente);
                    });
                },
                error: function() {
                    $('#clientes-loader').hide();
                    $('#clientes-container').html('<div class="alert alert-danger">Error al cargar clientes.</div>');
                }
            });
        }

        // Función para seleccionar un cliente y cargar sus deudas
        function seleccionarCliente(idCliente, nombreCliente) {
            clienteSeleccionado = idCliente;
            clienteSeleccionadoNombre = nombreCliente;
            $('#cliente-seleccionado-titulo').text('Deudas de: ' + nombreCliente +' ('+ idCliente+')');
            $('#mensaje-seleccionar').hide();
            $('#detalle-cliente').show();

            // Buscar observacion del cliente
            if (idCliente > 0) {
                $.post('?c=cliente&a=Buscar', {id: idCliente}, function(data) {
                    var c = typeof data === 'string' ? JSON.parse(data) : data;
                    var obs = (c && c.observacion_cliente && $.trim(c.observacion_cliente) !== '') ? c.observacion_cliente : (c && c.observacion ? c.observacion : '');
                    if (obs && $.trim(obs) !== '') {
                        $('#txt-obs-cliente-deuda').text(obs);
                        $('#div-obs-cliente-deuda').slideDown();
                    } else {
                        $('#div-obs-cliente-deuda').slideUp();
                    }
                });
            } else {
                $('#div-obs-cliente-deuda').slideUp();
            }

            // Cargar deudas del cliente
            $.ajax({
                url: '?c=deuda&a=cargarDeudasCliente',
                method: 'GET',
                data: {
                    id_cliente: idCliente
                },
                cache: false,
                success: function(response) {
                    var data = JSON.parse(response);
                    $('#total-adeudado').text(data.total_formateado);
                    $('#deudas-cliente-container').html(data.tabla_html);

                    // Cargar pagos múltiples del cliente
                    cargarPagosMultiples(idCliente);
                },
                error: function() {
                    $('#deudas-cliente-container').html('<div class="alert alert-danger">Error al cargar deudas del cliente.</div>');
                }
            });
        }

        // ================================
        // PAGADOS (POR CLIENTE)
        // ================================
        function cargarListaClientesPagados() {
            $('#clientes-pagados-loader').show();
            $('#clientes-pagados-container').empty();

            $.ajax({
                url: '?c=deuda&a=cargarClientesConPagos',
                method: 'GET',
                cache: false,
                success: function(response) {
                    $('#clientes-pagados-loader').hide();
                    $('#clientes-pagados-container').html(response);
                    pagadosCargados = true;

                    $('.cliente-pagados-item').click(function() {
                        var idCliente = $(this).data('id');
                        var nombreCliente = $(this).data('nombre');
                        seleccionarClientePagados(idCliente, nombreCliente);
                    });
                },
                error: function() {
                    $('#clientes-pagados-loader').hide();
                    $('#clientes-pagados-container').html('<div class="alert alert-danger">Error al cargar clientes.</div>');
                }
            });
        }

        function seleccionarClientePagados(idCliente, nombreCliente) {
            clienteSeleccionadoPagados = idCliente;
            clienteSeleccionadoPagadosNombre = nombreCliente;
            $('#cliente-pagados-titulo').text('Pagos de: ' + nombreCliente + ' (' + idCliente + ')');
            $('#mensaje-seleccionar-pagados').hide();
            $('#detalle-pagados').show();

            cargarPagosMultiplesTabPagados(idCliente);
            cargarRecibosAnuladosTabPagados(idCliente);
        }

        function cargarPagosMultiplesTabPagados(idCliente) {
            $.ajax({
                url: '?c=deuda&a=listarPagosMultiples',
                method: 'GET',
                data: {
                    id_cliente: idCliente
                },
                cache: false,
                success: function(response) {
                    var data = JSON.parse(response);

                    if (data.success && data.pagos.length > 0) {
                        var html = '<div class="table-responsive">';
                        html += '<table class="table table-bordered table-striped table-condensed">';
                        html += '<thead>';
                        html += '<tr style="background-color: #f39c12; color: white;">';
                        html += '<th>Recibo N°</th>';
                        html += '<th>Fecha</th>';
                        html += '<th>Métodos</th>';
                        html += '<th>Deudas</th>';
                        html += '<th>Total</th>';
                        html += '<th>Acciones</th>';
                        html += '</tr>';
                        html += '</thead>';
                        html += '<tbody>';

                        data.pagos.forEach(function(pago) {
                            html += '<tr>';
                            html += '<td><strong>' + (pago.nro_recibo || 'N/A') + '</strong></td>';
                            html += '<td>' + new Date(pago.fecha_pago).toLocaleDateString('es-PY') + '</td>';
                            html += '<td>' + htmlMetodosPago(pago) + '</td>';
                            html += '<td><small>' + pago.deudas_afectadas.split(',').length + ' deuda(s)</small></td>';
                            html += '<td class="text-right"><strong>' + formatearNumero(pago.total_monto) + '</strong></td>';
                            html += '<td>';
                            html += '<div class="btn-group" role="group">';
                            html += '<button class="btn btn-xs btn-primary ver-recibo-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-tiene-recibo="' + (pago.nro_recibo ? 1 : 0) + '" ';
                            html += 'title="Ver recibo PDF">';
                            html += '<i class="fa fa-file-pdf-o"></i> PDF';
                            html += '</button>';
                            html += '<button class="btn btn-xs btn-danger revertir-pago-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-total="' + pago.total_monto + '" ';
                            html += 'data-adelantos="' + (pago.adelantos_usados || '') + '" ';
                            html += 'title="Revertir pago múltiple">';
                            html += '<i class="fa fa-undo"></i> Revertir';
                            html += '</button>';
                            html += '</div>';
                            html += '</td>';
                            html += '</tr>';
                        });

                        html += '</tbody>';
                        html += '</table>';
                        html += '</div>';

                        $('#pagos-multiples-pagados-container').html(html);
                    } else {
                        $('#pagos-multiples-pagados-container').html(
                            '<div class="text-center text-muted">' +
                            '<i class="fa fa-info-circle"></i> No hay pagos múltiples registrados para este cliente' +
                            '</div>'
                        );
                    }
                },
                error: function() {
                    $('#pagos-multiples-pagados-container').html(
                        '<div class="alert alert-danger">Error al cargar pagos múltiples</div>'
                    );
                }
            });
        }

        function cargarRecibosAnuladosTabPagados(idCliente) {
            $.ajax({
                url: '?c=deuda&a=obtenerRecibosAnulados',
                method: 'POST',
                data: {
                    id_cliente: idCliente
                },
                success: function(response) {
                    try {
                        var data = JSON.parse(response);
                        if (data.success) {
                            mostrarRecibosAnuladosTabPagados(data.recibos);
                        } else {
                            $('#recibos-anulados-pagados2-container').html(
                                '<div class="text-center text-muted">' +
                                '<i class="fa fa-info-circle"></i> No hay recibos anulados para este cliente' +
                                '</div>'
                            );
                        }
                    } catch (e) {
                        $('#recibos-anulados-pagados2-container').html(
                            '<div class="alert alert-warning">Error al procesar la respuesta</div>'
                        );
                    }
                },
                error: function() {
                    $('#recibos-anulados-pagados2-container').html(
                        '<div class="alert alert-danger">Error al cargar recibos anulados</div>'
                    );
                }
            });
        }

        function mostrarRecibosAnuladosTabPagados(recibos) {
            if (!recibos || recibos.length === 0) {
                $('#recibos-anulados-pagados2-container').html(
                    '<div class="text-center text-muted">' +
                    '<i class="fa fa-info-circle"></i> No hay recibos anulados para este cliente' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="table-responsive">';
            html += '<table class="table table-bordered table-striped table-condensed">';
            html += '<thead>';
            html += '<tr style="background-color: #d9534f; color: white;">';
            html += '<th>Recibo N°</th>';
            html += '<th>Fecha</th>';
            html += '<th>Total</th>';
            html += '<th>Cant. Deudas</th>';
            html += '<th>Usuario</th>';
            html += '<th>Acciones</th>';
            html += '</tr>';
            html += '</thead>';
            html += '<tbody>';

            recibos.forEach(function(recibo) {
                html += '<tr style="background-color: #f2dede;">';
                html += '<td><strong>' + (recibo.nro_recibo || 'N/A') + '</strong></td>';
                html += '<td>' + formatearFecha(recibo.fecha_recibo) + '</td>';
                html += '<td class="text-right"><strong>' + formatearNumero(recibo.total_recibo) + '</strong></td>';
                html += '<td class="text-center">' + recibo.cantidad_deudas + '</td>';
                html += '<td>' + (recibo.usuario_nombre || 'N/A') + '</td>';
                html += '<td>';
                html += '<button class="btn btn-xs btn-danger btn-pdf-anulado" data-grupo-id="' + recibo.grupo_pago_id + '" title="Ver PDF del recibo anulado">';
                html += '<i class="fa fa-file-pdf-o"></i> PDF';
                html += '</button>';
                html += '</td>';
                html += '</tr>';
            });

            html += '</tbody>';
            html += '</table>';
            html += '</div>';

            $('#recibos-anulados-pagados2-container').html(html);
        }

        // Función para cargar pagos múltiples
        function cargarPagosMultiples(idCliente) {
            $.ajax({
                url: '?c=deuda&a=listarPagosMultiples',
                method: 'GET',
                data: {
                    id_cliente: idCliente
                },
                cache: false,
                success: function(response) {
                    console.log('Respuesta pagos múltiples:', response);
                    var data = JSON.parse(response);
                    console.log('Datos parseados:', data);

                    if (data.success && data.pagos.length > 0) {
                        var html = '<div class="table-responsive">';
                        html += '<table class="table table-bordered table-striped table-condensed">';
                        html += '<thead>';
                        html += '<tr style="background-color: #f39c12; color: white;">';
                        html += '<th>Recibo N°</th>';
                        html += '<th>Fecha</th>';
                        html += '<th>Métodos</th>';
                        html += '<th>Deudas</th>';
                        html += '<th>Total</th>';
                        html += '<th>Acciones</th>';
                        html += '</tr>';
                        html += '</thead>';
                        html += '<tbody>';

                        data.pagos.forEach(function(pago) {
                            html += '<tr>';
                            html += '<td><strong>' + (pago.nro_recibo || 'N/A') + '</strong></td>';
                            html += '<td>' + new Date(pago.fecha_pago).toLocaleDateString('es-PY') + '</td>';
                            html += '<td>' + htmlMetodosPago(pago) + '</td>';
                            html += '<td><small>' + pago.deudas_afectadas.split(',').length + ' deuda(s)</small></td>';
                            html += '<td class="text-right"><strong>' + formatearNumero(pago.total_monto) + '</strong></td>';
                            html += '<td>';
                            html += '<div class="btn-group" role="group">';
                            html += '<button class="btn btn-xs btn-primary ver-recibo-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-tiene-recibo="' + (pago.nro_recibo ? 1 : 0) + '" ';
                            html += 'title="Ver recibo PDF">';
                            html += '<i class="fa fa-file-pdf-o"></i> PDF';
                            html += '</button>';
                            html += '<button class="btn btn-xs btn-danger revertir-pago-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-total="' + pago.total_monto + '" ';
                            html += 'data-adelantos="' + (pago.adelantos_usados || '') + '" ';
                            html += 'title="Revertir pago múltiple">';
                            html += '<i class="fa fa-undo"></i> Revertir';
                            html += '</button>';
                            html += '</div>';
                            html += '</td>';
                            html += '</tr>';
                        });

                        html += '</tbody>';
                        html += '</table>';
                        html += '</div>';

                        $('#pagos-multiples-container').html(html);

                        // Cargar recibos anulados después de cargar pagos múltiples
                        cargarRecibosAnuladosEnPagados(idCliente);
                    } else {
                        $('#pagos-multiples-container').html(
                            '<div class="text-center text-muted">' +
                            '<i class="fa fa-info-circle"></i> No hay pagos múltiples registrados para este cliente' +
                            '</div>'
                        );

                        // Aún así cargar recibos anulados
                        cargarRecibosAnuladosEnPagados(idCliente);
                    }
                },
                error: function() {
                    $('#pagos-multiples-container').html(
                        '<div class="alert alert-danger">Error al cargar pagos múltiples</div>'
                    );

                    // En caso de error, aún intentar cargar recibos anulados
                    cargarRecibosAnuladosEnPagados(idCliente);
                }
            });
        }

        // Manejar reversión de pagos múltiples
        $(document).on('click', '.revertir-pago-btn', function() {
            var grupoId = $(this).data('grupo-id');
            var total = $(this).data('total');

            var adelantosTxt = String($(this).data('adelantos') || '');

            var mensaje = 'Se revertirá el pago por <strong>Gs. ' + formatearNumero(total) + '</strong>.<br><br>';
            mensaje += 'Se restaurarán los saldos de las deudas afectadas.';
            if (adelantosTxt) {
                // Solo vuelve lo usado en ESTE cobro; lo usado en presupuestos/ventas no cambia
                adelantosTxt.split(',').forEach(function(par) {
                    var partes = par.split(':');
                    mensaje += '<br>Se devolverán <strong>Gs. ' + formatearNumero(partes[1]) + '</strong> al disponible del <strong>Adelanto #' + $('<div>').text(partes[0]).html() + '</strong>.';
                });
            }

            Swal.fire({
                icon: 'warning',
                title: '¿Revertir este pago?',
                html: mensaje,
                showCancelButton: true,
                confirmButtonText: 'Sí, revertir',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#d33',
                reverseButtons: true
            }).then(function(r) {
                if (!r.isConfirmed) return;
                $.ajax({
                    url: '?c=deuda&a=revertirPagoMultiple',
                    method: 'POST',
                    data: {
                        grupo_pago_id: grupoId
                    },
                    success: function(response) {
                        var resultado = JSON.parse(response);
                        if (resultado.success) {
                            Swal.fire({ icon: 'success', title: 'Pago revertido correctamente' });
                            // Recargar las deudas del cliente
                            if (clienteSeleccionado) {
                                seleccionarCliente(clienteSeleccionado, clienteSeleccionadoNombre || '');
                            }
                            // Recargar la vista de Pagados por cliente
                            if (clienteSeleccionadoPagados) {
                                seleccionarClientePagados(clienteSeleccionadoPagados, clienteSeleccionadoPagadosNombre || '');
                            }
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error', text: resultado.message });
                        }
                    },
                    error: function() {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al revertir el pago' });
                    }
                });
            });
        });

        // Manejar ver recibo desde pagos múltiples
        $(document).on('click', '.ver-recibo-btn', function() {
            var grupoId = $(this).data('grupo-id');
            var tieneRecibo = parseInt($(this).data('tiene-recibo') || 0, 10);
            if (tieneRecibo === 1) {
                verRecibo(grupoId);
            } else {
                verReciboDinero(grupoId);
            }
        });

        // Manejar imprimir recibo desde pagos múltiples
        $(document).on('click', '.imprimir-recibo-btn', function() {
            var grupoId = $(this).data('grupo-id');
            imprimirRecibo(grupoId);
        });

        // Manejar descargar recibo desde pagos múltiples
        $(document).on('click', '.descargar-recibo-btn', function() {
            var grupoId = $(this).data('grupo-id');
            descargarRecibo(grupoId);
        });

        // Búsqueda de clientes
        $('#buscar-cliente').on('keyup', function() {
            var filtro = $(this).val().toLowerCase();
            $('.cliente-item').each(function() {
                var nombre = $(this).text().toLowerCase();
                if (nombre.indexOf(filtro) > -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Búsqueda de clientes (Pagados)
        $('#buscar-cliente-pagados').on('keyup', function() {
            var filtro = $(this).val().toLowerCase();
            $('.cliente-pagados-item').each(function() {
                var nombre = $(this).text().toLowerCase();
                if (nombre.indexOf(filtro) > -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Pago total (desde el más viejo al más nuevo)
        $('#pagar-total').click(function() {
            var cantidad = parseFloat($('#pago-total').val());
            if (!cantidad || cantidad <= 0) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'Por favor ingrese una cantidad válida' });
                return;
            }

            if (!clienteSeleccionado) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'No hay cliente seleccionado' });
                return;
            }

            Swal.fire({
                icon: 'question',
                title: '¿Confirmar el pago?',
                html: 'Pago de <strong>Gs. ' + formatearNumero(cantidad) + '</strong> con método simple (Efectivo).',
                showCancelButton: true,
                confirmButtonText: 'Sí, pagar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then(function(r) {
                if (r.isConfirmed) {
                    realizarPagoTotal(clienteSeleccionado, cantidad);
                }
            });
        });

        // Pago total con múltiples métodos
        $('#pagar-total-multiple').click(function() {
            if (!clienteSeleccionado) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'No hay cliente seleccionado' });
                return;
            }

            var totalAdeudado = parseFloat($('#total-adeudado').text().replace(/\./g, ''));
            abrirModalPagoTotalMultiple(totalAdeudado);
        });

        // Función para realizar pago total
        function realizarPagoTotal(idCliente, cantidad) {
            $.ajax({
                url: '?c=deuda&a=pagoTotal',
                method: 'POST',
                data: {
                    id_cliente: idCliente,
                    cantidad: cantidad
                },
                success: function(response) {
                    var resultado = JSON.parse(response);
                    if (resultado.success) {
                        Swal.fire({ icon: 'success', title: 'Pago realizado correctamente' });
                        // Recargar las deudas del cliente
                        var nombreCliente = $('#cliente-seleccionado-titulo').text().replace('Deudas de: ', '');
                        seleccionarCliente(idCliente, nombreCliente);
                        $('#pago-total').val('');
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: resultado.message });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Error al procesar el pago' });
                }
            });
        }

        // Función para cargar la tabla de pagados
        function cargarTablaPagados() {
            $('#pagados-loader').show();
            $('#pagados-table-container').empty();

            $.ajax({
                url: '?c=deuda&a=cargarPagados',
                method: 'GET',
                cache: false,
                success: function(response) {
                    $('#pagados-loader').hide();
                    $('#pagados-table-container').html(response);
                    pagadosCargados = true;

                    if ($.fn.DataTable.isDataTable('#pagados-table')) {
                        $('#pagados-table').DataTable().destroy();
                    }
                    $('#pagados-table').DataTable({
                        responsive: true,
                        language: {
                            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json'
                        }
                    });
                },
                error: function() {
                    $('#pagados-loader').hide();
                    $('#pagados-table-container').html('<div class="alert alert-danger">Error al cargar los datos de pagados.</div>');
                }
            });
        }

        // Manejar cobro específico
        $(document).on('click', '.cobro-especifico-btn', function() {
            var idDeuda = $(this).data('id');
            var concepto = $(this).data('concepto');
            var saldo = $(this).data('saldo');
            var saldoNumerico = parseFloat(saldo.replace(/\./g, ''));

            $('#cobroEspecificoModal .modal-title').text('Cobrar: ' + concepto);

            var formulario = `
                <form id="form-cobro-especifico">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Concepto:</label>
                                <input type="text" class="form-control" value="${concepto}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Saldo pendiente:</label>
                                <input type="text" class="form-control" value="${saldo}" readonly>
                                <input type="hidden" id="saldo-numerico" value="${saldoNumerico}">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            ${htmlPanelAdelantos('esp')}
                            <div class="panel panel-success">
                                <div class="panel-heading">
                                    <h5>Métodos de Pago</h5>
                                </div>
                                <div class="panel-body">
                                    <div id="metodos-pago-container">
                                        <!-- Primer método de pago por defecto (opcional si se usan adelantos) -->
                                        <div class="metodo-pago-item" data-index="0">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <select class="form-control metodo-select">
                                                        ${generarOpcionesMetodos()}
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <select class="form-control moneda-select" required>
                                                        <option value="GS">Guaraníes</option>
                                                        <option value="USD">Dólares</option>
                                                        <option value="RS">Reales</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="number" class="form-control cantidad-input" placeholder="Cantidad" step="0.01">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger btn-sm remove-metodo" disabled>
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="row" style="margin-top: 5px;">
                                                <div class="col-md-12">
                                                    <input type="text" class="form-control observacion-input" placeholder="Observaciones (opcional)">
                                                </div>
                                            </div>
                                            <hr style="margin: 10px 0;">
                                        </div>
                                    </div>
                                    
                                    <div class="text-center">
                                        <button type="button" class="btn btn-info btn-sm" id="agregar-metodo">
                                            <i class="fa fa-plus"></i> Agregar método de pago
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="panel panel-info">
                                <div class="panel-heading">
                                    <h5>Resumen</h5>
                                </div>
                                <div class="panel-body">
                                    <table class="table table-condensed">
                                        <tr>
                                            <td><strong>Saldo pendiente:</strong></td>
                                            <td class="text-right" id="saldo-pendiente">${saldo}</td>
                                        </tr>
                                        <tr id="fila-adelantos-esp" style="display:none;">
                                            <td><strong>Adelantos a descontar:</strong></td>
                                            <td class="text-right text-info" id="adelantos-aplicar-esp">0</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total a pagar:</strong></td>
                                            <td class="text-right text-success" id="total-pagar">0</td>
                                        </tr>
                                        <tr style="border-top: 2px solid #ccc;">
                                            <td><strong>Saldo restante:</strong></td>
                                            <td class="text-right" id="saldo-restante">${saldo}</td>
                                        </tr>
                                    </table>
                                    
                                    <div id="sobrante-adelantos-esp" class="alert alert-danger" style="display:none; margin: 5px 0; padding: 6px; font-size: 12px;"></div>

                                    <div id="tipo-cambio-info" style="margin-top: 10px; font-size: 12px;">
                                        <strong>Tipos de cambio:</strong><br>
                                        USD: <span id="tipo-cambio-usd">7500</span><br>
                                        RS: <span id="tipo-cambio-rs">1400</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-right">
                        <div class="checkbox" style="float:left; margin-top: 8px;">
                            <label>
                                <input type="checkbox" id="emitir-recibo-contable-especifico" checked>
                                Emitir recibo contable
                            </label>
                        </div>
                        <div style="float:left; margin-left: 15px; width: 240px;">
                            <input type="text" class="form-control input-sm" id="nro-recibo-especifico" placeholder="Nro. Recibo (editable)">
                        </div>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success" id="btn-realizar-pago" disabled>Realizar Pago</button>
                    </div>
                </form>
            `;

            $('#cobro-especifico-content').html(formulario);
            $('#cobroEspecificoModal').modal('show');

            // Precargar nro de recibo contable (editable)
            var $chkReciboEsp = $('#emitir-recibo-contable-especifico');
            var $nroReciboEsp = $('#nro-recibo-especifico');
            $nroReciboEsp.prop('disabled', !$chkReciboEsp.is(':checked'));
            cargarSiguienteNumeroRecibo($nroReciboEsp, $chkReciboEsp);
            $chkReciboEsp.off('change.cargarRecibo').on('change.cargarRecibo', function() {
                if ($(this).is(':checked')) {
                    $nroReciboEsp.prop('disabled', false);
                    // Si estaba vacío, cargar el siguiente
                    cargarSiguienteNumeroRecibo($nroReciboEsp, $chkReciboEsp);
                } else {
                    $nroReciboEsp.val('');
                    $nroReciboEsp.prop('disabled', true);
                }
            });

            // Variables para el control de métodos de pago
            var contadorMetodos = 1;
            // Usar tipos de cambio globales (ya cargados desde la base de datos)

            // Función para calcular totales
            function calcularTotales() {
                var totalPagar = 0;
                var saldoPendiente = parseFloat($('#saldo-numerico').val());

                $('.metodo-pago-item').each(function() {
                    var cantidad = parseFloat($(this).find('.cantidad-input').val()) || 0;
                    var moneda = $(this).find('.moneda-select').val();

                    if (cantidad > 0 && moneda) {
                        // Convertir a guaraníes
                        var cantidadEnGuaranies = cantidad * tiposCambio[moneda];
                        totalPagar += cantidadEnGuaranies;
                    }
                });

                // Adelantos a favor (montos elegidos por adelanto; no generan ingreso)
                var adelantos = adelantosSeleccionados('esp');
                $('#adelantos-aplicar-esp').text(formatearNumero(adelantos.total));
                $('#fila-adelantos-esp').toggle(adelantos.items.length > 0);
                var errorAdelanto = adelantos.error;
                if (!errorAdelanto && adelantos.total > saldoPendiente) {
                    errorAdelanto = 'Lo que se usa de los adelantos supera el saldo pendiente.';
                }
                $('#sobrante-adelantos-esp').text(errorAdelanto).toggle(!!errorAdelanto);

                totalPagar += adelantos.total;

                var saldoRestante = saldoPendiente - totalPagar;

                // Actualizar displays
                $('#total-pagar').text(formatearNumero(totalPagar));
                $('#saldo-restante').text(formatearNumero(saldoRestante));

                // Cambiar color según el estado
                if (saldoRestante < 0) {
                    $('#saldo-restante').removeClass('text-success text-warning').addClass('text-danger');
                } else if (saldoRestante === 0) {
                    $('#saldo-restante').removeClass('text-danger text-warning').addClass('text-success');
                } else {
                    $('#saldo-restante').removeClass('text-danger text-success').addClass('text-warning');
                }

                // Habilitar/deshabilitar botón de pago
                $('#btn-realizar-pago').prop('disabled', totalPagar <= 0 || saldoRestante < 0 || !!errorAdelanto);
            }

            // Función para formatear números
            function formatearNumero(numero) {
                return new Intl.NumberFormat('es-PY').format(Math.round(numero));
            }

            // Cargar adelantos pendientes del cliente seleccionado
            cargarAdelantosCliente(clienteSeleccionado, 'esp', calcularTotales, function() {
                // Lo que falta cubrir con adelantos = saldo - dinero ingresado
                var dinero = 0;
                $('.metodo-pago-item').each(function() {
                    var cant = parseFloat($(this).find('.cantidad-input').val()) || 0;
                    var mon = $(this).find('.moneda-select').val();
                    if (cant > 0 && mon) dinero += cant * tiposCambio[mon];
                });
                return saldoNumerico - dinero;
            });

            // Agregar nuevo método de pago
            $('#agregar-metodo').click(function() {
                var nuevoMetodo = `
                    <div class="metodo-pago-item" data-index="${contadorMetodos}">
                        <div class="row">
                            <div class="col-md-3">
                                <select class="form-control metodo-select" required>
                                    ${generarOpcionesMetodos()}
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-control moneda-select" required>
                                    <option value="GS">Guaraníes</option>
                                    <option value="USD">Dólares</option>
                                    <option value="RS">Reales</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="number" class="form-control cantidad-input" placeholder="Cantidad" step="0.01" required>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm remove-metodo">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="row" style="margin-top: 5px;">
                            <div class="col-md-12">
                                <input type="text" class="form-control observacion-input" placeholder="Observaciones (opcional)">
                            </div>
                        </div>
                        <hr style="margin: 10px 0;">
                    </div>
                `;

                $('#metodos-pago-container').append(nuevoMetodo);
                contadorMetodos++;

                // Habilitar botones de eliminar si hay más de un método
                if ($('.metodo-pago-item').length > 1) {
                    $('.remove-metodo').prop('disabled', false);
                }
            });

            // Eliminar método de pago
            $(document).on('click', '.remove-metodo', function() {
                $(this).closest('.metodo-pago-item').remove();

                // Deshabilitar botones de eliminar si solo queda uno
                if ($('.metodo-pago-item').length === 1) {
                    $('.remove-metodo').prop('disabled', true);
                }

                calcularTotales();
            });

            // Calcular totales en tiempo real
            $(document).on('input change', '.cantidad-input, .moneda-select', function() {
                calcularTotales();
            });

            // Manejar envío del formulario
            $('#form-cobro-especifico').on('submit', function(e) {
                e.preventDefault();
                realizarCobroEspecificoMultiple(idDeuda);
            });
        });

        // Función para realizar cobro específico con múltiples métodos
        function realizarCobroEspecificoMultiple(idDeuda) {
            var metodosPago = [];
            var totalPagar = 0;
            var emitirReciboContable = $('#emitir-recibo-contable-especifico').is(':checked') ? 1 : 0;
            var nroRecibo = ($('#nro-recibo-especifico').val() || '').trim();
            var adelantos = adelantosSeleccionados('esp');
            var metodoFaltante = false;

            $('.metodo-pago-item').each(function() {
                if (!$(this).find('.metodo-select').val() && (parseFloat($(this).find('.cantidad-input').val()) || 0) > 0) {
                    metodoFaltante = true;
                }
                var metodo = $(this).find('.metodo-select').val();
                var moneda = $(this).find('.moneda-select').val();
                var cantidad = parseFloat($(this).find('.cantidad-input').val()) || 0;
                var observaciones = $(this).find('.observacion-input').val();

                if (metodo && moneda && cantidad > 0) {
                    metodosPago.push({
                        metodo: metodo,
                        moneda: moneda,
                        cantidad: cantidad,
                        observaciones: observaciones
                    });

                    // Convertir a guaraníes para el total usando tipos de cambio globales
                    totalPagar += cantidad * tiposCambio[moneda];
                }
            });

            if (metodoFaltante) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el método de pago para cada monto ingresado' });
                return;
            }

            if (metodosPago.length === 0 && adelantos.items.length === 0) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'Debe agregar al menos un método de pago válido o seleccionar un adelanto' });
                return;
            }

            $.ajax({
                url: '?c=deuda&a=cobroEspecificoMultiple',
                method: 'POST',
                data: {
                    id_deuda: idDeuda,
                    metodos_pago: JSON.stringify(metodosPago),
                    adelantos: JSON.stringify(adelantos.items),
                    total_pagar: totalPagar,
                    emitir_recibo_contable: emitirReciboContable,
                    nro_recibo: emitirReciboContable === 1 ? nroRecibo : ''
                },
                success: function(response) {
                    var resultado = JSON.parse(response);
                    if (resultado.success) {
                        Swal.fire({ icon: 'success', title: 'Pago realizado correctamente' });
                        $('#cobroEspecificoModal').modal('hide');

                        if (emitirReciboContable === 0 && resultado.grupo_pago_id) {
                            verReciboDinero(resultado.grupo_pago_id);
                        }

                        // Recargar las deudas del cliente
                        if (clienteSeleccionado) {
                            var nombreCliente = $('#cliente-seleccionado-titulo').text().replace('Deudas de: ', '');
                            seleccionarCliente(clienteSeleccionado, nombreCliente);
                        }
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: resultado.message });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Error al procesar el pago' });
                }
            });
        }

        // Función para abrir modal de pago total múltiple
        function abrirModalPagoTotalMultiple(totalAdeudado) {
            var saldoFormateado = new Intl.NumberFormat('es-PY').format(totalAdeudado);

            $('#pagoTotalMultipleModal .modal-title').text('Pago Total: ' + saldoFormateado + ' Gs');

            var formulario = `
                <form id="form-pago-total-multiple">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <strong>Total adeudado:</strong> ${saldoFormateado} Gs<br>
                                <small>Este pago se distribuirá automáticamente desde la deuda más antigua a la más reciente.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            ${htmlPanelAdelantos('tot')}
                            <div class="panel panel-success">
                                <div class="panel-heading">
                                    <h5>Métodos de Pago</h5>
                                </div>
                                <div class="panel-body">
                                    <div id="metodos-pago-total-container">
                                        <!-- Primer método de pago por defecto (opcional si se usan adelantos) -->
                                        <div class="metodo-pago-total-item" data-index="0">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <select class="form-control metodo-total-select">
                                                        ${generarOpcionesMetodos('Efectivo')}
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <select class="form-control moneda-total-select" required>
                                                        <option value="GS" selected>Guaraníes</option>
                                                        <option value="USD">Dólares</option>
                                                        <option value="RS">Reales</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input type="number" class="form-control cantidad-total-input" placeholder="Cantidad" step="0.01">
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="button" class="btn btn-danger btn-sm remove-metodo-total" disabled>
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="row" style="margin-top: 5px;">
                                                <div class="col-md-12">
                                                    <input type="text" class="form-control observacion-total-input" placeholder="Observaciones (opcional)">
                                                </div>
                                            </div>
                                            <hr style="margin: 10px 0;">
                                        </div>
                                    </div>
                                    
                                    <div class="text-center">
                                        <button type="button" class="btn btn-info btn-sm" id="agregar-metodo-total">
                                            <i class="fa fa-plus"></i> Agregar método de pago
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="panel panel-info">
                                <div class="panel-heading">
                                    <h5>Resumen</h5>
                                </div>
                                <div class="panel-body">
                                    <table class="table table-condensed">
                                        <tr>
                                            <td><strong>Total adeudado:</strong></td>
                                            <td class="text-right" id="total-adeudado-modal">${saldoFormateado}</td>
                                        </tr>
                                        <tr id="fila-adelantos-tot" style="display:none;">
                                            <td><strong>Adelantos a descontar:</strong></td>
                                            <td class="text-right text-info" id="adelantos-aplicar-tot">0</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total a pagar:</strong></td>
                                            <td class="text-right text-success" id="total-pagar-modal">0</td>
                                        </tr>
                                        <tr style="border-top: 2px solid #ccc;">
                                            <td><strong>Saldo restante:</strong></td>
                                            <td class="text-right" id="saldo-restante-modal">${saldoFormateado}</td>
                                        </tr>
                                    </table>
                                    
                                    <div id="sobrante-adelantos-tot" class="alert alert-danger" style="display:none; margin: 5px 0; padding: 6px; font-size: 12px;"></div>

                                    <div id="tipo-cambio-info-modal" style="margin-top: 10px; font-size: 12px;">
                                        <strong>Tipos de cambio:</strong><br>
                                        USD: <span id="tipo-cambio-usd-modal">7500</span><br>
                                        RS: <span id="tipo-cambio-rs-modal">1400</span>
                                    </div>
                                    
                                    <div class="alert alert-warning" style="margin-top: 10px; font-size: 12px;">
                                        <strong>Nota:</strong> Si el pago es menor al total adeudado, se aplicará desde la deuda más antigua.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-right">
                        <div class="checkbox" style="float:left; margin-top: 8px;">
                            <label>
                                <input type="checkbox" id="emitir-recibo-contable-total" checked>
                                Emitir recibo contable
                            </label>
                        </div>
                        <div style="float:left; margin-left: 15px; width: 240px;">
                            <input type="text" class="form-control input-sm" id="nro-recibo-total" placeholder="Nro. Recibo (editable)">
                        </div>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success" id="btn-realizar-pago-total" disabled>Realizar Pago Total</button>
                    </div>
                </form>
            `;

            $('#pago-total-multiple-content').html(formulario);
            $('#pagoTotalMultipleModal').modal('show');

            // Precargar nro de recibo contable (editable)
            var $chkReciboTot = $('#emitir-recibo-contable-total');
            var $nroReciboTot = $('#nro-recibo-total');
            $nroReciboTot.prop('disabled', !$chkReciboTot.is(':checked'));
            cargarSiguienteNumeroRecibo($nroReciboTot, $chkReciboTot);
            $chkReciboTot.off('change.cargarRecibo').on('change.cargarRecibo', function() {
                if ($(this).is(':checked')) {
                    $nroReciboTot.prop('disabled', false);
                    cargarSiguienteNumeroRecibo($nroReciboTot, $chkReciboTot);
                } else {
                    $nroReciboTot.val('');
                    $nroReciboTot.prop('disabled', true);
                }
            });

            // Variables para el control de métodos de pago total
            var contadorMetodosTotal = 1;
            // Usar tipos de cambio globales (ya cargados desde la base de datos)

            // Función para calcular totales del pago total
            function calcularTotalesTotal() {
                var totalPagar = 0;
                var totalAdeudadoNumerico = totalAdeudado;

                $('.metodo-pago-total-item').each(function() {
                    var cantidad = parseFloat($(this).find('.cantidad-total-input').val()) || 0;
                    var moneda = $(this).find('.moneda-total-select').val();

                    if (cantidad > 0 && moneda) {
                        var cantidadEnGuaranies = cantidad * tiposCambio[moneda];
                        totalPagar += cantidadEnGuaranies;
                    }
                });

                // Adelantos a favor (se aplican primero, desde la deuda más antigua; no generan ingreso)
                var adelantos = adelantosSeleccionados('tot');
                $('#adelantos-aplicar-tot').text(formatearNumeroTotal(adelantos.total));
                $('#fila-adelantos-tot').toggle(adelantos.items.length > 0);
                var errorAdelanto = adelantos.error;
                if (!errorAdelanto && adelantos.total > totalAdeudadoNumerico) {
                    errorAdelanto = 'Lo que se usa de los adelantos supera el total adeudado.';
                }
                $('#sobrante-adelantos-tot').text(errorAdelanto).toggle(!!errorAdelanto);

                totalPagar += adelantos.total;

                var saldoRestante = totalAdeudadoNumerico - totalPagar;

                $('#total-pagar-modal').text(formatearNumeroTotal(totalPagar));
                $('#saldo-restante-modal').text(formatearNumeroTotal(saldoRestante));

                if (saldoRestante < 0) {
                    $('#saldo-restante-modal').removeClass('text-success text-warning').addClass('text-danger');
                } else if (saldoRestante === 0) {
                    $('#saldo-restante-modal').removeClass('text-danger text-warning').addClass('text-success');
                } else {
                    $('#saldo-restante-modal').removeClass('text-danger text-success').addClass('text-warning');
                }

                $('#btn-realizar-pago-total').prop('disabled', totalPagar <= 0 || !!errorAdelanto);
            }

            function formatearNumeroTotal(numero) {
                return new Intl.NumberFormat('es-PY').format(Math.round(numero));
            }

            // Cargar adelantos pendientes del cliente seleccionado
            cargarAdelantosCliente(clienteSeleccionado, 'tot', calcularTotalesTotal, function() {
                var dinero = 0;
                $('.metodo-pago-total-item').each(function() {
                    var cant = parseFloat($(this).find('.cantidad-total-input').val()) || 0;
                    var mon = $(this).find('.moneda-total-select').val();
                    if (cant > 0 && mon) dinero += cant * tiposCambio[mon];
                });
                return totalAdeudado - dinero;
            });

            $('#agregar-metodo-total').click(function() {
                var nuevoMetodoTotal = `
                    <div class="metodo-pago-total-item" data-index="${contadorMetodosTotal}">
                        <div class="row">
                            <div class="col-md-3">
                                <select class="form-control metodo-total-select" required>
                                    ${generarOpcionesMetodos()}
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-control moneda-total-select" required>
                                    <option value="GS">Guaraníes</option>
                                    <option value="USD">Dólares</option>
                                    <option value="RS">Reales</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="number" class="form-control cantidad-total-input" placeholder="Cantidad" step="0.01" required>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm remove-metodo-total">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="row" style="margin-top: 5px;">
                            <div class="col-md-12">
                                <input type="text" class="form-control observacion-total-input" placeholder="Observaciones (opcional)">
                            </div>
                        </div>
                        <hr style="margin: 10px 0;">
                    </div>
                `;

                $('#metodos-pago-total-container').append(nuevoMetodoTotal);
                contadorMetodosTotal++;

                if ($('.metodo-pago-total-item').length > 1) {
                    $('.remove-metodo-total').prop('disabled', false);
                }
            });

            $(document).on('click', '.remove-metodo-total', function() {
                $(this).closest('.metodo-pago-total-item').remove();

                if ($('.metodo-pago-total-item').length === 1) {
                    $('.remove-metodo-total').prop('disabled', true);
                }

                calcularTotalesTotal();
            });

            $(document).on('input change', '.cantidad-total-input, .moneda-total-select', function() {
                calcularTotalesTotal();
            });

            $('#form-pago-total-multiple').on('submit', function(e) {
                e.preventDefault();
                realizarPagoTotalMultiple();
            });
        }

        function realizarPagoTotalMultiple() {
            var metodosPago = [];
            var totalPagar = 0;
            var emitirReciboContable = $('#emitir-recibo-contable-total').is(':checked') ? 1 : 0;
            var nroRecibo = ($('#nro-recibo-total').val() || '').trim();
            var adelantos = adelantosSeleccionados('tot');
            var metodoFaltante = false;

            $('.metodo-pago-total-item').each(function() {
                if (!$(this).find('.metodo-total-select').val() && (parseFloat($(this).find('.cantidad-total-input').val()) || 0) > 0) {
                    metodoFaltante = true;
                }
                var metodo = $(this).find('.metodo-total-select').val();
                var moneda = $(this).find('.moneda-total-select').val();
                var cantidad = parseFloat($(this).find('.cantidad-total-input').val()) || 0;
                var observaciones = $(this).find('.observacion-total-input').val();

                if (metodo && moneda && cantidad > 0) {
                    metodosPago.push({
                        metodo: metodo,
                        moneda: moneda,
                        cantidad: cantidad,
                        observaciones: observaciones
                    });

                    // Usar tipos de cambio globales
                    totalPagar += cantidad * tiposCambio[moneda];
                }
            });

            if (metodoFaltante) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el método de pago para cada monto ingresado' });
                return;
            }

            if (metodosPago.length === 0 && adelantos.items.length === 0) {
                Swal.fire({ icon: 'warning', title: 'Atención', text: 'Debe agregar al menos un método de pago válido o seleccionar un adelanto' });
                return;
            }

            $.ajax({
                url: '?c=deuda&a=pagoTotalMultiple',
                method: 'POST',
                data: {
                    id_cliente: clienteSeleccionado,
                    metodos_pago: JSON.stringify(metodosPago),
                    adelantos: JSON.stringify(adelantos.items),
                    total_pagar: totalPagar,
                    emitir_recibo_contable: emitirReciboContable,
                    nro_recibo: emitirReciboContable === 1 ? nroRecibo : ''
                },
                success: function(response) {
                    var resultado = JSON.parse(response);
                    if (resultado.success) {
                        Swal.fire({ icon: 'success', title: 'Pago realizado correctamente' });
                        $('#pagoTotalMultipleModal').modal('hide');

                        if (emitirReciboContable === 0 && resultado.grupo_pago_id) {
                            verReciboDinero(resultado.grupo_pago_id);
                        }

                        if (clienteSeleccionado) {
                            var nombreCliente = $('#cliente-seleccionado-titulo').text().replace('Deudas de: ', '');
                            seleccionarCliente(clienteSeleccionado, nombreCliente);
                        }
                        $('#pago-total').val('');
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: resultado.message });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Error al procesar el pago' });
                }
            });
        }

        // =====================================
        // FUNCIONES PARA MANEJO DE RECIBOS
        // =====================================

        function cargarListaClientesRecibo() {
            $('#clientes-recibo-loader').show();
            $('#clientes-recibo-container').empty();

            $.ajax({
                url: '?c=deuda&a=cargarClientesConDeudas',
                method: 'GET',
                cache: false,
                success: function(response) {
                    $('#clientes-recibo-loader').hide();
                    // Modificar el HTML para usar IDs específicos de recibo
                    var htmlModificado = response.replace(/cliente-item/g, 'cliente-recibo-item');
                    $('#clientes-recibo-container').html(htmlModificado);

                    // Manejar clic en cliente para recibos
                    $('.cliente-recibo-item').click(function() {
                        var idCliente = $(this).data('id');
                        var nombreCliente = $(this).data('nombre');
                        seleccionarClienteRecibo(idCliente, nombreCliente);
                    });
                },
                error: function() {
                    $('#clientes-recibo-loader').hide();
                    $('#clientes-recibo-container').html('<div class="alert alert-danger">Error al cargar clientes.</div>');
                }
            });
        }

        function seleccionarClienteRecibo(idCliente, nombreCliente) {
            $('#cliente-recibo-titulo').text('Recibos de: ' + nombreCliente);
            cargarRecibosCliente(idCliente);
        }

        function cargarRecibosCliente(idCliente) {
            $.post('?c=deuda&a=obtenerRecibosCliente', {
                id_cliente: idCliente
            }, function(response) {
                console.log('Respuesta recibos:', response);
                try {
                    var data = JSON.parse(response);
                    if (data.success) {
                        mostrarListaRecibos(data.recibos);
                    } else {
                        $('#recibos-lista-container').html('<div class="alert alert-danger">Error: ' + data.message + '</div>');
                    }
                } catch (e) {
                    console.error('Error al parsear respuesta:', e);
                    $('#recibos-lista-container').html('<div class="alert alert-danger">Error en la respuesta del servidor</div>');
                }
            }).fail(function() {
                $('#recibos-lista-container').html('<div class="alert alert-danger">Error de conexión al cargar recibos</div>');
            });
        }

        function mostrarListaRecibos(recibos) {
            console.log('Recibos recibidos:', recibos);

            if (!recibos || recibos.length === 0) {
                $('#recibos-lista-container').html(
                    '<div class="text-center text-muted" style="padding: 50px;">' +
                    '<i class="fa fa-receipt fa-2x"></i>' +
                    '<p>Este cliente no tiene recibos registrados</p>' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="table-responsive">' +
                '<table class="table table-striped table-bordered">' +
                '<thead>' +
                '<tr style="background-color: #5cb85c; color: white;">' +
                '<th>Fecha</th>' +
                '<th>Recibo Nº</th>' +
                '<th>Total</th>' +
                '<th>Deudas</th>' +
                '<th>Usuario</th>' +
                '<th>Acciones</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>';

            recibos.forEach(function(recibo) {
                html += '<tr>' +
                    '<td>' + formatearFecha(recibo.fecha_recibo) + '</td>' +
                    '<td>' + recibo.grupo_pago_id + '</td>' +
                    '<td class="text-right">' + formatearNumero(recibo.total_recibo) + '</td>' +
                    '<td class="text-center">' + recibo.cantidad_deudas + '</td>' +
                    '<td>' + recibo.usuario_nombre + '</td>' +
                    '<td>' +
                    '<div class="btn-group" role="group">' +
                    '<button class="btn btn-sm btn-primary" onclick="verRecibo(\'' + recibo.grupo_pago_id + '\')">' +
                    '<i class="fa fa-eye"></i> Ver PDF' +
                    '</button>' +
                    '</div>' +
                    '</td>' +
                    '</tr>';
            });

            html += '</tbody></table></div>';
            $('#recibos-lista-container').html(html);
        }

        // Función para cargar recibos anulados en la pestaña "Por Cliente"
        function cargarRecibosAnuladosEnPagados(idCliente) {
            $.ajax({
                url: '?c=deuda&a=obtenerRecibosAnulados',
                method: 'POST',
                data: {
                    id_cliente: idCliente
                },
                success: function(response) {
                    try {
                        var data = JSON.parse(response);
                        if (data.success) {
                            mostrarRecibosAnuladosPagados(data.recibos);
                        } else {
                            $('#recibos-anulados-pagados-container').html(
                                '<div class="text-center text-muted">' +
                                '<i class="fa fa-info-circle"></i> No hay recibos anulados para este cliente' +
                                '</div>'
                            );
                        }
                    } catch (e) {
                        $('#recibos-anulados-pagados-container').html(
                            '<div class="alert alert-warning">Error al procesar la respuesta</div>'
                        );
                    }
                },
                error: function() {
                    $('#recibos-anulados-pagados-container').html(
                        '<div class="alert alert-danger">Error al cargar recibos anulados</div>'
                    );
                }
            });
        }

        function mostrarRecibosAnuladosPagados(recibos) {
            if (!recibos || recibos.length === 0) {
                $('#recibos-anulados-pagados-container').html(
                    '<div class="text-center text-muted">' +
                    '<i class="fa fa-info-circle"></i> No hay recibos anulados para este cliente' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="table-responsive">';
            html += '<table class="table table-bordered table-striped table-condensed">';
            html += '<thead>';
            html += '<tr style="background-color: #d9534f; color: white;">';
            html += '<th>Recibo N°</th>';
            html += '<th>Fecha</th>';
            html += '<th>Total</th>';
            html += '<th>Cant. Deudas</th>';
            html += '<th>Usuario</th>';
            html += '<th>Acciones</th>';
            html += '</tr>';
            html += '</thead>';
            html += '<tbody>';

            recibos.forEach(function(recibo) {
                html += '<tr style="background-color: #f2dede;">';
                html += '<td><strong>' + (recibo.nro_recibo || 'N/A') + '</strong></td>';
                html += '<td>' + formatearFecha(recibo.fecha_recibo) + '</td>';
                html += '<td class="text-right"><strong>' + formatearNumero(recibo.total_recibo) + '</strong></td>';
                html += '<td class="text-center">' + recibo.cantidad_deudas + '</td>';
                html += '<td>' + (recibo.usuario_nombre || 'N/A') + '</td>';
                html += '<td>';
                html += '<button class="btn btn-xs btn-danger btn-pdf-anulado" data-grupo-id="' + recibo.grupo_pago_id + '" title="Ver PDF del recibo anulado">';
                html += '<i class="fa fa-file-pdf-o"></i> PDF';
                html += '</button>';
                html += '</td>';
                html += '</tr>';
            });

            html += '</tbody>';
            html += '</table>';
            html += '</div>';

            $('#recibos-anulados-pagados-container').html(html);
        }

        // Manejo del buscador de clientes para recibos
        $('#buscar-cliente-recibo').on('input', function() {
            var filtro = $(this).val().toLowerCase();
            $('.cliente-recibo-item').each(function() {
                var nombre = $(this).text().toLowerCase();
                if (nombre.includes(filtro)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Event listener para botones PDF de recibos anulados
        $(document).on('click', '.btn-pdf-anulado', function() {
            var grupoPagoId = $(this).data('grupo-id');
            generarPDFAnuladoPagados(grupoPagoId);
        });

        // Cargar automáticamente la lista de clientes al inicializar la página
        // ya que "Por Cliente" es la pestaña activa por defecto
        cargarListaClientes();
    });
</script>