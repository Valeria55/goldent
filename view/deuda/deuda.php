<div class="deudas-ui dl-page-head">
    <div>
        <h1>Cuentas por cobrar</h1>
        <div class="dl-page-sub">Deudas pendientes, cobros y recibos por cliente</div>
    </div>
    <div class="dl-page-actions">
        <a class="btn btn-default" href="#clienteModal" data-toggle="modal" data-target="#crudModal" data-c="cliente"><span class="glyphicon glyphicon-user"></span> Nuevo cliente</a>
        <a class="btn btn-dl-primary" href="#deudaModal" data-toggle="modal" data-target="#crudModal" data-c="deuda"><span class="glyphicon glyphicon-plus"></span> Agregar deuda</a>
    </div>
</div>
<ul id="tab-list" class="nav nav-tabs dl-tabs">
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
<div class="deudas-ui" id="agrupados-content">
    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4>Clientes con deuda</h4>
                </div>
                <div class="panel-body">
                    <input type="text" id="buscar-cliente" class="form-control dl-search" placeholder="Buscar por nombre o RUC...">
                    <div id="lista-clientes" class="dl-client-list">
                        <div id="clientes-loader" style="text-align: center; padding: 50px; display: none;">
                            <p class="text-muted">Cargando clientes...</p>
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
                    <button type="button" class="btn btn-default btn-sm pull-right btn-estado-cuenta" data-origen="deudas" style="display:none; margin-top:-4px;"><span class="glyphicon glyphicon-file"></span> Estado de cuenta</button>
                    <h4 id="cliente-seleccionado-titulo">Selecciona un cliente</h4>
                </div>
                <div class="panel-body">
                    <div id="div-obs-cliente-deuda" class="alert alert-warning" style="display: none; border-left: 5px solid #f0ad4e; font-size: 15px; margin-bottom: 15px;">
                        <i class="fa fa-exclamation-triangle"></i> <strong>Observación del Cliente:</strong> <span id="txt-obs-cliente-deuda"></span>
                    </div>

                    <div id="detalle-cliente" style="display: none;">
                        <!-- Resumen del cliente -->
                        <div class="dl-summary">
                            <div class="dl-kpi">
                                <div class="dl-label">Total adeudado</div>
                                <div class="dl-kpi-value">Gs. <span id="total-adeudado">0</span></div>
                            </div>
                            <div class="dl-kpi">
                                <div class="dl-label">Vencido</div>
                                <div class="dl-kpi-value dl-kpi-danger">Gs. <span id="total-vencido">0</span></div>
                            </div>
                            <div class="dl-kpi">
                                <div class="dl-label">Facturas pendientes</div>
                                <div class="dl-kpi-value" id="cantidad-deudas">0</div>
                            </div>
                            <div class="dl-summary-actions">
                                <button class="btn btn-dl-primary" id="pagar-total-multiple" type="button">Registrar pago total</button>
                            </div>
                        </div>

                        <div class="dl-section-title">Deudas pendientes</div>

                        <!-- Tabla de deudas del cliente -->
                        <div id="deudas-cliente-container" class="table-responsive" style="overflow-x: auto;">
                            <!-- Deudas específicas del cliente -->
                        </div>

                        <!-- Panel de pagos múltiples registrados -->
                        <div class="panel panel-default dl-sub-panel">
                            <div class="panel-heading">
                                <h5>Pagos registrados</h5>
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
                        <div class="panel panel-default dl-sub-panel">
                            <div class="panel-heading">
                                <h5>Recibos anulados</h5>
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

                    <div id="mensaje-seleccionar" class="text-center dl-empty">
                        <span class="glyphicon glyphicon-user dl-empty-icon"></span>
                        <p class="text-muted">Seleccione un cliente de la lista para ver sus deudas</p>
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
<div class="deudas-ui" id="pagados-content" style="display: none;">
    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <h4>Clientes con pagos</h4>
                </div>
                <div class="panel-body">
                    <input type="text" id="buscar-cliente-pagados" class="form-control dl-search" placeholder="Buscar por nombre o RUC...">
                    <div id="lista-clientes-pagados" class="dl-client-list">
                        <div id="clientes-pagados-loader" style="text-align: center; padding: 50px; display: none;">
                            <p class="text-muted">Cargando clientes...</p>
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
                    <button type="button" class="btn btn-default btn-sm pull-right btn-estado-cuenta" data-origen="pagados" style="display:none; margin-top:-4px;"><span class="glyphicon glyphicon-file"></span> Estado de cuenta</button>
                    <h4 id="cliente-pagados-titulo">Selecciona un cliente</h4>
                </div>
                <div class="panel-body">
                    <div id="detalle-pagados" style="display: none;">
                        <div class="panel panel-default dl-sub-panel" style="margin-top: 0;">
                            <div class="panel-heading">
                                <h5>Pagos registrados</h5>
                            </div>
                            <div class="panel-body">
                                <div id="pagos-multiples-pagados-container">
                                    <div class="text-center text-muted">
                                        <i class="fa fa-info-circle"></i> Selecciona un cliente para ver sus pagos múltiples
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default dl-sub-panel">
                            <div class="panel-heading">
                                <h5>Recibos anulados</h5>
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

                    <div id="mensaje-seleccionar-pagados" class="text-center dl-empty">
                        <span class="glyphicon glyphicon-user dl-empty-icon"></span>
                        <p class="text-muted">Seleccione un cliente de la lista para ver sus pagos</p>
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
<div class="deudas-ui" id="recibos-content" style="display: none;">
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
                            <p class="text-muted">Cargando clientes...</p>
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

