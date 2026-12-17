<?php
require_once 'model/venta.php';
require_once 'model/venta_tmp.php';
require_once 'model/producto.php';
require_once 'model/ingreso.php';
require_once 'model/deuda.php';
require_once 'model/egreso.php';
require_once 'model/cliente.php';
require_once 'model/cierre.php';
require_once 'model/metodo.php';
require_once 'model/adelanto.php';
require_once 'model/presupuesto.php';

class deudaController
{

    private $model;
    private $venta_tmp;
    private $cierre;
    private $producto;
    private $ingreso;
    private $venta;
    private $egreso;
    private $cliente;
    private $metodo;
    private $adelanto;
    private $presupuesto;


    public function __CONSTRUCT()
    {
        $this->model = new deuda();
        $this->venta_tmp = new venta_tmp();
        $this->cierre = new cierre();
        $this->producto = new producto();
        $this->ingreso = new ingreso();
        $this->venta = new venta();
        $this->egreso = new egreso();
        $this->cliente = new cliente();
        $this->metodo = new metodo();
        $this->adelanto = new adelanto();
        $this->presupuesto = new presupuesto();
    }

    public function Index()
    {
        require_once 'view/header.php';
        require_once 'view/deuda/deuda.php';
        require_once 'view/footer.php';
    }



    public function Listar()
    {
        require_once 'view/deuda/deuda.php';
    }



    public function Crud()
    {
        $deuda = new deuda();

        if (isset($_REQUEST['id'])) {
            $deuda = $this->model->Obtener($_REQUEST['id']);
        }

        require_once 'view/header.php';
        require_once 'view/deuda/deuda-editar.php';
        require_once 'view/footer.php';
    }

    public function Obtener()
    {
        $deuda = new deuda();

        if (isset($_REQUEST['id'])) {
            $deuda = $this->model->Obtener($_REQUEST['id']);
        }

        require_once 'view/deuda/deuda-editar.php';
    }

    public function clientepdf()
    {
        $deuda = new deuda();
        $cli = $this->cliente->Obtener($_REQUEST['id']);
        require_once 'view/informes/extractoclientepdf.php';
    }

    /**
     * Estado de cuenta (extracto) del cliente en PDF.
     * Parámetros: id_cliente, desde, hasta (Y-m-d, opcionales), secciones[] y nota.
     */
    public function EstadoCuentaPDF()
    {
        $id_cliente = (int)($_REQUEST['id_cliente'] ?? 0);
        $cli = $id_cliente > 0 ? $this->cliente->Obtener($id_cliente) : null;
        if (!$cli) {
            die('Cliente no encontrado');
        }

        $validarFecha = function ($f) {
            return (is_string($f) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) ? $f : '';
        };
        $desde = $validarFecha($_REQUEST['desde'] ?? '');
        $hasta = $validarFecha($_REQUEST['hasta'] ?? '');

        $permitidas = array('resumen', 'movimientos', 'pendientes', 'antiguedad', 'pagos', 'adelantos', 'detalle');
        $secciones = array_values(array_intersect($permitidas, (array)($_REQUEST['secciones'] ?? array())));
        if (empty($secciones)) {
            $secciones = array('resumen', 'movimientos', 'pendientes', 'antiguedad', 'pagos', 'adelantos');
        }
        $nota = trim((string)($_REQUEST['nota'] ?? ''));
        $modo = (($_REQUEST['modo'] ?? '') === 'D') ? 'D' : 'I';

        $datos = $this->model->datosEstadoCuenta($id_cliente);
        $adelantos = $this->adelanto->ListarPorCliente($id_cliente);

        require_once 'view/informes/estado_cuenta_pdf.php';
    }

    public function CobrarModal()
    {
        $deuda = new deuda();

        if (isset($_REQUEST['id'])) {
            $r = $this->model->Obtener($_REQUEST['id']);
        }
        // Obtener cotizaciones del cierre actual
        if (!isset($_SESSION)) session_start();
        $cierre_actual = $this->cierre->Consultar($_SESSION['user_id']);
        $cotizacion_usd = $cierre_actual->cot_dolar ?? 7500; // Valor por defecto si no hay cierre
        $cotizacion_rs = $cierre_actual->cot_real ?? 1500; //

        require_once 'view/deuda/cobrar-form.php';
    }

