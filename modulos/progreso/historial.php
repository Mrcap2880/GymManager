<?php
session_start();

// ========== CONEXIÓN ==========
include(__DIR__ . "/../../conn/conn.php");

// Verificar sesión
if (!isset($_COOKIE['usuario'])) {
    header('Location: ../../login.php');
    exit();
}

// 1. OBTENER EL ID DEL CLIENTE REAL
$idUsuario = $_COOKIE['usuario'];
$sqlCliente = "SELECT idCliente FROM tclientes WHERE idUsuario = '$idUsuario'";
$resCliente = mysqli_query($conn, $sqlCliente);

if (mysqli_num_rows($resCliente) == 0) {
    die("Error: Este usuario no tiene un perfil de cliente asignado.");
}
$rowCliente = mysqli_fetch_assoc($resCliente);
$idCliente = $rowCliente['idCliente'];

// ========== PROCESAR ELIMINACIÓN ==========
if (isset($_GET['idEliminar'])) {
    $idEliminar = mysqli_real_escape_string($conn, $_GET['idEliminar']);

    // Tablas en minúscula
    $sql1 = "DELETE FROM tmedidascorporales WHERE idProgreso = '$idEliminar'";
    mysqli_query($conn, $sql1);

    $sql2 = "DELETE FROM tprogresofisico 
             WHERE idProgreso = '$idEliminar' 
             AND idCliente = '$idCliente'";
    mysqli_query($conn, $sql2);

    header('Location: historial.php');
    exit();
}

// ========== PROCESAR EDICIÓN (POST) ==========
if (isset($_POST['action']) && $_POST['action'] == 'modificarProgreso') {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $pesoKg = mysqli_real_escape_string($conn, $_POST['pesoKg']);
    $alturaCm = mysqli_real_escape_string($conn, $_POST['alturaCm']);
    $observaciones = mysqli_real_escape_string($conn, $_POST['observaciones']);

    $sql = "UPDATE tprogresofisico SET 
            pesoKg = '$pesoKg', 
            alturaCm = '$alturaCm', 
            observaciones = '$observaciones' 
            WHERE idProgreso = '$id' AND idCliente = '$idCliente'";

    if (mysqli_query($conn, $sql)) {
        echo "success";
    } else {
        echo "error|" . mysqli_error($conn);
    }
    exit();
}

// ========== CARGAR DATOS PARA EDITAR (POST) ==========
if (isset($_POST['action']) && $_POST['action'] == 'cargarProgreso') {
    $id = mysqli_real_escape_string($conn, $_POST['id']);

    $sql = "SELECT * FROM tprogresofisico WHERE idProgreso = '$id' AND idCliente = '$idCliente'";
    $query = mysqli_query($conn, $sql);

    if (mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        echo json_encode($row);
    } else {
        echo "error";
    }
    exit();
}

// ========== CONSULTAR HISTORIAL ==========
$sqlHistorial = "SELECT * FROM tprogresofisico 
                 WHERE idCliente = '$idCliente' 
                 ORDER BY fechaRegistro DESC";
$resultHistorial = mysqli_query($conn, $sqlHistorial);

$totalRegistros = mysqli_num_rows($resultHistorial);
$datosHistorial = [];

while ($row = mysqli_fetch_assoc($resultHistorial)) {
    $datosHistorial[] = $row;
}

$titulo = "Historial de Progreso";
?>

