<?php
/**
 * Estado de cuenta (extracto) del cliente en PDF.
 * Se llama desde deudaController::EstadoCuentaPDF(), que prepara:
 *   $cli        cliente (objeto de clientes)
 *   $datos      deuda::datosEstadoCuenta() -> deudas, pagos, saldo_sistema
 *   $adelantos  adelanto::ListarPorCliente()
 *   $desde, $hasta  período (Y-m-d o '')
 *   $secciones  array con: resumen, movimientos, pendientes, antiguedad, pagos, adelantos, detalle
 *   $nota       texto libre para el cliente
 *   $modo       'I' (ver) o 'D' (descargar)
 */
require_once 'plugins/tcpdf2/tcpdf.php';

class EstadoCuentaTCPDF extends TCPDF
{
    public $fechaEmision = '';

    public function __construct($orientation = 'P', $unit = 'mm', $format = 'A4', $unicode = true, $encoding = 'UTF-8', $diskcache = false)
    {
        parent::__construct($orientation, $unit, $format, $unicode, $encoding, $diskcache);
        $this->tcpdflink = false; // sin el texto "Powered by TCPDF"
    }

    public function Header()
    {
        $logo = 'assets/img/LogoSinFondo.png';
        if (file_exists($logo)) {
            $this->Image($logo, 12, 8, 34, 0, 'PNG');
        }

        $this->SetTextColor(31, 45, 61);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetXY(50, 9);
        $this->Cell(90, 5, 'GOLDENT S.A.', 0, 1, 'L');
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(82, 96, 109);
        $this->SetX(50);
        $this->Cell(90, 4, 'Actividades de Laboratorios - Médicos Dentales', 0, 1, 'L');
        $this->SetX(50);
        $this->Cell(90, 4, 'RUC: 80108438-5  ·  Tel: 571136', 0, 1, 'L');
        $this->SetX(50);
        $this->Cell(90, 4, 'Calle Ernesto Báez y Las Rosales - Ciudad del Este', 0, 1, 'L');

        $this->SetTextColor(31, 58, 95);
        $this->SetFont('helvetica', 'B', 14);
        $this->SetXY(130, 10);
        $this->Cell(68, 6, 'ESTADO DE CUENTA', 0, 1, 'R');
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(82, 96, 109);
        $this->SetX(130);
        $this->Cell(68, 4, 'Emitido: ' . $this->fechaEmision, 0, 1, 'R');

        $this->SetDrawColor(31, 58, 95);
        $this->SetLineWidth(0.5);
        $this->Line(12, 30, 198, 30);
        $this->SetTextColor(0, 0, 0);
    }