    public function Guardar()
    {
        $deuda = new deuda();

        if (!isset($_SESSION)) session_start();

        $deuda->id = $_REQUEST['id'];
        $deuda->id_cliente = $_REQUEST['id_cliente'];
        $deuda->id_venta = $_REQUEST['id_venta'];
        $deuda->fecha = $_REQUEST['fecha'];
        $deuda->vencimiento = $_REQUEST['vencimiento'];
        $deuda->concepto = $_REQUEST['concepto'];
        $deuda->monto = $_REQUEST['monto'];
        $deuda->saldo = $_REQUEST['saldo'];
        $deuda->sucursal = $_SESSION['sucursal'];

        $deuda->id > 0
            ? $this->model->Actualizar($deuda)
            : $this->model->Registrar($deuda);

        header('Location: index.php?c=deuda');
    }

    public function Cobrar()
    {
        if (!isset($_SESSION)) session_start();
        $ingreso = new ingreso();

        $ingreso->id_cliente = $_REQUEST['id_cliente'];

        if ($_REQUEST['forma_pago'] == "Efectivo") {
            if ($_SESSION['nivel'] == 4) { // es gerente, ir a tesoreria
                $ingreso->id_caja = 3;    //tesoreria
            } else {
                $ingreso->id_caja = 1; //caja chica
            }
        } else {
            $ingreso->id_caja = 2; // banco
        }

        $ingreso->id_venta = $_REQUEST['id_venta'];
        $ingreso->id_deuda = $_REQUEST['id'];
        $ingreso->forma_pago = $_REQUEST['forma_pago'];
        $ingreso->fecha = date("Y-m-d H:i:s");
        $ingreso->categoria = 'Cobro de deuda';
        $ingreso->concepto = "Cobro de deuda a " . $_REQUEST['cli'];
        $ingreso->comprobante = $_REQUEST['comprobante'];

        // Obtener cotizaciones del cierre actual
        $cierre_actual = $this->cierre->Consultar($_SESSION['user_id']);
        $cot_dolar = $cierre_actual ? $cierre_actual->cot_dolar : 7500;
        $cot_real = $cierre_actual ? $cierre_actual->cot_real : 1500;

        // Manejar monedas y montos
        $moneda = $_REQUEST['moneda'] ?? 'Gs';
        $montoOriginal = floatval($_REQUEST['mon']);

        // El monto del ingreso se guarda en la moneda original
        $ingreso->monto = $montoOriginal;
        $ingreso->moneda = $moneda;

        // Calcular el monto en guaraníes para descontar de la deuda
        $montoGs = $montoOriginal;
        if ($moneda === 'USD') {
            $montoGs = $montoOriginal * $cot_dolar;
            $ingreso->cambio = $cot_dolar;
        } elseif ($moneda === 'RS') {
            $montoGs = $montoOriginal * $cot_real;
            $ingreso->cambio = $cot_real;
        } else {
            // Para guaraníes
            $ingreso->cambio = 1;
        }

        $ingreso->sucursal = $_SESSION['sucursal'];

        $deuda = new deuda();
        $deuda->id = $_REQUEST['id'];
        $deuda->monto = $montoGs; // Descontar en guaraníes de la deuda

        // Debug para verificar los valores
        error_log("Moneda: " . $moneda);
        error_log("Monto original: " . $montoOriginal);
        error_log("Monto en GS: " . $montoGs);
        error_log("Cotización USD: " . $cot_dolar);
        error_log("Cotización RS: " . $cot_real);

        $this->ingreso->Registrar($ingreso);
        $this->model->Restar($deuda);

        header('Location:' . getenv('HTTP_REFERER'));
    }
    public function Eliminar()
    {
        $this->model->Eliminar($_REQUEST['id']);
        header('Location: index.php?c=deuda');
    }

