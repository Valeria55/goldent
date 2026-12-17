<?php
require_once __DIR__ . '/adelanto.php';

class deuda
{
	private $pdo;
	private $pdo_tienda;

	public $id;
	public $id_cliente;
	public $id_venta;
	public $fecha;
	public $vencimiento;
	public $concepto;
	public $monto;
	public $saldo;
	public $sucursal;
	public $devolucion;

	public function __CONSTRUCT()
	{
		try {
			$this->pdo = Database::StartUp();
		} catch (Exception $e) {
			die($e->getMessage());
		}
		adelanto::asegurarTablaAplicados($this->pdo);
	}

	/* =====================================================================
	 * ADELANTOS APLICADOS A DEUDAS
	 * Un adelanto ya generó su ingreso al cargarse, por eso al usarlo para
	 * descontar una deuda NO se registra ningún ingreso: se guarda en
	 * `adelantos_aplicados` vinculado al grupo de pago (recibo).
	 * Un adelanto puede usarse en partes; disponible = monto - usos.
	 * SQL: scripts/migrations/202612170001_adelantos_aplicados.sql
	 * ===================================================================== */

	/**
	 * Tabla derivada con todos los movimientos de cobro de deudas:
	 * ingresos (efectivo, transferencia, etc.) + adelantos aplicados.
	 * Mantiene los nombres de columnas de `ingresos` para reutilizar las consultas.
	 */
	private function sqlMovimientosCobro()
	{
		return "(
			SELECT i.id AS id_ingreso, NULL AS id_adelanto_aplicado, i.pago_deuda, i.id_deuda, i.id_cliente, i.id_usuario,
				i.monto, i.cambio, i.fecha, i.forma_pago, i.moneda, i.concepto, COALESCE(i.anulado, 0) AS anulado
			FROM ingresos i
			WHERE i.pago_deuda IS NOT NULL AND i.pago_deuda != ''
			UNION ALL
			SELECT NULL AS id_ingreso, aa.id AS id_adelanto_aplicado, aa.grupo_pago_id, aa.id_deuda, aa.id_cliente, aa.id_usuario,
				aa.monto_aplicado, 1, aa.fecha, 'Adelanto', 'GS', CONCAT('Adelanto #', aa.id_adelanto), aa.anulado
			FROM adelantos_aplicados aa
			WHERE aa.id_deuda IS NOT NULL AND aa.grupo_pago_id IS NOT NULL
		)";
	}

	/**
	 * Normaliza la lista de adelantos a usar: [['id' => int, 'monto' => float], ...] (montos > 0, sin repetidos).
	 */
	public static function normalizarAdelantos($adelantos)
	{
		$resultado = array();
		if (!is_array($adelantos)) {
			return $resultado;
		}
		foreach ($adelantos as $item) {
			$id = (int)(is_array($item) ? ($item['id'] ?? 0) : 0);
			$monto = round(floatval(is_array($item) ? ($item['monto'] ?? 0) : 0));
			if ($id <= 0 || $monto <= 0) {
				continue;
			}
			if (isset($resultado[$id])) {
				$resultado[$id]['monto'] += $monto;
			} else {
				$resultado[$id] = array('id' => $id, 'monto' => $monto);
			}
		}
		return array_values($resultado);
	}

	/**
	 * Disponible de un adelanto (monto - usos en deudas no anulados).
	 */
	private function disponibleAdelanto($adelanto)
	{
		$stm = $this->pdo->prepare("SELECT COALESCE(SUM(monto_aplicado), 0) FROM adelantos_aplicados WHERE id_adelanto = ? AND anulado = 0");
		$stm->execute(array($adelanto->id));
		return round(floatval($adelanto->monto) - floatval($stm->fetchColumn()));
	}

	/**
	 * Aplica adelantos a una deuda. Debe llamarse dentro de una transacción abierta.
	 * $adelantos (por referencia): [['id','monto' => monto a usar]]; se descuenta lo usado y
	 * queda lo pendiente de usar (para la siguiente deuda en un pago total).
	 * No registra ingresos. Devuelve el total aplicado (Gs).
	 */
	private function aplicarAdelantosDeuda($deuda, array &$adelantos, $monto_maximo, $grupo_pago_id, $id_usuario, $fecha)
	{
		$total_aplicado = 0;
		$monto_maximo = round(floatval($monto_maximo));

		foreach ($adelantos as $k => $item) {
			$falta = $monto_maximo - $total_aplicado;
			if ($falta <= 0) {
				break;
			}
			if ($item['monto'] <= 0) {
				continue;
			}

			$stm = $this->pdo->prepare("SELECT * FROM adelantos WHERE id = ? FOR UPDATE");
			$stm->execute(array($item['id']));
			$adelanto = $stm->fetch(PDO::FETCH_OBJ);

			if (
				!$adelanto
				|| (int)$adelanto->id_cliente !== (int)$deuda->id_cliente
				|| $adelanto->estado !== 'PENDIENTE'
				|| (int)$adelanto->anulado !== 0
				|| $adelanto->activo !== 'SI'
			) {
				throw new Exception("El adelanto #" . $item['id'] . " no está disponible para este cliente");
			}

			$disponible = $this->disponibleAdelanto($adelanto);
			if ($item['monto'] > $disponible) {
				throw new Exception("El monto a usar del adelanto #" . $adelanto->id . " (Gs. " . number_format($item['monto'], 0, ',', '.') . ") supera su disponible (Gs. " . number_format($disponible, 0, ',', '.') . ")");
			}

			$aplicar = min($item['monto'], $falta);

			$stm = $this->pdo->prepare("
				INSERT INTO adelantos_aplicados (id_adelanto, id_deuda, id_cliente, grupo_pago_id, monto_aplicado, fecha, id_usuario)
				VALUES (?, ?, ?, ?, ?, ?, ?)
			");
			$stm->execute(array($adelanto->id, $deuda->id, $deuda->id_cliente, $grupo_pago_id, $aplicar, $fecha, $id_usuario));

			// Si se agotó, el adelanto queda UTILIZADO; si no, sigue PENDIENTE con su disponible
			if ($disponible - $aplicar <= 0) {
				$stm = $this->pdo->prepare("UPDATE adelantos SET estado = 'UTILIZADO' WHERE id = ?");
				$stm->execute(array($adelanto->id));
			}

			$adelantos[$k]['monto'] = $item['monto'] - $aplicar;
			$total_aplicado += $aplicar;
		}

		// Quitar los adelantos ya consumidos por completo
		$adelantos = array_values(array_filter($adelantos, function ($a) {
			return $a['monto'] > 0;
		}));

		return $total_aplicado;
	}

	/**
	 * Revierte los adelantos aplicados de un grupo de pago (dentro de una transacción abierta):
	 * se anula SOLO lo usado en este cobro y ese monto vuelve al disponible del adelanto.
	 * Lo que el adelanto tenga reservado en presupuestos/ventas no se toca.
	 */
	private function revertirAdelantosAplicados($grupo_pago_id)
	{
		$stm = $this->pdo->prepare("SELECT * FROM adelantos_aplicados WHERE grupo_pago_id = ? AND anulado = 0");
		$stm->execute(array($grupo_pago_id));
		$aplicados = $stm->fetchAll(PDO::FETCH_OBJ);

		$stm = $this->pdo->prepare("UPDATE adelantos_aplicados SET anulado = 1 WHERE grupo_pago_id = ?");
		$stm->execute(array($grupo_pago_id));

		// PENDIENTE si vuelve a tener disponible, UTILIZADO si sigue agotado
		$ids_adelanto = array_unique(array_map(function ($a) {
			return (int)$a->id_adelanto;
		}, $aplicados));
		foreach ($ids_adelanto as $id_adelanto) {
			$stm = $this->pdo->prepare("
				UPDATE adelantos a
				SET a.estado = IF(a.monto - (SELECT COALESCE(SUM(aa.monto_aplicado), 0) FROM adelantos_aplicados aa WHERE aa.id_adelanto = a.id AND aa.anulado = 0) > 0, 'PENDIENTE', 'UTILIZADO')
				WHERE a.id = ? AND a.anulado = 0 AND a.activo = 'SI'
			");
			$stm->execute(array($id_adelanto));
		}

		return $aplicados;
	}

	/* =====================================================================
	 * ESTADO DE CUENTA DEL CLIENTE (extracto)
	 * ===================================================================== */

	/**
	 * Reúne todo lo necesario para el estado de cuenta de un cliente:
	 * deudas (cargos), pagos (recibos activos), cobros antiguos y movimientos de cuenta corriente.
	 */
	/**
	 * Agrupa los nombres de pacientes de una venta (lista separada por '||'
	 * de GROUP_CONCAT) para no repetirlos:
	 *  - ignora mayúsculas/minúsculas, acentos, espacios y signos sobrantes;
	 *  - descarta un nombre que es el comienzo de otro ("LILIANA" dentro de "LILIANA LEZCANO");
	 *  - une variantes que difieren en una sola letra ("LEZCANO" / "LEZCANZO"),
	 *    quedándose con la que más se repite.
	 * Devuelve los nombres separados por ", ".
	 */
	public static function agruparPacientes($lista)
	{
		if ($lista === null || trim((string)$lista) === '') return '';

		$clave = function ($t) {
			$t = mb_strtoupper($t, 'UTF-8');
			$t = strtr($t, array('Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N'));
			$t = preg_replace('/[^A-Z0-9]+/', ' ', $t);
			return trim($t);
		};

		$grupos = array(); // clave => [nombre, cantidad, orden]
		$orden = 0;
		foreach (explode('||', (string)$lista) as $nombre) {
			$nombre = trim(preg_replace('/\s+/u', ' ', $nombre), " \t,.;-");
			if ($nombre === '') continue;
			$k = $clave($nombre);
			if ($k === '') continue;
			if (!isset($grupos[$k])) $grupos[$k] = array('nombre' => $nombre, 'cant' => 0, 'orden' => $orden++);
			$grupos[$k]['cant']++;
		}

		// Unir variantes casi iguales (mismo primer nombre y diferencia mínima)
		$claves = array_keys($grupos);
		foreach ($claves as $a) {
			foreach ($claves as $b) {
				if ($a === $b || !isset($grupos[$a]) || !isset($grupos[$b])) continue;
				if (strlen($a) < 10 || strlen($b) < 10) continue;
				if (strtok($a, ' ') !== strtok($b, ' ')) continue;
				if (levenshtein($a, $b) <= 1) {
					// conserva el más repetido (o el primero que apareció)
					$ganador = ($grupos[$b]['cant'] > $grupos[$a]['cant']) ? $b : $a;
					$perdedor = ($ganador === $a) ? $b : $a;
					$grupos[$ganador]['cant'] += $grupos[$perdedor]['cant'];
					$grupos[$ganador]['orden'] = min($grupos[$ganador]['orden'], $grupos[$perdedor]['orden']);
					unset($grupos[$perdedor]);
				}
			}
		}

		// Descartar nombres que son el comienzo de otro más completo
		foreach (array_keys($grupos) as $a) {
			foreach (array_keys($grupos) as $b) {
				if ($a !== $b && isset($grupos[$a]) && isset($grupos[$b]) && strpos($b . ' ', $a . ' ') === 0) {
					$grupos[$b]['orden'] = min($grupos[$b]['orden'], $grupos[$a]['orden']);
					unset($grupos[$a]);
					break;
				}
			}
		}

		uasort($grupos, function ($x, $y) { return $x['orden'] - $y['orden']; });
		return implode(', ', array_map(function ($g) { return $g['nombre']; }, $grupos));
	}

	public function datosEstadoCuenta($id_cliente)
	{
		$id_cliente = (int)$id_cliente;
		$datos = array('deudas' => array(), 'pagos' => array(), 'saldo_sistema' => 0);

		// Cargos: deudas del cliente (facturas a crédito y deudas manuales)
		$stm = $this->pdo->prepare("
			SELECT d.id, d.fecha, d.vencimiento, d.concepto, d.monto, d.saldo, d.id_venta,
				(SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta AND d.id_venta > 0 LIMIT 1) AS nro_comprobante,
				(SELECT GROUP_CONCAT(v.paciente SEPARATOR '||') FROM ventas v WHERE v.id_venta = d.id_venta AND d.id_venta > 0 AND COALESCE(TRIM(v.paciente), '') <> '') AS paciente
			FROM deudas d
			WHERE d.id_cliente = ? AND d.monto > 0
			ORDER BY d.fecha ASC, d.id ASC
		");
		$stm->execute(array($id_cliente));
		$datos['deudas'] = $stm->fetchAll(PDO::FETCH_OBJ);
		foreach ($datos['deudas'] as $d) {
			$d->paciente = self::agruparPacientes($d->paciente);
		}

		$comprobantes = array();
		foreach ($datos['deudas'] as $d) {
			$datos['saldo_sistema'] += floatval($d->saldo);
			$comprobantes[$d->id] = $d->nro_comprobante ?: ('Deuda #' . $d->id);
		}

		// Pagos: recibos (grupos) activos, con el monto aplicado a las deudas
		$mov = $this->sqlMovimientosCobro();
		$stm = $this->pdo->prepare("
			SELECT pd.grupo_pago_id, MIN(pd.fecha) AS fecha, MAX(pd.nro_recibo) AS nro_recibo,
				SUM(pd.monto_aplicado) AS total, GROUP_CONCAT(DISTINCT pd.id_deuda) AS deudas
			FROM pagos_detalle pd
			WHERE pd.id_cliente = ?
			  AND pd.grupo_pago_id IN (SELECT m.pago_deuda FROM $mov m WHERE COALESCE(m.anulado, 0) = 0)
			GROUP BY pd.grupo_pago_id
			ORDER BY MIN(pd.fecha) ASC
		");
		$stm->execute(array($id_cliente));
		$grupos = $stm->fetchAll(PDO::FETCH_OBJ);

		// Métodos de cada recibo (dinero y adelantos)
		$metodos = array();
		if (!empty($grupos)) {
			$ph = implode(',', array_fill(0, count($grupos), '?'));
			$stm = $this->pdo->prepare("
				SELECT m.pago_deuda,
					GROUP_CONCAT(DISTINCT CASE WHEN m.id_ingreso IS NOT NULL THEN m.forma_pago END SEPARATOR ', ') AS dinero,
					GROUP_CONCAT(CASE WHEN m.id_adelanto_aplicado IS NOT NULL THEN m.concepto END SEPARATOR ', ') AS adelantos
				FROM $mov m
				WHERE m.pago_deuda IN ($ph) AND COALESCE(m.anulado, 0) = 0
				GROUP BY m.pago_deuda
			");
			$stm->execute(array_map(function ($g) { return $g->grupo_pago_id; }, $grupos));
			foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $r) {
				$metodos[$r->pago_deuda] = trim(implode(', ', array_filter(array($r->dinero, $r->adelantos))), ', ');
			}
		}

		foreach ($grupos as $g) {
			$facturas = array();
			foreach (array_filter(explode(',', (string)$g->deudas)) as $idd) {
				$facturas[] = $comprobantes[$idd] ?? ('Deuda #' . $idd);
			}
			$datos['pagos'][] = (object)array(
				'fecha' => $g->fecha,
				'recibo' => $g->nro_recibo ?: '-',
				'metodos' => $metodos[$g->grupo_pago_id] ?? '',
				'facturas' => implode(', ', $facturas),
				'total' => floatval($g->total)
			);
		}

		// Cobros antiguos (registrados directamente como ingreso, sin recibo agrupado)
		if (!empty($comprobantes)) {
			$ph = implode(',', array_fill(0, count($comprobantes), '?'));
			$stm = $this->pdo->prepare("
				SELECT i.fecha, i.comprobante, i.forma_pago, i.id_deuda, (i.monto * COALESCE(i.cambio, 1)) AS total
				FROM ingresos i
				WHERE i.id_deuda IN ($ph) AND (i.pago_deuda IS NULL OR i.pago_deuda = '') AND i.anulado IS NULL
				ORDER BY i.fecha ASC
			");
			$stm->execute(array_keys($comprobantes));
			foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $i) {
				$datos['pagos'][] = (object)array(
					'fecha' => $i->fecha,
					'recibo' => $i->comprobante ?: '-',
					'metodos' => $i->forma_pago,
					'facturas' => $comprobantes[$i->id_deuda] ?? '',
					'total' => floatval($i->total)
				);
			}
			usort($datos['pagos'], function ($a, $b) { return strcmp($a->fecha, $b->fecha); });
		}

		return $datos;
	}

	/**
	 * Productos de una venta (para el detalle de facturas en el estado de cuenta).
	 */
	public function productosVenta($id_venta)
	{
		$stm = $this->pdo->prepare("
			SELECT COALESCE(p.producto, v.id_producto) AS producto, v.cantidad, v.precio_venta, v.subtotal, v.descuento, v.total, v.paciente
			FROM ventas v
			LEFT JOIN productos p ON p.id = v.id_producto
			WHERE v.id_venta = ?
			ORDER BY v.id ASC
		");
		$stm->execute(array((int)$id_venta));
		return $stm->fetchAll(PDO::FETCH_OBJ);
	}

	/**
	 * Adelantos aplicados a una deuda (para mostrar en la tabla de deudas).
	 */
	public function listarAdelantosAplicadosDeuda($id_deuda)
	{
		try {
			$stm = $this->pdo->prepare("SELECT * FROM adelantos_aplicados WHERE id_deuda = ? AND grupo_pago_id IS NOT NULL AND anulado = 0 ORDER BY id ASC");
			$stm->execute(array($id_deuda));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			return array();
		}
	}

	public function Listar()
	{
		try {
			$result = array();

			$stm = $this->pdo->prepare("SELECT *, d.id as id, c.id as id_cliente, (SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as nro_comprobante, (SELECT v.id_adelanto FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as id_adelanto, (SELECT v.id_presupuesto FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as id_presupuesto
				FROM deudas d 
				LEFT JOIN clientes c ON d.id_cliente = c.id 
				WHERE d.saldo > 0 
				ORDER BY d.id DESC");
			$stm->execute();

			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ListarSaldados()
	{
		try {
			$result = array();

			$stm = $this->pdo->prepare("SELECT *, d.id as id, c.id as id_cliente FROM deudas d LEFT JOIN clientes c ON d.id_cliente = c.id WHERE saldo = 0 ORDER BY d.id DESC");
			$stm->execute();

			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ListarAgrupadoCliente()
	{
		try {
			$result = array();

			$stm = $this->pdo->prepare("SELECT *, d.id as id, c.id as id_cliente, SUM(monto) as monto, SUM(saldo) AS saldo FROM deudas d LEFT JOIN clientes c ON d.id_cliente = c.id WHERE saldo > 0 GROUP BY d.id_cliente ORDER BY d.id DESC");
			$stm->execute();

			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listar_cliente_deuda($id)
	{
		try {
			$stm = $this->pdo->prepare("SELECT *, d.id AS id_deuda  
			FROM deudas d
			LEFT JOIN clientes c ON c.id = d.id_cliente
			WHERE id_cliente = ? AND saldo > 0 AND devolucion = 1");
			$stm->execute(array($id));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ListarDia($fecha)
	{
		try {
			$stm = $this->pdo
				->prepare("SELECT * FROM deudas d LEFT JOIN clientes c ON d.id_cliente = c.id WHERE Cast(fecha as date) = ?");


			$stm->execute(array($fecha));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ListarMes($fecha)
	{
		try {
			$stm = $this->pdo
				->prepare("SELECT * FROM deudas d LEFT JOIN clientes c ON d.id_cliente = c.id WHERE MONTH(fecha) = MONTH(?) AND YEAR(fecha) = YEAR(?)");


			$stm->execute(array($fecha, $fecha));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ListarRango($desde, $hasta)
	{
		try {
			$stm = $this->pdo->prepare("SELECT d.fecha, d.concepto, d.monto, d.saldo, c.nombre 
									FROM deudas d 
									LEFT JOIN clientes c ON d.id_cliente = c.id 
									WHERE CAST(d.fecha AS date) >= ? AND CAST(d.fecha AS date) <= ? AND d.saldo > 0
									ORDER BY d.fecha ASC");


			$stm->execute(array($desde, $hasta));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Obtener($id)
	{
		try {
			$stm = $this->pdo
				->prepare("SELECT *, d.id FROM deudas d LEFT JOIN clientes c ON d.id_cliente = c.id WHERE d.id = ?");


			$stm->execute(array($id));
			return $stm->fetch(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Ultimo()
	{
		try {
			$stm = $this->pdo
				->prepare("SELECT MAX(id) as id FROM deudas");
			$stm->execute();
			return $stm->fetch(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listar_cliente($id)
	{
		try {
			$stm = $this->pdo
				->prepare("SELECT * FROM deudas WHERE id_cliente = ? AND saldo > 0");


			$stm->execute(array($id));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Eliminar($id)
	{
		try {
			$stm = $this->pdo
				->prepare("DELETE FROM deudas WHERE id = ?");

			$stm->execute(array($id));
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function AnularVenta($id)
	{
		try {
			$stm = $this->pdo
				->prepare("DELETE FROM deudas WHERE id_venta = ?");

			$stm->execute(array($id));
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function ResumenPorVenta($id_venta)
	{
		try {
			$stm = $this->pdo->prepare("SELECT SUM(monto) AS monto, SUM(saldo) AS saldo FROM deudas WHERE id_venta = ?");
			$stm->execute(array($id_venta));

			return $stm->fetch(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}


	public function AgrupadoMes($desde, $hasta, $anho)
	{
		try {
			$result = array();
			$mes = date('Y-m') . '-01';
			$fecha = date('Y-m-d');
			if ($anho > 0) {
				$anho = "AND YEAR(i.fecha) = $anho";
				$rango = "";
			} else {
				$anho = "";

				if ($desde != '') {
					if ($hasta != '') {
						$rango = " AND CAST(i.fecha as date) >= '$desde' AND CAST(i.fecha as date) <= '$hasta'";
					} else {
						$rango = " AND CAST(i.fecha as date) >= '$desde' AND CAST(i.fecha as date) <= '$fecha'";
					}
				} else {
					if ($hasta != '') {
						$rango = " AND CAST(i.fecha as date) >= '$mes' AND CAST(i.fecha as date) <= '$hasta'";
					} else {
						$rango = " AND CAST(i.fecha as date) >= '$mes' AND CAST(i.fecha as date) <= '$fecha'";
					}
				}
			}

			$sql = "SELECT i.concepto, i.fecha, SUM(i.monto) as monto, SUM(i.saldo) as saldo, c.nombre AS nombre 
			FROM deudas i
			LEFT JOIN clientes c ON c.id=i.id_cliente
			WHERE saldo > 0 $rango $anho 
			GROUP BY i.id_cliente ORDER BY i.id DESC";

			$stm = $this->pdo->prepare($sql);
			$stm->execute();
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function SumarSaldo($data)
	{
		try {
			$sql = "UPDATE deudas SET saldo = saldo + ? WHERE id = ?";

			$this->pdo->prepare($sql)
				->execute(
					array($data->monto, $data->id)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Actualizar($data)
	{
		try {
			$sql = "UPDATE deudas SET 
						id_cliente    = ?,
						id_venta      = ?,
						fecha      	  = ?,
						vencimiento	  = ?,
						concepto      = ?, 
						monto         = ?,
						saldo         = ?,
						sucursal      = ?,
						devolucion      = ?
                        
				    WHERE id = ?";

			$this->pdo->prepare($sql)
				->execute(
					array(
						$data->id_cliente,
						$data->id_venta,
						$data->fecha,
						$data->vencimiento,
						$data->concepto,
						$data->monto,
						$data->saldo,
						$data->sucursal,
						$data->devolucion,
						$data->id
					)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}


	public function EditarMonto($id_venta, $monto)
	{
		try {
			$sql = "UPDATE deudas SET 
						monto    = ?
				    WHERE id_venta = ?";

			$this->pdo->prepare($sql)
				->execute(
					array(
						$monto,
						$id_venta
					)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Restar($data)
	{
		try {
			$sql = "UPDATE deudas SET 
					
					saldo = saldo - ?
                        
				    WHERE id = ?";

			$this->pdo->prepare($sql)
				->execute(
					array(
						$data->monto,
						$data->id
					)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Guardar($data)
	{
		try {
			$sql = "INSERT INTO deudas (id_cliente, id_venta, fecha, vencimiento, concepto, monto, saldo, sucursal, devolucion) 
		        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

			$this->pdo->prepare($sql)
				->execute(
					array(
						$data->id_cliente,
						$data->id_venta,
						$data->fecha,
						$data->vencimiento,
						$data->concepto,
						$data->monto,
						$data->saldo,
						$data->sucursal,
						$data->devolucion
					)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function Registrar($data)
	{
		try {
			$sql = "INSERT INTO deudas (id_cliente, id_venta, fecha, vencimiento, concepto, monto, saldo, sucursal, devolucion) 
		        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

			$this->pdo->prepare($sql)
				->execute(
					array(
						$data->id_cliente,
						$data->id_venta,
						$data->fecha,
						$data->vencimiento,
						$data->concepto,
						$data->monto,
						$data->saldo,
						$data->sucursal,
						$data->devolucion
					)
				);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function RegistrarTaller($data)
	{
		try {
			// Asegúrate de que los datos de entrada sean válidos
			// (Aquí podrías añadir validaciones específicas para cada campo)
			// ...	
			$this->pdo_tienda = Database::StartUp_taller();

			$sql = "INSERT INTO deudas (id_cliente, id_venta, fecha, vencimiento, concepto, monto, saldo, sucursal, devolucion) 
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

			$stmt = $this->pdo_tienda->prepare($sql);

			// Ejecución de la consulta preparada con manejo de errores
			if ($stmt->execute([
				$data->id_cliente,
				$data->id_venta,
				$data->fecha,
				$data->vencimiento,
				$data->concepto,
				$data->monto,
				$data->saldo,
				$data->sucursal,
				$data->devolucion
			])) {
				// Opcional: Devuelve algún indicador de éxito o el ID de la fila insertada
				return ['success' => true, 'id' => $this->pdo_tienda->lastInsertId()];
			} else {
				// Manejar el caso en que la ejecución falla
				return ['success' => false, 'error' => 'Error al insertar datos.'];
			}
		} catch (PDOException $e) {
			// Manejo de errores específicos de la base de datos
			return ['success' => false, 'error' => $e->getMessage()];
		} finally {
			// Asegurar que la conexión se cierre en cualquier caso
			$this->pdo_tienda = null;
		}
	}

	/**
	 * Obtiene resumen de cuentas por cobrar para un período específico
	 */
	public function ResumenCuentasPorCobrar($desde, $hasta)
	{
		try {
			// SALDO ANTERIOR: TODO el monto de las deudas menos ingresos de cobro de deudas anteriores
			$stm = $this->pdo->prepare("
				SELECT COALESCE(SUM(monto), 0) as total_montos_deudas
				FROM deudas
			");
			$stm->execute();
			$total_montos_deudas = $stm->fetch(PDO::FETCH_OBJ)->total_montos_deudas;

			// Obtener cobros de deudas anteriores a la fecha especificada (ingresos con cobro de deudas)
			$stm = $this->pdo->prepare("
				SELECT COALESCE(SUM(monto * COALESCE(cambio, 1)), 0) as cobros_deudas_anteriores
				FROM ingresos 
				WHERE fecha < ? 
				AND (categoria = 'Cobro de deuda' OR categoria LIKE '%cobro%' OR categoria LIKE '%deuda%')
				AND anulado IS NULL
			");
			$stm->execute(array($desde));
			$cobros_deudas_anteriores = $stm->fetch(PDO::FETCH_OBJ)->cobros_deudas_anteriores;

			$saldo_anterior = $total_montos_deudas - $cobros_deudas_anteriores;

			// VENTAS A CRÉDITO: ventas con estado 'APROBADO' no anuladas desde la fecha especificada
			$stm = $this->pdo->prepare("
				SELECT COALESCE(SUM(v.total), 0) as ventas_credito
				FROM ventas v
				WHERE v.fecha_venta >= ? AND v.fecha_venta <= ?
				AND v.contado = 'Credito'
				AND v.estado = 'APROBADO'
				AND v.anulado = 0
			");
			$stm->execute(array($desde, $hasta));
			$ventas_credito = $stm->fetch(PDO::FETCH_OBJ)->ventas_credito;

			// COBROS RECIBIDOS: cobros hechos a esas ventas a crédito del período
			$stm = $this->pdo->prepare("
				SELECT COALESCE(SUM(i.monto * COALESCE(i.cambio, 1)), 0) as cobros_recibidos
				FROM ingresos i
				INNER JOIN ventas v ON i.id_venta = v.id_venta
				WHERE v.fecha_venta >= ? AND v.fecha_venta <= ?
				AND v.contado = 'Credito'
				AND v.estado = 'APROBADO'
				AND v.anulado IS NULL
				AND i.anulado IS NULL
				AND i.categoria != 'Transferencia'
			");
			$stm->execute(array($desde, $hasta));
			$cobros_recibidos = $stm->fetch(PDO::FETCH_OBJ)->cobros_recibidos;

			// SALDO FINAL: saldo anterior + ventas a crédito - cobros recibidos
			$saldo_final = $saldo_anterior + $ventas_credito - $cobros_recibidos;

			return (object) [
				'saldo_anterior' => $saldo_anterior,
				'ventas_credito' => $ventas_credito,
				'cobros_recibidos' => $cobros_recibidos,
				'saldo_final' => $saldo_final
			];
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listarClientesConDeudas()
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT 
					c.id as id_cliente,
					c.nombre,
					c.ruc,
					SUM(d.saldo) as total_deuda,
					COUNT(d.id) as cantidad_deudas
				FROM deudas d 
				INNER JOIN clientes c ON d.id_cliente = c.id 
				WHERE d.saldo > 0 
				GROUP BY c.id, c.nombre, c.ruc 
				ORDER BY total_deuda DESC
			");
			$stm->execute();
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listarClientesConPagosMultiples()
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT
					c.id as id_cliente,
					c.nombre,
					c.ruc,
					COUNT(DISTINCT i.pago_deuda) as cantidad_recibos,
					COALESCE(SUM(i.monto * COALESCE(i.cambio, 1)), 0) as total_pagado,
					MAX(i.fecha) as ultima_fecha
				FROM " . $this->sqlMovimientosCobro() . " i
				INNER JOIN clientes c ON i.id_cliente = c.id
				WHERE i.pago_deuda IS NOT NULL AND i.pago_deuda != ''
				AND COALESCE(i.anulado, 0) = 0
				GROUP BY c.id, c.nombre, c.ruc
				ORDER BY ultima_fecha DESC
			");
			$stm->execute();
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function obtenerDetalleReciboDinero($grupo_pago_id, $permitir_anulado = false)
	{
		try {
			$sql = "
				SELECT
					i.id_ingreso,
					i.id_adelanto_aplicado,
					i.concepto,
					i.monto,
					i.fecha,
					i.id_cliente,
					i.id_usuario,
					i.forma_pago,
					i.moneda,
					i.cambio,
					i.anulado,
					c.nombre as cliente_nombre,
					c.ruc as cliente_documento,
					u.user as usuario_nombre
				FROM " . $this->sqlMovimientosCobro() . " i
				LEFT JOIN clientes c ON i.id_cliente = c.id
				LEFT JOIN usuario u ON i.id_usuario = u.id
				WHERE i.pago_deuda = ?
			";

			$params = [$grupo_pago_id];
			if (!$permitir_anulado) {
				$sql .= " AND COALESCE(i.anulado, 0) = 0";
			}

			$sql .= " ORDER BY (i.id_ingreso IS NULL), i.id_ingreso ASC, i.id_adelanto_aplicado ASC";

			$stm = $this->pdo->prepare($sql);
			$stm->execute($params);
			$ingresos = $stm->fetchAll(PDO::FETCH_OBJ);

			return [
				'grupo_pago_id' => $grupo_pago_id,
				'ingresos' => $ingresos
			];
		} catch (Exception $e) {
			throw $e;
		}
	}

	public function listarDeudasPorCliente($id_cliente)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT d.*, (SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as nro_comprobante, (SELECT v.id_adelanto FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as id_adelanto, (SELECT v.id_presupuesto FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as id_presupuesto,
					(SELECT GROUP_CONCAT(v.paciente SEPARATOR '||') FROM ventas v WHERE v.id_venta = d.id_venta AND d.id_venta > 0 AND COALESCE(TRIM(v.paciente), '') <> '') AS paciente
				FROM deudas d
				WHERE d.id_cliente = ? AND d.saldo > 0 
				ORDER BY d.fecha ASC
			");
			$stm->execute(array($id_cliente));
			$filas = $stm->fetchAll(PDO::FETCH_OBJ);
			foreach ($filas as $f) {
				$f->paciente = self::agruparPacientes($f->paciente);
			}
			return $filas;
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listarTodasDeudasPorCliente($id_cliente)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT d.*, (SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as nro_comprobante
				FROM deudas d
				WHERE d.id_cliente = ? 
				ORDER BY d.fecha ASC
			");
			$stm->execute(array($id_cliente));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function listarDeudasPorClienteOrdenadas($id_cliente)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT * FROM deudas 
				WHERE id_cliente = ? AND saldo > 0 
				ORDER BY fecha ASC
			");
			$stm->execute(array($id_cliente));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			die($e->getMessage());
		}
	}

	public function registrarPago($id_deuda, $cantidad, $metodo, $observaciones = '', $moneda = 'GS', $cambio = 1)
	{
		try {
			$this->pdo->beginTransaction();

			// Obtener la deuda actual
			$stm = $this->pdo->prepare("SELECT * FROM deudas WHERE id = ?");
			$stm->execute(array($id_deuda));
			$deuda = $stm->fetch(PDO::FETCH_OBJ);

			if (!$deuda) {
				throw new Exception("Deuda no encontrada");
			}

			$cantidad_guaranies = $cantidad * $cambio;

			if ($cantidad_guaranies > $deuda->saldo) {
				throw new Exception("La cantidad excede el saldo de la deuda");
			}

			// Actualizar el saldo de la deuda
			$nuevo_saldo = $deuda->saldo - $cantidad_guaranies;
			$stm = $this->pdo->prepare("UPDATE deudas SET saldo = ? WHERE id = ?");
			$stm->execute(array($nuevo_saldo, $id_deuda));

			if (!isset($_SESSION)) session_start();
			$id_usuario = $_SESSION['user_id'] ?? null;
			$nivel = $_SESSION['nivel'] ?? null;

			// Determinar id_caja según el método de pago (mismo criterio que Cobrar())
			if ($metodo == 'Efectivo') {
				$id_caja = ($nivel == 4) ? 3 : 1;
			} else {
				$id_caja = 2;
			}

			$fecha_hoy = date('Y-m-d H:i:s');
			$concepto_ingreso = trim((string)$observaciones);
			if ($concepto_ingreso === '') {
				$concepto_ingreso = 'Cobro de deuda';
			}

			// Registrar el ingreso del pago (con categoria para que aparezca en listados)
			$stm = $this->pdo->prepare("
				INSERT INTO ingresos (concepto, monto, fecha, id_deuda, id_cliente, id_usuario, categoria, forma_pago, moneda, cambio, id_caja)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			");
			$stm->execute(array(
				$concepto_ingreso,
				$cantidad,
				$fecha_hoy,
				$id_deuda,
				$deuda->id_cliente,
				$id_usuario,
				'Cobro de deuda',
				$metodo,
				$moneda,
				$cambio,
				$id_caja
			));

			$this->pdo->commit();
			return true;

		} catch (Exception $e) {
			$this->pdo->rollBack();
			throw $e;
		}
	}

	public function registrarPagoMultiple($id_deuda, $metodos_pago, $tipos_cambio, $emitir_recibo_contable = true, $nro_recibo_manual = '', $adelantos = array())
	{
		$metodos_pago = is_array($metodos_pago) ? $metodos_pago : array();
		$adelantos = self::normalizarAdelantos($adelantos);
		try {
			$emitir_recibo_contable = (bool)$emitir_recibo_contable;
			$nro_recibo_manual = trim((string)$nro_recibo_manual);
			// Verificar que el campo nro_recibo existe (se usa también con nro_recibo vacío)
			$this->verificarCampoNroRecibo();
			
			$this->pdo->beginTransaction();

			// Generar ID único para este grupo de pagos
			$grupo_pago_id = 'PM_' . date('YmdHis') . '_' . uniqid();

			// Generar número de recibo incremental (si no se emite recibo contable, se guarda vacío)
			if ($emitir_recibo_contable) {
				$nro_recibo = $nro_recibo_manual !== '' ? $nro_recibo_manual : $this->obtenerSiguienteNumeroRecibo();
			} else {
				$nro_recibo = '';
			}

			// Obtener la deuda actual y el cliente
			$stm = $this->pdo->prepare("
				SELECT d.*, c.nombre as cliente_nombre 
				FROM deudas d 
				LEFT JOIN clientes c ON d.id_cliente = c.id 
				WHERE d.id = ?
			");
			$stm->execute(array($id_deuda));
			$deuda = $stm->fetch(PDO::FETCH_OBJ);

			if (!$deuda) {
				throw new Exception("Deuda no encontrada");
			}

			// Obtener id_usuario de la sesión
			if (!isset($_SESSION)) session_start();
			$id_usuario = $_SESSION['user_id'];
			$fecha_hoy = date('Y-m-d H:i:s');

			// Calcular el total en guaraníes de los métodos de pago (dinero que entra)
			$total_metodos = 0;
			foreach ($metodos_pago as $metodo_pago) {
				$cantidad_guaranies = $metodo_pago['cantidad'] * $tipos_cambio[$metodo_pago['moneda']];
				$total_metodos += $cantidad_guaranies;
			}

			// Primero se descuentan los adelantos a favor del cliente (no generan ingreso nuevo)
			$total_adelantos = 0;
			if (!empty($adelantos)) {
				$total_adelantos = $this->aplicarAdelantosDeuda($deuda, $adelantos, $deuda->saldo, $grupo_pago_id, $id_usuario, $fecha_hoy);
				if (!empty($adelantos)) {
					throw new Exception("Lo que se quiere usar de los adelantos supera el saldo de la deuda");
				}
			}

			$total_guaranies = $total_metodos + $total_adelantos;

			if ($total_guaranies <= 0) {
				throw new Exception("El total a pagar debe ser mayor a 0");
			}

			// Tolerancia de 1 Gs por redondeos de tipo de cambio
			if ($total_guaranies > $deuda->saldo + 1) {
				throw new Exception("El total a pagar excede el saldo de la deuda");
			}

			// Actualizar el saldo de la deuda
			$nuevo_saldo = max(0, $deuda->saldo - $total_guaranies);
			$stm = $this->pdo->prepare("UPDATE deudas SET saldo = ? WHERE id = ?");
			$stm->execute(array($nuevo_saldo, $id_deuda));

			// Registrar el detalle del pago en la tabla pagos_detalle (si no es contable, nro_recibo queda vacío)
			$stm = $this->pdo->prepare("
				INSERT INTO pagos_detalle (grupo_pago_id, id_deuda, id_cliente, monto_aplicado, fecha, id_usuario, nro_recibo) 
				VALUES (?, ?, ?, ?,?, ?, ?) 
			");
			$stm->execute(array(
				$grupo_pago_id,
				$id_deuda,
				$deuda->id_cliente,
				$total_guaranies,
				$fecha_hoy,
				$id_usuario,
				$nro_recibo
			));

			// Registrar cada método de pago como un ingreso separado
			foreach ($metodos_pago as $index => $metodo_pago) {
				$cantidad_guaranies = $metodo_pago['cantidad'] * $tipos_cambio[$metodo_pago['moneda']];
				
				// Obtener id_usuario de la sesión
				if (!isset($_SESSION)) session_start();
				$id_usuario = $_SESSION['user_id'];
				
				// Determinar id_caja según el método de pago
				$id_caja = ($metodo_pago['metodo'] == 'Efectivo') ? 1 : 2;
				
				// Registrar el ingreso con los campos exactos de la tabla
				$stm = $this->pdo->prepare("
					INSERT INTO ingresos (concepto, monto, fecha, id_deuda, id_cliente, id_usuario, categoria, forma_pago, moneda, cambio, pago_deuda, id_caja) 
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
				");
				
				$observacion = trim((string)($metodo_pago['observaciones'] ?? ''));
				$concepto_ingreso = $observacion !== '' ? $observacion : 'Cobro de deuda';
				
				$stm->execute(array(
					$concepto_ingreso,
					$metodo_pago['cantidad'],
					$fecha_hoy,
					$id_deuda,
					$deuda->id_cliente,
					$id_usuario,
					'Cobro de deuda',
					$metodo_pago['metodo'],
					$metodo_pago['moneda'],
					$tipos_cambio[$metodo_pago['moneda']],
					$grupo_pago_id,
					$id_caja
				));
			}

			$this->pdo->commit();
			return array(
				'success' => true,
				'grupo_pago_id' => $grupo_pago_id,
				'nro_recibo' => $nro_recibo,
				'emitir_recibo_contable' => $emitir_recibo_contable
			);

		} catch (Exception $e) {
			$this->pdo->rollBack();
			error_log("Error en registrarPagoMultiple: " . $e->getMessage());
			throw new Exception("Error al procesar el pago: " . $e->getMessage());
		}
	}

	/**
	 * Registra el pago de una deuda dentro de un pago total (grupo).
	 * $pago_deuda: máximo de dinero (métodos de pago) a aplicar en esta deuda.
	 * $adelantos (por referencia): [['id','monto']] adelantos a favor que se aplican primero; lo no usado queda en la lista.
	 * Devuelve array('efectivo' => Gs de métodos aplicados, 'adelantos' => Gs de adelantos aplicados).
	 */
	public function registrarPagoMultipleDeuda($id_deuda, $metodos_pago, $tipos_cambio, $pago_deuda, $total_pago, $emitir_recibo_contable = true, $nro_recibo_manual = '', &$adelantos = null, $grupo_pago_id = null)
	{
		try {
			$emitir_recibo_contable = (bool)$emitir_recibo_contable;
			$nro_recibo_manual = trim((string)$nro_recibo_manual);
			$metodos_pago = is_array($metodos_pago) ? $metodos_pago : array();
			$adelantos = self::normalizarAdelantos($adelantos);
			$this->verificarCampoNroRecibo();
			$this->pdo->beginTransaction();

			if (empty($grupo_pago_id)) {
				$grupo_pago_id = $metodos_pago[0]['grupo_pago_id'];
			}
			$nro_recibo = '';
			if ($emitir_recibo_contable) {
				if ($nro_recibo_manual !== '') {
					$nro_recibo = $nro_recibo_manual;
				} else {
					$nro_recibo = $this->obtenerNumeroReciboPorGrupo($grupo_pago_id);
					if (!$nro_recibo) {
						$nro_recibo = $this->obtenerSiguienteNumeroRecibo();
					}
				}
			}

			// Obtener la deuda actual y el cliente
			$stm = $this->pdo->prepare("
				SELECT d.*, c.nombre as cliente_nombre 
				FROM deudas d 
				LEFT JOIN clientes c ON d.id_cliente = c.id 
				WHERE d.id = ?
			");
			$stm->execute(array($id_deuda));
			$deuda = $stm->fetch(PDO::FETCH_OBJ);

			if (!$deuda) {
				throw new Exception("Deuda no encontrada");
			}

			// Obtener id_usuario de la sesión
			if (!isset($_SESSION)) session_start();
			$id_usuario = $_SESSION['user_id'];
			$fecha_hoy = date('Y-m-d H:i:s');

			// Primero se descuentan los adelantos a favor del cliente (no generan ingreso nuevo)
			$total_adelantos = 0;
			if (!empty($adelantos)) {
				$total_adelantos = $this->aplicarAdelantosDeuda($deuda, $adelantos, $deuda->saldo, $grupo_pago_id, $id_usuario, $fecha_hoy);
			}

			// Luego el dinero de los métodos de pago, hasta cubrir lo que falta de esta deuda
			$pago_efectivo = max(0, min(floatval($pago_deuda), $deuda->saldo - $total_adelantos));
			$pago_total_deuda = $pago_efectivo + $total_adelantos;

			if ($pago_total_deuda > $deuda->saldo + 1) {
				throw new Exception("El pago excede el saldo de la deuda");
			}

			// Actualizar el saldo de la deuda
			$nuevo_saldo = max(0, $deuda->saldo - $pago_total_deuda);
			$stm = $this->pdo->prepare("UPDATE deudas SET saldo = ? WHERE id = ?");
			$stm->execute(array($nuevo_saldo, $id_deuda));

			// Registrar el detalle del pago en la tabla pagos_detalle (si no es contable, nro_recibo queda vacío)
			$stm = $this->pdo->prepare("
				INSERT INTO pagos_detalle (grupo_pago_id, id_deuda, id_cliente, monto_aplicado, fecha, id_usuario, nro_recibo)
				VALUES (?, ?, ?, ?, ?, ?, ?)
			");
			$stm->execute(array(
				$grupo_pago_id,
				$id_deuda,
				$deuda->id_cliente,
				$pago_total_deuda,
				$fecha_hoy,
				$id_usuario,
				$nro_recibo
			));

			// Verificar si ya se registraron los ingresos para este grupo de pago
			// Solo registrar los ingresos una vez por grupo, no por cada deuda
			$stm = $this->pdo->prepare("SELECT COUNT(*) as count FROM ingresos WHERE pago_deuda = ?");
			$stm->execute(array($grupo_pago_id));
			$existe_ingreso = $stm->fetch(PDO::FETCH_OBJ);

			// Solo registrar los métodos de pago si es la primera deuda del grupo
			if ($existe_ingreso->count == 0) {
				// Registrar cada método de pago completo (no proporcional)
				foreach ($metodos_pago as $index => $metodo_pago) {
					// Obtener id_usuario de la sesión
					if (!isset($_SESSION)) session_start();
					$id_usuario = $_SESSION['user_id'];
					
					// Determinar id_caja según el método de pago
					$id_caja = ($metodo_pago['metodo'] == 'Efectivo') ? 1 : 3;
					$fecha_hoy = date('Y-m-d H:i:s');
					// Registrar el ingreso con el monto original del método de pago
					$stm = $this->pdo->prepare("
						INSERT INTO ingresos (concepto, monto, fecha, id_deuda, id_cliente, id_usuario, categoria, forma_pago, moneda, cambio, pago_deuda, id_caja) 
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
					");
					
					$observacion = trim((string)($metodo_pago['observaciones'] ?? ''));
					$concepto_ingreso = $observacion !== '' ? $observacion : 'Cobro de deuda';
					
					$stm->execute(array(
						$concepto_ingreso,
						$metodo_pago['cantidad'], // Usar la cantidad original, no proporcional
						$fecha_hoy,
						$id_deuda,
						$deuda->id_cliente,
						$id_usuario,
						'Cobro de deuda',
						$metodo_pago['metodo'],
						$metodo_pago['moneda'],
						$tipos_cambio[$metodo_pago['moneda']],
						$metodo_pago['grupo_pago_id'],
						$id_caja
					));
				}
			}

			$this->pdo->commit();
			return array(
				'efectivo' => $pago_efectivo,
				'adelantos' => $total_adelantos
			);

		} catch (Exception $e) {
			$this->pdo->rollBack();
			throw $e;
		}
	}

	public function revertirPagoMultiple($grupo_pago_id)
	{
		try {
			$this->pdo->beginTransaction();

			// Movimientos activos del grupo: ingresos (dinero) y adelantos aplicados
			$stm = $this->pdo->prepare("SELECT * FROM ingresos WHERE pago_deuda = ? AND COALESCE(anulado, 0) = 0");
			$stm->execute(array($grupo_pago_id));
			$ingresos = $stm->fetchAll(PDO::FETCH_OBJ);

			$stm = $this->pdo->prepare("SELECT COUNT(*) AS total FROM adelantos_aplicados WHERE grupo_pago_id = ? AND anulado = 0");
			$stm->execute(array($grupo_pago_id));
			$cant_adelantos = (int)$stm->fetch(PDO::FETCH_OBJ)->total;

			if (empty($ingresos) && $cant_adelantos === 0) {
				throw new Exception("No se encontraron pagos para revertir (puede que ya esté anulado)");
			}

			// Montos aplicados por deuda: se toman de pagos_detalle (incluye dinero + adelantos,
			// y refleja la distribución real cuando un pago total cubrió varias deudas)
			$deudas_afectadas = array();
			$stm = $this->pdo->prepare("SELECT id_deuda, SUM(monto_aplicado) AS total FROM pagos_detalle WHERE grupo_pago_id = ? GROUP BY id_deuda");
			$stm->execute(array($grupo_pago_id));
			foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $pd) {
				$deudas_afectadas[$pd->id_deuda] = floatval($pd->total);
			}

			// Compatibilidad: pagos antiguos sin pagos_detalle se revierten desde los ingresos
			if (empty($deudas_afectadas)) {
				foreach ($ingresos as $ingreso) {
					if (!isset($deudas_afectadas[$ingreso->id_deuda])) {
						$deudas_afectadas[$ingreso->id_deuda] = 0;
					}
					// Calcular monto en guaraníes usando el tipo de cambio
					$deudas_afectadas[$ingreso->id_deuda] += $ingreso->monto * ($ingreso->cambio ?? 1);
				}
			}

			// Revertir los saldos de las deudas
			foreach ($deudas_afectadas as $id_deuda => $monto_total) {
				$stm = $this->pdo->prepare("UPDATE deudas SET saldo = saldo + ? WHERE id = ?");
				$stm->execute(array($monto_total, $id_deuda));
			}

			// Devolver los adelantos usados a PENDIENTE (y quitar el sobrante generado)
			$this->revertirAdelantosAplicados($grupo_pago_id);

			// Marcar los ingresos como anulados en lugar de eliminarlos
			$stm = $this->pdo->prepare("UPDATE ingresos SET anulado = 1 WHERE pago_deuda = ?");
			$stm->execute(array($grupo_pago_id));

			// Nota: No eliminamos los registros de pagos_detalle para mantener el historial
			// pero no aparecerán en las consultas porque verificamos que los movimientos no estén anulados

			$this->pdo->commit();
			return array(
				'success' => true,
				'deudas_revertidas' => count($deudas_afectadas),
				'ingresos_anulados' => count($ingresos),
				'adelantos_revertidos' => $cant_adelantos
			);

		} catch (Exception $e) {
			$this->pdo->rollBack();
			throw $e;
		}
	}

	public function obtenerPagosMultiples($id_deuda = null)
	{
		try {
			$sql = "
				SELECT 
					i.pago_deuda as grupo_id,
					COUNT(*) as cantidad_metodos,
					SUM(i.monto * COALESCE(i.cambio, 1)) as total_monto,
					MIN(i.fecha) as fecha_pago,
					GROUP_CONCAT(DISTINCT i.id_deuda) as deudas_afectadas,
					GROUP_CONCAT(CONCAT(i.forma_pago, ' (', i.moneda, ')') SEPARATOR ' | ') as metodos,
					-- Métodos con dinero (sin adelantos) y adelantos usados ('id:monto,id:monto')
					GROUP_CONCAT(DISTINCT CASE WHEN i.id_ingreso IS NOT NULL THEN i.forma_pago END SEPARATOR ', ') as metodos_dinero,
					COALESCE(SUM(CASE WHEN i.id_adelanto_aplicado IS NOT NULL THEN i.monto ELSE 0 END), 0) as total_adelanto,
					GROUP_CONCAT(CASE WHEN i.id_adelanto_aplicado IS NOT NULL THEN CONCAT(SUBSTRING_INDEX(i.concepto, '#', -1), ':', ROUND(i.monto)) END ORDER BY i.id_adelanto_aplicado SEPARATOR ',') as adelantos_usados,
					(SELECT MIN(nro_recibo) FROM pagos_detalle WHERE grupo_pago_id = i.pago_deuda) as nro_recibo
				FROM " . $this->sqlMovimientosCobro() . " i
				WHERE i.pago_deuda IS NOT NULL AND i.pago_deuda != '' AND COALESCE(i.anulado, 0) = 0
			";
			
			if ($id_deuda) {
				$sql .= " AND i.id_deuda = ?";
				$stm = $this->pdo->prepare($sql . " GROUP BY i.pago_deuda ORDER BY fecha_pago DESC");
				$stm->execute(array($id_deuda));
			} else {
				$stm = $this->pdo->prepare($sql . " GROUP BY i.pago_deuda ORDER BY fecha_pago DESC");
				$stm->execute();
			}
			
			return $stm->fetchAll(PDO::FETCH_OBJ);

		} catch (Exception $e) {
			throw $e;
		}
	}

	public function obtenerPagosMultiplesPorCliente($ids_deudas)
	{
		try {
			if (empty($ids_deudas)) {
				return [];
			}
			
			$placeholders = str_repeat('?,', count($ids_deudas) - 1) . '?';
			
			$sql = "
				SELECT 
					i.pago_deuda as grupo_id,
					COUNT(*) as cantidad_metodos,
					SUM(i.monto * COALESCE(i.cambio, 1)) as total_monto,
					MIN(i.fecha) as fecha_pago,
					GROUP_CONCAT(DISTINCT i.id_deuda) as deudas_afectadas,
					GROUP_CONCAT(CONCAT(i.forma_pago, ' (', i.moneda, ')') SEPARATOR ' | ') as metodos,
					-- Métodos con dinero (sin adelantos) y adelantos usados ('id:monto,id:monto')
					GROUP_CONCAT(DISTINCT CASE WHEN i.id_ingreso IS NOT NULL THEN i.forma_pago END SEPARATOR ', ') as metodos_dinero,
					COALESCE(SUM(CASE WHEN i.id_adelanto_aplicado IS NOT NULL THEN i.monto ELSE 0 END), 0) as total_adelanto,
					GROUP_CONCAT(CASE WHEN i.id_adelanto_aplicado IS NOT NULL THEN CONCAT(SUBSTRING_INDEX(i.concepto, '#', -1), ':', ROUND(i.monto)) END ORDER BY i.id_adelanto_aplicado SEPARATOR ',') as adelantos_usados,
					(SELECT MIN(nro_recibo) FROM pagos_detalle WHERE grupo_pago_id = i.pago_deuda) as nro_recibo
				FROM " . $this->sqlMovimientosCobro() . " i
				WHERE i.pago_deuda IS NOT NULL 
				AND i.pago_deuda != ''
				AND COALESCE(i.anulado, 0) = 0
				AND i.id_deuda IN ($placeholders)
				GROUP BY i.pago_deuda 
				ORDER BY fecha_pago DESC
			";
			
			$stm = $this->pdo->prepare($sql);
			$stm->execute($ids_deudas);
			
			return $stm->fetchAll(PDO::FETCH_OBJ);

		} catch (Exception $e) {
			throw $e;
		}
	}

	public function obtenerTiposCambioActuales($id_usuario)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT cot_dolar, cot_real 
				FROM cierres 
				WHERE id_usuario = ? 
				ORDER BY fecha_apertura DESC, id DESC 
				LIMIT 1
			");
			$stm->execute(array($id_usuario));
			$cierre = $stm->fetch(PDO::FETCH_OBJ);
			
			// Valores por defecto si no hay cierre
			if (!$cierre) {
				return [
					'USD' => 7500,
					'RS' => 1400,
					'GS' => 1
				];
			}
			
			return [
				'USD' => $cierre->cot_dolar ? floatval($cierre->cot_dolar) : 7500,
				'RS' => $cierre->cot_real ? floatval($cierre->cot_real) : 1400,
				'GS' => 1
			];
			
		} catch (Exception $e) {
			// Valores por defecto en caso de error
			return [
				'USD' => 7500,
				'RS' => 1400,
				'GS' => 1
			];
		}
	}

	public function obtenerDetalleRecibo($grupo_pago_id, $permitir_anulado = false)
	{
		try {
			error_log("DEBUG: obtenerDetalleRecibo - grupo_pago_id: $grupo_pago_id, permitir_anulado: " . ($permitir_anulado ? 'SI' : 'NO'));
			
			// Solo verificar si no está anulado cuando no se permite explícitamente ver anulados
			if (!$permitir_anulado) {
				$stm = $this->pdo->prepare("
					SELECT COUNT(*) as count_activos 
					FROM " . $this->sqlMovimientosCobro() . " m
					WHERE pago_deuda = ? AND COALESCE(anulado, 0) = 0
				");
				$stm->execute(array($grupo_pago_id));
				$activos = $stm->fetch(PDO::FETCH_OBJ);
				
				if ($activos->count_activos == 0) {
					throw new Exception("Este recibo ha sido anulado");
				}
			}

			// Obtener información del recibo
			$stm = $this->pdo->prepare("
				SELECT 
					pd.*,
					d.concepto as deuda_concepto,
					d.monto as deuda_monto_original,
					d.fecha as deuda_fecha,
					c.nombre as cliente_nombre,
					c.ruc as cliente_documento,
					u.user as usuario_nombre,
					(SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) as nro_comprobante
				FROM pagos_detalle pd
				LEFT JOIN deudas d ON pd.id_deuda = d.id
				LEFT JOIN clientes c ON pd.id_cliente = c.id
				LEFT JOIN usuario u ON pd.id_usuario = u.id
				WHERE pd.grupo_pago_id = ?
				ORDER BY d.fecha ASC
			");
			$stm->execute(array($grupo_pago_id));
			$detalle_deudas = $stm->fetchAll(PDO::FETCH_OBJ);
			
			error_log("DEBUG: detalle_deudas encontradas: " . count($detalle_deudas));

			// Obtener métodos de pago utilizados
			if ($permitir_anulado) {
				$sql_metodos = "
					SELECT 
						forma_pago,
						moneda,
						SUM(monto) as total_metodo,
						cambio
					FROM " . $this->sqlMovimientosCobro() . " m
					WHERE pago_deuda = ?
					GROUP BY forma_pago, moneda, cambio
				";
			} else {
				$sql_metodos = "
					SELECT 
						forma_pago,
						moneda,
						SUM(monto) as total_metodo,
						cambio
					FROM " . $this->sqlMovimientosCobro() . " m
					WHERE pago_deuda = ? AND COALESCE(anulado, 0) = 0
					GROUP BY forma_pago, moneda, cambio
				";
			}
			
			$stm = $this->pdo->prepare($sql_metodos);
			$stm->execute(array($grupo_pago_id));
			$metodos_pago = $stm->fetchAll(PDO::FETCH_OBJ);
			
			error_log("DEBUG: métodos de pago encontrados: " . count($metodos_pago));

			return array(
				'detalle_deudas' => $detalle_deudas,
				'metodos_pago' => $metodos_pago,
				'grupo_pago_id' => $grupo_pago_id
			);

		} catch (Exception $e) {
			throw $e;
		}
	}

	public function obtenerRecibosCliente($id_cliente)
	{
		try {
			// Debug: contar todos los registros en pagos_detalle
			$stm_debug = $this->pdo->prepare("SELECT COUNT(*) as total FROM pagos_detalle");
			$stm_debug->execute();
			$count_total = $stm_debug->fetch(PDO::FETCH_OBJ);
			error_log("DEBUG: Total registros en pagos_detalle: " . $count_total->total);
			
			// Debug: contar registros para este cliente
			$stm_debug2 = $this->pdo->prepare("SELECT COUNT(*) as total FROM pagos_detalle WHERE id_cliente = ?");
			$stm_debug2->execute(array($id_cliente));
			$count_cliente = $stm_debug2->fetch(PDO::FETCH_OBJ);
			error_log("DEBUG: Registros en pagos_detalle para cliente $id_cliente: " . $count_cliente->total);
			
			$stm = $this->pdo->prepare("
				SELECT 
					pd.grupo_pago_id,
					MIN(pd.fecha) as fecha_recibo,
					SUM(pd.monto_aplicado) as total_recibo,
					COUNT(*) as cantidad_deudas,
					u.user as usuario_nombre
				FROM pagos_detalle pd
				LEFT JOIN usuario u ON pd.id_usuario = u.id
				WHERE pd.id_cliente = ?
				AND COALESCE(pd.nro_recibo, '') != ''
				AND pd.grupo_pago_id IN (
					SELECT DISTINCT pago_deuda 
					FROM " . $this->sqlMovimientosCobro() . " m
					WHERE pago_deuda IS NOT NULL 
					AND COALESCE(anulado, 0) = 0
				)
				GROUP BY pd.grupo_pago_id, u.user
				ORDER BY MIN(pd.fecha) DESC
			");
			$stm->execute(array($id_cliente));
			$result = $stm->fetchAll(PDO::FETCH_OBJ);
			
			error_log("DEBUG: Recibos encontrados: " . count($result));
			return $result;

		} catch (Exception $e) {
			error_log("DEBUG: Error en obtenerRecibosCliente: " . $e->getMessage());
			throw $e;
		}
	}

	public function obtenerRecibosAnulados($id_cliente)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT 
					pd.grupo_pago_id,
					MIN(pd.fecha) as fecha_recibo,
					SUM(pd.monto_aplicado) as total_recibo,
					COUNT(*) as cantidad_deudas,
					u.user as usuario_nombre,
					MIN(pd.nro_recibo) as nro_recibo
				FROM pagos_detalle pd
				LEFT JOIN usuario u ON pd.id_usuario = u.id
				WHERE pd.id_cliente = ?
				AND COALESCE(pd.nro_recibo, '') != ''
				AND pd.grupo_pago_id IN (
					SELECT DISTINCT pago_deuda 
					FROM " . $this->sqlMovimientosCobro() . " m
					WHERE pago_deuda IS NOT NULL 
					AND COALESCE(anulado, 0) = 1
				)
				GROUP BY pd.grupo_pago_id, u.user
				ORDER BY MIN(pd.fecha) DESC
			");
			$stm->execute(array($id_cliente));
			$result = $stm->fetchAll(PDO::FETCH_OBJ);
			
			return $result;

		} catch (Exception $e) {
			error_log("DEBUG: Error en obtenerRecibosAnulados: " . $e->getMessage());
			throw $e;
		}
	}

	public function obtenerDeudasClienteOrdenadas($id_cliente)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT id, id_cliente, monto, saldo, fecha, concepto
				FROM deudas 
				WHERE id_cliente = ? 
				ORDER BY fecha DESC, id DESC
			");
			$stm->execute(array($id_cliente));
			return $stm->fetchAll(PDO::FETCH_OBJ);
		} catch (Exception $e) {
			throw $e;
		}
	}

	public function restaurarSaldoEspecifico($id_deuda, $monto)
	{
		try {
			$stm = $this->pdo->prepare("
				UPDATE deudas 
				SET saldo = saldo + ? 
				WHERE id = ?
			");
			$stm->execute(array($monto, $id_deuda));
			return true;
		} catch (Exception $e) {
			throw $e;
		}
	}

	// Función para obtener el siguiente número de recibo incremental
	public function obtenerSiguienteNumeroRecibo()
	{
		try {
			// Configuración: número inicial deseado
			$numero_inicial = 216;
			
			// Verificar si ya existen recibos
			$stm = $this->pdo->prepare("
				SELECT MAX(CAST(SUBSTRING_INDEX(nro_recibo, '-', -1) AS UNSIGNED)) as ultimo_numero,
				       COUNT(*) as total_recibos
				FROM pagos_detalle 
				WHERE nro_recibo IS NOT NULL 
				AND nro_recibo LIKE '001-003-%'
			");
			$stm->execute();
			$resultado = $stm->fetch(PDO::FETCH_OBJ);
			
			if ($resultado->total_recibos > 0 && $resultado->ultimo_numero) {
				// Si ya hay recibos, usar el siguiente al último número
				$nuevo_numero = $resultado->ultimo_numero + 1;
			} else {
				// Si no hay recibos, empezar desde el número inicial configurado
				$nuevo_numero = $numero_inicial;
			}
			
			// Formatear el número como 001-003-0000XXX
			return $this->formatearNumeroRecibo($nuevo_numero);
			
		} catch (Exception $e) {
			// Si hay cualquier error, usar número inicial + timestamp como fallback
			$numero_fallback = 216 + (time() % 1000);
			return $this->formatearNumeroRecibo($numero_fallback);
		}
	}

	// Función para formatear el número de recibo
	private function formatearNumeroRecibo($numero)
	{
		// Formato: 001-003-0000XXX (donde XXX es el número incremental)
		$parte1 = "001";
		$parte2 = "003";
		$parte3 = str_pad($numero, 7, "0", STR_PAD_LEFT);
		
		return $parte1 . "-" . $parte2 . "-" . $parte3;
	}

	// Función para obtener el número de recibo por grupo de pago
	public function obtenerNumeroReciboPorGrupo($grupo_pago_id)
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT nro_recibo 
				FROM pagos_detalle 
				WHERE grupo_pago_id = ? 
				AND nro_recibo IS NOT NULL 
				LIMIT 1
			");
			$stm->execute(array($grupo_pago_id));
			$resultado = $stm->fetch(PDO::FETCH_OBJ);
			
			return $resultado ? $resultado->nro_recibo : null;
		} catch (Exception $e) {
			return null;
		}
	}

	// Función para verificar si el campo nro_recibo existe
	public function verificarCampoNroRecibo()
	{
		try {
			$stm = $this->pdo->prepare("DESCRIBE pagos_detalle");
			$stm->execute();
			$campos = $stm->fetchAll(PDO::FETCH_ASSOC);
			
			foreach ($campos as $campo) {
				if ($campo['Field'] === 'nro_recibo') {
					return true;
				}
			}
			
			// Si no existe, intentar agregarlo
			$this->pdo->exec("ALTER TABLE pagos_detalle ADD COLUMN nro_recibo VARCHAR(20) NULL");
			return true;
			
		} catch (Exception $e) {
			return false;
		}
	}

	// Función para configurar el número inicial de recibos
	public function configurarNumeroInicialRecibo($numero_inicial)
	{
		try {
			// Verificar si ya existen recibos
			$stm = $this->pdo->prepare("
				SELECT COUNT(*) as total_recibos 
				FROM pagos_detalle 
				WHERE nro_recibo IS NOT NULL
			");
			$stm->execute();
			$resultado = $stm->fetch(PDO::FETCH_OBJ);
			
			if ($resultado->total_recibos == 0) {
				// Si no hay recibos, podemos configurar el número inicial
				return array(
					'success' => true,
					'message' => "Se configurará el próximo recibo para iniciar en: 001-003-" . str_pad($numero_inicial, 7, "0", STR_PAD_LEFT)
				);
			} else {
				// Si ya hay recibos, mostrar el estado actual
				$stm = $this->pdo->prepare("
					SELECT MAX(CAST(SUBSTRING_INDEX(nro_recibo, '-', -1) AS UNSIGNED)) as ultimo_numero
					FROM pagos_detalle 
					WHERE nro_recibo IS NOT NULL 
					AND nro_recibo LIKE '001-003-%'
				");
				$stm->execute();
				$ultimo = $stm->fetch(PDO::FETCH_OBJ);
				
				return array(
					'success' => false,
					'message' => "Ya existen " . $resultado->total_recibos . " recibos. El último número usado es: " . ($ultimo->ultimo_numero ?? 'N/A'),
					'proximo_numero' => ($ultimo->ultimo_numero ?? 0) + 1
				);
			}
			
		} catch (Exception $e) {
			return array(
				'success' => false,
				'message' => "Error al verificar recibos: " . $e->getMessage()
			);
		}
	}

	// Función para obtener el estado actual de la numeración
	public function obtenerEstadoNumeracion()
	{
		try {
			$stm = $this->pdo->prepare("
				SELECT 
					COUNT(*) as total_recibos,
					MIN(CAST(SUBSTRING_INDEX(nro_recibo, '-', -1) AS UNSIGNED)) as primer_numero,
					MAX(CAST(SUBSTRING_INDEX(nro_recibo, '-', -1) AS UNSIGNED)) as ultimo_numero
				FROM pagos_detalle 
				WHERE nro_recibo IS NOT NULL 
				AND nro_recibo LIKE '001-003-%'
			");
			$stm->execute();
			$resultado = $stm->fetch(PDO::FETCH_OBJ);
			
			return array(
				'total_recibos' => $resultado->total_recibos ?? 0,
				'primer_numero' => $resultado->primer_numero ?? null,
				'ultimo_numero' => $resultado->ultimo_numero ?? null,
				'proximo_numero' => ($resultado->ultimo_numero ?? 215) + 1 // 215 + 1 = 216 por defecto
			);
			
		} catch (Exception $e) {
			return array(
				'error' => $e->getMessage()
			);
		}
	}
}
