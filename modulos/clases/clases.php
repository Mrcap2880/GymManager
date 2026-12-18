<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../../conn/conn.php");
include("../../conn/validaciones.php");

// Las funciones responderError y responderExito ya existen en validaciones.php
// No es necesario redefinirlas.

if (isset($_POST['action'])) {

    // ===========================
    // FORMULARIO AGREGAR
    // ===========================
    if ($_POST['action'] == 'agregar_clase') {
        ?>
        <div class="form-group mb-2">
            <label>Nombre de la Clase</label>
            <input type="text" class="form-control" id="nombreClase" required placeholder="Ej: Spinning, Yoga, etc.">
        </div>
        <div class="form-group mb-3">
            <label>Descripción</label>
            <textarea class="form-control" id="descripcion" rows="3" placeholder="Descripción de la clase..."></textarea>
        </div>
        <div class="d-flex justify-content-end">
            <button class="btn btn-primary" onclick="guardarClase()">Guardar Clase</button>
        </div>
        <?php
        exit();
    }

    // ===========================
    // EDITAR
    // ===========================
    if ($_POST['action'] == 'editar_clase') {
        $id = intval($_POST['param']);
        if ($id <= 0) {
            echo "ID inválido";
            exit();
        }
        $sql = "SELECT * FROM tclases WHERE idClase = $id";
        $res = mysqli_query($conn, $sql);
        if (!$res) {
            die("Error SQL: " . mysqli_error($conn));
        }
        if (mysqli_num_rows($res) > 0) {
            $datos = mysqli_fetch_assoc($res);
            ?>
            <input type="hidden" id="edit_idClase" value="<?= $datos['idClase'] ?>">
            <div class="form-group mb-2">
                <label>Nombre de la Clase</label>
                <input type="text" class="form-control" id="edit_nombreClase" value="<?= htmlspecialchars($datos['nombreClase']) ?>">
            </div>
            <div class="form-group mb-3">
                <label>Descripción</label>
                <textarea class="form-control" id="edit_descripcion" rows="3"><?= htmlspecialchars($datos['descripcion']) ?></textarea>
            </div>
            <div class="d-flex justify-content-end">
                <button class="btn btn-primary" onclick="actualizarClase()">Actualizar Cambios</button>
            </div>
            <?php
        } else {
            echo "No se encontró la clase con ID: " . $id;
        }
        exit();
    }

    // ===========================
    // TABLA
    // ===========================
    if ($_POST['action'] == 'cargar_clases') {
        $sql = "SELECT * FROM tclases WHERE estado = 1 ORDER BY idClase DESC";
        $query = mysqli_query($conn, $sql);
        ?>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Nombre de la Clase</th>
                    <th>Descripción</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nombreClase']) ?></td>
                        <td><?= htmlspecialchars($row['descripcion']) ?></td>
                        <td class="text-center">
                             <button class="btn btn-sm btn-secondary mr-1 mb-1" 
                                onclick="cargarModal('editar_clase','Editar Clase', <?= $row['idClase'] ?>)">
                                <i class="fa fa-pen"></i>
                            </button>
                            <button class="btn btn-sm btn-danger mb-1" 
                                onclick="eliminarClase(<?= $row['idClase'] ?>)">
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
    // GUARDAR (usa validarNombre)
    // ===========================
    if ($_POST['action'] == 'guardar_clase') {
        $nombre = trim($_POST['nombreClase']);
        $descripcion = trim($_POST['descripcion']);

        // Usar las funciones existentes en validaciones.php
        if (!validarNombre($nombre)) {
            responderError("Nombre inválido (solo letras, mínimo 3 caracteres)");
        }
        if (!validarTexto($descripcion, 0, 255)) {
            responderError("Descripción demasiado larga (máximo 255 caracteres)");
        }

        // Validar duplicado
        $nombreEscaped = mysqli_real_escape_string($conn, $nombre);
        $sqlCheck = "SELECT * FROM tclases WHERE nombreClase = '$nombreEscaped' AND estado = 1";
        $resCheck = mysqli_query($conn, $sqlCheck);
        if (mysqli_num_rows($resCheck) > 0) {
            responderError("Ya existe una clase con ese nombre");
        }

        $descripcionEscaped = mysqli_real_escape_string($conn, $descripcion);
        $sql = "INSERT INTO tclases (nombreClase, descripcion, estado) VALUES ('$nombreEscaped', '$descripcionEscaped', 1)";
        if (mysqli_query($conn, $sql)) {
            responderExito("Clase creada correctamente");
        } else {
            responderError("Error al guardar: " . mysqli_error($conn));
        }
    }

    // ===========================
    // ACTUALIZAR
    // ===========================
    if ($_POST['action'] == 'actualizar_clase') {
        $id = intval($_POST['id']);
        $nombre = mysqli_real_escape_string($conn, $_POST['nombreClase']);
        $descripcion = mysqli_real_escape_string($conn, $_POST['descripcion']);

        $sql = "UPDATE tclases SET nombreClase='$nombre', descripcion='$descripcion' WHERE idClase=$id";
        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }

    // ===========================
    // ELIMINAR (Soft Delete)
    // ===========================
    if ($_POST['action'] == 'eliminar_clase') {
        $id = intval($_POST['id']);
        $sql = "UPDATE tclases SET estado = 0 WHERE idClase = $id";
        echo mysqli_query($conn, $sql) ? "success" : mysqli_error($conn);
        exit();
    }
}
$titulo = "Clases";
?>

<?php include("../../template/top.php"); ?>

<div class="d-flex justify-content-between mb-3">
    <h4>Gestión de Clases</h4>
    <button class="btn btn-primary" onclick="cargarModal('agregar_clase','Nueva Clase')">
        + Nueva Clase
    </button>
</div>

<div class="card shadow">
    <div class="card-body">
        <div id="contenedor_clases" class="table-responsive"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function () {
        cargarClases();
        $(document).on('click', '.btnEditarClase', function () {
            const id = $(this).data('id');
            cargarModal('editar_clase', 'Editar Clase', id);
        });
    });

    function cargarClases() {
        $.post("clases.php", { action: "cargar_clases" }, function (data) {
            $("#contenedor_clases").html(data);
        }).fail(function (xhr) {
            Swal.fire('Error', 'No se pudieron cargar las clases: ' + xhr.responseText, 'error');
        });
    }

    function cargarModal(action, titulo, param = '') {
        $('.modal-title').text(titulo);
        $('#modal-body').html("Cargando...");
        $.post("clases.php", { action: action, param: param }, function (data) {
            $('#modal-body').html(data);
            $('#modal').modal('show');
        }).fail(function (xhr) {
            Swal.fire('Error', 'No se pudo cargar el formulario: ' + xhr.responseText, 'error');
        });
    }

    function guardarClase() {
        var d = {
            action: "guardar_clase",
            nombreClase: $("#nombreClase").val(),
            descripcion: $("#descripcion").val()
        };
        if (!d.nombreClase) {
            Swal.fire('Advertencia', 'El nombre de la clase es obligatorio', 'warning');
            return;
        }
        $.post("clases.php", d, function (res) {
            
            if (res.success) {
                $('#modal').modal('hide');
                cargarClases();
                Swal.fire('Éxito', res.success, 'success');
            } else {
                Swal.fire('Error', res.error, 'error');
            }
        }, 'json').fail(function (xhr) {
            Swal.fire('Error', 'Error de conexión: ' + xhr.statusText, 'error');
        });
    }

    function actualizarClase() {
        var d = {
            action: "actualizar_clase",
            id: $("#edit_idClase").val(),
            nombreClase: $("#edit_nombreClase").val(),
            descripcion: $("#edit_descripcion").val()
        };
        if (!d.nombreClase) {
            Swal.fire('Advertencia', 'El nombre de la clase es obligatorio', 'warning');
            return;
        }
        $.post("clases.php", d, function (res) {
            if (res.trim() === "success") {
                $('#modal').modal('hide');
                cargarClases();
                Swal.fire('Actualizado', 'La clase se actualizó correctamente', 'success');
            } else {
                Swal.fire('Error', 'Error al actualizar: ' + res, 'error');
            }
        }).fail(function (xhr) {
            Swal.fire('Error', 'Error de conexión: ' + xhr.statusText, 'error');
        });
    }

    function eliminarClase(id) {
        Swal.fire({
            title: '¿Eliminar clase?',
            text: "Esta acción desactivará la clase (no se eliminará físicamente)",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, desactivar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post("clases.php", { action: "eliminar_clase", id: id }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire('Eliminado', 'La clase fue desactivada', 'success');
                        cargarClases();
                    } else {
                        Swal.fire('Error', 'Error al eliminar: ' + res, 'error');
                    }
                }).fail(function (xhr) {
                    Swal.fire('Error', 'Error de conexión: ' + xhr.statusText, 'error');
                });
            }
        });
    }
</script>

<?php include("../../template/bottom.php"); ?>