    public function Footer()
    {
        $this->SetY(-13);
        $this->SetDrawColor(211, 217, 224);
        $this->SetLineWidth(0.2);
        $this->Line(12, $this->GetY(), 198, $this->GetY());
        $this->SetY(-11);
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(123, 135, 148);
        // Una sola fila: fecha · empresa · paginación
        $this->Cell(62, 6, 'Fecha: ' . $this->fechaEmision, 0, 0, 'L');
        $this->Cell(62, 6, 'Trinity Technologies E.A.S', 0, 0, 'C');
        $this->Cell(62, 6, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }
}

// ---------------------------------------------------------------- utilidades
$gs = function ($n) {
    return number_format(round(floatval($n)), 0, ',', '.');
};
$h = function ($t) {
    return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8');
};
$fmtFecha = function ($f) {
    return ($f && strtotime($f) && date('Y', strtotime($f)) > 2000) ? date('d/m/Y', strtotime($f)) : '-';
};
$titulo = function ($texto) {
    return '<table cellpadding="3"><tr><td style="border-bottom:1px solid #1f3a5f; color:#1f3a5f; font-size:10.5pt; font-weight:bold;">' . $texto . '</td></tr></table><br>';
};
$thead = function (array $cols) {
    $html = '<thead><tr style="background-color:#1f3a5f; color:#ffffff; font-weight:bold; font-size:7.5pt;">';
    foreach ($cols as $c) {
        $html .= '<td width="' . $c[1] . '" align="' . ($c[2] ?? 'left') . '">' . $c[0] . '</td>';
    }
    return $html . '</tr></thead>';
};
$fila = function (array $celdas, $i, $estilo = '') {
    $bg = ($i % 2) ? '#f5f7fa' : '#ffffff';
    $html = '<tr style="background-color:' . $bg . '; font-size:7.5pt; ' . $estilo . '" nobr="true">';
    foreach ($celdas as $c) {
        $html .= '<td width="' . $c[1] . '" align="' . ($c[2] ?? 'left') . '">' . $c[0] . '</td>';
    }
    return $html . '</tr>';
};
$filaTotal = function (array $celdas) {
    $html = '<tr style="background-color:#e8edf3; font-weight:bold; font-size:8pt;">';
    foreach ($celdas as $c) {
        $html .= '<td width="' . $c[1] . '" align="' . ($c[2] ?? 'left') . '">' . $c[0] . '</td>';
    }
    return $html . '</tr>';
};

// ---------------------------------------------------------------- cálculos
$ahora = time();
$desdeTs = $desde ? strtotime($desde . ' 00:00:00') : null;
$hastaTs = $hasta ? strtotime($hasta . ' 23:59:59') : $ahora;
$periodoTxt = ($desde ? $fmtFecha($desde) : 'Inicio') . ' al ' . ($hasta ? $fmtFecha($hasta) : date('d/m/Y'));

// Movimientos de cuenta corriente: cargos (deudas) y pagos (recibos)
$eventos = array();
foreach ($datos['deudas'] as $d) {
    $doc = $d->nro_comprobante ? 'Factura ' . $d->nro_comprobante : $d->concepto;
    $det = $d->nro_comprobante ? $d->concepto : '';
    if ($d->paciente) $det .= ($det ? ' · ' : '') . 'Paciente: ' . $d->paciente;
    $eventos[] = array('fecha' => $d->fecha, 'orden' => 0, 'doc' => $doc, 'det' => $det, 'debe' => floatval($d->monto), 'haber' => 0);
}
foreach ($datos['pagos'] as $p) {
    $eventos[] = array('fecha' => $p->fecha, 'orden' => 1, 'doc' => 'Pago - Recibo ' . $p->recibo, 'det' => trim($p->metodos . ($p->facturas ? ' · Aplicado a: ' . $p->facturas : ''), ' ·'), 'debe' => 0, 'haber' => floatval($p->total));
}
// Diferencia con el saldo real del sistema (devoluciones, notas de crédito u otros ajustes)
$totalHistorico = 0;
foreach ($eventos as $e) $totalHistorico += $e['debe'] - $e['haber'];
$ajuste = round($datos['saldo_sistema'] - $totalHistorico);
if (abs($ajuste) >= 1) {
    $eventos[] = array('fecha' => date('Y-m-d H:i:s', $ahora), 'orden' => 2, 'doc' => 'Ajustes de saldo', 'det' => 'Devoluciones, notas de crédito u otros ajustes', 'debe' => $ajuste > 0 ? $ajuste : 0, 'haber' => $ajuste < 0 ? -$ajuste : 0);
}
usort($eventos, function ($a, $b) {
    $c = strcmp($a['fecha'], $b['fecha']);
    return $c !== 0 ? $c : $a['orden'] - $b['orden'];
});

$saldoAnterior = 0;
$cargosPeriodo = 0;
$pagosPeriodo = 0;
$eventosPeriodo = array();
foreach ($eventos as $e) {
    $ts = strtotime($e['fecha']);
    if ($desdeTs && $ts < $desdeTs) {
        $saldoAnterior += $e['debe'] - $e['haber'];
    } elseif ($ts <= $hastaTs) {
        $eventosPeriodo[] = $e;
        $cargosPeriodo += $e['debe'];
        $pagosPeriodo += $e['haber'];
    }
}
$saldoFinal = $saldoAnterior + $cargosPeriodo - $pagosPeriodo;

// Facturas pendientes y antigüedad (al día de hoy)
$pendientes = array_values(array_filter($datos['deudas'], function ($d) {
    return floatval($d->saldo) > 0;
}));
$aging = array('Por vencer' => 0, '1 a 30 días' => 0, '31 a 60 días' => 0, '61 a 90 días' => 0, 'Más de 90 días' => 0);
$totalVencido = 0;
foreach ($pendientes as $d) {
    $vto = ($d->vencimiento && date('Y', strtotime($d->vencimiento)) > 2000) ? strtotime($d->vencimiento) : strtotime($d->fecha);
    $dias = (int)floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', $vto))) / 86400);
    $d->dias_vencido = $dias;
    $saldo = floatval($d->saldo);
    if ($dias <= 0) $aging['Por vencer'] += $saldo;
    elseif ($dias <= 30) $aging['1 a 30 días'] += $saldo;
    elseif ($dias <= 60) $aging['31 a 60 días'] += $saldo;
    elseif ($dias <= 90) $aging['61 a 90 días'] += $saldo;
    else $aging['Más de 90 días'] += $saldo;
    if ($dias > 0) $totalVencido += $saldo;
}

$adelantoDisponible = 0;
foreach ($adelantos as $a) {
    if ($a->estado == 'PENDIENTE') $adelantoDisponible += max(0, floatval($a->saldo));
}

// ---------------------------------------------------------------- documento
$pdf = new EstadoCuentaTCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->fechaEmision = date('d/m/Y H:i');
$pdf->SetCreator('Trinity Technologies E.A.S');
$pdf->SetAuthor('GOLDENT S.A.');
$pdf->SetTitle('Estado de cuenta - ' . $cli->nombre);
$pdf->SetMargins(12, 35, 12);
$pdf->SetHeaderMargin(6);
$pdf->SetFooterMargin(14);
$pdf->SetAutoPageBreak(true, 18);
$pdf->SetFont('helvetica', '', 9);
$pdf->AddPage();

// Datos del cliente
$html = '<table cellpadding="4" style="font-size:8.5pt; border:1px solid #d3d9e0;">
    <tr style="background-color:#f5f7fa;">
        <td width="60%"><span style="color:#7b8794; font-size:7pt;">CLIENTE</span><br><b style="font-size:10pt;">' . $h($cli->nombre) . '</b></td>
        <td width="40%" align="right"><span style="color:#7b8794; font-size:7pt;">PERÍODO</span><br><b>' . $periodoTxt . '</b></td>
    </tr>
    <tr>
        <td width="60%">RUC / CI: ' . $h($cli->ruc ?: '-') . '<br>Dirección: ' . $h($cli->direccion ?: '-') . '</td>
        <td width="40%" align="right">Teléfono: ' . $h($cli->telefono ?: '-') . '<br>Correo: ' . $h($cli->correo ?: '-') . '</td>
    </tr>
</table><br>';
$pdf->writeHTML($html, true, false, true, false, '');

// 1. Resumen
if (in_array('resumen', $secciones)) {
    $caja = function ($label, $valor, $color = '#1f2d3d') {
        return '<td width="25%" align="center" style="border:1px solid #d3d9e0;"><span style="color:#7b8794; font-size:7pt;">' . $label . '</span><br><b style="font-size:11pt; color:' . $color . ';">Gs. ' . $valor . '</b></td>';
    };
    $html = $titulo('Resumen de cuenta');
    $html .= '<table cellpadding="6"><tr>'
        . $caja('SALDO ANTERIOR', $gs($saldoAnterior))
        . $caja('CARGOS DEL PERÍODO', $gs($cargosPeriodo))
        . $caja('PAGOS DEL PERÍODO', $gs($pagosPeriodo), '#2e7d4f')
        . $caja('SALDO AL ' . ($hasta ? $fmtFecha($hasta) : date('d/m/Y')), $gs($saldoFinal), '#1f3a5f')
        . '</tr></table><br>';
    $html .= '<table cellpadding="4" style="font-size:8.5pt;">
        <tr><td width="70%">Saldo total adeudado a la fecha</td><td width="30%" align="right"><b>Gs. ' . $gs($datos['saldo_sistema']) . '</b></td></tr>
        <tr><td width="70%">Monto vencido</td><td width="30%" align="right"><b style="color:#c0392b;">Gs. ' . $gs($totalVencido) . '</b></td></tr>
        <tr><td width="70%">Adelantos a favor disponibles</td><td width="30%" align="right"><b style="color:#2e7d4f;">Gs. ' . $gs($adelantoDisponible) . '</b></td></tr>
        <tr style="background-color:#e8edf3;"><td width="70%"><b>Saldo neto a pagar (descontando adelantos)</b></td><td width="30%" align="right"><b>Gs. ' . $gs(max(0, $datos['saldo_sistema'] - $adelantoDisponible)) . '</b></td></tr>
    </table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 2. Movimientos de cuenta corriente
if (in_array('movimientos', $secciones)) {
    $cols = array(array('Fecha', '11%'), array('Documento', '25%'), array('Detalle', '31%'), array('Cargos', '11%', 'right'), array('Pagos', '11%', 'right'), array('Saldo', '11%', 'right'));
    $html = $titulo('Movimientos de cuenta corriente') . '<table cellpadding="3">' . $thead($cols) . '<tbody>';
    $html .= $fila(array(array($desde ? $fmtFecha($desde) : '-', '11%'), array('<i>Saldo anterior</i>', '25%'), array('', '31%'), array('', '11%'), array('', '11%'), array('<b>' . $gs($saldoAnterior) . '</b>', '11%', 'right')), 1);
    $saldoCorrido = $saldoAnterior;
    $i = 0;
    foreach ($eventosPeriodo as $e) {
        $saldoCorrido += $e['debe'] - $e['haber'];
        $html .= $fila(array(
            array($fmtFecha($e['fecha']), '11%'),
            array($h($e['doc']), '25%'),
            array('<span style="color:#52606d;">' . $h($e['det']) . '</span>', '31%'),
            array($e['debe'] ? $gs($e['debe']) : '', '11%', 'right'),
            array($e['haber'] ? '<span style="color:#2e7d4f;">' . $gs($e['haber']) . '</span>' : '', '11%', 'right'),
            array($gs($saldoCorrido), '11%', 'right'),
        ), $i++);
    }
    if (empty($eventosPeriodo)) {
        $html .= $fila(array(array('<i style="color:#7b8794;">Sin movimientos en el período.</i>', '100%')), 0);
    }
    $html .= $filaTotal(array(array('Totales del período', '67%'), array($gs($cargosPeriodo), '11%', 'right'), array($gs($pagosPeriodo), '11%', 'right'), array($gs($saldoFinal), '11%', 'right')));
    $html .= '</tbody></table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 3. Facturas pendientes
if (in_array('pendientes', $secciones)) {
    $cols = array(array('Fecha', '10%'), array('Comprobante', '16%'), array('Concepto / Paciente', '25%'), array('Vence', '10%'), array('Días venc.', '8%', 'center'), array('Monto', '11%', 'right'), array('Pagado', '9%', 'right'), array('Saldo', '11%', 'right'));
    $html = $titulo('Facturas pendientes de pago') . '<table cellpadding="3">' . $thead($cols) . '<tbody>';
    $tMonto = $tPagado = $tSaldo = 0;
    $i = 0;
    foreach ($pendientes as $d) {
        $pagado = floatval($d->monto) - floatval($d->saldo);
        $tMonto += $d->monto;
        $tPagado += $pagado;
        $tSaldo += $d->saldo;
        $concepto = $h($d->concepto) . ($d->paciente ? '<br><span style="color:#7b8794;">Paciente: ' . $h($d->paciente) . '</span>' : '');
        $diasTxt = $d->dias_vencido > 0 ? '<span style="color:#c0392b;">' . $d->dias_vencido . '</span>' : '-';
        $html .= $fila(array(
            array($fmtFecha($d->fecha), '10%'),
            array($h($d->nro_comprobante ?: 'Deuda #' . $d->id), '16%'),
            array($concepto, '25%'),
            array($fmtFecha($d->vencimiento), '10%'),
            array($diasTxt, '8%', 'center'),
            array($gs($d->monto), '11%', 'right'),
            array($gs($pagado), '9%', 'right'),
            array('<b>' . $gs($d->saldo) . '</b>', '11%', 'right'),
        ), $i++);
    }
    if (empty($pendientes)) {
        $html .= $fila(array(array('<i style="color:#7b8794;">El cliente no tiene facturas pendientes.</i>', '100%')), 0);
    }
    $html .= $filaTotal(array(array('Total pendiente', '69%'), array($gs($tMonto), '11%', 'right'), array($gs($tPagado), '9%', 'right'), array($gs($tSaldo), '11%', 'right')));
    $html .= '</tbody></table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 4. Antigüedad de saldos
if (in_array('antiguedad', $secciones)) {
    $html = $titulo('Antigüedad de saldos') . '<table cellpadding="5"><tr>';
    foreach ($aging as $label => $valor) {
        $color = ($label == 'Por vencer') ? '#1f2d3d' : ($valor > 0 ? '#c0392b' : '#1f2d3d');
        $html .= '<td width="16.66%" align="center" style="border:1px solid #d3d9e0;"><span style="color:#7b8794; font-size:7pt;">' . mb_strtoupper($label, 'UTF-8') . '</span><br><b style="font-size:9.5pt; color:' . $color . ';">' . $gs($valor) . '</b></td>';
    }
    $html .= '<td width="16.7%" align="center" style="border:1px solid #1f3a5f; background-color:#e8edf3;"><span style="color:#1f3a5f; font-size:7pt;">TOTAL</span><br><b style="font-size:9.5pt; color:#1f3a5f;">' . $gs(array_sum($aging)) . '</b></td>';
    $html .= '</tr></table><span style="font-size:7pt; color:#7b8794;">Días contados desde el vencimiento (o desde la fecha de la factura si no tiene vencimiento).</span><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 5. Pagos realizados
if (in_array('pagos', $secciones)) {
    $cols = array(array('Fecha', '11%'), array('Recibo', '17%'), array('Forma de pago', '24%'), array('Aplicado a', '34%'), array('Monto', '14%', 'right'));
    $html = $titulo('Pagos realizados en el período') . '<table cellpadding="3">' . $thead($cols) . '<tbody>';
    $tPagos = 0;
    $i = 0;
    foreach ($datos['pagos'] as $p) {
        $ts = strtotime($p->fecha);
        if (($desdeTs && $ts < $desdeTs) || $ts > $hastaTs) continue;
        $tPagos += $p->total;
        $html .= $fila(array(
            array($fmtFecha($p->fecha), '11%'),
            array($h($p->recibo), '17%'),
            array($h($p->metodos ?: '-'), '24%'),
            array('<span style="color:#52606d;">' . $h($p->facturas) . '</span>', '34%'),
            array($gs($p->total), '14%', 'right'),
        ), $i++);
    }
    if ($i === 0) {
        $html .= $fila(array(array('<i style="color:#7b8794;">Sin pagos en el período.</i>', '100%')), 0);
    }
    $html .= $filaTotal(array(array('Total pagado', '86%'), array($gs($tPagos), '14%', 'right')));
    $html .= '</tbody></table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 6. Adelantos a favor
if (in_array('adelantos', $secciones)) {
    $cols = array(array('Fecha', '11%'), array('N°', '8%'), array('Forma de pago', '15%'), array('Descripción', '27%'), array('Monto', '13%', 'right'), array('Usado', '13%', 'right'), array('Disponible', '13%', 'right'));
    $html = $titulo('Adelantos a favor del cliente') . '<table cellpadding="3">' . $thead($cols) . '<tbody>';
    $tM = $tU = $tD = 0;
    $i = 0;
    foreach ($adelantos as $a) {
        $disp = $a->estado == 'PENDIENTE' ? max(0, floatval($a->saldo)) : 0;
        $usado = floatval($a->monto) - $disp;
        $tM += $a->monto;
        $tU += $usado;
        $tD += $disp;
        $html .= $fila(array(
            array($fmtFecha($a->fecha), '11%'),
            array('#' . (int)$a->id, '8%'),
            array($h($a->forma_pago), '15%'),
            array($h($a->descripcion), '27%'),
            array($gs($a->monto), '13%', 'right'),
            array($gs($usado), '13%', 'right'),
            array('<b style="color:#2e7d4f;">' . $gs($disp) . '</b>', '13%', 'right'),
        ), $i++);
    }
    if (empty($adelantos)) {
        $html .= $fila(array(array('<i style="color:#7b8794;">El cliente no tiene adelantos registrados.</i>', '100%')), 0);
    }
    $html .= $filaTotal(array(array('Totales', '61%'), array($gs($tM), '13%', 'right'), array($gs($tU), '13%', 'right'), array($gs($tD), '13%', 'right')));
    $html .= '</tbody></table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

// 7. Detalle de productos de las facturas pendientes
if (in_array('detalle', $secciones)) {
    $html = $titulo('Detalle de facturas pendientes');
    $hay = false;
    foreach ($pendientes as $d) {
        if ((int)$d->id_venta <= 0) continue;
        $items = $this->model->productosVenta($d->id_venta);
        if (empty($items)) continue;
        $hay = true;
        $html .= '<table cellpadding="3" nobr="true"><tr><td style="font-size:8pt;"><b>' . $h($d->nro_comprobante ? 'Factura ' . $d->nro_comprobante : 'Venta #' . $d->id_venta) . '</b> · ' . $fmtFecha($d->fecha)
            . ($d->paciente ? ' · Paciente: ' . $h($d->paciente) : '') . ' · Saldo: <b>Gs. ' . $gs($d->saldo) . '</b></td></tr></table>';
        $cols = array(array('Producto', '58%'), array('Cant.', '10%', 'center'), array('Precio', '16%', 'right'), array('Total', '16%', 'right'));
        $html .= '<table cellpadding="3">' . $thead($cols) . '<tbody>';
        $i = 0;
        foreach ($items as $it) {
            $html .= $fila(array(
                array($h($it->producto), '58%'),
                array(rtrim(rtrim(number_format($it->cantidad, 2, ',', '.'), '0'), ','), '10%', 'center'),
                array($gs($it->precio_venta), '16%', 'right'),
                array($gs($it->total ?: $it->subtotal), '16%', 'right'),
            ), $i++);
        }
        $html .= '</tbody></table><br>';
    }
    if (!$hay) {
        $html .= '<span style="font-size:8pt; color:#7b8794;"><i>No hay facturas pendientes con detalle de productos.</i></span><br>';
    }
    $pdf->writeHTML($html, true, false, true, false, '');
}

// Nota para el cliente
if (trim((string)$nota) !== '') {
    $html = $titulo('Observaciones') . '<table cellpadding="6" style="border:1px solid #d3d9e0; background-color:#f5f7fa;"><tr><td style="font-size:8.5pt;">' . nl2br($h($nota)) . '</td></tr></table><br>';
    $pdf->writeHTML($html, true, false, true, false, '');
}

$pdf->writeHTML('<br><span style="font-size:7.5pt; color:#7b8794;">Este documento refleja los movimientos registrados a la fecha de emisión. Ante cualquier consulta, comuníquese al 571136.</span>', true, false, true, false, '');

if (ob_get_length()) {
    ob_end_clean();
}
$archivo = 'Estado_de_cuenta_' . preg_replace('/[^A-Za-z0-9]+/', '_', $cli->nombre) . '_' . date('Ymd') . '.pdf';
$pdf->Output($archivo, $modo === 'D' ? 'D' : 'I');
