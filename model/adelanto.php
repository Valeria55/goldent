<?php
class adelanto
{
    private $pdo;

    public $id;
    public $id_cliente;
    public $monto;
    public $descripcion;
    public $forma_pago;
    public $comprobante;
    public $fecha;
    public $id_usuario;
    public $anulado;
    public $id_usuario_anulo;
    public $estado;
    public $activo;

    public function __CONSTRUCT()
    {
        try {
            $this->pdo = Database::StartUp();
        } catch (Exception $e) {
            die($e->getMessage());
        }
        self::asegurarTablaAplicados($this->pdo);
    }

    /* =====================================================================
     * USO DE ADELANTOS EN DEUDAS
     * Un adelanto puede usarse en partes para descontar deudas. Cada uso se
     * guarda en `adelantos_aplicados` (no genera ingreso: el dinero ya entró
     * al crear el adelanto). Disponible = monto - usos no anulados.
     * SQL: scripts/migrations/202612170001_adelantos_aplicados.sql
     * ===================================================================== */
    private static $tablaAplicadosOk = false;

    public static function asegurarTablaAplicados($pdo)
    {
        if (self::$tablaAplicadosOk) {
            return;
        }
        try {
            // Fuera de transacciones (un CREATE/ALTER haría commit implícito)
            $existe = $pdo->query("SHOW TABLES LIKE 'adelantos_aplicados'")->fetchColumn();
            if (!$existe) {
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS `adelantos_aplicados` (
                      `id` int(11) NOT NULL AUTO_INCREMENT,
                      `id_adelanto` int(11) NOT NULL,
                      `id_deuda` int(11) DEFAULT NULL,
                      `id_presupuesto` int(11) DEFAULT NULL,
                      `id_cliente` int(11) NOT NULL,
                      `grupo_pago_id` varchar(100) DEFAULT NULL,
                      `monto_aplicado` double NOT NULL,
                      `fecha` datetime NOT NULL,
                      `id_usuario` int(11) DEFAULT NULL,
                      `anulado` int(11) NOT NULL DEFAULT 0,
                      PRIMARY KEY (`id`),
                      KEY `idx_aa_grupo` (`grupo_pago_id`),
                      KEY `idx_aa_deuda` (`id_deuda`),
                      KEY `idx_aa_presupuesto` (`id_presupuesto`),
                      KEY `idx_aa_adelanto` (`id_adelanto`),
                      KEY `idx_aa_cliente` (`id_cliente`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci
                ");
                self::registrarReservasExistentes($pdo);
            } else {
                $tiene_presu = $pdo->query("SHOW COLUMNS FROM adelantos_aplicados LIKE 'id_presupuesto'")->fetchColumn();
                if (!$tiene_presu) {
                    $pdo->exec("ALTER TABLE adelantos_aplicados
                        MODIFY `id_deuda` int(11) DEFAULT NULL,
                        MODIFY `grupo_pago_id` varchar(100) DEFAULT NULL,
                        ADD COLUMN `id_presupuesto` int(11) DEFAULT NULL AFTER `id_deuda`,
                        ADD KEY `idx_aa_presupuesto` (`id_presupuesto`)");
                    self::registrarReservasExistentes($pdo);
                }
            }
            self::$tablaAplicadosOk = true;
        } catch (Exception $e) {
            error_log("No se pudo verificar la tabla adelantos_aplicados: " . $e->getMessage());
        }
    }

    /**
     * Adelantos que ya estaban vinculados a presupuestos antes de este cambio:
     * se registra la reserva con lo que les quedaba (monto - usos en deudas). Idempotente.
     */
    public static function registrarReservasExistentes($pdo)
    {
        $pdo->exec("
            INSERT INTO adelantos_aplicados (id_adelanto, id_deuda, id_presupuesto, id_cliente, grupo_pago_id, monto_aplicado, fecha, id_usuario, anulado)
            SELECT a.id, NULL, p.id_presupuesto, a.id_cliente, NULL,
                   a.monto - COALESCE((SELECT SUM(x.monto_aplicado) FROM adelantos_aplicados x WHERE x.id_adelanto = a.id AND x.anulado = 0), 0),
                   p.fecha, a.id_usuario, 0
            FROM adelantos a
            JOIN (
                SELECT id_presupuesto, REPLACE(id_adelanto, ' ', '') AS ids, MIN(fecha_presupuesto) AS fecha
                FROM presupuestos
                WHERE id_adelanto IS NOT NULL AND TRIM(id_adelanto) NOT IN ('', '0') AND COALESCE(anulado, 0) = 0
                GROUP BY id_presupuesto, REPLACE(id_adelanto, ' ', '')
            ) p ON FIND_IN_SET(a.id, p.ids) > 0
            WHERE a.anulado = 0 AND a.activo = 'SI' AND a.estado = 'UTILIZADO'
              AND NOT EXISTS (SELECT 1 FROM adelantos_aplicados y WHERE y.id_adelanto = a.id AND y.id_presupuesto = p.id_presupuesto AND y.anulado = 0)
              AND a.monto - COALESCE((SELECT SUM(z.monto_aplicado) FROM adelantos_aplicados z WHERE z.id_adelanto = a.id AND z.anulado = 0), 0) > 0
        ");
    }

    /**
     * Estado según el disponible: PENDIENTE si queda algo, UTILIZADO si se agotó.
     */
    public function RecalcularEstado($id_adelanto)
    {
        $stm = $this->pdo->prepare("
            UPDATE adelantos a
            SET a.estado = IF(a.monto - (SELECT COALESCE(SUM(aa.monto_aplicado), 0) FROM adelantos_aplicados aa WHERE aa.id_adelanto = a.id AND aa.anulado = 0) > 0, 'PENDIENTE', 'UTILIZADO')
            WHERE a.id = ? AND a.anulado = 0 AND a.activo = 'SI'
        ");
        $stm->execute(array($id_adelanto));
    }

    /**
     * Reserva en un presupuesto todo lo disponible del adelanto (si aún no está reservado en ese presupuesto).
     */
    public function ReservarEnPresupuesto($id_adelanto, $id_presupuesto)
    {
        $id_adelanto = (int)$id_adelanto;
        $id_presupuesto = (int)$id_presupuesto;
        if ($id_adelanto <= 0 || $id_presupuesto <= 0) return;

        $stm = $this->pdo->prepare("SELECT COUNT(*) FROM adelantos_aplicados WHERE id_adelanto = ? AND id_presupuesto = ? AND anulado = 0");
        $stm->execute(array($id_adelanto, $id_presupuesto));
        if ((int)$stm->fetchColumn() > 0) return; // ya reservado

        $ade = $this->Obtener($id_adelanto);
        if (!$ade || (int)$ade->anulado !== 0 || $ade->activo !== 'SI' || $ade->saldo <= 0) return;

        if (!isset($_SESSION)) session_start();
        $stm = $this->pdo->prepare("
            INSERT INTO adelantos_aplicados (id_adelanto, id_deuda, id_presupuesto, id_cliente, grupo_pago_id, monto_aplicado, fecha, id_usuario)
            VALUES (?, NULL, ?, ?, NULL, ?, NOW(), ?)
        ");
        $stm->execute(array($id_adelanto, $id_presupuesto, $ade->id_cliente, $ade->saldo, $_SESSION['user_id'] ?? null));
        $this->RecalcularEstado($id_adelanto);
    }

    /**
     * Libera lo reservado en un presupuesto (todos sus adelantos o solo los indicados): vuelve al disponible.
     */
    public function LiberarDePresupuesto($id_presupuesto, $ids_adelanto = null)
    {
        $id_presupuesto = (int)$id_presupuesto;
        if ($id_presupuesto <= 0) return;

        $stm = $this->pdo->prepare("SELECT DISTINCT id_adelanto FROM adelantos_aplicados WHERE id_presupuesto = ? AND anulado = 0");
        $stm->execute(array($id_presupuesto));
        $afectados = array_map('intval', $stm->fetchAll(PDO::FETCH_COLUMN));
        if ($ids_adelanto !== null) {
            $ids_adelanto = array_map('intval', (array)$ids_adelanto);
            $afectados = array_values(array_intersect($afectados, $ids_adelanto));
        }

        foreach ($afectados as $id_adelanto) {
            $stm = $this->pdo->prepare("UPDATE adelantos_aplicados SET anulado = 1 WHERE id_presupuesto = ? AND id_adelanto = ? AND anulado = 0");
            $stm->execute(array($id_presupuesto, $id_adelanto));
            $this->RecalcularEstado($id_adelanto);
        }

        // Compatibilidad: adelanto vinculado sin reserva registrada (datos antiguos) -> vuelve a PENDIENTE como antes
        foreach ((array)$ids_adelanto as $id_adelanto) {
            if ($id_adelanto > 0 && !in_array($id_adelanto, $afectados)) {
                $this->RecalcularEstado($id_adelanto);
            }
        }
    }

    /**
     * Monto del adelanto descontado en un presupuesto (y en la venta que sale de él).
     * Si no hay reserva registrada (datos antiguos), usa el disponible del adelanto.
     */
    public function MontoEnPresupuesto($ade, $id_presupuesto)
    {
        if (!$ade) return 0;
        if ((int)$id_presupuesto > 0) {
            $stm = $this->pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(monto_aplicado), 0) AS total FROM adelantos_aplicados WHERE id_adelanto = ? AND id_presupuesto = ? AND anulado = 0");
            $stm->execute(array($ade->id, (int)$id_presupuesto));
            $r = $stm->fetch(PDO::FETCH_OBJ);
            if ($r && (int)$r->n > 0) {
                return floatval($r->total);
            }
        }
        return max(0, floatval($ade->saldo));
    }

    // Columnas calculadas: monto_usado (en deudas) y saldo (disponible)
    private function sqlUsado($alias)
    {
        return "(SELECT COALESCE(SUM(aa.monto_aplicado), 0) FROM adelantos_aplicados aa WHERE aa.id_adelanto = $alias.id AND aa.anulado = 0)";
    }

    private function sqlColumnasSaldo($alias)
    {
        $usado = $this->sqlUsado($alias);
        return "$usado AS monto_usado, ($alias.monto - $usado) AS saldo";
    }

    /**
     * Deudas en las que se usó un adelanto (usos no anulados).
     */
    public function ListarUsos($id_adelanto)
    {
        try {
            $stm = $this->pdo->prepare("
                SELECT aa.*, d.concepto AS deuda_concepto, d.id_venta,
                       (SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) AS nro_comprobante,
                       (SELECT MIN(pd.nro_recibo) FROM pagos_detalle pd WHERE pd.grupo_pago_id = aa.grupo_pago_id) AS nro_recibo,
                       u.user AS usuario
                FROM adelantos_aplicados aa
                LEFT JOIN deudas d ON aa.id_deuda = d.id
                LEFT JOIN usuario u ON aa.id_usuario = u.id
                WHERE aa.id_adelanto = ? AND aa.anulado = 0 AND aa.id_deuda IS NOT NULL
                ORDER BY aa.fecha ASC, aa.id ASC
            ");
            $stm->execute(array($id_adelanto));
            return $stm->fetchAll(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            return array();
        }
    }

    /**
     * Presupuestos (y las ventas generadas desde ellos) donde se usó cada adelanto.
     * Devuelve [id_adelanto => [ ['tipo' => 'presupuesto'|'venta', ...datos, 'ventas' => [...]] ]].
     * Las ventas se buscan por ventas.id_presupuesto (las antiguas no guardan id_adelanto)
     * y también por ventas.id_adelanto (por si hay ventas con adelanto sin presupuesto).
     */
    public function ListarVinculosPresupuestoVenta()
    {
        $resultado = array();
        try {
            $vacios = "('', '0')";

            // Presupuestos con adelanto
            $stm = $this->pdo->prepare("
                SELECT p.id_presupuesto, p.id_adelanto, MIN(p.fecha_presupuesto) AS fecha, MAX(COALESCE(p.anulado, 0)) AS anulado
                FROM presupuestos p
                WHERE p.id_adelanto IS NOT NULL AND TRIM(p.id_adelanto) NOT IN $vacios
                GROUP BY p.id_presupuesto, p.id_adelanto
            ");
            $stm->execute();
            $presupuestos = $stm->fetchAll(PDO::FETCH_OBJ);

            // Ventas generadas desde esos presupuestos o con adelanto propio
            $ids_presu = array_map(function ($p) { return (int)$p->id_presupuesto; }, $presupuestos);
            $where_presu = !empty($ids_presu) ? "v.id_presupuesto IN (" . implode(',', $ids_presu) . ") OR " : "";
            $stm = $this->pdo->prepare("
                SELECT v.id_venta, v.id_presupuesto, MAX(v.id_adelanto) AS id_adelanto, MAX(v.nro_comprobante) AS nro_comprobante,
                       MIN(v.fecha_venta) AS fecha, MAX(COALESCE(v.anulado, 0)) AS anulado
                FROM ventas v
                WHERE $where_presu (v.id_adelanto IS NOT NULL AND TRIM(v.id_adelanto) NOT IN $vacios)
                GROUP BY v.id_venta, v.id_presupuesto
                ORDER BY v.id_venta ASC
            ");
            $stm->execute();
            $ventas_por_presu = array();
            $ventas_sin_presu = array();
            foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $v) {
                if (!empty($v->id_presupuesto) && in_array((int)$v->id_presupuesto, $ids_presu)) {
                    $ventas_por_presu[(int)$v->id_presupuesto][] = $v;
                } elseif (!empty($v->id_adelanto)) {
                    $ventas_sin_presu[] = $v;
                }
            }

            // Montos reservados por (adelanto, presupuesto)
            $reservas = array();
            $stm = $this->pdo->prepare("SELECT id_adelanto, id_presupuesto, SUM(monto_aplicado) AS total FROM adelantos_aplicados WHERE id_presupuesto IS NOT NULL AND anulado = 0 GROUP BY id_adelanto, id_presupuesto");
            $stm->execute();
            foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $res) {
                $reservas[(int)$res->id_adelanto][(int)$res->id_presupuesto] = floatval($res->total);
            }

            $separar = function ($str) {
                return array_filter(array_map('intval', explode(',', (string)$str)));
            };

            foreach ($presupuestos as $p) {
                foreach ($separar($p->id_adelanto) as $id_adelanto) {
                    $resultado[$id_adelanto][] = array(
                        'tipo' => 'presupuesto',
                        'id' => (int)$p->id_presupuesto,
                        'fecha' => $p->fecha,
                        'anulado' => (int)$p->anulado,
                        'monto' => $reservas[$id_adelanto][(int)$p->id_presupuesto] ?? null,
                        'ventas' => $ventas_por_presu[(int)$p->id_presupuesto] ?? array()
                    );
                }
            }
            foreach ($ventas_sin_presu as $v) {
                foreach ($separar($v->id_adelanto) as $id_adelanto) {
                    $resultado[$id_adelanto][] = array(
                        'tipo' => 'venta',
                        'id' => (int)$v->id_venta,
                        'fecha' => $v->fecha,
                        'anulado' => (int)$v->anulado,
                        'nro_comprobante' => $v->nro_comprobante,
                        'monto' => null,
                        'ventas' => array()
                    );
                }
            }
        } catch (Exception $e) {
            error_log("ListarVinculosPresupuestoVenta: " . $e->getMessage());
        }
        return $resultado;
    }

    /**
     * Todos los usos agrupados por adelanto: [id_adelanto => [usos...]] (para el listado).
     */
    public function ListarUsosAgrupados()
    {
        $resultado = array();
        try {
            $stm = $this->pdo->prepare("
                SELECT aa.*, d.concepto AS deuda_concepto, d.id_venta,
                       (SELECT v.nro_comprobante FROM ventas v WHERE v.id_venta = d.id_venta LIMIT 1) AS nro_comprobante,
                       (SELECT MIN(pd.nro_recibo) FROM pagos_detalle pd WHERE pd.grupo_pago_id = aa.grupo_pago_id) AS nro_recibo
                FROM adelantos_aplicados aa
                LEFT JOIN deudas d ON aa.id_deuda = d.id
                WHERE aa.anulado = 0 AND aa.id_deuda IS NOT NULL
                ORDER BY aa.fecha ASC, aa.id ASC
            ");
            $stm->execute();
            foreach ($stm->fetchAll(PDO::FETCH_OBJ) as $uso) {
                $resultado[$uso->id_adelanto][] = $uso;
            }
        } catch (Exception $e) {
        }
        return $resultado;
    }

    public function Listar()
    {
        try {
            $stm = $this->pdo->prepare("SELECT a.*, " . $this->sqlColumnasSaldo('a') . ", c.nombre as cliente_nombre, u.user as usuario_creador, ua.user as usuario_anulador 
                                        FROM adelantos a 
                                        JOIN clientes c ON a.id_cliente = c.id 
                                        LEFT JOIN usuario u ON a.id_usuario = u.id 
                                        LEFT JOIN usuario ua ON a.id_usuario_anulo = ua.id 
                                        WHERE a.activo = 'SI' 
                                        ORDER BY a.id DESC");
            $stm->execute();

            return $stm->fetchAll(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    /**
     * Todos los adelantos (no anulados) de un cliente, con usado y disponible.
     */
    public function ListarPorCliente($id_cliente)
    {
        try {
            $stm = $this->pdo->prepare("SELECT a.*, " . $this->sqlColumnasSaldo('a') . " FROM adelantos a
                                        WHERE a.id_cliente = ? AND a.anulado = 0 AND a.activo = 'SI'
                                        ORDER BY a.fecha ASC, a.id ASC");
            $stm->execute(array($id_cliente));
            return $stm->fetchAll(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            return array();
        }
    }

    public function ListarPendientesPorCliente($id_cliente)
    {
        try {
            $stm = $this->pdo->prepare("SELECT a.*, " . $this->sqlColumnasSaldo('a') . " FROM adelantos a 
                                        WHERE a.id_cliente = ? AND a.estado = 'PENDIENTE' AND a.anulado = 0 AND a.activo = 'SI' 
                                        HAVING saldo > 0
                                        ORDER BY a.id DESC");
            $stm->execute(array($id_cliente));

            return $stm->fetchAll(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    public function Obtener($id)
    {
        try {
            $stm = $this->pdo->prepare("SELECT a.*, " . $this->sqlColumnasSaldo('a') . " FROM adelantos a WHERE a.id = ?");
            $stm->execute(array($id));

            return $stm->fetch(PDO::FETCH_OBJ);
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    public function Registrar(adelanto $data)
    {
        try {
            $sql = "INSERT INTO adelantos (id_cliente, monto, descripcion, forma_pago, comprobante, fecha, id_usuario, estado) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $this->pdo->prepare($sql)
                ->execute(
                    array(
                        $data->id_cliente,
                        $data->monto,
                        $data->descripcion,
                        $data->forma_pago,
                        $data->comprobante,
                        $data->fecha,
                        $data->id_usuario,
                        'PENDIENTE'
                    )
                );

            return $this->pdo->lastInsertId();
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    public function Actualizar($data)
    {
        try {
            $sql = "UPDATE adelantos SET 
                        id_cliente = ?, 
                        monto = ?, 
                        descripcion = ?, 
                        forma_pago = ?,
                        comprobante = ?,
                        fecha = ? 
                    WHERE id = ?";

            $this->pdo->prepare($sql)
                ->execute(
                    array(
                        $data->id_cliente,
                        $data->monto,
                        $data->descripcion,
                        $data->forma_pago,
                        $data->comprobante,
                        $data->fecha,
                        $data->id
                    )
                );
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    public function Anular($id, $id_usuario_anulo)
    {
        try {
            $stm = $this->pdo->prepare("UPDATE adelantos SET anulado = 1, id_usuario_anulo = ?, estado = 'ANULADO' WHERE id = ?");
            $stm->execute(array($id_usuario_anulo, $id));
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }
    
    public function CambiarEstado($id, $estado)
    {
        try {
            $stm = $this->pdo->prepare("UPDATE adelantos SET estado = ? WHERE id = ?");
            $stm->execute(array($estado, $id));
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    public function Eliminar($id)
    {
        try {
            $stm = $this->pdo->prepare("UPDATE adelantos SET activo = 'NO' WHERE id = ?");
            $stm->execute(array($id));
        } catch (Exception $e) {
            die($e->getMessage());
        }
    }
}
