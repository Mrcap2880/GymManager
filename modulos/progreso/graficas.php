<?php
session_start();
include(__DIR__ . "/../../conn/conn.php");

if (!isset($_COOKIE['usuario'])) {
    header('Location: ../../login.php');
    exit();
}

$idUsuario = $_COOKIE['usuario'];

// Inicializamos variables
$nombreUsuario = "Usuario";
$idCliente = 0; // Variable súper importante que nos faltaba

// Extraemos el nombre y TAMBIÉN el idCliente real
$sqlNombre = "SELECT p.nombre, p.apellidos, c.idCliente 
              FROM tclientes c 
              JOIN tpersonas p ON c.idPersona = p.idPersona 
              WHERE c.idUsuario = '$idUsuario'";

$resNombre = mysqli_query($conn, $sqlNombre);

if ($rowNombre = mysqli_fetch_assoc($resNombre)) {
    $nombreUsuario = $rowNombre['nombre'] . " " . $rowNombre['apellidos'];
    $idCliente = $rowNombre['idCliente']; // ¡Aquí lo capturamos!
}

// Filtro de fechas
$fechaInicio = $_GET['fechaInicio'] ?? date('Y-m-d', strtotime('-6 months'));
$fechaFin = $_GET['fechaFin'] ?? date('Y-m-d');

// Historial para gráficas
$labels = $pesos = $cinturas = $caderas = $brazos = $piernas = [];
$sqlHist = "SELECT p.fechaRegistro, p.pesoKg, m.cinturaCm, m.caderaCm, m.brazoCm, m.piernaCm 
            FROM tprogresofisico p
            LEFT JOIN tmedidascorporales m ON p.idProgreso = m.idProgreso
            WHERE p.idCliente = '$idCliente' AND p.fechaRegistro BETWEEN '$fechaInicio' AND '$fechaFin'
            ORDER BY p.fechaRegistro ASC";
$resHist = mysqli_query($conn, $sqlHist);

while ($row = mysqli_fetch_assoc($resHist)) {
    $labels[] = $row['fechaRegistro'];
    $pesos[] = $row['pesoKg'];
    $cinturas[] = $row['cinturaCm'];
    $caderas[] = $row['caderaCm'];
    $brazos[] = $row['brazoCm'];
    $piernas[] = $row['piernaCm'];
}
$tieneDatos = count($labels) > 0;

// Objetivos
$objetivos = [];
$objetivosCumplidos = $objetivosPendientes = 0;
$sqlObj = "SELECT * FROM tobjetivofisico WHERE idCliente = '$idCliente' ORDER BY fechaFin DESC";
$resObj = mysqli_query($conn, $sqlObj);

while ($rowObj = mysqli_fetch_assoc($resObj)) {
    $objetivos[] = $rowObj;
    if (strtolower($rowObj['estadoObjetivo']) == 'cumplido')
        $objetivosCumplidos++;
    else
        $objetivosPendientes++;
}

// Marcar objetivo como cumplido
if (isset($_POST['action']) && $_POST['action'] == 'marcarCumplido') {
    $idObjetivo = mysqli_real_escape_string($conn, $_POST['idObjetivo']);

    $sql = "UPDATE tobjetivofisico SET estadoObjetivo = 'Cumplido' 
            WHERE idObjetivo = '$idObjetivo' AND idCliente = '$idCliente'";

    if (mysqli_query($conn, $sql)) {
        echo "success";
    } else {
        echo "error: " . mysqli_error($conn);
    }
    exit();
}

$titulo = "Mi Progreso";
?>

<?php include(__DIR__ . "/../../template/top.php"); ?>
<?php include(__DIR__ . "/menu.php"); ?>

<style>
    .chart-container {
        height: 280px;
        width: 100%;
    }

    .card-grafica,
    .card-panel {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        padding: 20px;
        margin-bottom: 20px;
    }

    .card-grafica canvas {
        max-height: 250px;
        width: 100% !important;
    }
</style>