    public function NotaCredito()
    {
        $nota = $this->model->listar_cliente_deuda($_REQUEST['id_cliente']);
        echo json_encode($nota);
    }


    public function RangoForm()
    {
        $deuda = new deuda();
        $cli = $this->cliente->Obtener($_REQUEST['id']);
        require_once 'view/deuda/rango-form.php';
    }

    public function cargarPagados()
    {
        // Este método carga la tabla de pagados mediante AJAX
        require_once 'view/deuda/tabla-pagados.php';
    }

    public function cargarClientesConDeudas()
    {
        // Obtener clientes con deudas agrupados
        $clientes = $this->model->listarClientesConDeudas();
        
        if (empty($clientes)) {
            echo '<div class="alert alert-info">No hay clientes con deudas pendientes.</div>';
            return;
        }
        
        foreach ($clientes as $cliente) {
            echo '<div class="cliente-item list-group-item" data-id="' . $cliente->id_cliente . '" data-nombre="' . htmlspecialchars($cliente->nombre) . '" style="cursor: pointer;">';
            echo '<div class="row">';
            echo '<div class="col-xs-7">';
            echo '<span class="dl-client-name">' . htmlspecialchars($cliente->nombre) . '</span>';
            echo '<br><small class="text-muted">RUC: ' . ($cliente->ruc ?: 'No especificado') . '</small>';
            echo '</div>';
            echo '<div class="col-xs-5 text-right">';
            echo '<span class="dl-client-amount dl-debe">' . number_format($cliente->total_deuda, 0, ',', '.') . '</span>';
            echo '<br><small class="text-muted">' . $cliente->cantidad_deudas . ' deuda(s)</small>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }

    public function cargarClientesConPagos()
    {
        $clientes = $this->model->listarClientesConPagosMultiples();

        if (empty($clientes)) {
            echo '<div class="alert alert-info">No hay pagos múltiples registrados.</div>';
            return;
        }

        foreach ($clientes as $cliente) {
            echo '<div class="cliente-pagados-item list-group-item" data-id="' . $cliente->id_cliente . '" data-nombre="' . htmlspecialchars($cliente->nombre) . '" style="cursor: pointer;">';
            echo '<div class="row">';
            echo '<div class="col-xs-7">';
            echo '<span class="dl-client-name">' . htmlspecialchars($cliente->nombre) . '</span>';
            echo '<br><small class="text-muted">RUC: ' . ($cliente->ruc ?: 'No especificado') . '</small>';
            echo '</div>';
            echo '<div class="col-xs-5 text-right">';
            echo '<span class="dl-client-amount">' . number_format($cliente->total_pagado, 0, ',', '.') . '</span>';
            echo '<br><small class="text-muted">' . $cliente->cantidad_recibos . ' recibo(s)</small>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }

    public function cargarDeudasCliente()
    {
        $id_cliente = $_GET['id_cliente'];
        $deudas = $this->model->listarDeudasPorCliente($id_cliente);
        
        $total = 0;
        $vencido = 0;
        $hoy = date('Y-m-d');
        $html = '<div class="table-responsive"><table class="table dl-table" style="width: 100%;">';
        $html .= '<thead>';
        $html .= '<tr class="dl-thead">';
        $html .= '<th>Concepto</th>';
        $html .= '<th>Comprobante</th>';
        $html .= '<th>Fecha</th>';
        $html .= '<th>Vencimiento</th>';
        $html .= '<th>Venta</th>';
        $html .= '<th>Monto</th>';
        $html .= '<th>Saldo</th>';
        $html .= '<th>Acciones</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($deudas as $deuda) {
            $total += $deuda->saldo;
            $adelantoBadge = '';
            $id_ade_str = !empty($deuda->id_adelanto) ? $deuda->id_adelanto : (!empty($deuda->id_presupuesto) ? $this->presupuesto->ObtenerIdAdelanto($deuda->id_presupuesto) : null);
            if (!empty($id_ade_str)) {
                $ids = array_map('trim', explode(',', $id_ade_str));
                $partes_ade = array();
                foreach ($ids as $id_a) {
                    if (!empty($id_a)) {
                        $ade_obj = $this->adelanto->Obtener($id_a);
                        if ($ade_obj) {
                            $txt = 'Gs. ' . number_format($this->adelanto->MontoEnPresupuesto($ade_obj, $deuda->id_presupuesto ?? 0), 0, ',', '.');
                            if (!empty($ade_obj->fecha)) $txt .= ' (' . date('d/m/Y', strtotime($ade_obj->fecha)) . ')';
                            $partes_ade[] = $txt;
                        }
                    }
                }
                if (!empty($partes_ade)) {
                    foreach ($partes_ade as $part_a) {
                        $adelantoBadge .= '<br><span class="dl-chip dl-chip-info">Adelanto: ' . $part_a . '</span>';
                    }
                }
            }

            // Adelantos usados para cobrar esta deuda
            foreach ($this->model->listarAdelantosAplicadosDeuda($deuda->id) as $apl) {
                $adelantoBadge .= '<br><span class="dl-chip dl-chip-ok">Cobrado con adelanto #' . (int)$apl->id_adelanto . ': Gs. ' . number_format($apl->monto_aplicado, 0, ',', '.') . ' (' . date('d/m/Y', strtotime($apl->fecha)) . ')</span>';
            }

            $tieneVto = !empty($deuda->vencimiento) && date("Y", strtotime($deuda->vencimiento)) > 2000;
            $estaVencida = $tieneVto && date('Y-m-d', strtotime($deuda->vencimiento)) < $hoy && $deuda->saldo > 0;
            if ($estaVencida) $vencido += $deuda->saldo;

            $html .= '<tr>';
            $pacienteTxt = !empty($deuda->paciente) ? '<div class="dl-paciente">Paciente: ' . htmlspecialchars($deuda->paciente) . '</div>' : '';
            $html .= '<td><span class="dl-concepto">' . htmlspecialchars($deuda->concepto) . '</span>' . $pacienteTxt . $adelantoBadge . '</td>';
            $html .= '<td>' . ($deuda->nro_comprobante ? htmlspecialchars($deuda->nro_comprobante) : '<span class="text-muted">-</span>') . '</td>';
            $html .= '<td style="white-space:nowrap;">' . date("d/m/Y", strtotime($deuda->fecha)) . '</td>';
            $html .= '<td style="white-space:nowrap;">' . ($tieneVto ? date("d/m/Y", strtotime($deuda->vencimiento)) : '<span class="text-muted">-</span>') . ($estaVencida ? '<br><span class="dl-chip dl-chip-danger">Vencida</span>' : '') . '</td>';
            $html .= '<td>' . ($deuda->id_venta ? '#' . (int)$deuda->id_venta : '<span class="text-muted">-</span>') . '</td>';
            $html .= '<td class="dl-num">' . number_format($deuda->monto, 0, ',', '.') . '</td>';
            $html .= '<td class="dl-num dl-saldo">' . number_format($deuda->saldo, 0, ',', '.') . '</td>';
            $html .= '<td class="text-right">';
            $html .= '<button class="btn btn-sm btn-dl-primary cobro-especifico-btn" ';
            $html .= 'data-id="' . $deuda->id . '" ';
            $html .= 'data-concepto="' . htmlspecialchars($deuda->concepto) . '" ';
            $html .= 'data-saldo="' . number_format($deuda->saldo, 0, ',', '.') . '">';
            $html .= 'Cobrar</button>';
            $html .= '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>';
        $html .= '<tfoot>';
        $html .= '<tr>';
        $html .= '<td colspan="6" class="text-right">Total pendiente</td>';
        $html .= '<td class="dl-num">' . number_format($total, 0, ',', '.') . '</td>';
        $html .= '<td></td>';
        $html .= '</tr>';
        $html .= '</tfoot>';
        $html .= '</table></div>';
        
        $response = [
            'total' => $total,
            'total_formateado' => number_format($total, 0, ',', '.'),
            'vencido' => $vencido,
            'vencido_formateado' => number_format($vencido, 0, ',', '.'),
            'cantidad' => count($deudas),
            'tabla_html' => $html
        ];
        
        echo json_encode($response);
    }

    public function pagoTotal()
    {
        try {
            $id_cliente = $_POST['id_cliente'];
            $cantidad = floatval($_POST['cantidad']);
            
            if ($cantidad <= 0) {
                echo json_encode(['success' => false, 'message' => 'La cantidad debe ser mayor a 0']);
                return;
            }
            
            // Obtener deudas del cliente ordenadas por fecha (más vieja primero)
            $deudas = $this->model->listarDeudasPorClienteOrdenadas($id_cliente);
            
            if (empty($deudas)) {
                echo json_encode(['success' => false, 'message' => 'No se encontraron deudas para este cliente']);
                return;
            }
            
            $cantidad_restante = $cantidad;
            $deudas_procesadas = [];
            
            foreach ($deudas as $deuda) {
                if ($cantidad_restante <= 0) break;
                
                if ($deuda->saldo > 0) {
                    $pago_deuda = min($cantidad_restante, $deuda->saldo);
                    
                    // Registrar el pago
                    $this->model->registrarPago($deuda->id, $pago_deuda, 'Efectivo', 'Pago automático desde el más viejo');
                    
                    $deudas_procesadas[] = [
                        'id' => $deuda->id,
                        'concepto' => $deuda->concepto,
                        'pago' => $pago_deuda
                    ];
                    
                    $cantidad_restante -= $pago_deuda;
                }
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Pago procesado correctamente',
                'deudas_procesadas' => $deudas_procesadas,
                'cantidad_restante' => $cantidad_restante
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al procesar el pago: ' . $e->getMessage()]);
        }
    }

    public function cobroEspecifico()
    {
        try {
            $id_deuda = $_POST['id_deuda'];
            $cantidad = floatval($_POST['cantidad']);
            $metodo = $_POST['metodo'];
            $observaciones = $_POST['observaciones'];
            
            if ($cantidad <= 0) {
                echo json_encode(['success' => false, 'message' => 'La cantidad debe ser mayor a 0']);
                return;
            }
            
            // Obtener la deuda para validar el saldo
            $deuda = $this->model->Obtener($id_deuda);
            
            if (!$deuda || $cantidad > $deuda->saldo) {
                echo json_encode(['success' => false, 'message' => 'La cantidad excede el saldo de la deuda']);
                return;
            }
            
            // Registrar el pago
            $this->model->registrarPago($id_deuda, $cantidad, $metodo, $observaciones);
            
            echo json_encode(['success' => true, 'message' => 'Pago registrado correctamente']);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al registrar el pago: ' . $e->getMessage()]);
        }
    }

    /**
     * Lee los adelantos a usar enviados desde el formulario de cobro: JSON [{id, monto}].
     */
    private function leerAdelantos()
    {
        $raw = $_POST['adelantos'] ?? '[]';
        $lista = is_string($raw) ? json_decode($raw, true) : $raw;
        return deuda::normalizarAdelantos(is_array($lista) ? $lista : []);
    }

    /**
     * Adelantos pendientes (a favor) de un cliente, para el formulario de cobro.
     */
    public function adelantosPendientesCliente()
    {
        $id_cliente = (int)($_REQUEST['id_cliente'] ?? 0);
        $adelantos = $id_cliente > 0 ? $this->adelanto->ListarPendientesPorCliente($id_cliente) : [];
        echo json_encode(['success' => true, 'adelantos' => $adelantos]);
    }

    public function cobroEspecificoMultiple()
    {
        try {
            $id_deuda = $_POST['id_deuda'];
            $metodos_pago = json_decode($_POST['metodos_pago'] ?? '[]', true);
            $metodos_pago = is_array($metodos_pago) ? $metodos_pago : [];
            $adelantos = $this->leerAdelantos();
            $total_pagar = floatval($_POST['total_pagar'] ?? 0); // solo métodos de pago (sin adelantos)
			$emitir_recibo_contable = isset($_POST['emitir_recibo_contable']) ? (int)$_POST['emitir_recibo_contable'] : 1;
			$nro_recibo = isset($_POST['nro_recibo']) ? trim((string)$_POST['nro_recibo']) : '';
            
            if (empty($metodos_pago) && empty($adelantos)) {
                echo json_encode(['success' => false, 'message' => 'Debe proporcionar al menos un método de pago o un adelanto']);
                return;
            }
            
            if ($total_pagar <= 0 && empty($adelantos)) {
                echo json_encode(['success' => false, 'message' => 'El total a pagar debe ser mayor a 0']);
                return;
            }
            
            // Obtener la deuda para validar el saldo
            $deuda = $this->model->Obtener($id_deuda);
            
            if (!$deuda) {
                echo json_encode(['success' => false, 'message' => 'Deuda no encontrada']);
                return;
            }
            
            if ($total_pagar > $deuda->saldo) {
                echo json_encode(['success' => false, 'message' => 'El total a pagar excede el saldo de la deuda']);
                return;
            }
            
            // Obtener tipos de cambio del último cierre del usuario
            $tipos_cambio = $this->model->obtenerTiposCambioActuales($_SESSION['user_id']);
            
            // Registrar el pago múltiple
			// Los adelantos seleccionados se descuentan primero; el modelo valida que no exceda el saldo
			$resultado = $this->model->registrarPagoMultiple($id_deuda, $metodos_pago, $tipos_cambio, $emitir_recibo_contable == 1, $nro_recibo, $adelantos);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Pago registrado correctamente',
				'grupo_pago_id' => $resultado['grupo_pago_id'],
				'emitir_recibo_contable' => $resultado['emitir_recibo_contable'] ?? ($emitir_recibo_contable == 1),
				'nro_recibo' => $resultado['nro_recibo'] ?? null
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al registrar el pago: ' . $e->getMessage()]);
        }
    }

    public function pagoTotalMultiple()
    {
        try {
            $id_cliente = $_POST['id_cliente'];
            $metodos_pago = json_decode($_POST['metodos_pago'] ?? '[]', true);
            $metodos_pago = is_array($metodos_pago) ? $metodos_pago : [];
            $adelantos = $this->leerAdelantos();
            $total_pagar = floatval($_POST['total_pagar'] ?? 0); // solo métodos de pago (sin adelantos)
			$emitir_recibo_contable = isset($_POST['emitir_recibo_contable']) ? (int)$_POST['emitir_recibo_contable'] : 1;
			$nro_recibo = isset($_POST['nro_recibo']) ? trim((string)$_POST['nro_recibo']) : '';
            
            if (empty($metodos_pago) && empty($adelantos)) {
                echo json_encode(['success' => false, 'message' => 'Debe proporcionar al menos un método de pago o un adelanto']);
                return;
            }
            
            if ($total_pagar <= 0 && empty($adelantos)) {
                echo json_encode(['success' => false, 'message' => 'El total a pagar debe ser mayor a 0']);
                return;
            }
            
            // Obtener deudas del cliente ordenadas por fecha (más vieja primero)
            $deudas = $this->model->listarDeudasPorClienteOrdenadas($id_cliente);
            
            if (empty($deudas)) {
                echo json_encode(['success' => false, 'message' => 'No se encontraron deudas para este cliente']);
                return;
            }
            
            // Obtener tipos de cambio del último cierre del usuario
            $tipos_cambio = $this->model->obtenerTiposCambioActuales($_SESSION['user_id']);
            
            // Generar ID único para este grupo de pagos totales
            $grupo_pago_id = 'PT_' . date('YmdHis') . '_' . uniqid();
            
            // Agregar el grupo_pago_id a cada método de pago
            foreach ($metodos_pago as &$metodo) {
                $metodo['grupo_pago_id'] = $grupo_pago_id;
            }
            
            $cantidad_restante = $total_pagar;
            $adelantos_restantes = $adelantos; // se consumen deuda por deuda (primero los adelantos, luego el dinero)
            $deudas_procesadas = [];
            
            foreach ($deudas as $deuda) {
                if ($cantidad_restante <= 0 && empty($adelantos_restantes)) break;
                
                if ($deuda->saldo > 0) {
                    // Registrar el pago múltiple para esta deuda específica
					$aplicado = $this->model->registrarPagoMultipleDeuda($deuda->id, $metodos_pago, $tipos_cambio, max(0, $cantidad_restante), $total_pagar, $emitir_recibo_contable == 1, $nro_recibo, $adelantos_restantes, $grupo_pago_id);
                    
                    $deudas_procesadas[] = [
                        'id' => $deuda->id,
                        'concepto' => $deuda->concepto,
                        'pago' => $aplicado['efectivo'] + $aplicado['adelantos'],
                        'adelantos' => $aplicado['adelantos']
                    ];
                    
                    $cantidad_restante -= $aplicado['efectivo'];
                }
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Pago procesado correctamente',
                'grupo_pago_id' => $grupo_pago_id,
                'emitir_recibo_contable' => ($emitir_recibo_contable == 1),
                'deudas_procesadas' => $deudas_procesadas,
                'cantidad_restante' => $cantidad_restante,
                'adelanto_sin_usar' => array_sum(array_column($adelantos_restantes, 'monto'))
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al procesar el pago: ' . $e->getMessage()]);
        }
    }

    public function obtenerSiguienteNumeroRecibo()
    {
        try {
            $nro = $this->model->obtenerSiguienteNumeroRecibo();
            echo json_encode([
                'success' => true,
                'nro_recibo' => $nro,
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error al obtener el siguiente número de recibo',
            ]);
        }
    }

    public function generarReciboDineroPDF()
    {
        try {
            $grupo_pago_id = $_GET['grupo_pago_id'] ?? $_POST['grupo_pago_id'] ?? '';
            $download = $_GET['download'] ?? '';
            $anulado = $_GET['anulado'] ?? '';
            if (empty($grupo_pago_id)) {
                die('ID de grupo de pago requerido');
            }

            $url = 'view/deuda/recibo_dinero_tcpdf.php?grupo_pago_id=' . urlencode($grupo_pago_id);
            if ($download) {
                $url .= '&download=1';
            }
            if ($anulado) {
                $url .= '&anulado=1';
            }

            header('Location: ' . $url);
            exit;
        } catch (Exception $e) {
            die('Error al generar recibo de dinero PDF: ' . $e->getMessage());
        }
    }

    public function revertirPagoMultiple()
    {
        try {
            $grupo_pago_id = $_POST['grupo_pago_id'];
            
            if (empty($grupo_pago_id)) {
                echo json_encode(['success' => false, 'message' => 'ID de grupo de pago requerido']);
                return;
            }
            
            $resultado = $this->model->revertirPagoMultiple($grupo_pago_id);
            
            echo json_encode([
                'success' => true,
                'message' => 'Pago revertido correctamente',
                'detalles' => $resultado
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al revertir el pago: ' . $e->getMessage()]);
        }
    }

    public function listarPagosMultiples()
    {
        try {
            $id_cliente = $_GET['id_cliente'] ?? null;
            
            if ($id_cliente) {
                // Si se especifica cliente, obtener TODAS las deudas del cliente (incluidas saldadas) para buscar pagos múltiples
                $deudas_cliente = $this->model->listarTodasDeudasPorCliente($id_cliente);
                $ids_deudas = array_map(function($deuda) { return $deuda->id; }, $deudas_cliente);
                
                if (empty($ids_deudas)) {
                    echo json_encode(['success' => true, 'pagos' => [], 'debug' => 'No se encontraron deudas para el cliente']);
                    return;
                }
                
                // Obtener pagos múltiples que afecten a estas deudas
                $pagos = $this->model->obtenerPagosMultiplesPorCliente($ids_deudas);
            } else {
                $pagos = $this->model->obtenerPagosMultiples();
            }
            
            echo json_encode([
                'success' => true,
                'pagos' => $pagos,
                'debug' => [
                    'id_cliente' => $id_cliente,
                    'ids_deudas' => $ids_deudas ?? null,
                    'cantidad_pagos' => count($pagos)
                ]
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al obtener pagos: ' . $e->getMessage()]);
        }
    }

    public function obtenerMetodosPago()
    {
        try {
            $metodos = $this->metodo->Listar();
            $metodos_array = [];
            
            foreach ($metodos as $metodo) {
                $metodos_array[] = [
                    'id' => $metodo->id,
                    'metodo' => $metodo->metodo
                ];
            }
            
            echo json_encode(['success' => true, 'metodos' => $metodos_array]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al obtener métodos: ' . $e->getMessage()]);
        }
    }

    public function obtenerTiposCambio()
    {
        try {
            $tipos_cambio = $this->model->obtenerTiposCambioActuales($_SESSION['user_id']);
            echo json_encode(['success' => true, 'tipos_cambio' => $tipos_cambio]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al obtener tipos de cambio: ' . $e->getMessage()]);
        }
    }

    public function obtenerDetalleRecibo()
    {
        try {
            $grupo_pago_id = $_POST['grupo_pago_id'];
            
            if (empty($grupo_pago_id)) {
                echo json_encode(['success' => false, 'message' => 'ID de grupo de pago requerido']);
                return;
            }

            $detalle = $this->model->obtenerDetalleRecibo($grupo_pago_id);
            echo json_encode(['success' => true, 'detalle' => $detalle]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al obtener detalle del recibo: ' . $e->getMessage()]);
        }
    }

    public function obtenerRecibosCliente()
    {
        try {
            error_log("DEBUG: obtenerRecibosCliente llamado");
            $id_cliente = $_POST['id_cliente'];
            error_log("DEBUG: id_cliente recibido: " . $id_cliente);
            
            if (empty($id_cliente)) {
                echo json_encode(['success' => false, 'message' => 'ID de cliente requerido']);
                return;
            }

            $recibos = $this->model->obtenerRecibosCliente($id_cliente);
            error_log("DEBUG: recibos obtenidos: " . count($recibos));
            echo json_encode(['success' => true, 'recibos' => $recibos]);
            
        } catch (Exception $e) {
            error_log("DEBUG: Error en obtenerRecibosCliente: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error al obtener recibos del cliente: ' . $e->getMessage()]);
        }
    }

    public function obtenerRecibosAnulados()
    {
        try {
            $id_cliente = $_POST['id_cliente'];
            
            if (empty($id_cliente)) {
                echo json_encode(['success' => false, 'message' => 'ID de cliente requerido']);
                return;
            }

            $recibos = $this->model->obtenerRecibosAnulados($id_cliente);
            echo json_encode(['success' => true, 'recibos' => $recibos]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al obtener recibos anulados del cliente: ' . $e->getMessage()]);
        }
    }

    public function generarReciboPDF()
    {
        try {
            $grupo_pago_id = $_GET['grupo_pago_id'] ?? $_POST['grupo_pago_id'] ?? '';
            $download = $_GET['download'] ?? '';
            $anulado = $_GET['anulado'] ?? '';
            
            if (empty($grupo_pago_id)) {
                die('ID de grupo de pago requerido');
            }

            // Construir URL con parámetros
            $url = 'view/deuda/recibo_tcpdf.php?grupo_pago_id=' . urlencode($grupo_pago_id);
            if ($download) {
                $url .= '&download=1';
            }
            if ($anulado) {
                $url .= '&anulado=1';
            }
            
            // Redirigir al archivo TCPDF
            header('Location: ' . $url);
            exit;
            
        } catch (Exception $e) {
            die('Error al generar recibo PDF: ' . $e->getMessage());
        }
    }
}
