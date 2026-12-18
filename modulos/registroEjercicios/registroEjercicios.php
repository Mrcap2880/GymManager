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

function detalleTieneFechaHoraRegistro($conn){
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }

    $sql = "SHOW COLUMNS FROM tdetalleasistencia LIKE 'fechaHoraRegistro'";
    $query = mysqli_query($conn, $sql);
    $checked = $query && mysqli_num_rows($query) > 0;
    return $checked;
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

if (isset($_POST['action']) && $_POST['action'] === 'cargar_rutinas') {
    $idCliente = (int)($_POST['id_cliente'] ?? 0);

    if ($idCliente <= 0) {
        exit('<option value="">Seleccione un cliente</option>');
    }

    $sql = "SELECT idRutina, ejercicio, series, repeticiones, duracionMinutos
            FROM trutina
            WHERE idCliente = $idCliente
              AND LOWER(estado) = 'activa'
            ORDER BY fechaAsignacion DESC, idRutina DESC";

    $query = mysqli_query($conn, $sql);

    if (!$query) {
        http_response_code(500);
        exit('<option value="">Error al cargar rutinas</option>');
    }

    if (mysqli_num_rows($query) === 0) {
        exit('<option value="">No hay rutinas activas</option>');
    }

    echo '<option value="">Seleccione un ejercicio</option>';
    while ($row = mysqli_fetch_assoc($query)) {
        $label = $row['ejercicio'] . ' (' . $row['series'] . 'x' . $row['repeticiones'];
        if (!empty($row['duracionMinutos'])) {
            $label .= ' - ' . $row['duracionMinutos'] . ' min';
        }
        $label .= ')';
        echo '<option value="' . (int)$row['idRutina'] . '">' . e($label) . '</option>';
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'registrar_ejercicio') {
    $idCliente = (int)($_POST['id_cliente'] ?? 0);
    $idRutina = (int)($_POST['id_rutina'] ?? 0);
    $peso = trim($_POST['peso'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    $idUsuario = isset($_COOKIE['usuario']) ? (int)$_COOKIE['usuario'] : 0;

    if ($idCliente <= 0 || $idRutina <= 0 || $idUsuario <= 0) {
        http_response_code(400);
        exit('Debe seleccionar un cliente y un ejercicio válidos.');
    }

    if ($peso !== '' && !is_numeric($peso)) {
        http_response_code(400);
        exit('El peso debe ser numérico.');
    }

    $sqlRutina = "SELECT idRutina FROM trutina WHERE idRutina = $idRutina AND idCliente = $idCliente LIMIT 1";
    $queryRutina = mysqli_query($conn, $sqlRutina);
    if (!$queryRutina || mysqli_num_rows($queryRutina) === 0) {
        http_response_code(400);
        exit('La rutina seleccionada no corresponde al cliente indicado.');
    }

    $sqlCheck = "SELECT idAsistencia
                 FROM tasistencias
                 WHERE idCliente = $idCliente
                   AND DATE(fechaHoraEntrada) = CURDATE()
                 ORDER BY idAsistencia DESC
                 LIMIT 1";

    $resCheck = mysqli_query($conn, $sqlCheck);
    if (!$resCheck) {
        http_response_code(500);
        exit('No fue posible validar la asistencia del cliente.');
    }

    if (mysqli_num_rows($resCheck) > 0) {
        $row = mysqli_fetch_assoc($resCheck);
        $idAsistencia = (int)$row['idAsistencia'];
    } else {
        $sqlNuevaAsistencia = "INSERT INTO tasistencias
                               (idCliente, idUsuarioEntrada, fechaHoraEntrada, metodoIdentificacion, id_rutina_asignada, observacion)
                               VALUES ($idCliente, $idUsuario, NOW(), 'CODIGO', $idRutina, 'Asistencia generada automáticamente desde el módulo de ejercicios')";
        if (!mysqli_query($conn, $sqlNuevaAsistencia)) {
            http_response_code(500);
            exit('No fue posible crear la asistencia del día.');
        }
        $idAsistencia = (int)mysqli_insert_id($conn);
    }

    $pesoSql = $peso === '' ? 'NULL' : number_format((float)$peso, 2, '.', '');
    $comentarioSql = $comentario !== '' ? "'" . mysqli_real_escape_string($conn, $comentario) . "'" : 'NULL';

    $columnas = 'idAsistencia, idRutina, completado, peso_utilizado, comentario';
    $valores = "$idAsistencia, $idRutina, 1, $pesoSql, $comentarioSql";

    if (detalleTieneFechaHoraRegistro($conn)) {
        $columnas .= ', fechaHoraRegistro';
        $valores .= ', NOW()';
    }

    $sql = "INSERT INTO tdetalleasistencia ($columnas) VALUES ($valores)";

    if (!mysqli_query($conn, $sql)) {
        http_response_code(500);
        exit('No fue posible registrar el ejercicio: ' . mysqli_error($conn));
    }

    echo 'ok';
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'cargar_historial') {
    $idCliente = (int)($_POST['id_cliente'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');

    if ($idCliente <= 0) {
        exit('<div class="alert alert-light border mb-0">Seleccione un cliente para visualizar su historial.</div>');
    }

    $fechaCampo = detalleTieneFechaHoraRegistro($conn)
        ? "COALESCE(d.fechaHoraRegistro, a.fechaHoraEntrada)"
        : "a.fechaHoraEntrada";

    $fechaFiltro = $fecha !== ''
        ? " AND DATE($fechaCampo) = '" . mysqli_real_escape_string($conn, $fecha) . "'"
        : '';

    $fechaSelect = "$fechaCampo AS fechaHoraRegistro";

    $sql = "SELECT d.iddetalleAsistencia,
                   r.ejercicio,
                   r.series,
                   r.repeticiones,
                   d.peso_utilizado,
                   d.comentario,
                   $fechaSelect
            FROM tdetalleasistencia d
            INNER JOIN trutina r ON d.idRutina = r.idRutina
            INNER JOIN tasistencias a ON d.idAsistencia = a.idAsistencia
            WHERE a.idCliente = $idCliente
            $fechaFiltro
            ORDER BY fechaHoraRegistro DESC, d.iddetalleAsistencia DESC";

    $query = mysqli_query($conn, $sql);
    if (!$query) {
        http_response_code(500);
        exit('No fue posible cargar el historial.');
    }
    ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>ID</th>
                    <th>Ejercicio</th>
                    <th>Rutina</th>
                    <th>Peso</th>
                    <th>Comentario</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($query) === 0) { ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No hay ejercicios registrados para este cliente.</td>
                    </tr>
                <?php } ?>
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <?php $dt = strtotime($row['fechaHoraRegistro']); ?>
                    <tr>
                        <td><?= (int)$row['iddetalleAsistencia'] ?></td>
                        <td><?= e($row['ejercicio']) ?></td>
                        <td><?= e($row['series'] . 'x' . $row['repeticiones']) ?></td>
                        <td><?= $row['peso_utilizado'] !== null ? e(number_format((float)$row['peso_utilizado'], 2)) . ' kg' : '<span class="text-muted">N/A</span>' ?></td>
                        <td><?= e($row['comentario'] ?? '') ?></td>
                        <td><?= $dt ? date('d/m/Y', $dt) : e($row['fechaHoraRegistro']) ?></td>
                        <td><?= $dt ? date('H:i:s', $dt) : '' ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php
    exit();
}
$titulo = "Ejercicios";
?>

<?php include("../../template/top.php"); ?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Registrar ejercicio realizado</h6>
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
                    <label for="id_rutina">Ejercicio de la rutina</label>
                    <select id="id_rutina" class="form-control">
                        <option value="">Seleccione un cliente</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="peso">Peso utilizado (kg)</label>
                    <input type="number" id="peso" class="form-control" min="0" step="0.01" placeholder="Ej. 25.50">
                </div>

                <div class="form-group">
                    <label for="comentario">Comentario</label>
                    <textarea id="comentario" class="form-control" rows="3" maxlength="150" placeholder="Observación técnica o nota del ejercicio"></textarea>
                </div>

                <button type="button" onclick="guardar()" class="btn btn-success btn-block">
                    Guardar ejercicio
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Historial de ejercicios</h6>
            </div>
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-8">
                        <label for="fecha_historial">Filtrar historial por fecha</label>
                        <input type="date" id="fecha_historial" class="form-control">
                    </div>
                    <div class="form-group col-md-4">
                        <button type="button" onclick="limpiarFiltrosHistorial()" class="btn btn-outline-secondary btn-block">Limpiar</button>
                    </div>
                </div>
                <div id="historial"><div class="alert alert-light border mb-0">Seleccione un cliente para visualizar su historial.</div></div>
            </div>
        </div>
    </div>
</div>

<script>
let timeoutBusquedaEjercicios = null;

$('#buscar_cliente').on('input', function () {
    clearTimeout(timeoutBusquedaEjercicios);
    const texto = $(this).val().trim();

    if (texto.length < 2) {
        $('#resultado_clientes').empty();
        return;
    }

    timeoutBusquedaEjercicios = setTimeout(function () {
        $.post('registroEjercicios.php', {
            action: 'buscar_cliente',
            texto: texto
        }).done(function (data) {
            $('#resultado_clientes').html(data);
        }).fail(function () {
            $('#resultado_clientes').html('<div class="list-group-item text-danger">No se pudo completar la búsqueda.</div>');
        });
    }, 250);
});

function seleccionarCliente(id, nombre, cedula) {
    $('#id_cliente').val(id);
    $('#buscar_cliente').val(nombre + ' - ' + cedula);
    $('#resultado_clientes').empty();
    $('#cliente_nombre').text(nombre);
    $('#cliente_cedula').text('Cédula: ' + cedula);
    $('#cliente_seleccionado').removeClass('d-none');

    $.post('registroEjercicios.php', {
        action: 'cargar_rutinas',
        id_cliente: id
    }).done(function (data) {
        $('#id_rutina').html(data);
    }).fail(function () {
        $('#id_rutina').html('<option value="">No fue posible cargar las rutinas</option>');
    });

    cargarHistorial();
}

function guardar() {
    const idCliente = $('#id_cliente').val();
    const idRutina = $('#id_rutina').val();

    if (idCliente === '') {
        Swal.fire('Error', 'Seleccione un cliente antes de registrar el ejercicio.', 'error');
        return;
    }

    if (!idRutina) {
        Swal.fire('Error', 'Seleccione un ejercicio de la rutina.', 'error');
        return;
    }

    $.post('registroEjercicios.php', {
        action: 'registrar_ejercicio',
        id_cliente: idCliente,
        id_rutina: idRutina,
        peso: $('#peso').val().trim(),
        comentario: $('#comentario').val().trim()
    }).done(function () {
        Swal.fire('Correcto', 'El ejercicio se registró correctamente.', 'success');
        $('#peso').val('');
        $('#comentario').val('');
        cargarHistorial();
    }).fail(function (xhr) {
        Swal.fire('Error', xhr.responseText || 'No fue posible registrar el ejercicio.', 'error');
    });
}

function cargarHistorial() {
    const idCliente = $('#id_cliente').val();

    $.post('registroEjercicios.php', {
        action: 'cargar_historial',
        id_cliente: idCliente,
        fecha: $('#fecha_historial').val()
    }).done(function (data) {
        $('#historial').html(data);
    }).fail(function (xhr) {
        Swal.fire('Error', xhr.responseText || 'No fue posible cargar el historial.', 'error');
    });
}

function limpiarFiltrosHistorial() {
    $('#fecha_historial').val('');
    cargarHistorial();
}

$('#fecha_historial').on('change', function () {
    cargarHistorial();
});

$(document).on('click', function (event) {
    if (!$(event.target).closest('#buscar_cliente, #resultado_clientes').length) {
        $('#resultado_clientes').empty();
    }
});
</script>

<?php include("../../template/bottom.php"); ?>
