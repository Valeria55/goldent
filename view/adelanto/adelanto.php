<h1 class="page-header">Lista de Adelantos</h1>
<?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger"><i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_GET['error']); ?></div>
<?php endif; ?>
<a class="btn btn-primary pull-right" href="#adelantoModal" class="btn btn-success" data-toggle="modal" data-target="#crudModal" data-c="adelanto">Agregar</a>
<br><br><br>
<table class="table table-striped table-bordered display responsive  datatable" width="100%" id="tabla">

    <thead>
        <tr style="background-color: #000; color:#fff">
            <th>ID</th>
            <th>Cliente</th>
            <th>Monto</th>
            <th>Usado</th>
            <th>Disponible</th>
            <th>Dónde se usó</th>
            <th>Forma de Pago</th>
            <th>Descripción</th>
            <th>Fecha</th>
            <th>Creado por</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php
    $usos_por_adelanto = $this->model->ListarUsosAgrupados();          // cobros de deudas
    $vinculos_por_adelanto = $this->model->ListarVinculosPresupuestoVenta(); // presupuestos / ventas
    ?>
    <?php foreach ($this->model->Listar() as $r): ?>
        <?php
        $usos = $usos_por_adelanto[$r->id] ?? array();
        $vinculos = $vinculos_por_adelanto[$r->id] ?? array();
        // Usado = cobros de deudas + reservas en presupuestos (cada uno con su monto); Disponible = lo que queda
        $disponible = ($r->anulado == 0 && $r->estado == 'PENDIENTE') ? max(0, $r->saldo) : 0;
        $usado_total = $r->anulado == 1 ? 0 : $r->monto - $disponible;
        ?>
        <tr class="<?php echo $r->anulado == 1 ? 'danger' : ''; ?>">
            <td><?php echo $r->id; ?></td>
            <td><?php echo $r->cliente_nombre; ?></td>
            <td><?php echo number_format($r->monto, 0, ',', '.'); ?></td>
            <td><?php echo $usado_total > 0 ? number_format($usado_total, 0, ',', '.') : '-'; ?></td>
            <td><strong><?php echo $r->anulado == 1 ? '-' : number_format($disponible, 0, ',', '.'); ?></strong></td>
            <td>
                <?php if (empty($usos) && empty($vinculos)): ?>
                    <span class="text-muted">-</span>
                <?php else: ?>
                    <?php foreach ($vinculos as $vin): ?>
                        <div style="font-size: 12px; white-space: nowrap;">
                            <i class="fa fa-file-text-o text-primary"></i>
                            <?php if ($vin['tipo'] == 'presupuesto'): ?>
                                Presupuesto #<?php echo $vin['id']; ?>
                            <?php else: ?>
                                Venta #<?php echo $vin['id']; ?><?php echo !empty($vin['nro_comprobante']) ? ' (Fact. ' . htmlspecialchars($vin['nro_comprobante']) . ')' : ''; ?>
                            <?php endif; ?>
                            <?php if (!empty($vin['monto'])): ?>— Gs. <?php echo number_format($vin['monto'], 0, ',', '.'); ?><?php endif; ?>
                            <small class="text-muted"><?php echo !empty($vin['fecha']) ? date("d/m/Y", strtotime($vin['fecha'])) : ''; ?></small>
                            <?php if ($vin['anulado']): ?><span class="label label-danger">ANULADO</span><?php endif; ?>
                            <?php foreach ($vin['ventas'] as $vta): ?>
                                <br><small style="margin-left: 16px;">
                                    <i class="fa fa-arrow-right"></i> Venta #<?php echo (int)$vta->id_venta; ?>
                                    <?php echo !empty($vta->nro_comprobante) ? '(Fact. ' . htmlspecialchars($vta->nro_comprobante) . ')' : ''; ?>
                                    <span class="text-muted"><?php echo !empty($vta->fecha) ? date("d/m/Y", strtotime($vta->fecha)) : ''; ?></span>
                                    <?php if ($vta->anulado): ?><span class="label label-danger">ANULADA</span><?php endif; ?>
                                </small>
                            <?php endforeach; ?>
                            <?php if ($vin['tipo'] == 'presupuesto' && empty($vin['ventas']) && !$vin['anulado']): ?>
                                <span class="label label-default">sin vender</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($usos as $uso): ?>
                        <div style="font-size: 12px; white-space: nowrap;">
                            <i class="fa fa-check text-success"></i>
                            Deuda #<?php echo (int)$uso->id_deuda; ?>
                            <?php if (!empty($uso->nro_comprobante)): ?>(Fact. <?php echo htmlspecialchars($uso->nro_comprobante); ?>)<?php endif; ?>
                            — Gs. <?php echo number_format($uso->monto_aplicado, 0, ',', '.'); ?>
                            <small class="text-muted"><?php echo date("d/m/Y", strtotime($uso->fecha)); ?><?php echo !empty($uso->nro_recibo) ? ' · Recibo ' . htmlspecialchars($uso->nro_recibo) : ''; ?></small>
                            <?php if (!empty($uso->deuda_concepto)): ?><br><small class="text-muted" style="margin-left: 16px;"><?php echo htmlspecialchars($uso->deuda_concepto); ?></small><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </td>
            <td><?php echo $r->forma_pago; ?></td>
            <td><?php echo $r->descripcion; ?></td>
            <td><?php echo date("d/m/Y H:i", strtotime($r->fecha)); ?></td>
            <td><?php echo $r->usuario_creador; ?></td>
            <td>
                <?php if ($r->anulado == 1): ?>
                    <span class="label label-danger">ANULADO (por <?php echo $r->usuario_anulador; ?>)</span>
                <?php elseif ($r->estado == 'PENDIENTE' && $r->monto_usado > 0): ?>
                    <span class="label label-info">USADO PARCIAL</span>
                <?php elseif ($r->estado == 'PENDIENTE'): ?>
                    <span class="label label-warning">PENDIENTE</span>
                <?php else: ?>
                    <span class="label label-success">UTILIZADO</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($r->anulado == 0 && $r->estado == 'PENDIENTE' && $r->monto_usado <= 0): ?>
                    <a class="btn btn-warning btn-sm edit" href="#crudModal" data-toggle="modal" data-target="#crudModal" data-id="<?php echo $r->id; ?>" data-c="adelanto">Editar</a>
                    <a class="btn btn-danger btn-sm" onclick="javascript:return confirm('¿Seguro de anular este adelanto?');" href="?c=adelanto&a=Anular&id=<?php echo $r->id; ?>">Anular</a>
                <?php endif; ?>
                <?php if ($_SESSION['nivel'] <= 1): ?>
                    <!-- <a class="btn btn-default btn-sm" onclick="javascript:return confirm('¿Seguro de eliminar este registro?');" href="?c=adelanto&a=Eliminar&id=<?php // echo $r->id; ?>">Eliminar</a> -->
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include "view/crud-modal.php"; ?>
