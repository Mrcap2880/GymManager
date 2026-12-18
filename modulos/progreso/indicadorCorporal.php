<?php
session_start();

// ========== CONEXIÓN ==========
include(__DIR__ . "/../../conn/conn.php");
require_once(__DIR__ . "/../progreso/formulas.php"); 

// Verificar sesión
if (!isset($_COOKIE['usuario'])) {
    header('Location: ../../login.php');
    exit();
}

// 1. OBTENER EL ID DEL CLIENTE Y EL ID DE PERSONA REALES
$idUsuario = $_COOKIE['usuario'];
$sqlCliente = "SELECT idCliente, idPersona FROM tclientes WHERE idUsuario = '$idUsuario'";
$resCliente = mysqli_query($conn, $sqlCliente);

if (mysqli_num_rows($resCliente) == 0) {
    die("Error: Este usuario no tiene un perfil de cliente asignado.");
}
$rowCliente = mysqli_fetch_assoc($resCliente);
$idCliente = $rowCliente['idCliente'];
$idPersona = $rowCliente['idPersona']; // Necesario para buscar la edad en tpersonas


// Obtener el último progreso del cliente
$sql = "SELECT pf.*, mc.* FROM tprogresofisico pf 
        LEFT JOIN tmedidascorporales mc ON pf.idProgreso = mc.idProgreso 
        WHERE pf.idCliente = '$idCliente' 
        ORDER BY pf.fechaRegistro DESC 
        LIMIT 1";
$query = mysqli_query($conn, $sql);

// Variables por defecto
$peso = 0;
$altura = 0;
$cadera = 0;
$muneca = 0;
$cuello = 0;
$cintura = 0;
$brazo = 0;
$pierna = 0;
$fechaRegistro = '';
$observaciones = '';
$fotoProgreso = '';
$existeRegistro = false;

if (mysqli_num_rows($query) > 0) {
    $row = mysqli_fetch_assoc($query);
    $existeRegistro = true;
    $peso = $row['pesoKg'] ?? 0;
    $altura = $row['alturaCm'] ?? 0;
    $cadera = $row['caderaCm'] ?? 0;
    $muneca = $row['munecaCm'] ?? 0;
    $cuello = $row['cuelloCm'] ?? 0;
    $cintura = $row['cinturaCm'] ?? 0;
    $brazo = $row['brazoCm'] ?? 0;
    $pierna = $row['piernaCm'] ?? 0;
    $fechaRegistro = $row['fechaRegistro'] ?? '';
    $observaciones = $row['observaciones'] ?? '';
    $fotoProgreso = $row['fotoProgreso'] ?? '';
}

$edad = 0;
$genero = '';

// 2. CORRECCIÓN: Buscar usando $idPersona en lugar de $idCliente
$sqlPersona = "SELECT fechaNacimiento, genero FROM tpersonas WHERE idPersona = '$idPersona'";
$queryPersona = mysqli_query($conn, $sqlPersona);

if (mysqli_num_rows($queryPersona) > 0) {
    $persona = mysqli_fetch_assoc($queryPersona);
    $fechaNacimiento = $persona['fechaNacimiento'] ?? '';
    $genero = $persona['genero'] ?? '';

    // Calcular edad
    if ($fechaNacimiento) {
        $fechaNac = new DateTime($fechaNacimiento);
        $hoy = new DateTime();
        $edad = $hoy->diff($fechaNac)->y;
    }
}

// Instanciar la clase formulas con el orden correcto
$formulas = new formulas(
    $peso,      // peso
    $altura,    // altura
    $cintura,   // cintura
    $cuello,    // cuello
    $cadera,    // cadera
    0,          // pecho
    $edad,      // edad
    $brazo,     // brazo
    $pierna,    // pierna
    $muneca,    // muñeca
    $genero     // sexo
);

$resultados = $formulas->calcularTodo();
$titulo = "Índices Corporales";
?>

<?php include("../../template/top.php"); ?>

<body style="background-color: white;">
    <?php include(__DIR__ . "/menu.php"); ?>

    <div class="container-fluid">
        <div class="row mb-3 mt-3">
            <div class="col-12 col-md-9">
                <?php if ($existeRegistro): ?>
                    <div class="alert alert-info">
                        <strong>Último registro:</strong> <?= date('d/m/Y', strtotime($fechaRegistro)) ?>
                        <button class="btn btn-sm btn-secondary float-end" onclick="verHistorial()">
                            <i class="fa fa-history"></i> Ver historial
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        No hay registros de progreso. Ve a la sección de progreso físico para crear uno.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-md-9" style="background-color: white;">
                <div class="container-fluid p-4 pt-0">
                    <hr>
                    <h2 class="mb-2" style="color: black;">Índices corporales</h2>
                    <div class="text-secondary mb-3">Cálculos automáticos basados en tus medidas</div>
                    <hr class="mb-4 mt-0">

                    <div class="row">
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">IMC <i
                                        class="fa-solid fa-circle-question"
                                        title="Mide la relación entre el peso y la altura. Se usa para clasificar si una persona está en bajo peso, normal, sobrepeso u obesidad."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["imc"], 2) ?> </h3>
                                    <span class="badge bg-warning"><?php echo $resultados["estadoImc"] ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">RCA <i
                                        class="fa-solid fa-circle-question"
                                        title="Compara la cintura con la estatura. Sirve para evaluar el riesgo de enfermedades cardiovasculares."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["rca"], 2) ?> </h3>
                                    <span class="badge bg-warning"><?php echo $resultados["estadoRca"] ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">ICC <i
                                        class="fa-solid fa-circle-question"
                                        title="Relación entre la cintura y la cadera. Indica cómo se distribuye la grasa corporal (más riesgo si se acumula en el abdomen)."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["icc"], 2) ?> </h3>
                                    <span class="badge bg-warning"><?php echo $resultados["estadoIcc"] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">TMB <i
                                        class="fa-solid fa-circle-question"
                                        title="Cantidad de calorías que el cuerpo necesita en reposo para funcionar. Es la base para calcular cuántas calorías debes consumir al día."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["tmb"], 2) ?> </h3>
                                    <span class="badge bg-warning"><?php echo $resultados["estadoTmb"] ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">Contextura <i
                                        class="fa-solid fa-circle-question"
                                        title="Indica si tu cuerpo es pequeño, mediano o grande según tu estructura ósea. Se usa para ajustar evaluaciones como el peso ideal."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["contextura"], 2) ?> </h3>
                                    <span class="badge bg-warning"><?php echo $resultados["estadoContextura"] ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">% Corporal <i
                                        class="fa-solid fa-circle-question"
                                        title="Porcentaje del cuerpo que está compuesto por grasa. Es más preciso que el peso para evaluar la salud física."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["grasa"], 2) ?>% </h3>
                                    <span class="badge bg-warning">
                                        <?php echo $resultados["estadoGrasa"] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">Peso ideal <i
                                        class="fa-solid fa-circle-question"
                                        title="Es un rango de peso recomendado según tu altura, edad y contextura."
                                        style="cursor: pointer; color: #0d6efd;"></i>
                                </div>
                                <div class="card-body">
                                    <h3> <?php echo number_format($resultados["pesoIdeal"], 2) ?> </h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"></script>

<script>
    function verHistorial() {
        window.location.href = '../progreso/historial.php';
    }
</script>

<?php include("../../template/bottom.php"); ?>