<?php include(__DIR__ . "/../../template/top.php"); ?>
<?php include(__DIR__ . "/menu.php"); ?>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col-12">
            <h2>Historial de Progreso</h2>
            <p class="text-muted">Registros anteriores de tu evolución física</p>
            <hr>
        </div>
    </div>

    <?php if ($totalRegistros == 0) { ?>
        <div class="text-center py-5">
            <i class="fa fa-folder-open fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No hay registros para mostrar</h5>
            <p class="text-secondary">Comienza registrando tu progreso en la sección de Progreso Físico</p>
            <a href="progreso.php" class="btn btn-primary mt-2">
                <i class="fa fa-plus"></i> Registrar progreso
            </a>
        </div>
    <?php } else { ?>

        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Acciones</th>
                        <th>Fecha</th>
                        <th>Peso (kg)</th>
                        <th>Altura (cm)</th>
                        <th>IMC</th>
                        <th>Observaciones</th>
                        <th>Foto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datosHistorial as $row) {
                        $imc = 0;
                        if ($row['alturaCm'] > 0) {
                            $alturaM = $row['alturaCm'] / 100;
                            $imc = round($row['pesoKg'] / ($alturaM * $alturaM), 1);
                        }

                        $imcClase = '';
                        if ($imc < 18.5)
                            $imcClase = 'text-info';
                        elseif ($imc < 25)
                            $imcClase = 'text-success';
                        elseif ($imc < 30)
                            $imcClase = 'text-warning';
                        else
                            $imcClase = 'text-danger';
                        ?>
                        <tr>
                            <td>
                                <button class="btn btn-sm btn-secondary me-1"
                                    onclick="editarProgreso(<?= $row['idProgreso'] ?>)" title="Editar">
                                    <i class="fa fa-pen"></i>
                                </button>
                                <a href="historial.php?idEliminar=<?= $row['idProgreso'] ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('¿Estás seguro de eliminar este registro?')" title="Eliminar">
                                    <i class="fa fa-trash"></i>
                                </a>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['fechaRegistro'])) ?></td>
                            <td><?= $row['pesoKg'] ?></td>
                            <td><?= $row['alturaCm'] ?></td>
                            <td class="<?= $imcClase ?> fw-bold"><?= $imc ?></td>
                            <td><?= $row['observaciones'] ?: '-' ?></td>
                            <td>
                                <?php if (!empty($row['fotoProgreso'])): ?>
                                    <div uk-lightbox>
                                        <a class="uk-button uk-button-primary"
                                            href="../../uploads/progreso/<?php echo $row['fotoProgreso']; ?>"
                                            data-caption="<button class='uk-button uk-button-default uk-button-small' style='margin-top: 10px;'><span uk-icon='icon: arrow-left'></span> Volver al historial</button>">
                                            Ver imagen
                                        </a>
                                    </div>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="mt-3 text-muted">
            <small>Total de registros: <?= $totalRegistros ?></small>
        </div>

    <?php } ?>

    <div class="mt-4">
        <a href="progreso.php" class="btn btn-primary">
            <i class="fa fa-arrow-left"></i> Volver a Progreso
        </a>
    </div>
</div>

<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Progreso</h5>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_id">
                <div class="mb-3">
                    <label>Peso (kg)</label>
                    <input type="number" step="0.1" class="form-control" id="edit_peso">
                </div>
                <div class="mb-3">
                    <label>Altura (cm)</label>
                    <input type="number" step="0.1" class="form-control" id="edit_altura">
                </div>
                <div class="mb-3">
                    <label>Observaciones</label>
                    <textarea class="form-control" id="edit_observaciones" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="guardarEdicion()">Guardar cambios</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function editarProgreso(id) {
        $.post("historial.php", { action: "cargarProgreso", id: id })
            .done(function (data) {
                if (data != "error") {
                    var registro = JSON.parse(data);
                    $('#edit_id').val(registro.idProgreso);
                    $('#edit_peso').val(registro.pesoKg);
                    $('#edit_altura').val(registro.alturaCm);
                    $('#edit_observaciones').val(registro.observaciones);
                    $('#modalEditar').modal('show');
                } else {
                    Swal.fire('Error', 'No se pudo cargar el registro', 'error');
                }
            });
    }

    function guardarEdicion() {
        var formData = {
            action: 'modificarProgreso',
            id: $('#edit_id').val(),
            pesoKg: $('#edit_peso').val(),
            alturaCm: $('#edit_altura').val(),
            observaciones: $('#edit_observaciones').val()
        };

        $.post("historial.php", formData)
            .done(function (response) {
                if (response == 'success') {
                    Swal.fire('Éxito', 'Registro actualizado correctamente', 'success')
                        .then(() => {
                            location.reload();
                        });
                } else {
                    Swal.fire('Error', response.split('|')[1], 'error');
                }
            });
    }
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/uikit@3.25.14/dist/css/uikit.min.css" />

<script src="https://cdn.jsdelivr.net/npm/uikit@3.25.14/dist/js/uikit.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/uikit@3.25.14/dist/js/uikit-icons.min.js"></script>

<?php include(__DIR__ . "/../../template/bottom.php"); ?>