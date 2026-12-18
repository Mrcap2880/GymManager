<?php
session_start();
ini_set("display_errors", 0);

// ========== CONFIGURAR ZONA HORARIA ==========
date_default_timezone_set('America/Costa_Rica');

// ========== CONEXIÓN ==========
include(__DIR__ . "/../../conn/conn.php");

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
$fechaHoy = date('Y-m-d');

// ========== ACCIONES POST ==========
if (isset($_POST['action'])) {

    // Verificar si ya existe registro hoy
    if ($_POST['action'] == 'verificarFechaHoy') {
        $sql = "SELECT idProgreso FROM tprogresofisico 
                WHERE idCliente = '$idCliente' AND fechaRegistro = '$fechaHoy'";
        $query = mysqli_query($conn, $sql);
        echo mysqli_num_rows($query) > 0 ? "existe" : "noExiste";
        exit();
    }

    // Cargar registro de hoy (para editar progreso)
    if ($_POST['action'] == 'cargarRegistroHoy') {
        $sql = "SELECT pf.*, mc.* FROM tprogresofisico pf 
                LEFT JOIN tmedidascorporales mc ON pf.idProgreso = mc.idProgreso 
                WHERE pf.idCliente = '$idCliente' AND pf.fechaRegistro = '$fechaHoy'";
        $query = mysqli_query($conn, $sql);

        if (mysqli_num_rows($query) > 0) {
            $row = mysqli_fetch_assoc($query);
            echo json_encode([
                'existe' => true,
                'idProgreso' => $row['idProgreso'],
                'fechaRegistro' => $row['fechaRegistro'],
                'peso' => $row['pesoKg'],
                'altura' => $row['alturaCm'],
                'observaciones' => $row['observaciones'],
                'cinturaCm' => $row['cinturaCm'] ?? '',
                'caderaCm' => $row['caderaCm'] ?? '',
                'brazoCm' => $row['brazoCm'] ?? '',
                'piernaCm' => $row['piernaCm'] ?? '',
                'cuelloCm' => $row['cuelloCm'] ?? '',
                'munecaCm' => $row['munecaCm'] ?? ''
            ]);
        } else {
            echo json_encode(['existe' => false]);
        }
        exit();
    }

    // Guardar o actualizar progreso físico
    if ($_POST['action'] == 'guardarProgresoFisico') {
        $pesoKg = mysqli_real_escape_string($conn, $_POST['peso']);
        $alturaCm = mysqli_real_escape_string($conn, $_POST['altura']);
        $observaciones = mysqli_real_escape_string($conn, $_POST['observaciones']);

        // Procesar imagen
        $nombreImagen = '';
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
    $archivo = $_FILES['imagen'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    
    // Validar extensión
    $tiposPermitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $tiposPermitidos)) {
        echo "error|Solo se permiten imágenes (JPG, PNG, GIF, WEBP)";
        exit();
    }
    
    // Validar tamaño (2MB máximo)
    $tamañoMaximo = 2 * 1024 * 1024;
    if ($archivo['size'] > $tamañoMaximo) {
        echo "error|La imagen no puede pesar más de 2MB";
        exit();
    }
    
    // Validar que sea realmente una imagen
    $esImagen = getimagesize($archivo['tmp_name']);
    if (!$esImagen) {
        echo "error|El archivo no es una imagen válida";
        exit();
    }
    
    // Si pasa todas las validaciones, guardar
    $nombreImagen = time() . '_' . $idCliente . '.' . $extension;
    $rutaDestino = __DIR__ . "/../../uploads/progreso/" . $nombreImagen;
    
    if (!is_dir(__DIR__ . "/../../uploads/progreso/")) {
        mkdir(__DIR__ . "/../../uploads/progreso/", 0777, true);
    }
    
    move_uploaded_file($archivo['tmp_name'], $rutaDestino);
}

        if (empty($pesoKg) || empty($alturaCm)) {
            echo "error|Peso y altura son requeridos";
            exit();
        }

        $sqlCheck = "SELECT idProgreso, fotoProgreso FROM tprogresofisico 
                     WHERE idCliente = '$idCliente' AND fechaRegistro = '$fechaHoy'";
        $check = mysqli_query($conn, $sqlCheck);

        if (mysqli_num_rows($check) > 0) {
            $row = mysqli_fetch_assoc($check);
            $idProgreso = $row['idProgreso'];

            if ($nombreImagen && $row['fotoProgreso']) {
                $rutaAnterior = __DIR__ . "/../../uploads/progreso/" . $row['fotoProgreso'];
                if (file_exists($rutaAnterior))
                    unlink($rutaAnterior);
            }
            if (!$nombreImagen)
                $nombreImagen = $row['fotoProgreso'];

            $sql = "UPDATE tprogresofisico SET 
                    pesoKg = '$pesoKg', alturaCm = '$alturaCm', 
                    observaciones = '$observaciones', fotoProgreso = '$nombreImagen'
                    WHERE idProgreso = '$idProgreso'";

            if (mysqli_query($conn, $sql)) {
                echo "update|$idProgreso";
            } else {
                echo "error|" . mysqli_error($conn);
            }
        } else {
            $sql = "INSERT INTO tprogresofisico (idCliente, fechaRegistro, pesoKg, alturaCm, observaciones, fotoProgreso) 
                    VALUES ('$idCliente', '$fechaHoy', '$pesoKg', '$alturaCm', '$observaciones', '$nombreImagen')";
            if (mysqli_query($conn, $sql)) {
                $idProgreso = mysqli_insert_id($conn);
                echo "insert|$idProgreso";
            } else {
                echo "error|" . mysqli_error($conn);
            }
        }
        exit();
    }

    // Guardar o actualizar medidas corporales (CON AUTO-CREACIÓN DE PADRE PARA EVITAR EL ERROR DE LLAVE FORÁNEA)
    if ($_POST['action'] == 'guardarMedidasCorporales') {
        $idProgreso = mysqli_real_escape_string($conn, trim($_POST['idProgreso'] ?? '0'));

        // Si el idProgreso es 0 o vacío, significa que el usuario está guardando medidas sin haber guardado peso hoy.
        if ($idProgreso == "0" || $idProgreso == "") {
            // Buscamos el último peso y altura conocidos
            $sqlLast = "SELECT pesoKg, alturaCm FROM tprogresofisico WHERE idCliente = '$idCliente' ORDER BY fechaRegistro DESC LIMIT 1";
            $resLast = mysqli_query($conn, $sqlLast);
            $lastPeso = 0;
            $lastAltura = 0;
            if ($rowLast = mysqli_fetch_assoc($resLast)) {
                $lastPeso = $rowLast['pesoKg'];
                $lastAltura = $rowLast['alturaCm'];
            }

            // Creamos un registro base (el papá)
            $sqlInsertP = "INSERT INTO tprogresofisico (idCliente, fechaRegistro, pesoKg, alturaCm, observaciones, fotoProgreso) 
                           VALUES ('$idCliente', '$fechaHoy', '$lastPeso', '$lastAltura', '', '')";

            if (mysqli_query($conn, $sqlInsertP)) {
                $idProgreso = mysqli_insert_id($conn); // ¡Obtenemos el ID real creado!
            } else {
                echo "error|Error creando registro base: " . mysqli_error($conn);
                exit();
            }
        }

        // Ya con un idProgreso 100% válido, preparamos las medidas
        $cinturaCm = !empty($_POST['cinturaCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['cinturaCm']) . "'" : "NULL";
        $caderaCm = !empty($_POST['caderaCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['caderaCm']) . "'" : "NULL";
        $brazoCm = !empty($_POST['brazoCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['brazoCm']) . "'" : "NULL";
        $piernaCm = !empty($_POST['piernaCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['piernaCm']) . "'" : "NULL";
        $cuelloCm = !empty($_POST['cuelloCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['cuelloCm']) . "'" : "NULL";
        $munecaCm = !empty($_POST['munecaCm']) ? "'" . mysqli_real_escape_string($conn, $_POST['munecaCm']) . "'" : "NULL";

        $sqlCheck = "SELECT idMedida FROM tmedidascorporales WHERE idProgreso = '$idProgreso'";
        $check = mysqli_query($conn, $sqlCheck);

        if (mysqli_num_rows($check) > 0) {
            $sql = "UPDATE tmedidascorporales SET 
                    cinturaCm = $cinturaCm, caderaCm = $caderaCm, brazoCm = $brazoCm, 
                    piernaCm = $piernaCm, cuelloCm = $cuelloCm, munecaCm = $munecaCm 
                    WHERE idProgreso = '$idProgreso'";
        } else {
            $sql = "INSERT INTO tmedidascorporales (idProgreso, cinturaCm, caderaCm, brazoCm, piernaCm, cuelloCm, munecaCm) 
                    VALUES ('$idProgreso', $cinturaCm, $caderaCm, $brazoCm, $piernaCm, $cuelloCm, $munecaCm)";
        }

        if (mysqli_query($conn, $sql)) {
            // Le mandamos al JavaScript el ID por si fue uno nuevo
            echo "success|" . $idProgreso;
        } else {
            echo "error|" . mysqli_error($conn);
        }
        exit();
    }

    // Guardar metas
    if ($_POST['action'] == 'guardarMetas') {
        $pesoObjetivo = mysqli_real_escape_string($conn, $_POST['pesoObjetivo']);
        $grasaObjetivo = mysqli_real_escape_string($conn, $_POST['grasaObjetivo']);
        $meta = mysqli_real_escape_string($conn, $_POST['meta']);
        $fechaFin = mysqli_real_escape_string($conn, $_POST['fechaFin']);

        $sql = "INSERT INTO tobjetivofisico (idCliente, pesoObjetivo, grasaObjetivo, descripcionObjetivo, fechaInicio, fechaFin, estadoObjetivo) 
                VALUES ('$idCliente', '$pesoObjetivo', '$grasaObjetivo', '$meta', '$fechaHoy', '$fechaFin', 'Pendiente')";

        echo mysqli_query($conn, $sql) ? "success" : "error|" . mysqli_error($conn);
        exit();
    }
}
?>

<?php
$titulo = 'Registrar Progreso';
include(__DIR__ . "/../../template/top.php"); ?>
<?php include(__DIR__ . "/menu.php"); ?>

<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-12">
            <h2>Progreso físico</h2>
            <p class="text-muted">Registra tu progreso diario (solo un registro por día) y añade nuevas metas.</p>
            <hr>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fa fa-chart-line"></i> Registro de hoy: <?= date('d/m/Y') ?></h5>
                </div>
                <div class="card-body">
                    <form id="formProgreso" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Peso (kg)</label>
                                <input type="number" step="0.1" class="form-control" id="peso" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Altura (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="altura" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label>Imagen del progreso</label>
                                <input type="file" class="form-control" id="imagen" accept="image/*">
                                <small class="text-muted">Opcional. Formatos: JPG, PNG, GIF</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label>Observaciones</label>
                                <textarea class="form-control" id="observaciones" rows="2"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Guardar registro
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fa fa-ruler"></i> Medidas corporales</h5>
                </div>
                <div class="card-body">
                    <form id="formMedidas">
                        <input type="hidden" id="idProgreso" value="0">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Cintura (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="cinturaCm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Cadera (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="caderaCm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Brazo (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="brazoCm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Pierna (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="piernaCm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Cuello (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="cuelloCm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Muñeca (cm)</label>
                                <input type="number" step="0.1" class="form-control" id="munecaCm">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-info">
                            <i class="fa fa-save"></i> Guardar medidas
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card mb-3">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0"><i class="fa fa-bullseye"></i> Añadir Nueva Meta</h5>
                </div>
                <div class="card-body">
                    <form id="formMetas">
                        <div class="mb-3">
                            <label>Peso objetivo (kg)</label>
                            <input type="number" step="0.1" class="form-control" id="pesoObjetivo" required>
                        </div>
                        <div class="mb-3">
                            <label>% grasa deseado</label>
                            <input type="number" step="0.1" class="form-control" id="grasaObjetivo">
                        </div>
                        <div class="mb-3">
                            <label>Meta personalizada (Descripción)</label>
                            <textarea class="form-control" id="meta" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Fecha límite</label>
                            <input type="date" class="form-control" id="fechaFinMeta"
                                value="<?= date('Y-m-d', strtotime('+3 months')) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-warning w-100">
                            <i class="fa fa-flag-checkered"></i> Guardar Nueva Meta
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // 1. FUNCIÓN DE VALIDACIÓN LÓGICA (Mejorada con tu mensaje)
    function validarRango(valor, min, max, nombreCampo) {
        if (valor === "" || isNaN(valor)) return true; // Permitir vacíos
        var num = parseFloat(valor);
        if (num < min || num > max) {
            Swal.fire('Valor ilógico', `Un valor válido al registrar ${nombreCampo} debe estar entre ${min} y ${max}.`, 'warning');
            return false;
        }
        return true;
    }

    // Cargar registro de hoy al iniciar
    function cargarRegistroHoy() {
        $.post("progreso.php", { action: "cargarRegistroHoy" })
            .done(function (data) {
                var registro = JSON.parse(data);
                if (registro.existe) {
                    $('#idProgreso').val(registro.idProgreso);
                    $('#peso').val(registro.peso);
                    $('#altura').val(registro.altura);
                    $('#observaciones').val(registro.observaciones);
                    $('#cinturaCm').val(registro.cinturaCm);
                    $('#caderaCm').val(registro.caderaCm);
                    $('#brazoCm').val(registro.brazoCm);
                    $('#piernaCm').val(registro.piernaCm);
                    $('#cuelloCm').val(registro.cuelloCm);
                    $('#munecaCm').val(registro.munecaCm);
                }
            });
    }

    // Guardar progreso físico
    $('#formProgreso').on('submit', function (e) {
        e.preventDefault();

        if (!validarRango($('#peso').val(), 20, 200, 'el Peso (kg)')) return;
        if (!validarRango($('#altura').val(), 80, 250, 'la Altura (cm)')) return;

        var formData = new FormData();
        formData.append('action', 'guardarProgresoFisico');
        formData.append('peso', $('#peso').val());
        formData.append('altura', $('#altura').val());
        formData.append('observaciones', $('#observaciones').val());

        var fileInput = $('#imagen')[0].files[0];
        if (fileInput) formData.append('imagen', fileInput);

        $.ajax({
            url: "progreso.php",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                var parts = response.trim().split('|');
                if (parts[0] == 'insert' || parts[0] == 'update') {
                    $('#idProgreso').val(parts[1]);
                    $('#imagen').val('');
                    Swal.fire('Éxito', 'Progreso guardado correctamente', 'success');
                } else {
                    Swal.fire('Error', parts[1] || response, 'error');
                }
            }
        });
    });

    // Guardar medidas corporales (SIN BLOQUEO)
    $('#formMedidas').on('submit', function (e) {
        e.preventDefault();

        if (!validarRango($('#cinturaCm').val(), 20, 200, 'la Cintura (cm)')) return;
        if (!validarRango($('#caderaCm').val(), 20, 200, 'la Cadera (cm)')) return;
        if (!validarRango($('#brazoCm').val(), 10, 100, 'el Brazo (cm)')) return;
        if (!validarRango($('#piernaCm').val(), 15, 120, 'la Pierna (cm)')) return;
        if (!validarRango($('#cuelloCm').val(), 10, 80, 'el Cuello (cm)')) return;
        if (!validarRango($('#munecaCm').val(), 5, 40, 'la Muñeca (cm)')) return;

        var formData = {
            action: 'guardarMedidasCorporales',
            idProgreso: $('#idProgreso').val() || "0",
            cinturaCm: $('#cinturaCm').val(),
            caderaCm: $('#caderaCm').val(),
            brazoCm: $('#brazoCm').val(),
            piernaCm: $('#piernaCm').val(),
            cuelloCm: $('#cuelloCm').val(),
            munecaCm: $('#munecaCm').val()
        };

        $.post("progreso.php", formData)
            .done(function (response) {
                var parts = response.trim().split('|');
                if (parts[0] == 'success') {
                    if (parts[1]) $('#idProgreso').val(parts[1]); // Refrescar ID oculto
                    Swal.fire('Éxito', 'Medidas guardadas correctamente', 'success');
                } else {
                    Swal.fire('Error SQL', parts[1] || response, 'error');
                }
            });
    });

    // Guardar metas
    $('#formMetas').on('submit', function (e) {
        e.preventDefault();

        if (!validarRango($('#pesoObjetivo').val(), 20, 200, 'el Peso Objetivo (kg)')) return;
        if (!validarRango($('#grasaObjetivo').val(), 3, 60, 'el % de Grasa')) return;

        // --- VALIDACIÓN DE FECHAS ---
        var fechaInput = $('#fechaFinMeta').val();
        if (fechaInput) {
            // Convertimos los textos a objetos de fecha para compararlos
            var fechaSeleccionada = new Date(fechaInput);

            // Sacamos la fecha de hoy y le ponemos la hora en 00:00:00 para que la comparación sea justa
            var hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            // Calculamos el límite de 100 años hacia el futuro
            var limiteCienAnios = new Date();
            limiteCienAnios.setFullYear(hoy.getFullYear() + 100);

            // 1. ¿Es una fecha en el pasado o la de hoy mismo?
            if (fechaSeleccionada <= hoy) {
                Swal.fire('Fecha inválida', 'La fecha límite de tu meta debe ser superior a la fecha actual.', 'warning');
                return; // Detenemos el guardado
            }

            // 2. ¿Es mayor a 100 años?
            if (fechaSeleccionada > limiteCienAnios) {
                Swal.fire('Fecha inválida', 'Favor ingresar una fecha valida', 'warning');
                return; // Detenemos el guardado
            }
        }
        // -----------------------------

        var formData = {
            action: 'guardarMetas',
            pesoObjetivo: $('#pesoObjetivo').val(),
            grasaObjetivo: $('#grasaObjetivo').val(),
            meta: $('#meta').val(),
            fechaFin: $('#fechaFinMeta').val()
        };

        $.post("progreso.php", formData)
            .done(function (response) {
                if (response.trim() == 'success') {
                    Swal.fire('Éxito', 'Nueva meta registrada correctamente', 'success');
                    $('#formMetas')[0].reset();
                    $('#fechaFinMeta').val('<?= date('Y-m-d', strtotime('+3 months')) ?>');
                } else {
                    Swal.fire('Error', response.split('|')[1], 'error');
                }
            });
    });

    // Iniciar
    $(document).ready(function () {
        cargarRegistroHoy();
    });
</script>

<?php include(__DIR__ . "/../../template/bottom.php"); ?>