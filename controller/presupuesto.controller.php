<?php
require_once 'model/presupuesto.php';
require_once 'model/usuario.php';
require_once 'model/presupuesto_tmp.php';
require_once 'model/venta_tmp.php';
require_once 'model/producto.php';
require_once 'model/cierre.php';
require_once 'model/cliente.php';
require_once 'model/adelanto.php';


class presupuestoController
{

    private $model;
    private $presupuesto;
    private $usuario;
    private $presupuesto_tmp;
    private $venta_tmp;
    private $producto;
    private $cierre;
    private $cliente;
    private $adelanto;

    public function __CONSTRUCT()
    {
        $this->model = new presupuesto();
        $this->presupuesto = new presupuesto();
        $this->usuario = new usuario();
        $this->presupuesto_tmp = new presupuesto_tmp();
        $this->venta_tmp = new venta_tmp();
        $this->producto = new producto();
        $this->cierre = new cierre();
        $this->cliente = new cliente();
        $this->adelanto = new adelanto();
    }

    public function Index()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuesto.php';
        require_once 'view/footer.php';
    }

    public function Sesion()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuesto-sesion.php';
        require_once 'view/footer.php';
    }

    public function NuevoPresupuesto()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/nuevo-presupuesto.php';
        require_once 'view/footer.php';
    }
    public function Listar()
    {
        require_once 'view/presupuesto/presupuesto.php';
    }

    public function ListarAnulado()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuesto_anulado.php';
        require_once 'view/footer.php';
    }

    public function ListarPendientes()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuesto_pendientes.php';
        require_once 'view/footer.php';
    }
    public function OrdenDelivery()
    {
        $id_presupuesto = $_GET['id'];
        $items = $this->model->ListarDetalle($id_presupuesto);

        require_once 'model/entrega.php';
        $modelEntrega = new entrega();
        $datosEntrega = $modelEntrega->ObtenerPorPresupuesto($id_presupuesto);

        require_once 'view/informes/orden_entrega_tcpdf.php';
    }

    public function Presupuestopdf()
    {
        require_once 'view/informes/presupuestopdf.php';
    }
    public function ordenEntregaPdf()
    {
        require_once 'view/informes/orden_entrega_tcpdf.php';
    }

    public function EstadoResultado()
    {
        require_once 'view/header.php';
        require_once 'view/informes/estado_resultado.php';
        require_once 'view/footer.php';
    }

    public function ListarCliente()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuestocliente.php';
        require_once 'view/footer.php';
    }

    public function ListarUsuario()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuestousuario.php';
        require_once 'view/footer.php';
    }

    public function ListarProducto()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuestoproducto.php';
        require_once 'view/footer.php';
    }

    public function ListarProductoCat()
    {
        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuestoproductocat.php';
        require_once 'view/footer.php';
    }

    public function detalles()
    {
        require_once 'view/presupuesto/presupuesto_detalles.php';
    }


    public function ListarDia()
    {

        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuestodia.php';
        require_once 'view/footer.php';
    }

    private function enriquecerPresupuestosConAdelantos($presupuestos)
    {
        if (empty($presupuestos)) return $presupuestos;
        foreach ($presupuestos as &$p) {
            $p->adelantos_info = array();
            $p->adelanto_monto_total = 0;
            if (!empty($p->id_adelanto)) {
                $ids = array_map('trim', explode(',', $p->id_adelanto));
                foreach ($ids as $id_ade) {
                    if (!empty($id_ade)) {
                        $ade = $this->adelanto->Obtener($id_ade);
                        if ($ade) {
                            $monto_presu = $this->adelanto->MontoEnPresupuesto($ade, $p->id_presupuesto ?? 0);
                            $p->adelanto_monto_total += $monto_presu;
                            $p->adelantos_info[] = array(
                                'id' => $ade->id,
                                'monto' => $monto_presu,
                                'fecha' => !empty($ade->fecha) ? date('d/m/Y', strtotime($ade->fecha)) : '',
                                'descripcion' => $ade->descripcion ?? ''
                            );
                        }
                    }
                }
            }
        }
        return $presupuestos;
    }

    public function ListarAjax()
    {
        $presupuesto = $this->model->Listar(0);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }

    public function ListarAjaxAnulado()
    {
        $presupuesto = $this->model->ListarAnulado(0);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }

    public function ListarAjaxPendientes()
    {
        $presupuesto = $this->model->ListarPendientes(0);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }

    public function ListarFiltros()
    {

        $desde = ($_REQUEST["desde"]);
        $hasta = ($_REQUEST["hasta"]);

        $presupuesto = $this->model->ListarFiltros($desde, $hasta);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }
    public function ListarFiltrosAnulado()
    {

        $desde = ($_REQUEST["desde"]);
        $hasta = ($_REQUEST["hasta"]);

        $presupuesto = $this->model->ListarFiltrosAnulado($desde, $hasta);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }

    public function ListarPorEstado()
    {
        $estado = $_REQUEST["estado"];
        $desde = isset($_REQUEST["desde"]) ? $_REQUEST["desde"] : '';
        $hasta = isset($_REQUEST["hasta"]) ? $_REQUEST["hasta"] : '';
        
        $presupuesto = $this->model->ListarPorEstado($estado, $desde, $hasta);
        $presupuesto = $this->enriquecerPresupuestosConAdelantos($presupuesto);
        echo json_encode($presupuesto, JSON_UNESCAPED_UNICODE);
    }


    public function Cambiar()
    {

        $presupuesto = new presupuesto();

        $id_item = $_REQUEST['id_item'];
        $id_presupuesto = $_REQUEST['id_presupuesto'];
        $cantidad = $_REQUEST['cantidad'];
        $codigo = $_REQUEST['codigo'];
        $cantidad_ant = $_REQUEST['cantidad_ant'];

        $cant = $cantidad_ant - $cantidad;


        echo json_encode($presupuesto);
    }

    public function Cancelar()
    {

        $id_item = $_REQUEST['id_item'];
        $id_presupuesto = $_REQUEST['id_presupuesto'];
        $codigo = $_REQUEST['codigo'];
        $cantidad = $_REQUEST['cantidad_item'];


        $presupuesto = $this->model->Cantidad($id_item, $id_presupuesto, 0);


        $presupuesto = $this->model->CancelarItem($id_item);

        header('location: ?c=presupuesto_tmp&a=editar&id=' . $id_presupuesto);
    }



    public function Crud()
    {
        $presupuesto = new presupuesto();

        if (isset($_REQUEST['id'])) {
            $presupuesto = $this->model->Obtener($_REQUEST['id']);
        }

        require_once 'view/header.php';
        require_once 'view/presupuesto/presupuesto-editar.php';
        require_once 'view/footer.php';
    }

    public function Cierre()
    {

        require_once 'view/informes/cierrepdf.php';
    }

    public function InformeDiario()
    {

        require_once 'view/informes/presupuestodiapdf.php';
    }

    public function InformeRango()
    {

        require_once 'view/informes/presupuestorangopdf.php';
    }

    public function InformeUsados()
    {

        require_once 'view/informes/productosusadospdf.php';
    }

    public function CierreMes()
    {

        require_once 'view/informes/cierremesnewpdf.php';
    }

    public function Factura()
    {

        require_once 'view/informes/facturapdf.php';
    }

    public function Ticket()
    {

        require_once 'view/informes/ticketpdf.php';
    }

    public function Obtener()
    {
        $presupuesto = new presupuesto();

        if (isset($_REQUEST['id'])) {
            $presupuesto = $this->model->Obtener($_REQUEST['id']);
        }

        require_once 'view/presupuesto/presupuesto-editar.php';
    }

    public function ObtenerProducto()
    {
        $presupuesto = new presupuesto();

        $presupuesto = $this->model->ObtenerProducto($_REQUEST['id_presupuesto'], $_REQUEST['id_producto']);

        echo json_encode($presupuesto);
    }

    public function GuardarUno()
    {


        $presupuesto = new presupuesto();

        $p_presupuesto = $_REQUEST['precio_presupuesto'] * $_REQUEST['cantidad'];

        $presupuesto->id = 0;
        $presupuesto->id_presupuesto = $_REQUEST['id_presupuesto'];
        $presupuesto->id_cliente = $_REQUEST['id_cliente'];
        $presupuesto->id_vendedor = $_REQUEST['id_presupuesto'];
        $presupuesto->id_producto = $_REQUEST['id_producto'];
        $presupuesto->precio_venta = $_REQUEST['precio_venta'];
        $presupuesto->descuento = 0;
        $presupuesto->cantidad = $_REQUEST['cantidad'];
        $presupuesto->fecha_presupuesto = $_REQUEST['fecha_presupuesto'];

        $presupuesto->id > 0
            ? $this->model->Actualizar($presupuesto)
            : $this->model->Registrar($presupuesto);
        header('Location: index.php?c=presupuesto_tmp&a=editar&id=' . $presupuesto->id_presupuesto);
    }


    public function Guardar()
    {

        $presupuesto_tmp = new presupuesto();
        $ven = $this->model->Ultimo();
        $sumaTotal = 0;
        
        // Obtener descuento global y adelantos del formulario
        $descuento_global = isset($_REQUEST['descuento_global']) ? floatval($_REQUEST['descuento_global']) : 0;
        $id_adelanto_raw = isset($_REQUEST['id_adelanto']) ? $_REQUEST['id_adelanto'] : null;
        
        $id_adelanto_str = null;
        $ids_adelantos_array = array();

        if (is_array($id_adelanto_raw)) {
            $ids_adelantos_array = array_filter($id_adelanto_raw);
            if (!empty($ids_adelantos_array)) {
                $id_adelanto_str = implode(',', $ids_adelantos_array);
            }
        } else if (!empty($id_adelanto_raw)) {
            $id_adelanto_str = $id_adelanto_raw;
            $ids_adelantos_array = array($id_adelanto_raw);
        }

        // Determinar si requiere aprobación (descuento > 10%)
        $requiere_aprobacion = $descuento_global > 10;
        $aprobado = $requiere_aprobacion ? 'no' : 'si';
        $estado = $requiere_aprobacion ? 'Pendiente' : 'Aprobado';

        foreach ($this->presupuesto_tmp->Listar() as $v) {

            $presupuesto = new presupuesto();

            // Usar descuento global solo si es mayor a 0, sino usar el descuento individual
            $descuento_aplicar = ($descuento_global > 0) ? $descuento_global : $v->descuento;
            
            // Verificar aprobación también con descuentos individuales si no hay descuento global
            if ($descuento_global == 0 && $v->descuento > 10) {
                $requiere_aprobacion = true;
                $aprobado = 'no';
                $estado = 'Pendiente';
            }

            $presupuesto->id = 0;
            $presupuesto->id_presupuesto = $ven->id_presupuesto + 1;
            $presupuesto->id_cliente = $_REQUEST['id_cliente'];
            $presupuesto->id_vendedor = $v->id_vendedor;
            $presupuesto->id_producto = $v->id_producto;
            $presupuesto->precio_venta = $v->precio_venta;
            $presupuesto->descuento = $descuento_aplicar; // Usar descuento calculated
            $presupuesto->cantidad = $v->cantidad;
            $presupuesto->paciente = $v->paciente;
            $presupuesto->fecha_presupuesto = $_REQUEST["fecha_presupuesto"]; //date("Y-m-d H:i");
            $presupuesto->aprobado = $aprobado; // Nuevo campo para aprobación
            $presupuesto->estado = $estado; // Establecer estado
            $presupuesto->id_adelanto = $id_adelanto_str; // Vincular uno o múltiples adelantos

            $responsable_entrega_id = isset($_REQUEST['responsable_entrega_id']) ? intval($_REQUEST['responsable_entrega_id']) : 0;
            $observacion_presupuesto = isset($_REQUEST['observacion_presupuesto']) ? trim($_REQUEST['observacion_presupuesto']) : '';

            $presupuesto->responsable_entrega_id = $responsable_entrega_id;
            $presupuesto->observacion_presupuesto = $observacion_presupuesto;

            //Registrar presupuesto
            $this->model->Registrar($presupuesto);

            $sumaTotal += $presupuesto->presupuesto;
        }

        if (!empty($ids_adelantos_array)) {
            foreach ($ids_adelantos_array as $adel_id) {
                $adel_id = trim($adel_id);
                if (!empty($adel_id)) {
                    // Reserva en este presupuesto lo disponible del adelanto (queda UTILIZADO si se agota)
                    $this->adelanto->ReservarEnPresupuesto($adel_id, $ven->id_presupuesto + 1);
                }
            }
        }


        $this->presupuesto_tmp->Vaciar();
        $id = $ven->id_presupuesto + 1;

        // Registrar asignación de entrega si se seleccionó responsable
        if ($responsable_entrega_id > 0) {
            if (!isset($_SESSION)) session_start();
            require_once 'model/entrega.php';
            $modelEntrega = new entrega();
            $id_cli = isset($_REQUEST['id_cliente']) ? intval($_REQUEST['id_cliente']) : 0;
            $user_asigno = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;
            $modelEntrega->Registrar($id, $id_cli, $user_asigno, $responsable_entrega_id, $observacion_presupuesto);
        }

        // Mostrar mensaje si requiere aprobación
        if ($requiere_aprobacion) {
            if (!isset($_SESSION)) session_start();
            $descuento_mostrar = $descuento_global > 0 ? $descuento_global : "individual";
            $_SESSION['mensaje'] = "Presupuesto guardado. Requiere aprobación debido al descuento aplicado ({$descuento_mostrar}% > 10%).";
        }

        // header('Location: index.php?c=presupuesto_tmp');
        header("refresh:0;index.php?c=presupuesto&a=OrdenDelivery&id=$id");

        //header('Location: index.php?c=venta&a=sesion');
    }
    public function Venta()
    {
        $this->venta_tmp->Vaciar();
        //$producto = $this->producto->Codigo($_REQUEST['codigo']);
        $pro = $this->producto->Obtener($_REQUEST['id_producto']);
        if (!isset($_SESSION)) session_start();

        foreach ($this->presupuesto->ListarDetalle($_REQUEST['id_presupuesto']) as $p) {

            $venta_tmp = new venta_tmp();
            $venta_tmp->id = 0;
            $venta_tmp->id_venta = 1;
            $venta_tmp->id_presupuesto = $p->id_presupuesto;
            $venta_tmp->id_vendedor = $_SESSION['user_id'];
            $venta_tmp->id_producto = $p->id_producto;
            $venta_tmp->precio_venta = $p->precio_venta;
            $venta_tmp->cantidad = $p->cantidad;
            $venta_tmp->descuento = $p->descuento;
            $venta_tmp->fecha_venta = date("Y-m-d H:i");
            $venta_tmp->paciente = $p->paciente;

            $this->venta_tmp->Registrar($venta_tmp);
        }
        header('Location: index.php?c=venta_tmp');
        //require_once "view/venta/tabla_venta.php";
    }

    public function Eliminar()
    {
        $id_adelanto_val = $this->model->ObtenerIdAdelantoPorId($_REQUEST['id']);
        $fila = $this->model->ObtenerFila($_REQUEST['id']);
        $id_presu_fila = $fila ? (int)$fila->id_presupuesto : 0;
        $this->model->Eliminar($_REQUEST['id']);
        // Si el presupuesto quedó sin productos, se devuelve al adelanto solo lo reservado en él
        if (!empty($id_adelanto_val) && $id_presu_fila > 0 && !$this->model->ObtenerId_presupuesto($id_presu_fila)) {
            $ids = array_filter(array_map('intval', explode(',', $id_adelanto_val)));
            $this->adelanto->LiberarDePresupuesto($id_presu_fila, $ids);
        }
        header('Location: index.php?c=presupuesto');
    }

    public function Anular()
    {
        $id_adelanto_val = $this->model->ObtenerIdAdelanto($_REQUEST['id']);
        if (!empty($id_adelanto_val)) {
            // Devuelve al adelanto solo lo reservado en este presupuesto
            $ids = array_filter(array_map('intval', explode(',', $id_adelanto_val)));
            $this->adelanto->LiberarDePresupuesto($_REQUEST['id'], $ids);
        }
        $this->model->Anular($_REQUEST['id']);
        header('Location: index.php?c=presupuesto');
    }

    public function Aprobar()
    {
        $this->model->Aprobar($_REQUEST['id_presupuesto']);
        // También actualizar el estado a 'Aprobado'
        $this->model->ActualizarEstado($_REQUEST['id_presupuesto'], 'Aprobado');
        header('Location: index.php?c=presupuesto');
    }

    public function Editar()
    {
        $id_presupuesto = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id_presupuesto > 0) {
            $items = $this->model->ListarDetalle($id_presupuesto);
            if (!empty($items) && $items[0]->estado != 'Vendido') {
                require_once 'view/header.php';
                require_once 'view/presupuesto/editar-presupuesto.php';
                require_once 'view/footer.php';
                return;
            }
        }
        header("Location: index.php?c=presupuesto");
    }

    public function AgregarItemEdicion()
    {
        $id_presupuesto = intval($_POST['id_presupuesto']);
        if ($id_presupuesto > 0) {
            $items = $this->model->ListarDetalle($id_presupuesto);
            if (!empty($items)) {
                $cab = $items[0];
                if (!isset($_SESSION)) session_start();

                $p = new presupuesto();
                $p->id = 0;
                $p->id_presupuesto = $id_presupuesto;
                $p->id_cliente = $cab->id_cliente;
                $p->id_vendedor = $_SESSION['user_id'];
                $p->id_producto = $_POST['id_producto'];
                $p->precio_venta = $_POST['precio_venta'];
                $p->cantidad = $_POST['cantidad'];
                $p->descuento = $_POST['descuento'];
                $p->fecha_presupuesto = $cab->fecha_presupuesto;
                $p->aprobado = $cab->aprobado;
                $p->estado = $cab->estado;
                $p->paciente = $_POST['paciente'];
                $p->id_adelanto = $cab->id_adelanto;
                $p->responsable_entrega_id = $cab->responsable_entrega_id;
                $p->observacion_presupuesto = $cab->observacion_presupuesto;

                $this->model->Registrar($p);
            }
            header("Location: index.php?c=presupuesto&a=Editar&id=" . $id_presupuesto);
            exit();
        }
        header("Location: index.php?c=presupuesto");
    }

    public function EliminarItemEdicion()
    {
        $id_item = intval($_GET['id']);
        $id_presupuesto = intval($_GET['id_presupuesto']);
        if ($id_item > 0 && $id_presupuesto > 0) {
            $this->model->EliminarItem($id_item);
            header("Location: index.php?c=presupuesto&a=Editar&id=" . $id_presupuesto);
            exit();
        }
        header("Location: index.php?c=presupuesto");
    }

    public function ActualizarPresupuesto()
    {
        $id_presupuesto = intval($_POST['id_presupuesto']);
        if ($id_presupuesto > 0) {
            $id_cliente = isset($_POST['id_cliente']) ? intval($_POST['id_cliente']) : 0;
            $descuento_global = isset($_POST['descuento_global']) ? floatval($_POST['descuento_global']) : 0;
            $id_adelanto_raw = isset($_POST['id_adelanto']) ? $_POST['id_adelanto'] : null;
            $responsable_entrega_id = isset($_POST['responsable_entrega_id']) ? intval($_POST['responsable_entrega_id']) : 0;
            $observacion_presupuesto = isset($_POST['observacion_presupuesto']) ? trim($_POST['observacion_presupuesto']) : '';

            $id_adelanto_str = null;
            $nuevos_adelantos = array();
            if (is_array($id_adelanto_raw)) {
                $nuevos_adelantos = array_filter($id_adelanto_raw);
                if (!empty($nuevos_adelantos)) {
                    $id_adelanto_str = implode(',', $nuevos_adelantos);
                }
            } else if (!empty($id_adelanto_raw)) {
                $id_adelanto_str = $id_adelanto_raw;
                $nuevos_adelantos = array($id_adelanto_raw);
            }

            // Gestionar estado de adelantos (liberar previos y marcar nuevos)
            $adelanto_previo_str = $this->model->ObtenerIdAdelanto($id_presupuesto);
            $viejos_adelantos = !empty($adelanto_previo_str) ? array_map('trim', explode(',', $adelanto_previo_str)) : array();

            // Liberar adelantos desmarcados (vuelve al adelanto solo lo reservado en este presupuesto)
            $liberar = array();
            foreach ($viejos_adelantos as $v_id) {
                if (!empty($v_id) && !in_array($v_id, $nuevos_adelantos)) {
                    $liberar[] = (int)$v_id;
                }
            }
            if (!empty($liberar)) {
                $this->adelanto->LiberarDePresupuesto($id_presupuesto, $liberar);
            }
            // Reservar los adelantos seleccionados (los que ya estaban reservados se mantienen igual)
            foreach ($nuevos_adelantos as $n_id) {
                if (!empty($n_id)) {
                    $this->adelanto->ReservarEnPresupuesto($n_id, $id_presupuesto);
                }
            }

            $requiere_aprobacion = $descuento_global > 10;
            $aprobado = $requiere_aprobacion ? 'no' : 'si';
            $estado = $requiere_aprobacion ? 'Pendiente' : 'Aprobado';

            // Actualizar la cabecera en todas las filas del presupuesto
            $this->model->ActualizarCabecera($id_presupuesto, $id_cliente, $descuento_global, $id_adelanto_str, $responsable_entrega_id, $observacion_presupuesto, $aprobado, $estado);

            // Registrar/Actualizar entrega (si es > 0 asigna/actualiza, si es 0 cancela asignación previa)
            if (!isset($_SESSION)) session_start();
            require_once 'model/entrega.php';
            $modelEntrega = new entrega();
            $user_asigno = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 1;
            $modelEntrega->Registrar($id_presupuesto, $id_cliente, $user_asigno, $responsable_entrega_id, $observacion_presupuesto);

            header("Location: index.php?c=presupuesto&success=Presupuesto+#" . $id_presupuesto . "+actualizado+exitosamente");
            exit();
        }
        header("Location: index.php?c=presupuesto");
    }
}