<!-- Estilos de la vista de deudas (listas, tablas y resumen) -->
<style>
    .deudas-ui { color: #3e4c59; }
    .dl-page-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding: 18px 0 14px; margin: 10px 0 16px; border-bottom: 1px solid #e4e8ed; }
    .dl-page-head h1 { margin: 0; font-size: 24px; font-weight: 600; color: #1f2d3d; }
    .dl-page-sub { font-size: 13px; color: #7b8794; margin-top: 4px; }
    .dl-page-actions .btn { margin-left: 6px; }
    .deudas-ui .btn-dl-primary, .dl-page-head .btn-dl-primary { background: #1f3a5f; border-color: #1f3a5f; color: #fff; }
    .deudas-ui .btn-dl-primary:hover, .deudas-ui .btn-dl-primary:focus { background: #16304f; border-color: #16304f; color: #fff; }
    .dl-tabs { border-bottom: 1px solid #e4e8ed; margin-bottom: 18px; }
    .dl-tabs > li > a { color: #616e7c; border: 0 !important; border-bottom: 2px solid transparent !important; border-radius: 0; padding: 10px 16px; font-weight: 500; }
    .dl-tabs > li > a:hover { background: transparent; color: #1f2d3d; }
    .dl-tabs > li.active > a, .dl-tabs > li.active > a:hover, .dl-tabs > li.active > a:focus { color: #1f3a5f; background: transparent; border-bottom-color: #1f3a5f !important; }

    .deudas-ui .panel { border: 1px solid #e4e8ed; border-radius: 6px; box-shadow: none; background: #fff; }
    .deudas-ui .panel > .panel-heading { background: #fff !important; background-image: none !important; color: #1f2d3d; border-bottom: 1px solid #eef1f4; border-radius: 6px 6px 0 0; padding: 12px 16px; filter: none; }
    .deudas-ui .panel > .panel-heading h4, .deudas-ui .panel > .panel-heading h5 { margin: 0; font-size: 14px; font-weight: 600; color: #1f2d3d; line-height: 22px; }
    .deudas-ui .dl-sub-panel { margin-top: 20px; }
    .deudas-ui .dl-sub-panel > .panel-heading { background: #f8fafc !important; padding: 9px 14px; }
    .deudas-ui .dl-sub-panel > .panel-heading h5 { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #616e7c; }
    .deudas-ui .dl-sub-panel > .panel-body { padding: 0; }
    .deudas-ui .dl-sub-panel > .panel-body > div > .text-center { padding: 18px; }
    .deudas-ui .dl-sub-panel .table-responsive { margin-bottom: 0; border: 0; }

    .deudas-ui .dl-search { margin-bottom: 12px; }
    .deudas-ui .dl-client-list { max-height: 520px; overflow-y: auto; margin: 0 -15px -15px; border-top: 1px solid #eef1f4; }
    .deudas-ui .cliente-item, .deudas-ui .cliente-pagados-item, .deudas-ui .cliente-recibo-item { border: 0; border-bottom: 1px solid #eef1f4; border-left: 3px solid transparent; border-radius: 0 !important; margin: 0 !important; padding: 10px 14px; transition: background .12s; }
    .deudas-ui .cliente-item:hover, .deudas-ui .cliente-pagados-item:hover, .deudas-ui .cliente-recibo-item:hover { background: #f5f7fa; }
    .deudas-ui .cliente-item.active, .deudas-ui .cliente-pagados-item.active, .deudas-ui .cliente-recibo-item.active { background: #eef3f9 !important; border-left-color: #1f3a5f; color: inherit; }
    .deudas-ui .cliente-item.active .text-muted, .deudas-ui .cliente-pagados-item.active .text-muted { color: #7b8794; }
    .deudas-ui .dl-client-name { color: #1f2d3d; font-weight: 600; }
    .deudas-ui .dl-client-amount { font-weight: 600; color: #1f2d3d; white-space: nowrap; }
    .deudas-ui .dl-client-amount.dl-debe { color: #b42318; }

    .deudas-ui .dl-summary { display: flex; align-items: center; gap: 0; border: 1px solid #e4e8ed; border-radius: 6px; background: #f8fafc; margin-bottom: 18px; }
    .deudas-ui .dl-kpi { padding: 12px 18px; border-right: 1px solid #e4e8ed; }
    .deudas-ui .dl-kpi-value { font-size: 19px; font-weight: 700; color: #1f2d3d; margin-top: 2px; white-space: nowrap; }
    .deudas-ui .dl-kpi-danger { color: #b42318; }
    .deudas-ui .dl-summary-actions { margin-left: auto; padding: 12px 18px; }
    .deudas-ui .dl-label, .deudas-ui .dl-section-title { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: #7b8794; }
    .deudas-ui .dl-section-title { margin-bottom: 8px; }

    .deudas-ui .dl-table { margin-bottom: 0; background: #fff; border: 1px solid #e4e8ed; font-size: 13px; }
    .deudas-ui .dl-sub-panel .dl-table { border: 0; }
    .deudas-ui .dl-table > thead > tr.dl-thead > th { background: #f5f7fa; color: #616e7c; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #e4e8ed; border-top: 0; padding: 9px 10px; white-space: nowrap; }
    .deudas-ui .dl-table > tbody > tr > td, .deudas-ui .dl-table > tfoot > tr > td { padding: 9px 10px; border-top: 1px solid #eef1f4; vertical-align: middle; }
    .deudas-ui .dl-table > tbody > tr:hover > td { background: #fafbfc; }
    .deudas-ui .dl-table > tfoot > tr > td { background: #f8fafc; font-weight: 700; color: #1f2d3d; border-top: 1px solid #e4e8ed; }
    .deudas-ui .dl-table .dl-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .deudas-ui .dl-table .dl-saldo { font-weight: 600; color: #1f2d3d; }
    .deudas-ui .dl-row-anulado > td { color: #9aa5b1; }
    .deudas-ui .dl-row-anulado > td strong { text-decoration: line-through; }
    .deudas-ui .dl-concepto { color: #1f2d3d; }
    .deudas-ui .dl-paciente { font-size: 12px; color: #7b8794; margin-top: 2px; white-space: normal; }

    .deudas-ui .dl-chip { display: inline-block; margin-top: 3px; padding: 1px 7px; border-radius: 3px; font-size: 11px; line-height: 17px; border: 1px solid #d9e2ec; background: #f5f7fa; color: #486581; white-space: nowrap; }
    .deudas-ui .dl-chip-info { border-color: #cfdcec; background: #eef3f9; color: #1f3a5f; }
    .deudas-ui .dl-chip-ok { border-color: #c8e6d4; background: #effaf3; color: #1e6b43; }
    .deudas-ui .dl-chip-danger { border-color: #f3c7c3; background: #fdf1f0; color: #b42318; }
    .deudas-ui .dl-btn-danger { color: #b42318; }
    .deudas-ui .dl-btn-danger:hover { color: #fff; background: #b42318; border-color: #b42318; }
    .deudas-ui .btn-group > .btn + .btn { margin-left: -1px; }
    .deudas-ui .dl-empty { padding: 60px 20px; }
    .deudas-ui .dl-empty-icon { font-size: 34px; color: #cbd2d9; margin-bottom: 10px; }
    .deudas-ui #div-obs-cliente-deuda { border: 1px solid #f5dfb0 !important; border-left: 3px solid #d69e2e !important; background: #fffbf0; color: #7a5a1c; font-size: 13px !important; border-radius: 4px; }
    @media (max-width: 991px) { .deudas-ui .dl-summary { flex-wrap: wrap; } .deudas-ui .dl-summary-actions { margin-left: 0; width: 100%; } }
</style>

<!-- Estilos de los formularios de cobro (Cobrar / Pago total) -->
<style>
    #cobroEspecificoModal .modal-content, #pagoTotalMultipleModal .modal-content { border-radius: 6px; border: 0; box-shadow: 0 10px 40px rgba(15, 30, 50, .25); }
    #cobroEspecificoModal .modal-header, #pagoTotalMultipleModal .modal-header { padding: 16px 22px; border-bottom: 1px solid #eef1f4; }
    #cobroEspecificoModal .modal-title, #pagoTotalMultipleModal .modal-title { font-size: 17px; font-weight: 600; color: #1f2d3d; }
    #cobroEspecificoModal .modal-body, #pagoTotalMultipleModal .modal-body { padding: 20px 22px; }

    .cobro-ui { color: #3e4c59; font-size: 13px; }
    .cobro-ui .cu-hero { display: flex; justify-content: space-between; align-items: center; gap: 16px; background: #f5f7fa; border: 1px solid #e4e8ed; border-radius: 6px; padding: 14px 18px; margin-bottom: 18px; }
    .cobro-ui .cu-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: #7b8794; }
    .cobro-ui .cu-hero-text { font-size: 14px; color: #1f2d3d; margin-top: 2px; }
    .cobro-ui .cu-hero-sub { font-size: 12px; color: #7b8794; margin-top: 2px; }
    .cobro-ui .cu-hero-amount { text-align: right; white-space: nowrap; }
    .cobro-ui .cu-hero-amount .cu-value { font-size: 24px; font-weight: 700; color: #1f2d3d; line-height: 1.2; }

    .cobro-ui .cu-section { border: 1px solid #e4e8ed; border-radius: 6px; background: #fff; margin-bottom: 16px; }
    .cobro-ui .cu-section-head { display: flex; justify-content: space-between; align-items: baseline; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
    .cobro-ui .cu-section-head .cu-hint { font-size: 11px; color: #9aa5b1; }
    .cobro-ui .cu-section-body { padding: 6px 14px 12px; }
    .cobro-ui .cu-cols { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: #9aa5b1; padding: 8px 0 2px; }

    .cobro-ui .form-control { height: 34px; border-radius: 4px; border-color: #d3d9e0; box-shadow: none; font-size: 13px; }
    .cobro-ui .form-control:focus { border-color: #3d5a80; box-shadow: 0 0 0 3px rgba(61, 90, 128, .12); }
    .cobro-ui .form-control[disabled] { background: #f5f7fa; }
    .cobro-ui .row-tight { margin-left: -5px; margin-right: -5px; }
    .cobro-ui .row-tight > [class*="col-"] { padding-left: 5px; padding-right: 5px; }

    .cobro-ui .cu-metodo { padding: 8px 0; border-bottom: 1px dashed #e9edf1; }
    .cobro-ui .cu-metodo:last-child { border-bottom: 0; }
    .cobro-ui .cu-obs { margin-top: 6px; height: 30px !important; font-size: 12px !important; }
    .cobro-ui .cu-remove { background: none; border: 0; color: #9aa5b1; font-size: 22px; line-height: 32px; padding: 0 6px; }
    .cobro-ui .cu-remove:hover:not([disabled]) { color: #c0392b; }
    .cobro-ui .cu-remove[disabled] { opacity: .25; cursor: not-allowed; }
    .cobro-ui .cu-add { width: 100%; margin-top: 10px; padding: 7px; background: #fff; border: 1px dashed #b8c4d2; border-radius: 4px; color: #3d5a80; font-weight: 600; font-size: 12px; }
    .cobro-ui .cu-add:hover { background: #f5f7fa; border-color: #3d5a80; }

    .cobro-ui .cu-adelanto { display: flex; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px dashed #e9edf1; }
    .cobro-ui .cu-adelanto:last-child { border-bottom: 0; }
    .cobro-ui .cu-adelanto label { flex: 1; display: flex; align-items: flex-start; gap: 10px; margin: 0; font-weight: 400; cursor: pointer; }
    .cobro-ui .cu-adelanto input[type=checkbox] { margin-top: 3px; }
    .cobro-ui .cu-ade-title { font-weight: 600; color: #1f2d3d; }
    .cobro-ui .cu-ade-disp { color: #3d5a80; font-weight: 600; }
    .cobro-ui .cu-ade-meta { font-size: 11px; color: #9aa5b1; margin-top: 1px; }
    .cobro-ui .cu-adelanto .adelanto-monto { width: 160px; }

    .cobro-ui .cu-summary { background: #f5f7fa; border: 1px solid #e4e8ed; border-radius: 6px; padding: 14px 16px; }
    .cobro-ui .cu-summary .cu-label { display: block; margin-bottom: 8px; }
    .cobro-ui .cu-sum-row { display: flex; justify-content: space-between; padding: 5px 0; color: #52606d; }
    .cobro-ui .cu-sum-row span:last-child { color: #1f2d3d; font-weight: 600; }
    .cobro-ui .cu-sum-row.cu-pagar span:last-child { color: #2e7d4f; }
    .cobro-ui .cu-sum-row.cu-adelantos span:last-child { color: #3d5a80; }
    .cobro-ui .cu-sum-total { margin-top: 8px; padding-top: 10px; border-top: 1px solid #d3d9e0; align-items: baseline; }
    .cobro-ui .cu-sum-total span:first-child { font-weight: 600; color: #1f2d3d; }
    .cobro-ui .cu-sum-total span:last-child { font-size: 20px; font-weight: 700; }
    .cobro-ui .cu-sum-total .text-success { color: #2e7d4f !important; }
    .cobro-ui .cu-sum-total .text-warning { color: #b7791f !important; }
    .cobro-ui .cu-sum-total .text-danger { color: #c0392b !important; }
    .cobro-ui .cu-note { font-size: 11px; color: #7b8794; margin-top: 12px; line-height: 1.5; }
    .cobro-ui .cu-error { margin-top: 10px; padding: 7px 10px; font-size: 12px; color: #a63a32; background: #fdf3f2; border: 1px solid #f3cfcb; border-radius: 4px; }

    .cobro-ui .cu-footer { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 4px; padding-top: 16px; border-top: 1px solid #eef1f4; }
    .cobro-ui .cu-recibo { display: flex; align-items: center; gap: 10px; }
    .cobro-ui .cu-recibo label { margin: 0; font-weight: 400; color: #52606d; white-space: nowrap; }
    .cobro-ui .cu-recibo .form-control { width: 190px; height: 30px; }
    .cobro-ui .cu-actions .btn { background-image: none; text-shadow: none; border-radius: 4px; padding: 7px 16px; font-weight: 600; }
    .cobro-ui .cu-actions .btn-default { color: #52606d; border-color: #d3d9e0; box-shadow: none; }
    .cobro-ui .btn-cu-primary { background: #1f3a5f; border-color: #1f3a5f; color: #fff; }
    .cobro-ui .btn-cu-primary:hover, .cobro-ui .btn-cu-primary:focus { background: #16304f; border-color: #16304f; color: #fff; }
    .cobro-ui .btn-cu-primary[disabled] { background: #9aa8b8; border-color: #9aa8b8; opacity: 1; }
</style>

<!-- Modal para cobro específico -->
<div class="modal fade" id="cobroEspecificoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Registrar cobro</h4>
            </div>
            <div class="modal-body">
                <div id="cobro-especifico-content">
                    <!-- Contenido del formulario de cobro específico -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Estado de cuenta del cliente (PDF) -->
<div class="modal fade" id="estadoCuentaModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document" style="width: 680px; max-width: 96%;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">Estado de cuenta del cliente</h4>
            </div>
            <div class="modal-body">
                <form id="form-estado-cuenta" class="cobro-ui" action="index.php" method="get" target="_blank">
                    <input type="hidden" name="c" value="deuda">
                    <input type="hidden" name="a" value="EstadoCuentaPDF">
                    <input type="hidden" name="id_cliente" id="ec-id-cliente">
                    <input type="hidden" name="modo" id="ec-modo" value="I">

                    <div class="cu-hero">
                        <div>
                            <div class="cu-label">Cliente</div>
                            <div class="cu-hero-text" id="ec-cliente-nombre">-</div>
                            <div class="cu-hero-sub">Extracto en PDF con encabezado de la empresa, listo para enviar.</div>
                        </div>
                    </div>

                    <div class="cu-section">
                        <div class="cu-section-head">
                            <span class="cu-label">Período</span>
                            <span class="cu-hint">El saldo anterior se calcula al inicio del período</span>
                        </div>
                        <div class="cu-section-body">
                            <div class="btn-group btn-group-sm" style="margin: 6px 0 10px;">
                                <button type="button" class="btn btn-default ec-rango" data-rango="mes">Este mes</button>
                                <button type="button" class="btn btn-default ec-rango" data-rango="mes_ant">Mes anterior</button>
                                <button type="button" class="btn btn-default ec-rango" data-rango="3m">Últimos 3 meses</button>
                                <button type="button" class="btn btn-default ec-rango" data-rango="anio">Este año</button>
                                <button type="button" class="btn btn-default ec-rango" data-rango="todo">Todo</button>
                            </div>
                            <div class="row">
                                <div class="col-sm-6">
                                    <label class="cu-label" for="ec-desde">Desde</label>
                                    <input type="date" class="form-control input-sm" name="desde" id="ec-desde">
                                </div>
                                <div class="col-sm-6">
                                    <label class="cu-label" for="ec-hasta">Hasta</label>
                                    <input type="date" class="form-control input-sm" name="hasta" id="ec-hasta">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cu-section">
                        <div class="cu-section-head">
                            <span class="cu-label">Contenido del extracto</span>
                            <span class="cu-hint">
                                <a href="#" id="ec-marcar-todo">Todo junto</a> ·
                                <a href="#" id="ec-desmarcar-todo">Ninguno</a>
                            </span>
                        </div>
                        <div class="cu-section-body">
                            <div class="row" style="margin-top: 6px;">
                                <div class="col-sm-6">
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="resumen" checked> <strong>Resumen de cuenta</strong><br><small class="text-muted">Saldo anterior, cargos, pagos y saldo final</small></label></div>
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="movimientos" checked> <strong>Movimientos del período</strong><br><small class="text-muted">Facturas y pagos con saldo acumulado</small></label></div>
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="pendientes" checked> <strong>Facturas pendientes</strong><br><small class="text-muted">Saldo por factura y días de vencimiento</small></label></div>
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="antiguedad" checked> <strong>Antigüedad de saldos</strong><br><small class="text-muted">Por vencer, 1-30, 31-60, 61-90, +90 días</small></label></div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="pagos" checked> <strong>Pagos recibidos</strong><br><small class="text-muted">Recibos del período, métodos y facturas</small></label></div>
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="adelantos" checked> <strong>Adelantos</strong><br><small class="text-muted">Monto, usado y disponible a favor</small></label></div>
                                    <div class="checkbox"><label><input type="checkbox" name="secciones[]" value="detalle"> <strong>Detalle de productos</strong><br><small class="text-muted">Ítems de las facturas pendientes</small></label></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cu-section">
                        <div class="cu-section-head">
                            <span class="cu-label">Observaciones para el cliente</span>
                            <span class="cu-hint">Opcional</span>
                        </div>
                        <div class="cu-section-body">
                            <textarea class="form-control input-sm" name="nota" id="ec-nota" rows="2" maxlength="600" style="margin-top: 6px;" placeholder="Ej.: Favor regularizar las facturas vencidas antes del 30/12."></textarea>
                        </div>
                    </div>

                    <div class="cu-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <div>
                            <button type="button" class="btn btn-default" id="ec-descargar"><span class="glyphicon glyphicon-download-alt"></span> Descargar PDF</button>
                            <button type="button" class="btn btn-cu-primary" id="ec-ver"><span class="glyphicon glyphicon-eye-open"></span> Ver PDF</button>
                        </div>
                    </div>
                </form>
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
                <h4 class="modal-title">Registrar pago total</h4>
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
                <div class="cu-section" id="panel-adelantos-${sufijo}" style="display:none;">
                    <div class="cu-section-head">
                        <span class="cu-label">Adelantos a favor del cliente</span>
                        <span class="cu-hint">Puede usar el total o solo una parte</span>
                    </div>
                    <div class="cu-section-body" style="max-height: 210px; overflow-y: auto;">
                        <div id="lista-adelantos-${sufijo}"></div>
                    </div>
                </div>`;
        }

        // Fila de método de pago. t = '' (cobro de una deuda) o '-total' (pago total): define las clases que usa el JS.
        function htmlFilaMetodo(t, indice, seleccionado, removible) {
            return `
                <div class="cu-metodo metodo-pago${t}-item" data-index="${indice}">
                    <div class="row row-tight">
                        <div class="col-sm-4">
                            <select class="form-control metodo${t}-select">
                                ${generarOpcionesMetodos(seleccionado || '')}
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <select class="form-control moneda${t}-select">
                                <option value="GS" selected>Guaraníes</option>
                                <option value="USD">Dólares</option>
                                <option value="RS">Reales</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <input type="number" class="form-control text-right cantidad${t}-input" placeholder="0" step="0.01" min="0">
                        </div>
                        <div class="col-sm-1 text-center">
                            <button type="button" class="cu-remove remove-metodo${t}" title="Quitar" ${removible ? '' : 'disabled'}>&times;</button>
                        </div>
                    </div>
                    <input type="text" class="form-control cu-obs observacion${t}-input" placeholder="Observación (opcional)">
                </div>`;
        }

        // Encabezado de columnas de los métodos de pago
        function htmlColumnasMetodo() {
            return `
                <div class="row row-tight cu-cols">
                    <div class="col-sm-4">Método</div>
                    <div class="col-sm-3">Moneda</div>
                    <div class="col-sm-4 text-right">Monto</div>
                    <div class="col-sm-1"></div>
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
                        var $input = $('<input type="number" class="form-control text-right adelanto-monto" min="1" step="1" placeholder="Monto a usar" disabled>')
                            .attr('max', disponible)
                            .attr('data-disponible', disponible);

                        var detalle = (a.fecha ? new Date(a.fecha.replace(' ', 'T')).toLocaleDateString('es-ES') : '') +
                            (a.forma_pago ? ' · ' + a.forma_pago : '') +
                            (a.descripcion ? ' · ' + a.descripcion : '');

                        var $fila = $('<div class="cu-adelanto adelanto-item">')
                            .append(
                                $('<label>').append($chk).append(
                                    $('<div>')
                                        .append($('<div>')
                                            .append($('<span class="cu-ade-title">').text('Adelanto #' + a.id))
                                            .append(' · ')
                                            .append($('<span class="cu-ade-disp">').text('Disponible Gs. ' + formatearNumero(disponible)))
                                            .append(disponible < monto ? $('<span class="cu-ade-meta">').text(' de Gs. ' + formatearNumero(monto)) : ''))
                                        .append($('<div class="cu-ade-meta">').text(detalle))
                                )
                            )
                            .append($input);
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
                        '<span class="dl-chip dl-chip-info" title="Descontado de un adelanto a favor del cliente (no genera ingreso)">' +
                        'Adelanto #' + esc(partes[0]) + ': Gs. ' + formatearNumero(partes[1]) + '</span>';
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

        // ===== Estado de cuenta (extracto PDF) =====
        function ecFormato(d) {
            var m = ('0' + (d.getMonth() + 1)).slice(-2), dd = ('0' + d.getDate()).slice(-2);
            return d.getFullYear() + '-' + m + '-' + dd;
        }

        function ecAplicarRango(rango) {
            var hoy = new Date(), desde = '', hasta = ecFormato(hoy);
            if (rango === 'mes') {
                desde = ecFormato(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
            } else if (rango === 'mes_ant') {
                desde = ecFormato(new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1));
                hasta = ecFormato(new Date(hoy.getFullYear(), hoy.getMonth(), 0));
            } else if (rango === '3m') {
                desde = ecFormato(new Date(hoy.getFullYear(), hoy.getMonth() - 2, 1));
            } else if (rango === 'anio') {
                desde = ecFormato(new Date(hoy.getFullYear(), 0, 1));
            } else {
                hasta = '';
            }
            $('#ec-desde').val(desde);
            $('#ec-hasta').val(hasta);
            $('.ec-rango').removeClass('active');
            $('.ec-rango[data-rango="' + rango + '"]').addClass('active');
        }

        $(document).on('click', '.btn-estado-cuenta', function() {
            var pagados = $(this).data('origen') === 'pagados';
            var id = pagados ? clienteSeleccionadoPagados : clienteSeleccionado;
            var nombre = pagados ? clienteSeleccionadoPagadosNombre : clienteSeleccionadoNombre;
            if (!id) {
                Swal.fire({ icon: 'warning', title: 'Seleccione un cliente', text: 'Elija un cliente para generar su estado de cuenta.' });
                return;
            }
            $('#ec-id-cliente').val(id);
            $('#ec-cliente-nombre').text((nombre || 'Cliente') + ' (' + id + ')');
            if (!$('#ec-desde').val() && !$('#ec-hasta').val()) {
                ecAplicarRango('todo');
            }
            $('#estadoCuentaModal').modal('show');
        });

        $(document).on('click', '.ec-rango', function() {
            ecAplicarRango($(this).data('rango'));
        });

        $(document).on('change', '#ec-desde, #ec-hasta', function() {
            $('.ec-rango').removeClass('active');
        });

        $('#ec-marcar-todo').on('click', function(e) {
            e.preventDefault();
            $('#form-estado-cuenta input[name="secciones[]"]').prop('checked', true);
        });

        $('#ec-desmarcar-todo').on('click', function(e) {
            e.preventDefault();
            $('#form-estado-cuenta input[name="secciones[]"]').prop('checked', false);
        });

        function ecGenerar(modo) {
            if (!$('#form-estado-cuenta input[name="secciones[]"]:checked').length) {
                Swal.fire({ icon: 'warning', title: 'Sin contenido', text: 'Marque al menos una sección para incluir en el estado de cuenta.' });
                return;
            }
            var desde = $('#ec-desde').val(), hasta = $('#ec-hasta').val();
            if (desde && hasta && desde > hasta) {
                Swal.fire({ icon: 'warning', title: 'Período inválido', text: 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".' });
                return;
            }
            $('#ec-modo').val(modo);
            var form = document.getElementById('form-estado-cuenta');
            form.target = modo === 'I' ? '_blank' : '_self';
            form.submit();
        }

        $('#ec-ver').on('click', function() { ecGenerar('I'); });
        $('#ec-descargar').on('click', function() { ecGenerar('D'); });

        // Función para seleccionar un cliente y cargar sus deudas
        function seleccionarCliente(idCliente, nombreCliente) {
            clienteSeleccionado = idCliente;
            clienteSeleccionadoNombre = nombreCliente;
            $('#cliente-seleccionado-titulo').text('Deudas de: ' + nombreCliente +' ('+ idCliente+')');
            $('.btn-estado-cuenta[data-origen="deudas"]').show();
            $('.cliente-item').removeClass('active').filter('[data-id="' + idCliente + '"]').addClass('active');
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
                    $('#total-vencido').text(data.vencido_formateado || '0');
                    $('#cantidad-deudas').text(data.cantidad || 0);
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
            $('.btn-estado-cuenta[data-origen="pagados"]').show();
            $('.cliente-pagados-item').removeClass('active').filter('[data-id="' + idCliente + '"]').addClass('active');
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
                        html += '<table class="table dl-table">';
                        html += '<thead>';
                        html += '<tr class="dl-thead">';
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
                            html += '<button class="btn btn-xs btn-default ver-recibo-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-tiene-recibo="' + (pago.nro_recibo ? 1 : 0) + '" ';
                            html += 'title="Ver recibo PDF">';
                            html += 'Ver PDF';
                            html += '</button>';
                            html += '<button class="btn btn-xs btn-default dl-btn-danger revertir-pago-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-total="' + pago.total_monto + '" ';
                            html += 'data-adelantos="' + (pago.adelantos_usados || '') + '" ';
                            html += 'title="Revertir pago múltiple">';
                            html += 'Revertir';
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
                            'No hay pagos múltiples registrados para este cliente' +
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
                                'No hay recibos anulados para este cliente' +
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
                    'No hay recibos anulados para este cliente' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="table-responsive">';
            html += '<table class="table dl-table">';
            html += '<thead>';
            html += '<tr class="dl-thead">';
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
                html += '<tr class="dl-row-anulado">';
                html += '<td><strong>' + (recibo.nro_recibo || 'N/A') + '</strong></td>';
                html += '<td>' + formatearFecha(recibo.fecha_recibo) + '</td>';
                html += '<td class="text-right"><strong>' + formatearNumero(recibo.total_recibo) + '</strong></td>';
                html += '<td class="text-center">' + recibo.cantidad_deudas + '</td>';
                html += '<td>' + (recibo.usuario_nombre || 'N/A') + '</td>';
                html += '<td>';
                html += '<button class="btn btn-xs btn-default btn-pdf-anulado" data-grupo-id="' + recibo.grupo_pago_id + '" title="Ver PDF del recibo anulado">';
                html += 'Ver PDF';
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
                        html += '<table class="table dl-table">';
                        html += '<thead>';
                        html += '<tr class="dl-thead">';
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
                            html += '<button class="btn btn-xs btn-default ver-recibo-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-tiene-recibo="' + (pago.nro_recibo ? 1 : 0) + '" ';
                            html += 'title="Ver recibo PDF">';
                            html += 'Ver PDF';
                            html += '</button>';
                            html += '<button class="btn btn-xs btn-default dl-btn-danger revertir-pago-btn" ';
                            html += 'data-grupo-id="' + pago.grupo_id + '" ';
                            html += 'data-total="' + pago.total_monto + '" ';
                            html += 'data-adelantos="' + (pago.adelantos_usados || '') + '" ';
                            html += 'title="Revertir pago múltiple">';
                            html += 'Revertir';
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
                            'No hay pagos múltiples registrados para este cliente' +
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

            $('#cobroEspecificoModal .modal-title').text('Registrar cobro');

            var formulario = `
                <form id="form-cobro-especifico" class="cobro-ui">
                    <input type="hidden" id="saldo-numerico" value="${saldoNumerico}">

                    <div class="cu-hero">
                        <div>
                            <div class="cu-label">Concepto</div>
                            <div class="cu-hero-text">${$('<div>').text(concepto).html()}</div>
                        </div>
                        <div class="cu-hero-amount">
                            <div class="cu-label">Saldo pendiente</div>
                            <div class="cu-value">Gs. ${saldo}</div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            ${htmlPanelAdelantos('esp')}

                            <div class="cu-section">
                                <div class="cu-section-head">
                                    <span class="cu-label">Métodos de pago</span>
                                    <span class="cu-hint">Opcional si se cubre con adelantos</span>
                                </div>
                                <div class="cu-section-body">
                                    ${htmlColumnasMetodo()}
                                    <div id="metodos-pago-container">
                                        ${htmlFilaMetodo('', 0, '', false)}
                                    </div>
                                    <button type="button" class="cu-add" id="agregar-metodo">+ Agregar otro método de pago</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="cu-summary">
                                <span class="cu-label">Resumen</span>
                                <div class="cu-sum-row"><span>Saldo pendiente</span><span id="saldo-pendiente">${saldo}</span></div>
                                <div class="cu-sum-row cu-adelantos" id="fila-adelantos-esp" style="display:none;"><span>Desde adelantos</span><span id="adelantos-aplicar-esp">0</span></div>
                                <div class="cu-sum-row cu-pagar"><span>Total a aplicar</span><span id="total-pagar">0</span></div>
                                <div class="cu-sum-row cu-sum-total"><span>Saldo restante</span><span id="saldo-restante">${saldo}</span></div>

                                <div id="sobrante-adelantos-esp" class="cu-error" style="display:none;"></div>

                                <div class="cu-note" id="tipo-cambio-info">
                                    Tipo de cambio: USD <span id="tipo-cambio-usd">7500</span> · R$ <span id="tipo-cambio-rs">1400</span><br>
                                    Los adelantos se descuentan del saldo sin generar un ingreso nuevo.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cu-footer">
                        <div class="cu-recibo">
                            <label><input type="checkbox" id="emitir-recibo-contable-especifico" checked> Emitir recibo contable</label>
                            <input type="text" class="form-control" id="nro-recibo-especifico" placeholder="Nro. de recibo">
                        </div>
                        <div class="cu-actions">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-cu-primary" id="btn-realizar-pago" disabled>Registrar cobro</button>
                        </div>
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
                var nuevoMetodo = htmlFilaMetodo('', contadorMetodos, '', true);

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

            $('#pagoTotalMultipleModal .modal-title').text('Registrar pago total');

            var formulario = `
                <form id="form-pago-total-multiple" class="cobro-ui">
                    <div class="cu-hero">
                        <div>
                            <div class="cu-label">Pago total del cliente</div>
                            <div class="cu-hero-text">${$('<div>').text(clienteSeleccionadoNombre || '').html()}</div>
                            <div class="cu-hero-sub">Se aplica desde la deuda más antigua a la más reciente.</div>
                        </div>
                        <div class="cu-hero-amount">
                            <div class="cu-label">Total adeudado</div>
                            <div class="cu-value">Gs. ${saldoFormateado}</div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            ${htmlPanelAdelantos('tot')}

                            <div class="cu-section">
                                <div class="cu-section-head">
                                    <span class="cu-label">Métodos de pago</span>
                                    <span class="cu-hint">Opcional si se cubre con adelantos</span>
                                </div>
                                <div class="cu-section-body">
                                    ${htmlColumnasMetodo()}
                                    <div id="metodos-pago-total-container">
                                        ${htmlFilaMetodo('-total', 0, 'Efectivo', false)}
                                    </div>
                                    <button type="button" class="cu-add" id="agregar-metodo-total">+ Agregar otro método de pago</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="cu-summary">
                                <span class="cu-label">Resumen</span>
                                <div class="cu-sum-row"><span>Total adeudado</span><span id="total-adeudado-modal">${saldoFormateado}</span></div>
                                <div class="cu-sum-row cu-adelantos" id="fila-adelantos-tot" style="display:none;"><span>Desde adelantos</span><span id="adelantos-aplicar-tot">0</span></div>
                                <div class="cu-sum-row cu-pagar"><span>Total a aplicar</span><span id="total-pagar-modal">0</span></div>
                                <div class="cu-sum-row cu-sum-total"><span>Saldo restante</span><span id="saldo-restante-modal">${saldoFormateado}</span></div>

                                <div id="sobrante-adelantos-tot" class="cu-error" style="display:none;"></div>

                                <div class="cu-note" id="tipo-cambio-info-modal">
                                    Tipo de cambio: USD <span id="tipo-cambio-usd-modal">7500</span> · R$ <span id="tipo-cambio-rs-modal">1400</span><br>
                                    Si el pago es menor al total, se aplica desde la deuda más antigua. Los adelantos no generan un ingreso nuevo.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cu-footer">
                        <div class="cu-recibo">
                            <label><input type="checkbox" id="emitir-recibo-contable-total" checked> Emitir recibo contable</label>
                            <input type="text" class="form-control" id="nro-recibo-total" placeholder="Nro. de recibo">
                        </div>
                        <div class="cu-actions">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-cu-primary" id="btn-realizar-pago-total" disabled>Registrar pago total</button>
                        </div>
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
                var nuevoMetodoTotal = htmlFilaMetodo('-total', contadorMetodosTotal, '', true);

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
                '<table class="table dl-table">' +
                '<thead>' +
                '<tr class="dl-thead">' +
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
                                'No hay recibos anulados para este cliente' +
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
                    'No hay recibos anulados para este cliente' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="table-responsive">';
            html += '<table class="table dl-table">';
            html += '<thead>';
            html += '<tr class="dl-thead">';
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
                html += '<tr class="dl-row-anulado">';
                html += '<td><strong>' + (recibo.nro_recibo || 'N/A') + '</strong></td>';
                html += '<td>' + formatearFecha(recibo.fecha_recibo) + '</td>';
                html += '<td class="text-right"><strong>' + formatearNumero(recibo.total_recibo) + '</strong></td>';
                html += '<td class="text-center">' + recibo.cantidad_deudas + '</td>';
                html += '<td>' + (recibo.usuario_nombre || 'N/A') + '</td>';
                html += '<td>';
                html += '<button class="btn btn-xs btn-default btn-pdf-anulado" data-grupo-id="' + recibo.grupo_pago_id + '" title="Ver PDF del recibo anulado">';
                html += 'Ver PDF';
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