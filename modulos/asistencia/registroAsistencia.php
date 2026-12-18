<?php include("../../conn/conn.php"); ?>
<?php
mysqli_set_charset($conn, 'utf8mb4');

function e($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function normalizeLikeTerm($conn, $value){
    $value = trim((string)$value);
    return '%' . mysqli_real_escape_string($conn, $value) . '%';
}

function renderClientResult($idCliente, $nombreCompleto, $cedula){
    ?>
    <button type="button"
            class="list-group-item list-group-item-action"
            onclick="seleccionarCliente(<?= (int)$idCliente ?>, '<?= e($nombreCompleto) ?>', '<?= e($cedula) ?>')">
        <div class="font-weight-bold"><?= e($nombreCompleto) ?></div>
        <small class="text-muted">Cédula: <?= e($cedula) ?></small>
    </button>
    <?php
}

if (isset($_POST['action']) && $_POST['action'] === 'buscar_cliente') {
    $texto = trim($_POST['texto'] ?? '');

    if (mb_strlen($texto) < 2) {
        exit();
    }

    $textoLike = normalizeLikeTerm($conn, $texto);
    $sql = "SELECT c.idCliente,
                   p.cedula,
                   CONCAT(p.nombre, ' ', p.apellidos) AS nombreCompleto
            FROM tclientes c
            INNER JOIN tpersonas p ON c.idPersona = p.idPersona
            WHERE c.estado = 1
              AND p.estado = 1
              AND (
                  p.cedula LIKE '$textoLike'
                  OR p.nombre LIKE '$textoLike'
                  OR p.apellidos LIKE '$textoLike'
                  OR CONCAT(p.nombre, ' ', p.apellidos) LIKE '$textoLike'
              )
            ORDER BY p.nombre, p.apellidos
            LIMIT 10";

    $query = mysqli_query($conn, $sql);

    if (!$query) {
        http_response_code(500);
        exit('Error al buscar clientes.');
    }

    if (mysqli_num_rows($query) === 0) {
        echo '<div class="list-group-item text-muted">No se encontraron clientes.</div>';
        exit();
    }

    while ($row = mysqli_fetch_assoc($query)) {
        renderClientResult($row['idCliente'], $row['nombreCompleto'], $row['cedula']);
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'registrar_entrada') {
    $idCliente = (int)($_POST['id_cliente'] ?? 0);
    $metodo = strtoupper(trim($_POST['metodo'] ?? 'CODIGO'));
    $metodo = in_array($metodo, ['QR', 'CODIGO'], true) ? $metodo : 'CODIGO';
    $observacion = trim($_POST['observacion'] ?? '');
    $idUsuario = isset($_COOKIE['usuario']) ? (int)$_COOKIE['usuario'] : 0;

    if ($idCliente <= 0 || $idUsuario <= 0) {
        http_response_code(400);
        exit('Datos inválidos para registrar la asistencia.');
    }

    $sqlValidar = "SELECT idCliente FROM tclientes WHERE idCliente = $idCliente AND estado = 1 LIMIT 1";
    $queryValidar = mysqli_query($conn, $sqlValidar);
    if (!$queryValidar || mysqli_num_rows($queryValidar) === 0) {
        http_response_code(400);
        exit('El cliente seleccionado no es válido.');
    }

    $observacionSql = $observacion !== '' ? "'" . mysqli_real_escape_string($conn, $observacion) . "'" : "NULL";

    $sql = "INSERT INTO tasistencias
            (idCliente, idUsuarioEntrada, fechaHoraEntrada, metodoIdentificacion, observacion)
            VALUES ($idCliente, $idUsuario, NOW(), '$metodo', $observacionSql)";

    if (!mysqli_query($conn, $sql)) {
        http_response_code(500);
        exit('No fue posible registrar la asistencia: ' . mysqli_error($conn));
    }

    echo 'ok';
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'cargar_asistencias') {
    $fecha = trim($_POST['fecha'] ?? '');
    $busqueda = trim($_POST['busqueda'] ?? '');
    $condiciones = [];

    if ($fecha !== '') {
        $fechaSql = mysqli_real_escape_string($conn, $fecha);
        $condiciones[] = "DATE(a.fechaHoraEntrada) = '$fechaSql'";
    }

    if ($busqueda !== '') {
        $busquedaLike = normalizeLikeTerm($conn, $busqueda);
        $condiciones[] = "(
            p.cedula LIKE '$busquedaLike'
            OR p.nombre LIKE '$busquedaLike'
            OR p.apellidos LIKE '$busquedaLike'
            OR CONCAT(p.nombre, ' ', p.apellidos) LIKE '$busquedaLike'
        )";
    }

    $where = count($condiciones) > 0 ? 'WHERE ' . implode(' AND ', $condiciones) : '';

    $sql = "SELECT a.idAsistencia,
                   a.fechaHoraEntrada,
                   a.metodoIdentificacion,
                   a.observacion,
                   p.cedula,
                   CONCAT(p.nombre, ' ', p.apellidos) AS nombreCompleto
            FROM tasistencias a
            INNER JOIN tclientes c ON a.idCliente = c.idCliente
            INNER JOIN tpersonas p ON c.idPersona = p.idPersona
            $where
            ORDER BY a.fechaHoraEntrada DESC, a.idAsistencia DESC";

    $query = mysqli_query($conn, $sql);

    if (!$query) {
        http_response_code(500);
        exit('No fue posible cargar las asistencias.');
    }
    ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>ID</th>
                    <th>Cédula</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Método</th>
                    <th>Observación</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($query) === 0) { ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No hay asistencias registradas con esos filtros.</td>
                    </tr>
                <?php } ?>
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <?php $dt = strtotime($row['fechaHoraEntrada']); ?>
                    <tr>
                        <td><?= (int)$row['idAsistencia'] ?></td>
                        <td><?= e($row['cedula']) ?></td>
                        <td><?= e($row['nombreCompleto']) ?></td>
                        <td><?= $dt ? date('d/m/Y', $dt) : e($row['fechaHoraEntrada']) ?></td>
                        <td><?= $dt ? date('H:i:s', $dt) : '' ?></td>
                        <td><?= e($row['metodoIdentificacion']) ?></td>
                        <td><?= e($row['observacion'] ?? '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php
    exit();
}
$titulo = "Registro de asistencia";
?>

<?php include("../../template/top.php"); ?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Registrar asistencia</h6>
                <span class="badge badge-primary">Módulo operativo</span>
            </div>
            <div class="card-body">
                <div class="form-group position-relative">
                    <label for="buscar_cliente">Buscar cliente por nombre o cédula</label>
                    <input type="text" id="buscar_cliente" class="form-control" autocomplete="off" placeholder="Ej. 123456789 o Carlos Ramírez">
                    <div id="resultado_clientes" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1000;"></div>
                    <small class="form-text text-muted">Escriba al menos 2 caracteres para buscar.</small>
                </div>

                <input type="hidden" id="id_cliente">

                <div id="cliente_seleccionado" class="alert alert-light border d-none">
                    <div class="font-weight-bold mb-1">Cliente seleccionado</div>
                    <div id="cliente_nombre"></div>
                    <small id="cliente_cedula" class="text-muted"></small>
                </div>

                <div class="form-group">
                    <label for="metodo">Método de identificación</label>
                    <select id="metodo" class="form-control">
                        <option value="CODIGO">Código</option>
                        <option value="QR">QR</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="observacion">Observación</label>
                    <textarea id="observacion" class="form-control" rows="3" maxlength="150" placeholder="Detalle opcional para la asistencia"></textarea>
                </div>

                <button type="button" onclick="registrarEntrada()" class="btn btn-primary btn-block">
                    Registrar asistencia
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Historial de asistencias</h6>
            </div>
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-6">
                        <label for="busqueda_historial">Buscar por nombre o cédula</label>
                        <input type="text" id="busqueda_historial" class="form-control" placeholder="Filtrar historial">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="fecha_filtro">Filtrar por fecha</label>
                        <input type="date" id="fecha_filtro" class="form-control">
                    </div>
                    <div class="form-group col-md-2">
                        <button type="button" onclick="limpiarFiltrosAsistencia()" class="btn btn-outline-secondary btn-block">Limpiar</button>
                    </div>
                </div>
                <div id="tabla_asistencias"></div>
            </div>
        </div>
    </div>
</div>

<script>
let timeoutBusquedaAsistencia = null;

function cargarAsistencias() {
    $.post('registroAsistencia.php', {
        action: 'cargar_asistencias',
        fecha: $('#fecha_filtro').val(),
        busqueda: $('#busqueda_historial').val().trim()
    }).done(function (data) {
        $('#tabla_asistencias').html(data);
    }).fail(function (xhr) {
        Swal.fire('Error', xhr.responseText || 'No fue posible cargar las asistencias.', 'error');
    });
}

function registrarEntrada() {
    const idCliente = $('#id_cliente').val();

    if (idCliente === '') {
        Swal.fire('Error', 'Seleccione un cliente antes de registrar la asistencia.', 'error');
        return;
    }

    $.post('registroAsistencia.php', {
        action: 'registrar_entrada',
        id_cliente: idCliente,
        metodo: $('#metodo').val(),
        observacion: $('#observacion').val().trim()
    }).done(function () {
        Swal.fire('Correcto', 'La asistencia se registró correctamente.', 'success');
        limpiarSeleccionCliente();
        $('#observacion').val('');
        $('#metodo').val('CODIGO');
        cargarAsistencias();
    }).fail(function (xhr) {
        Swal.fire('Error', xhr.responseText || 'No fue posible registrar la asistencia.', 'error');
    });
}

$('#buscar_cliente').on('input', function () {
    clearTimeout(timeoutBusquedaAsistencia);
    const texto = $(this).val().trim();

    if (texto.length < 2) {
        $('#resultado_clientes').empty();
        return;
    }

    timeoutBusquedaAsistencia = setTimeout(function () {
        $.post('registroAsistencia.php', {
            action: 'buscar_cliente',
            texto: texto
        }).done(function (data) {
            $('#resultado_clientes').html(data);
        }).fail(function () {
            $('#resultado_clientes').html('<div class="list-group-item text-danger">No se pudo completar la búsqueda.</div>');
        });
    }, 250);
});

$('#busqueda_historial, #fecha_filtro').on('input change', function () {
    cargarAsistencias();
});

function seleccionarCliente(id, nombre, cedula) {
    $('#id_cliente').val(id);
    $('#buscar_cliente').val(nombre + ' - ' + cedula);
    $('#resultado_clientes').empty();
    $('#cliente_nombre').text(nombre);
    $('#cliente_cedula').text('Cédula: ' + cedula);
    $('#cliente_seleccionado').removeClass('d-none');
}

function limpiarSeleccionCliente() {
    $('#id_cliente').val('');
    $('#buscar_cliente').val('');
    $('#resultado_clientes').empty();
    $('#cliente_seleccionado').addClass('d-none');
    $('#cliente_nombre').text('');
    $('#cliente_cedula').text('');
}

function limpiarFiltrosAsistencia() {
    $('#busqueda_historial').val('');
    $('#fecha_filtro').val('');
    cargarAsistencias();
}

$(document).on('click', function (event) {
    if (!$(event.target).closest('#buscar_cliente, #resultado_clientes').length) {
        $('#resultado_clientes').empty();
    }
});

cargarAsistencias();
</script>

<?php include("../../template/bottom.php"); ?>
