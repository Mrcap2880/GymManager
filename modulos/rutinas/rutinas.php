<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include("../../conn/conn.php");

if (isset($_POST['action'])) {

    // ===========================
    // LISTAR CLIENTES
    // ===========================
    if ($_POST['action'] == 'cargar_clientes') {

        $sql = "SELECT c.idCliente, p.nombre, p.apellidos
                FROM tclientes c
                INNER JOIN tpersonas p ON c.idPersona = p.idPersona
                WHERE c.estado = 1";

        $query = mysqli_query($conn, $sql);
        ?>

        <table class="table table-bordered">
            <thead class="thead-dark">
                <tr>
                    <th>Cliente</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <tr>
                        <td><?= $row['nombre'] . ' ' . $row['apellidos'] ?></td>
                        <td>
                            <button class="btn btn-primary" onclick="verRutinas(<?= $row['idCliente'] ?>)">
                                Ver Rutinas
                            </button>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php exit();
    }

    // ===========================
    // VER RUTINAS
    // ===========================
    if ($_POST['action'] == 'ver_rutinas_cliente') {

        $idCliente = intval($_POST['idCliente']);

        $sql = "SELECT r.*, p.nombre AS entrenador, p.apellidos AS e_apellidos
                FROM trutina r
                LEFT JOIN tentrenadores e ON r.idEntrenador = e.idEntrenador
                LEFT JOIN tpersonas p ON e.idPersona = p.idPersona
                WHERE r.idCliente = $idCliente
                AND r.estado = 'Activa'
                ORDER BY r.idGrupoRutina";

        $query = mysqli_query($conn, $sql);
        $grupoAnterior = "";
        ?>

        <button class="btn btn-secondary mb-2" onclick="cargarClientes()">Volver</button>

        <button class="btn btn-success mb-2" onclick="abrirModalAgregar(<?= $idCliente ?>)">
            Nueva Rutina
        </button>

        <table class="table table-bordered">
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)) {

                    if ($grupoAnterior != $row['idGrupoRutina']) {
                        echo "<tr class='table-secondary'>
                            <td colspan='6'><b>Rutina: {$row['idGrupoRutina']}</b></td>
                        </tr>";
                        $grupoAnterior = $row['idGrupoRutina'];
                    }
                    ?>
                    <tr>
                        <td><?= $row['ejercicio'] ?></td>
                        <td><?= $row['series'] ?> x <?= $row['repeticiones'] ?></td>
                        <td><?= $row['duracionMinutos'] ?> min</td>
                        <td><?= $row['observaciones'] ?></td>
                        <td><?= $row['entrenador'] . ' ' . $row['e_apellidos'] ?></td>
                        <td>
                            <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="abrirModalEditar(<?= $row['idRutina'] ?>)"><i class="fa fa-pen"></i></button>
                            <button class="btn btn-sm btn-danger mb-1" onclick="eliminarRutina(<?= $row['idRutina'] ?>)"><i class="fa fa-trash"></i></button>   
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php exit();
    }

    // ===========================
    // FORMULARIO AGREGAR 
    // ===========================
    if ($_POST['action'] == 'formulario_agregar') {
        $idCliente = intval($_POST['idCliente']);
        ?>
        <input type="hidden" id="nuevo_idCliente" value="<?= $idCliente ?>">

        <div class="form-group">
            <label>Entrenador</label>
            <select class="form-control" id="nuevo_idEntrenador">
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

        <div class="form-group">
            <label>Grupo Rutina</label>
            <input type="text" class="form-control" id="nuevo_grupo" placeholder="Ej: Pierna, Push, Pull... (opcional)">
        </div>

        <div class="row">
            <div class="col-md-4">
                <input type="text" class="form-control" id="nuevo_ejercicio" placeholder="Ejercicio" required>
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control" id="nuevo_series" value="4">
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control" id="nuevo_repeticiones" value="12">
            </div>
            <div class="col-md-4">
                <input type="number" class="form-control" id="nuevo_duracion" value="30">
            </div>
        </div>

        <textarea class="form-control mt-2" id="nuevo_observaciones" placeholder="Observaciones (opcional)"></textarea>

        <button class="btn btn-primary mt-3" onclick="guardarNuevaRutina()">Agregar</button>
        <?php exit();
    }

    // ===========================
    // FORMULARIO EDITAR 
    // ===========================
    if ($_POST['action'] == 'formulario_editar') {
        $id = intval($_POST['id']);
        $query = mysqli_query($conn, "SELECT * FROM trutina WHERE idRutina=$id");
        if (!$query || mysqli_num_rows($query) == 0) {
            echo "<div class='alert alert-danger'>Error: Rutina no encontrada.</div>";
            exit();
        }
        $row = mysqli_fetch_assoc($query);
        ?>
        <input type="hidden" id="edit_id" value="<?= $row['idRutina'] ?>">

        <div class="form-group">
            <label>Ejercicio</label>
            <input type="text" class="form-control" id="edit_ejercicio" value="<?= htmlspecialchars($row['ejercicio']) ?>">
        </div>

        <div class="row">
            <div class="col-md-6">
                <label>Series</label>
                <input type="number" class="form-control" id="edit_series" value="<?= $row['series'] ?>">
            </div>
            <div class="col-md-6">
                <label>Repeticiones</label>
                <input type="number" class="form-control" id="edit_repeticiones" value="<?= $row['repeticiones'] ?>">
            </div>
        </div>

        <div class="form-group mt-2">
            <label>Duración (minutos)</label>
            <input type="number" class="form-control" id="edit_duracion" value="<?= $row['duracionMinutos'] ?>">
        </div>

        <div class="form-group">
            <label>Observaciones</label>
            <textarea class="form-control" id="edit_observaciones"><?= htmlspecialchars($row['observaciones']) ?></textarea>
        </div>

        <button class="btn btn-primary mt-2" onclick="actualizarRutina()">Actualizar</button>
        <?php exit();
    }

    // ===========================
    // GUARDAR NUEVA RUTINA 
    // ===========================
    if ($_POST['action'] == 'guardar_nueva_rutina') {
        $idCliente = intval($_POST['idCliente']);
        $grupo = mysqli_real_escape_string($conn, $_POST['grupo']);
        if (empty($grupo)) {
            $grupo = "RUT_" . $idCliente . "_" . time();
        }
        $sql = "INSERT INTO trutina
        (idCliente, idGrupoRutina, idEntrenador, fechaAsignacion, observaciones, estado, ejercicio, series, repeticiones, duracionMinutos)
        VALUES (
        $idCliente,
        '$grupo',
        " . intval($_POST['idEntrenador']) . ",
        CURDATE(),
        '" . mysqli_real_escape_string($conn, $_POST['observaciones']) . "',
        'Activa',
        '" . mysqli_real_escape_string($conn, $_POST['ejercicio']) . "',
        " . intval($_POST['series']) . ",
        " . intval($_POST['repeticiones']) . ",
        " . intval($_POST['duracion']) . "
        )";
        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }

    // ===========================
    // ACTUALIZAR RUTINA 
    // ===========================
    if ($_POST['action'] == 'actualizar_rutina') {
        $sql = "UPDATE trutina SET
        ejercicio='" . mysqli_real_escape_string($conn, $_POST['ejercicio']) . "',
        series=" . intval($_POST['series']) . ",
        repeticiones=" . intval($_POST['repeticiones']) . ",
        duracionMinutos=" . intval($_POST['duracion']) . ",
        observaciones='" . mysqli_real_escape_string($conn, $_POST['observaciones']) . "'
        WHERE idRutina=" . intval($_POST['id']);
        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }

    // ===========================
    // ELIMINAR 
    // ===========================
    if ($_POST['action'] == 'eliminar_rutina') {
        mysqli_query($conn, "UPDATE trutina SET estado='Inactiva' WHERE idRutina=" . intval($_POST['id']));
        echo "success";
        exit();
    }
}
?>

