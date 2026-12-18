<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../../conn/conn.php");
include("../../conn/validaciones.php");

if (isset($_POST['action'])) {

    // ===========================
    // FORMULARIO AGREGAR
    // ===========================
    if ($_POST['action'] == 'agregar_horario') {
        ?>
        <div class="row">
            <div class="col-md-12 form-group mb-2">
                <label>Clase</label>
                <select class="form-control" id="idClase" required>
                    <option value="">Seleccione...</option>
                    <?php
                    $qClases = mysqli_query($conn, "SELECT idClase, nombreClase FROM tclases WHERE estado = 1");
                    while ($rCl = mysqli_fetch_assoc($qClases)) {
                        echo "<option value='{$rCl['idClase']}'>{$rCl['nombreClase']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-12 form-group mb-2">
                <label>Entrenador</label>
                <select class="form-control" id="idEntrenador" required>
                    <option value="">Seleccione...</option>
                    <?php
                    $qE = mysqli_query($conn, "SELECT e.idEntrenador, p.nombre, p.apellidos 
                                               FROM tentrenadores e 
                                               INNER JOIN tpersonas p ON e.idPersona = p.idPersona 
                                               WHERE e.estado = 1");
                    while ($rE = mysqli_fetch_assoc($qE)) {
                        echo "<option value='{$rE['idEntrenador']}'>{$rE['nombre']} {$rE['apellidos']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-12 form-group mb-2">
                <label>Fecha</label>
                <input type="date" class="form-control" id="fecha" required>
            </div>

            <div class="col-md-6 form-group mb-3">
                <label>Hora Inicio</label>
                <input type="time" class="form-control" id="horaInicio" required>
            </div>

            <div class="col-md-6 form-group mb-3">
                <label>Hora Fin</label>
                <input type="time" class="form-control" id="horaFin" required>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button class="btn btn-primary" onclick="guardarHorario()">Guardar Horario</button>
        </div>
        <?php
        exit();
    }

    // ===========================
    // EDITAR
    // ===========================
    if ($_POST['action'] == 'editar_horario') {
        $id = intval($_POST['param']);

        $res = mysqli_query($conn, "SELECT * FROM thorario WHERE idHorario = $id");

        while ($reg = mysqli_fetch_assoc($res)) {
            ?>
            <input type="hidden" id="edit_idHorario" value="<?= $reg['idHorario'] ?>">

            <div class="row">
                <div class="col-md-12 form-group mb-2">
                    <label>Clase</label>
                    <select class="form-control" id="edit_idClase" required>
                        <?php
                        $qClases = mysqli_query($conn, "SELECT idClase, nombreClase FROM tclases");
                        while ($rCl = mysqli_fetch_assoc($qClases)) {
                            $sel = ($rCl['idClase'] == $reg['idClase']) ? "selected" : "";
                            echo "<option value='{$rCl['idClase']}' $sel>{$rCl['nombreClase']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-12 form-group mb-2">
                    <label>Entrenador</label>
                    <select class="form-control" id="edit_idEntrenador" required>
                        <?php
                        $qE = mysqli_query($conn, "SELECT e.idEntrenador, p.nombre, p.apellidos 
                                                   FROM tentrenadores e 
                                                   INNER JOIN tpersonas p ON e.idPersona = p.idPersona");
                        while ($rE = mysqli_fetch_assoc($qE)) {
                            $sel = ($rE['idEntrenador'] == $reg['idEntrenador']) ? "selected" : "";
                            echo "<option value='{$rE['idEntrenador']}' $sel>{$rE['nombre']} {$rE['apellidos']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-12 form-group mb-2">
                    <label>Fecha</label>
                    <input type="date" class="form-control" id="edit_fecha" value="<?= $reg['fecha'] ?>" required>
                </div>

                <div class="col-md-6 form-group mb-3">
                    <label>Hora Inicio</label>
                    <input type="time" class="form-control" id="edit_horaInicio" value="<?= $reg['horaInicio'] ?>" required>
                </div>

                <div class="col-md-6 form-group mb-3">
                    <label>Hora Fin</label>
                    <input type="time" class="form-control" id="edit_horaFin" value="<?= $reg['horaFin'] ?>" required>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button class="btn btn-primary" onclick="actualizarHorario()">Actualizar</button>
            </div>
            <?php
        }
        exit();
    }

    // ===========================
    // TABLA
    // ===========================
    if ($_POST['action'] == 'cargar_horarios') {

        $where = "";
        if (!empty($_POST['fecha'])) {
            $fecha = mysqli_real_escape_string($conn, $_POST['fecha']);
            $where = "WHERE h.fecha = '$fecha'";
        }

        $sql = "SELECT h.*, 
                cl.nombreClase, 
                p_e.nombre AS entrenador_nom, p_e.apellidos AS entrenador_ape
                FROM thorario h
                LEFT JOIN tclases cl ON h.idClase = cl.idClase
                LEFT JOIN tentrenadores e ON h.idEntrenador = e.idEntrenador
                LEFT JOIN tpersonas p_e ON e.idPersona = p_e.idPersona
                $where
                ORDER BY h.fecha, h.horaInicio ASC;";

        $query = mysqli_query($conn, $sql);
        if (!$query) {
            die("Error en la consulta: " . mysqli_error($conn));
        }
        ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <input type="date" id="filtroFecha" class="form-control" style="width: 180px; background-color: whitesmoke;">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" onclick="cargarHorarios()">Filtrar</button>
                <button class="btn btn-secondary" onclick="limpiarFiltro()">Limpiar</button>
            </div>
        </div>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Fecha</th>
                    <th>Horario</th>
                    <th>Clase</th>
                    <th>Entrenador</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <tr>
                        <td><b><?= $row['fecha'] ?></b></td>
                        <td><?= date('H:i', strtotime($row['horaInicio'])) ?> - <?= date('H:i', strtotime($row['horaFin'])) ?></td>
                        <td><?= $row['nombreClase'] ?></td>
                        <td><?= $row['entrenador_nom'] . ' ' . $row['entrenador_ape'] ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-secondary mr-1 mb-1" 
                                onclick="cargarModal('editar_horario','Editar Horario', <?= $row['idHorario'] ?>)">
                                <i class="fa fa-pen"></i>
                            </button>
                            <button class="btn btn-sm btn-danger mb-1" 
                                onclick="eliminarHorario(<?= $row['idHorario'] ?>)">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php
        exit();
    }

    // ===========================
    // GUARDAR (JSON)
    // ===========================
    if ($_POST['action'] == 'guardar_horario') {

        $idEntrenador = $_POST['idEntrenador'];
        $idClase = $_POST['idClase'];
        $fecha = $_POST['fecha'];
        $horaInicio = $_POST['horaInicio'];
        $horaFin = $_POST['horaFin'];

        if (!validarID($idEntrenador))
            responderError("Entrenador inválido");

        if (!validarID($idClase))
            responderError("Clase inválida");

        if (!validarFecha($fecha))
            responderError("Fecha inválida");
        if (!validarHora($horaInicio) || !validarHora($horaFin)) {
            responderError("Formato de hora inválido");
        }

        if (!validarRangoHoras($horaInicio, $horaFin)) {
            responderError("La hora de inicio debe ser menor que la hora fin");
        }

        $sqlCheck = "SELECT * FROM thorario 
                     WHERE fecha = '$fecha'
                     AND idEntrenador = $idEntrenador
                     AND (
                        ('$horaInicio' BETWEEN horaInicio AND horaFin) OR
                        ('$horaFin' BETWEEN horaInicio AND horaFin)
                     )";

        $resCheck = mysqli_query($conn, $sqlCheck);
        if (mysqli_num_rows($resCheck) > 0) {
            responderError("El entrenador ya tiene un horario en ese rango");
        }

        $sql = "INSERT INTO thorario (idEntrenador, idClase, fecha, horaInicio, horaFin)
                VALUES ($idEntrenador, $idClase, '$fecha', '$horaInicio', '$horaFin')";

        if (mysqli_query($conn, $sql)) {
            responderExito("Horario guardado");
        } else {
            responderError(mysqli_error($conn));
        }
    }

    // ===========================
    // ACTUALIZAR (texto plano)
    // ===========================
    if ($_POST['action'] == 'actualizar_horario') {
        $id = intval($_POST['id']);
        $idEntrenador = intval($_POST['idEntrenador']);
        $idClase = intval($_POST['idClase']);
        $fecha = mysqli_real_escape_string($conn, $_POST['fecha']);
        $horaInicio = mysqli_real_escape_string($conn, $_POST['horaInicio']);
        $horaFin = mysqli_real_escape_string($conn, $_POST['horaFin']);

        $sql = "UPDATE thorario SET 
                idEntrenador=$idEntrenador,
                idClase=$idClase,
                fecha='$fecha',
                horaInicio='$horaInicio',
                horaFin='$horaFin'
                WHERE idHorario=$id";

        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }

    // ===========================
    // ELIMINAR (texto plano)
    // ===========================
    if ($_POST['action'] == 'eliminar_horario') {
        $id = intval($_POST['id']);
        $sql = "DELETE FROM thorario WHERE idHorario = $id";
        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }
}
$titulo = "Horario";
?>

<?php include("../../template/top.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">
        <i class="fa-solid fa-calendar-days"></i> Gestión de Horarios
    </h4>
    <button class="btn btn-primary" onclick="cargarModal('agregar_horario','Nuevo Horario')">
        <i class="fa-solid"></i> Nuevo
    </button>
</div>
<div class="card shadow">
    <div class="card-body">
        <div id="contenedor_horarios" class="table-responsive"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function () {
        cargarHorarios();
    });

    function cargarHorarios() {
        let fecha = $("#filtroFecha").val();
        $.post("horarios.php", {
            action: "cargar_horarios",
            fecha: fecha
        }, function (data) {
            $("#contenedor_horarios").html(data);
        });
    }

    function limpiarFiltro() {
        $("#filtroFecha").val('');
        cargarHorarios();
    }

    function cargarModal(action, titulo, param = '') {
        $('.modal-title').text(titulo);
        $('#modal-body').html("Cargando...");
        $.post("horarios.php", { action: action, param: param }, function (data) {
            $('#modal-body').html(data);
            $('#modal').modal('show');
        });
    }

    function guardarHorario() {
        var d = {
            action: "guardar_horario",
            idClase: $("#idClase").val(),
            idEntrenador: $("#idEntrenador").val(),
            fecha: $("#fecha").val(),
            horaInicio: $("#horaInicio").val(),
            horaFin: $("#horaFin").val()
        };

        $.post("horarios.php", d, function (res) {
            // res es un objeto porque especificamos 'json'
            if (res.success) {
                $('#modal').modal('hide');
                cargarHorarios();
                Swal.fire({
                    icon: 'success',
                    title: 'Guardado',
                    text: res.success
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: res.error
                });
            }
        }, 'json').fail(function (xhr) {
            Swal.fire('Error', 'Error de conexión: ' + xhr.statusText, 'error');
        });
    }

    function actualizarHorario() {
        var d = {
            action: "actualizar_horario",
            id: $("#edit_idHorario").val(),
            idClase: $("#edit_idClase").val(),
            idEntrenador: $("#edit_idEntrenador").val(),
            fecha: $("#edit_fecha").val(),
            horaInicio: $("#edit_horaInicio").val(),
            horaFin: $("#edit_horaFin").val()
        };

        if (!d.idClase || !d.idEntrenador || !d.fecha || !d.horaInicio || !d.horaFin) {
            Swal.fire({
                icon: 'warning',
                title: 'Campos incompletos',
                text: 'Todos los campos son obligatorios'
            });
            return;
        }

        $.post("horarios.php", d, function (res) {
            if (res.trim() === "success") {
                $('#modal').modal('hide');
                cargarHorarios();
                Swal.fire({
                    icon: 'success',
                    title: 'Actualizado',
                    text: 'Horario actualizado correctamente'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: res
                });
            }
        }).fail(function (xhr) {
            Swal.fire('Error', 'Error de conexión: ' + xhr.statusText, 'error');
        });
    }

    function eliminarHorario(id) {
        Swal.fire({
            title: '¿Eliminar horario?',
            text: "No podrás revertir esto",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post("horarios.php", { action: "eliminar_horario", id: id }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: 'Horario eliminado correctamente'
                        });
                        cargarHorarios();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: res
                        });
                    }
                });
            }
        });
    }
</script>

<?php include("../../template/bottom.php"); ?>