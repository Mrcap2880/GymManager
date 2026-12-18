<?php
include("../../conn/conn.php");

if (isset($_POST['action']) && $_POST['action'] == 'cargar_reporte_membresia') {
    $sql = "SELECT t.nombre, COUNT(m.idMembresia) as cantidad
            FROM tmembresias m
            INNER JOIN ttiposmembresias t ON m.idTipoMembresia = t.idTipoMembresia
            WHERE m.estado = 1
            GROUP BY t.nombre";
    $query = mysqli_query($conn, $sql);
    $labels = []; $data = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $labels[] = $row['nombre'];
        $data[] = (int)$row['cantidad'];
    }
    echo json_encode(["labels" => $labels, "data" => $data]);
    exit();
}
$titulo = "Reporte tipos de membresìa";
include("../../template/top.php");
?>
<div class="row">
    <div class="col-12">
        <h4></h4>
        <button class="btn btn-sm btn-primary mb-3" onclick="volverMembresia()"><i class="fas fa-arrow-left"></i> Volver</button>
        <button class="btn btn-success mb-3" onclick="exportarExcel()">Descargar Excel</button>
    </div>
</div>


<div class="row">
    <div class="col-md-6">
        <div style="max-width:100%; margin:auto;">
            <canvas id="graficaMembresia"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div id="tablaMembresiasContainer"></div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
<script>
var labels = [], datos = [], grafica = null;

function generarColores(cantidad) {
    var colores = [];
    for (var i = 0; i < cantidad; i++) {
        colores.push('hsl(' + (i * 360 / cantidad) + ',70%,60%)');
    }
    return colores;
}

function cargarReporte() {
    $.post("reporteMembresia.php", { action: "cargar_reporte_membresia" })
        .done(function(r) {
            var res = JSON.parse(r);
            labels = res.labels;
            datos = res.data;
            dibujarGrafica();
            dibujarTabla();
        });
}

function dibujarGrafica() {
    if (labels.length === 0) {
        document.getElementById("graficaMembresia").insertAdjacentHTML("beforebegin", '<div class="alert alert-info">No hay datos</div>');
        return;
    }
    if (grafica) grafica.destroy();
    var ctx = document.getElementById('graficaMembresia').getContext('2d');
    grafica = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: datos,
                backgroundColor: generarColores(labels.length),
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
}

function dibujarTabla() {
    var container = document.getElementById("tablaMembresiasContainer");
    if (labels.length === 0) {
        container.innerHTML = '<div class="alert alert-info">No hay datos para mostrar en la tabla</div>';
        return;
    }
    var html = '<table class="table table-bordered table-striped">';
    html += '<thead class="thead-dark"><tr><th>Tipo Membresía</th><th>Cantidad</th></tr></thead><tbody>';
    for (var i = 0; i < labels.length; i++) {
        html += '<tr><td>' + labels[i] + '</td><td>' + datos[i] + '</td></tr>';
    }
    html += '</tbody></table>';
    container.innerHTML = html;
}

function exportarExcel() {
    var data = [["Tipo Membresia", "Cantidad"]];
    for (var i = 0; i < labels.length; i++) {
        data.push([labels[i], datos[i]]);
    }
    var wb = XLSX.utils.book_new();
    var ws = XLSX.utils.aoa_to_sheet(data);
    XLSX.utils.book_append_sheet(wb, ws, "Reporte");
    XLSX.writeFile(wb, "reporte_membresias.xlsx");
}

function volverMembresia() {
    window.location.href = "tiposMembresia.php";
}

$(document).ready(cargarReporte);
</script>

<?php include("../../template/bottom.php"); ?>