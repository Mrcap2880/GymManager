<?php
include("../../conn/conn.php");
include("../../conn/validaciones.php");

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'agregar_tipo_membresia') {
        ?>
        <div class="form-group"><label>Nombre</label><input type="text" class="form-control" id="nombre" maxlength="30" required></div>
        <div class="form-group"><label>Beneficios</label><textarea class="form-control" id="beneficios" rows="3" required></textarea></div>
        <div class="form-group"><label>Precio</label><input type="text" class="form-control" id="precio" required></div>
        <div class="form-group"><label>Duración en días</label><input type="number" class="form-control" id="duracionDias" required></div>
        <div class="form-group"><label>Días antes de recordatorio</label><input type="number" class="form-control" id="diasAntesRecordatorio" required></div>
        <button onclick="guardarTipoMembresia()" class="btn btn-primary">Enviar</button>
        <?php exit();
    }

    if ($action == 'editar_tipo_membresia') {
        $id = intval($_POST['param']);
        $stmt = $conn->prepare("SELECT * FROM ttiposmembresias WHERE idTipoMembresia = ? AND estado = 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) { echo "Tipo no encontrado"; exit(); }
        ?>
        <input type="hidden" id="editar_id" value="<?= $row['idTipoMembresia'] ?>">
        <div class="form-group"><label>Nombre</label><input type="text" class="form-control" id="editar_nombre" value="<?= htmlspecialchars($row['nombre']) ?>" required></div>
        <div class="form-group"><label>Beneficios</label><textarea class="form-control" id="editar_beneficios" rows="3" required><?= htmlspecialchars($row['beneficios']) ?></textarea></div>
        <div class="form-group"><label>Precio</label><input type="text" class="form-control" id="editar_precio" value="<?= $row['precio'] ?>" required></div>
        <div class="form-group"><label>Duración en días</label><input type="number" class="form-control" id="editar_duracionDias" value="<?= $row['duracionDias'] ?>" required></div>
        <div class="form-group"><label>Días antes recordatorio</label><input type="number" class="form-control" id="editar_diasAntesRecordatorio" value="<?= $row['diasAntesRecordatorio'] ?>" required></div>
        <button onclick="modificarTipoMembresia()" class="btn btn-primary">Modificar</button>
        <script>
        function modificarTipoMembresia() {
            $.post("tiposMembresia.php", {
                action: "modificar_tipo_membresia",
                id: $('#editar_id').val(),
                nombre: $('#editar_nombre').val(),
                beneficios: $('#editar_beneficios').val(),
                precio: $('#editar_precio').val(),
                duracionDias: $('#editar_duracionDias').val(),
                diasAntesRecordatorio: $('#editar_diasAntesRecordatorio').val()
            }).done(resp=>{if(resp.error) Swal.fire("Error",resp.error,"error");else{cargarTiposMembresia();$('#modal').modal('hide');}});
        }
        </script>
        <?php exit();
    }

    if ($action == 'eliminar_tipo_membresia') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE ttiposmembresias SET estado = 2 WHERE idTipoMembresia = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        exit();
    }

    if ($action == 'cargar_tipos_membresia') {
        $stmt = $conn->prepare("SELECT * FROM ttiposmembresias WHERE estado = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 0) { echo "<div class='text-center'>No hay tipos de membresía.</div>"; exit(); }
        ?>
        <button class="btn btn-sm btn-secondary" onclick="irReporte()">Reporte Membresia</button><br><br>
        <div class="table-responsive">
        <table class="table table-sm" id="tablaTiposMembresia">
            <thead>
                <th></th>
                <th>Nombre</th>
                <th>Beneficios</th>
                <th>Precio</th>
                <th>Duración (días)</th>
                <th>Recordatorio (días)</th>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <th>
                        <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="cargarModal('editar_tipo_membresia','Editar tipo',<?= $row['idTipoMembresia'] ?>,'md')"><i class="fa fa-pen"></i></button>
                        <button class="btn btn-sm btn-danger mb-1" onclick="eliminarTipoMembresia(<?= $row['idTipoMembresia'] ?>)"><i class="fa fa-trash"></i></button>
                    </th>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td class="truncate-beneficio" title="<?= htmlspecialchars($row['beneficios']) ?>">
                        <?= htmlspecialchars($row['beneficios']) ?>
                    </td>
                    <td><?= $row['precio'] ?></td>
                    <td><?= $row['duracionDias'] ?></td>
                    <td><?= $row['diasAntesRecordatorio'] ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        </div>
        <?php exit();
    }

    if ($action == 'guardar_tipo_membresia') {
        $nombre = $_POST['nombre'];
        $beneficios = $_POST['beneficios'];
        $precio = floatval($_POST['precio']);
        $duracionDias = intval($_POST['duracionDias']);
        $diasAntesRecordatorio = intval($_POST['diasAntesRecordatorio']);

        if (!validarTexto($nombre, 2, 30)) responderError("Nombre inválido.");
        if (!validarTexto($beneficios, 0, 500)) responderError("Beneficios inválidos.");
        if ($precio <= 0) responderError("Precio inválido.");
        if (!validarDuracionDias($duracionDias)) responderError("Duración inválida.");
        if (!validarDuracionDias($diasAntesRecordatorio)) responderError("Días recordatorio inválidos.");

        $stmt = $conn->prepare("INSERT INTO ttiposmembresias (nombre, beneficios, precio, duracionDias, diasAntesRecordatorio, estado) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssdii", $nombre, $beneficios, $precio, $duracionDias, $diasAntesRecordatorio);
        if (!$stmt->execute()) responderError("Error al guardar: " . $conn->error);
        responderExito();
    }

    if ($action == 'modificar_tipo_membresia') {
        $id = intval($_POST['id']);
        $nombre = $_POST['nombre'];
        $beneficios = $_POST['beneficios'];
        $precio = floatval($_POST['precio']);
        $duracionDias = intval($_POST['duracionDias']);
        $diasAntesRecordatorio = intval($_POST['diasAntesRecordatorio']);

        if (!validarTexto($nombre, 2, 30)) responderError("Nombre inválido.");
        if (!validarTexto($beneficios, 0, 500)) responderError("Beneficios inválidos.");
        if ($precio <= 0) responderError("Precio inválido.");
        if (!validarDuracionDias($duracionDias)) responderError("Duración inválida.");
        if (!validarDuracionDias($diasAntesRecordatorio)) responderError("Días recordatorio inválidos.");

        $stmt = $conn->prepare("UPDATE ttiposmembresias SET nombre=?, beneficios=?, precio=?, duracionDias=?, diasAntesRecordatorio=? WHERE idTipoMembresia=?");
        $stmt->bind_param("ssdiii", $nombre, $beneficios, $precio, $duracionDias, $diasAntesRecordatorio, $id);
        if (!$stmt->execute()) responderError("Error al modificar: " . $conn->error);
        responderExito();
    }
}
$titulo = "Tipos de membresía";
include("../../template/top.php");
?>