<?php
$titulo = "Rutinas por Cliente";
include("../../template/top.php");
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="card shadow">
    <div class="card-body">
        <div id="contenedor_rutinas"></div>
    </div>
</div>

<!-- MODAL AGREGAR RUTINA -->
<div class="modal fade" id="modalAgregar" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nueva Rutina</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalAgregarBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR RUTINA -->
<div class="modal fade" id="modalEditar" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Ejercicio</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalEditarBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
var idClienteActual = null;

$(document).ready(function () {
    cargarClientes();
});

function cargarClientes() {
    $.post("rutinas.php", { action: "cargar_clientes" }, function (data) {
        $("#contenedor_rutinas").html(data);
    });
}

function verRutinas(idCliente) {
    idClienteActual = idCliente;
    $.post("rutinas.php", { action: "ver_rutinas_cliente", idCliente: idCliente }, function (data) {
        $("#contenedor_rutinas").html(data);
    });
}

// ===========================
// ABRIR MODAL AGREGAR
// ===========================
function abrirModalAgregar(idCliente) {
    $.post("rutinas.php", { action: "formulario_agregar", idCliente: idCliente }, function (data) {
        $("#modalAgregarBody").html(data);
        $("#modalAgregar").modal("show");
    }).fail(function() {
        Swal.fire('Error', 'No se pudo cargar el formulario', 'error');
    });
}

