<?php
include("../../conn/conn.php");

$tiposActivos = [];
$rsTipos = mysqli_query($conn, "SELECT idTipoMembresia, nombre, precio, duracionDias
                                FROM ttiposmembresias
                                WHERE estado = 1
                                ORDER BY nombre ASC");
while ($t = mysqli_fetch_assoc($rsTipos)) {
    $tiposActivos[] = $t;
}

function obtenerTipoPorId($conn, $idTipo)
{
    $idTipo = intval($idTipo);
    $sql = "SELECT idTipoMembresia, nombre, precio, duracionDias
            FROM ttiposmembresias
            WHERE idTipoMembresia = $idTipo AND estado = 1";
    $q = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($q);
}

if (isset($_POST['action']) && $_POST['action'] === 'procesar_pago') {

    $idMembresia      = intval($_POST['idMembresia'] ?? 0);
    $modo             = mysqli_real_escape_string($conn, $_POST['modo'] ?? 'solo_pago');
    $metodoPago       = mysqli_real_escape_string($conn, $_POST['metodoPago'] ?? '');
    $numeroReferencia = mysqli_real_escape_string($conn, $_POST['numeroReferencia'] ?? '');
    $idTipoNuevo      = intval($_POST['idTipoNuevo'] ?? 0);
    $fechaInicio      = mysqli_real_escape_string($conn, $_POST['fechaInicio'] ?? '');

    if ($idMembresia <= 0 || $metodoPago === '' || $numeroReferencia === '') {
        die("Datos incompletos");
    }

    $sqlActual = "SELECT m.idCliente, m.idTipoMembresia, m.fechaVencimiento,
                         p.nombre, p.apellidos
                  FROM tmembresias m
                  INNER JOIN tclientes c ON m.idCliente = c.idCliente
                  INNER JOIN tpersonas p ON c.idPersona = p.idPersona
                  WHERE m.idMembresia = $idMembresia";
    $qActual = mysqli_query($conn, $sqlActual);
    $mActual = mysqli_fetch_assoc($qActual);

    if (!$mActual) die("Membresía no encontrada");
    $idCliente = intval($mActual['idCliente']);

    $tipoActual = obtenerTipoPorId($conn, $mActual['idTipoMembresia']);
    if (!$tipoActual) die("Tipo de membresía actual no válido");

    $tipoPago = $tipoActual;
    $precioPago = floatval($tipoActual['precio']);

    if ($modo === 'renovar') {
        if ($idTipoNuevo <= 0 || $fechaInicio === '') {
            die("Debe seleccionar tipo nuevo y fecha de inicio");
        }

        $hoy = date('Y-m-d');
        if ($fechaInicio < $hoy) {
            die("fecha_pasada");
        }

        $tipoNuevo = obtenerTipoPorId($conn, $idTipoNuevo);
        $duracionDias = intval($tipoNuevo['duracionDias']);
        $fechaVencimientoNueva = date('Y-m-d', strtotime($fechaInicio . " + $duracionDias days"));

        $traslape = mysqli_query($conn, "
            SELECT *
            FROM tmembresias
            WHERE idCliente = $idCliente
            AND estado = 1
            AND ('$fechaInicio' < fechaVencimiento AND '$fechaVencimientoNueva' > fechaInicio)
        ");
        if (mysqli_num_rows($traslape) > 0) {
            die("existe");
        }

        $tipoPago = $tipoActual;
        $precioPago = floatval($tipoActual['precio']);
    }

    mysqli_begin_transaction($conn);

    try {
        $sqlPago = "INSERT INTO tpagos
                    (idMembresia, fechaPago, montoPago, metodoPago, numeroReferencia)
                    VALUES
                    ($idMembresia, NOW(), $precioPago, '$metodoPago', '$numeroReferencia')";

        if (!mysqli_query($conn, $sqlPago)) {
            throw new Exception("Error al insertar pago: " . mysqli_error($conn));
        }

        $sqlActualizarEstado = "UPDATE tmembresias
                                SET estado = 2
                                WHERE idMembresia = $idMembresia";

        if (!mysqli_query($conn, $sqlActualizarEstado)) {
            throw new Exception("Error al actualizar membresía: " . mysqli_error($conn));
        }

        if ($modo === 'renovar') {
            $sqlNueva = "INSERT INTO tmembresias
                        (idCliente, idTipoMembresia, fechaInicio, fechaVencimiento, estado)
                        VALUES
                        ($idCliente, $idTipoNuevo, '$fechaInicio', '$fechaVencimientoNueva', 1)";

            if (!mysqli_query($conn, $sqlNueva)) {
                throw new Exception("Error al crear nueva membresía: " . mysqli_error($conn));
            }
        }

        mysqli_commit($conn);
        echo "ok";
        exit();

    } catch (Exception $e) {
        mysqli_rollback($conn);
        die($e->getMessage());
    }
}
$titulo = "Pagos";

include("../../template/top.php");
?>

<div class="card-header py-3">
    <h6 class="m-0 font-weight-bold text-primary">
        <i class="fas fa-bell"></i> Membresías próximas a vencer
    </h6>
</div>

<div class="card-body">
<?php
$sql = "SELECT
            m.idMembresia,
            m.idTipoMembresia,
            p.nombre,
            p.apellidos,
            t.nombre AS tipo,
            t.precio,
            t.duracionDias,
            m.fechaInicio,
            m.fechaVencimiento,
            DATEDIFF(m.fechaVencimiento, CURDATE()) AS diasRestantes
        FROM tmembresias m
        INNER JOIN tclientes c ON m.idCliente = c.idCliente
        INNER JOIN tpersonas p ON c.idPersona = p.idPersona
        INNER JOIN ttiposmembresias t ON m.idTipoMembresia = t.idTipoMembresia
        WHERE m.estado = 1
          AND m.fechaVencimiento <= DATE_ADD(CURDATE(), INTERVAL t.diasAntesRecordatorio DAY)
        ORDER BY m.fechaVencimiento ASC";

$query = mysqli_query($conn, $sql);
$total = mysqli_num_rows($query);
?>

<?php if ($total == 0): ?>
    <div class="text-center py-5">
        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
        <h5 class="text-gray-600">No hay membresías próximas a vencer</h5>
        <p class="text-muted">Todas las membresías están al día.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm" id="tablaAvisos">
            <thead class="thead-light">
                <tr>
                    <th></th>
                    <th>Cliente</th>
                    <th>Membresía</th>
                    <th>Inicio</th>
                    <th>Vencimiento</th>
                    <th>Días restantes</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                    <?php
                    $filaRoja = ($row['diasRestantes'] < 0) ? 'table-danger' : '';
                    ?>
                    <tr class="<?= $filaRoja ?>">
                        <td>
                            <button class="btn btn-sm btn-success mr-1"
                                onclick="abrirModalPago(
                                    <?= $row['idMembresia'] ?>,
                                    '<?= htmlspecialchars($row['nombre'].' '.$row['apellidos'], ENT_QUOTES) ?>',
                                    '<?= htmlspecialchars($row['tipo'], ENT_QUOTES) ?>',
                                    <?= $row['idTipoMembresia'] ?>,
                                    '<?= $row['fechaVencimiento'] ?>',
                                    <?= $row['precio'] ?>
                                )">
                                <i class="fas fa-money-bill-wave"></i> Pagar
                            </button>
                        </td>
                        <td><?= htmlspecialchars($row['nombre'].' '.$row['apellidos']) ?></td>
                        <td><?= htmlspecialchars($row['tipo']) ?></td>
                        <td><?= $row['fechaInicio'] ?></td>
                        <td><?= $row['fechaVencimiento'] ?></td>
                        <td>
                            <?php if ($row['diasRestantes'] < 0): ?>
                                <span class="badge badge-danger">Vencido</span>
                            <?php elseif ($row['diasRestantes'] == 0): ?>
                                <span class="badge badge-primary">Vence hoy</span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= $row['diasRestantes'] ?> días</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>

<div class="modal fade" id="modalPago" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar pago</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="pago_idMembresia">
                <input type="hidden" id="pago_fechaVencimientoActual">
                <input type="hidden" id="pago_precio_actual">

                <div class="form-group">
                    <label>Cliente</label>
                    <input type="text" id="pago_cliente" class="form-control" readonly>
                </div>

                <div class="form-group">
                    <label>Membresía actual</label>
                    <input type="text" id="pago_tipo_actual" class="form-control" readonly>
                </div>

                <div class="form-group">
                    <label>Modo</label>
                    <select id="pago_modo" class="form-control" onchange="toggleModoPago()">
                        <option value="solo_pago">Solo pagar</option>
                        <option value="renovar">Crear nueva membresía</option>
                    </select>
                </div>

                <div id="bloqueRenovacion" style="display:none;">
                    <div class="form-group">
                        <label>Nuevo tipo de membresía</label>
                        <select id="pago_nuevo_tipo" class="form-control" onchange="calcularNuevaFecha()">
                            <option value="">Seleccione...</option>
                            <?php foreach ($tiposActivos as $t): ?>
                                <option value="<?= $t['idTipoMembresia'] ?>"
                                        data-precio="<?= $t['precio'] ?>"
                                        data-duracion="<?= $t['duracionDias'] ?>">
                                    <?= htmlspecialchars($t['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                    </div>

                    <div class="form-group">
                        <label>Fecha de inicio</label>
                        <input type="date" id="pago_fechaInicioNueva" class="form-control" onchange="calcularNuevaFecha()">
                    </div>

                    <div class="form-group">
                        <label>Fecha de vencimiento</label>
                        <input type="date" id="pago_fechaVencimientoNueva" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-group">
                    <label>Monto a pagar</label>
                    <input type="text" id="pago_monto" class="form-control" readonly>
                </div>

                <div class="form-group">
                    <label>Método de pago</label>
                    <select id="pago_metodo" class="form-control">
                        <option value="">Seleccione...</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Transferencia">Transferencia</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Número de referencia</label>
                    <input type="text" id="pago_referencia" class="form-control" maxlength="50">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="confirmarPago()">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script>
function sumarDiasFecha(fechaStr, dias) {
    if (!fechaStr || !dias) return '';
    const partes = fechaStr.split('-').map(Number);
    const fecha = new Date(partes[0], partes[1]-1, partes[2]);
    fecha.setDate(fecha.getDate() + parseInt(dias));
    const y = fecha.getFullYear();
    const m = String(fecha.getMonth()+1).padStart(2,'0');
    const d = String(fecha.getDate()).padStart(2,'0');
    return `${y}-${m}-${d}`;
}

function abrirModalPago(idMembresia, cliente, tipoActual, idTipoActual, fechaVencimientoActual, montoActual) {
    $("#pago_idMembresia").val(idMembresia);
    $("#pago_cliente").val(cliente);
    $("#pago_tipo_actual").val(tipoActual);
    $("#pago_fechaVencimientoActual").val(fechaVencimientoActual);
    $("#pago_precio_actual").val(montoActual);
    $("#pago_modo").val("solo_pago");
    $("#pago_metodo").val("");
    $("#pago_referencia").val("");
    $("#pago_nuevo_tipo").val("");
    $("#pago_fechaInicioNueva").val("");
    $("#pago_fechaVencimientoNueva").val("");
    $("#bloqueRenovacion").hide();
    $("#infoPrecioNuevo").text("");
    $("#pago_monto").val("$"+parseFloat(montoActual).toFixed(2));
    $("#modalPago").modal("show");
}

function toggleModoPago() {
    const modo = $("#pago_modo").val();
    if (modo === "renovar") {
        $("#bloqueRenovacion").show();
        // Al cambiar a renovar, mostramos el precio actual 
        const precioActual = $("#pago_precio_actual").val();
        if (precioActual) {
            $("#pago_monto").val("$"+parseFloat(precioActual).toFixed(2));
        }
        // Mostrar información del nuevo tipo si ya hay seleccionado
        mostrarInfoNuevoTipo();
    } else {
        $("#bloqueRenovacion").hide();
        $("#infoPrecioNuevo").text("");
        // En modo solo pago mostramos el precio actual también
        const precioActual = $("#pago_precio_actual").val();
        if (precioActual) {
            $("#pago_monto").val("$"+parseFloat(precioActual).toFixed(2));
        }
    }
}

function mostrarInfoNuevoTipo() {
    const select = document.getElementById("pago_nuevo_tipo");
    if (!select || select.selectedIndex <= 0) {
        $("#infoPrecioNuevo").text("");
        return;
    }
    const opcion = select.options[select.selectedIndex];
    const precioNuevo = opcion.getAttribute("data-precio");
    if (precioNuevo) {
        $("#infoPrecioNuevo").text("Precio del nuevo tipo: $" + parseFloat(precioNuevo).toFixed(2) + " (no se cobrará, solo se registrará la membresía)");
    } else {
        $("#infoPrecioNuevo").text("");
    }
}

function calcularNuevaFecha() {
    const modo = $("#pago_modo").val();
    if (modo !== "renovar") return;
    const select = document.getElementById("pago_nuevo_tipo");
    const opcion = select.options[select.selectedIndex];
    const duracion = opcion ? opcion.getAttribute("data-duracion") : null;
    const fechaInicio = $("#pago_fechaInicioNueva").val();
    if (!duracion || !fechaInicio) {
        $("#pago_fechaVencimientoNueva").val("");
        mostrarInfoNuevoTipo();
        return;
    }
    $("#pago_fechaVencimientoNueva").val(sumarDiasFecha(fechaInicio, duracion));
    mostrarInfoNuevoTipo();
}

function confirmarPago() {
    const idMembresia = $("#pago_idMembresia").val();
    const modo = $("#pago_modo").val();
    const metodoPago = $("#pago_metodo").val();
    const numeroReferencia = $("#pago_referencia").val();
    let idTipoNuevo = "";
    let fechaInicio = "";

    if (modo === "renovar") {
        idTipoNuevo = $("#pago_nuevo_tipo").val();
        fechaInicio = $("#pago_fechaInicioNueva").val();
        if (!idTipoNuevo || !fechaInicio) {
            Swal.fire("Error","Debe seleccionar el nuevo tipo y la fecha de inicio","error");
            return;
        }
    }

    if (!metodoPago || !numeroReferencia) {
        Swal.fire("Error","Debe completar el método de pago y la referencia","error");
        return;
    }

    $.post("avisos.php",{
        action:"procesar_pago",
        idMembresia:idMembresia,
        modo:modo,
        idTipoNuevo:idTipoNuevo,
        fechaInicio:fechaInicio,
        metodoPago:metodoPago,
        numeroReferencia:numeroReferencia
    }).done(function(r){
        r = r.trim();
        if (r==="ok") Swal.fire("Correcto","Pago registrado correctamente","success").then(()=>location.reload());
        else if (r==="fecha_pasada") Swal.fire("Error","La fecha de inicio no puede ser anterior a hoy","error");
        else if (r==="existe") Swal.fire("Error","Ya existe una membresía en ese rango de fechas","error");
        else Swal.fire("Error",r,"error");
    }).fail(function(){ Swal.fire("Error","Error de comunicación con el servidor","error"); });
}
</script>

<?php include("../../template/bottom.php"); ?>