<style>
    
    .truncate-beneficio {
        max-width: 300px;          
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>

<div class="text-right"><button class="btn btn-sm btn-primary mb-3" onclick="cargarModal('agregar_tipo_membresia','Agregar tipo de membresía')"><i class="fa fa-plus"></i> Agregar tipo</button></div>
<div id="usuarios"></div>
<script>
function cargarTiposMembresia() {
    $.post("tiposMembresia.php", { action: "cargar_tipos_membresia" }).done(function(data) {
        $("#usuarios").html(data);
        if ($('#tablaTiposMembresia').length) {
            inicializarDataTable('tablaTiposMembresia');
        }
    });
}
function guardarTipoMembresia() {
    $.post("tiposMembresia.php", { action: "guardar_tipo_membresia", nombre:$('#nombre').val(), beneficios:$('#beneficios').val(), precio:$('#precio').val(), duracionDias:$('#duracionDias').val(), diasAntesRecordatorio:$('#diasAntesRecordatorio').val() }).done(resp=>{if(resp.error)Swal.fire("Error",resp.error,"error");else{cargarTiposMembresia();$('#modal').modal('hide');}});
}
function eliminarTipoMembresia(id) {
    Swal.fire({ title:"¿Estás seguro?", text:"Eliminar tipo membresía", icon:"warning", showCancelButton:true, confirmButtonColor:"#3085d6", cancelButtonColor:"#d33", confirmButtonText:"Si, eliminalo" }).then(result=>{if(result.isConfirmed)$.post("tiposMembresia.php",{action:"eliminar_tipo_membresia",id:id}).done(()=>cargarTiposMembresia());});
}
function irReporte() { window.location.href="reporteMembresia.php"; }
cargarTiposMembresia();
</script>
<?php include("../../template/bottom.php"); ?>