function guardarNuevaRutina() {
    var data = {
        action: "guardar_nueva_rutina",
        idCliente: $("#nuevo_idCliente").val(),
        idEntrenador: $("#nuevo_idEntrenador").val(),
        grupo: $("#nuevo_grupo").val(),
        ejercicio: $("#nuevo_ejercicio").val(),
        series: $("#nuevo_series").val(),
        repeticiones: $("#nuevo_repeticiones").val(),
        duracion: $("#nuevo_duracion").val(),
        observaciones: $("#nuevo_observaciones").val()
    };

    if (!data.idEntrenador || !data.ejercicio.trim()) {
        Swal.fire('Error', 'Complete entrenador y ejercicio', 'warning');
        return;
    }

    $.post("rutinas.php", data, function (res) {
        if (res.trim() === "success") {
            Swal.fire({ icon: 'success', title: 'Guardado', timer: 1000, showConfirmButton: false });
            $("#modalAgregar").modal("hide");
            verRutinas(data.idCliente);
        } else {
            Swal.fire('Error', res, 'error');
        }
    });
}

// ===========================
// ABRIR MODAL EDITAR
// ===========================
function abrirModalEditar(idRutina) {
    $.post("rutinas.php", { action: "formulario_editar", id: idRutina }, function (data) {
        if (!data.trim()) {
            Swal.fire('Error', 'No se pudo cargar el ejercicio', 'error');
            return;
        }
        $("#modalEditarBody").html(data);
        $("#modalEditar").modal("show");
    }).fail(function() {
        Swal.fire('Error', 'Error de conexión', 'error');
    });
}

function actualizarRutina() {
    var data = {
        action: "actualizar_rutina",
        id: $("#edit_id").val(),
        ejercicio: $("#edit_ejercicio").val(),
        series: $("#edit_series").val(),
        repeticiones: $("#edit_repeticiones").val(),
        duracion: $("#edit_duracion").val(),
        observaciones: $("#edit_observaciones").val()
    };

    $.post("rutinas.php", data, function (res) {
        if (res.trim() === "success") {
            Swal.fire({ icon: 'success', title: 'Actualizado', timer: 1000, showConfirmButton: false });
            $("#modalEditar").modal("hide");
            verRutinas(idClienteActual);
        } else {
            Swal.fire('Error', res, 'error');
        }
    });
}

function eliminarRutina(id) {
    Swal.fire({
        title: '¿Eliminar ejercicio?',
        icon: 'warning',
        showCancelButton: true
    }).then((result) => {
        if (result.isConfirmed) {
            $.post("rutinas.php", { action: "eliminar_rutina", id: id }, function (res) {
                if (res.trim() === "success") {
                    Swal.fire('Eliminado', '', 'success');
                    verRutinas(idClienteActual);
                }
            });
        }
    });
}
</script>

<?php include("../../template/bottom.php"); ?>