<div class="container-fluid p-4">
    <h3 class="mb-4"><i class=" fa fa-user"></i> Hola, <?= strtoupper($nombreUsuario) ?></h3>

    <div class="card-panel">
        <form method="GET" class="row g-3">
            <div class="col-md-3"><input type="date" name="fechaInicio" class="form-control"
                    value="<?= $fechaInicio ?>"></div>
            <div class="col-md-3"><input type="date" name="fechaFin" class="form-control" value="<?= $fechaFin ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary">Filtrar</button></div>
        </form>
    </div>

    <div class="card-panel">
        
        <h5>Mis Objetivos</h5>
        <?php if (count($objetivos) > 0): ?>
            <div class="d-flex gap-3 mb-3">
                <div class="border rounded p-2 text-center flex-grow-1 bg-light">
                    <h3 class="text-success"><?= $objetivosCumplidos ?></h3><small>Cumplidos</small>
                </div>
                <div class="border rounded p-2 text-center flex-grow-1 bg-light">
                    <h3 class="text-warning"><?= $objetivosPendientes ?></h3><small>Pendientes</small>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Descripción</th>
                            <th>Meta</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($objetivos as $obj):
                            $esCumplido = (strtolower($obj['estadoObjetivo']) == 'cumplido');
                            ?>
                            <tr class="<?= $esCumplido ? 'table-success' : '' ?>">
                                <td><?= $obj['descripcionObjetivo'] ?></td>
                                <td><?= $obj['pesoObjetivo'] ?> kg</td>
                                <td><?= date('d/m/Y', strtotime($obj['fechaFin'])) ?></td>
                                <td>
                                    <?php if ($esCumplido): ?>
                                        <span class="badge bg-success">✓ Completado</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pendiente</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$esCumplido): ?>
                                        <button class="btn btn-sm btn-success" onclick="marcarCumplido(<?= $obj['idObjetivo'] ?>)">
                                            Marcar como completado
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">✓ Completado</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-muted">No tienes objetivos registrados</p>
        <?php endif; ?>
    </div>

    <?php if ($tieneDatos): ?>
        <div class="row">
            <div class="col-md-6">
                <div class="card-grafica"><canvas id="c1"></canvas>
                    <p class="text-center mt-2">Evolución de Peso</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-grafica"><canvas id="c2"></canvas>
                    <p class="text-center mt-2">Comparativa</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-grafica"><canvas id="c4"></canvas>
                    <p class="text-center mt-2">Proporción Corporal</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-grafica"><canvas id="c6"></canvas>
                    <p class="text-center mt-2">Cumplimiento</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">No hay registros en este rango de fechas</div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    <?php if ($tieneDatos): ?>
        const labels = <?= json_encode($labels) ?>;
        new Chart(document.getElementById('c1'), { type: 'line', data: { labels, datasets: [{ label: 'Peso (kg)', data: <?= json_encode($pesos) ?>, borderColor: '#e74c3c' }] }, options: { responsive: true, maintainAspectRatio: false } });
        new Chart(document.getElementById('c2'), { type: 'bar', data: { labels: ['Cintura', 'Cadera', 'Brazo'], datasets: [{ label: 'Inicial', data: [<?= $cinturas[0] ?? 0 ?>, <?= $caderas[0] ?? 0 ?>, <?= $brazos[0] ?? 0 ?>] }, { label: 'Actual', data: [<?= end($cinturas) ?: 0 ?>, <?= end($caderas) ?: 0 ?>, <?= end($brazos) ?: 0 ?>] }] }, options: { responsive: true, maintainAspectRatio: false } });
        new Chart(document.getElementById('c4'), { type: 'radar', data: { labels: ['Cintura', 'Cadera', 'Brazo', 'Pierna'], datasets: [{ label: 'Actual', data: [<?= end($cinturas) ?: 0 ?>, <?= end($caderas) ?: 0 ?>, <?= end($brazos) ?: 0 ?>, <?= end($piernas) ?: 0 ?>] }] }, options: { responsive: true, maintainAspectRatio: false } });
    <?php endif; ?>
    new Chart(document.getElementById('c6'), { type: 'doughnut', data: { labels: ['Cumplidos', 'Pendientes'], datasets: [{ data: [<?= $objetivosCumplidos ?>, <?= $objetivosPendientes ?>], backgroundColor: ['#2ecc71', '#f39c12'] }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '75%' } });

    function marcarCumplido(id) {
        Swal.fire({
            title: '¿Completaste este objetivo?',
            text: 'Marcar como cumplido',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí'
        }).then(r => {
            if (r.isConfirmed) {
                $.post(window.location.href, { action: "marcarCumplido", idObjetivo: id })
                    .done(function (response) {
                        if (response.trim() === 'success') {
                            location.reload();
                        } else {
                            Swal.fire('Error', response, 'error');
                        }
                    })
                    .fail(function () {
                        Swal.fire('Error', 'No se pudo conectar al servidor', 'error');
                    });
            }
        });
    }
</script>

<?php include(__DIR__ . "/../../template/bottom.php"); ?>