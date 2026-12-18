<?php
date_default_timezone_set('America/Mexico_City');

include("../../conn/conn.php");
include("../../conn/validaciones.php");

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // NUEVA ACCIÓN: búsqueda de clientes para autocompletar
    if ($action == 'buscar_clientes') {
        $search = trim($_POST['q'] ?? '');
        if (strlen($search) < 2) {
            echo json_encode([]);
            exit();
        }

        $sql = "SELECT c.idCliente, p.cedula, p.nombre, p.apellidos
                FROM tclientes c
                INNER JOIN tpersonas p ON c.idPersona = p.idPersona
                WHERE c.estado = 1
                AND (p.cedula LIKE ? OR p.nombre LIKE ? OR p.apellidos LIKE ?)
                ORDER BY p.apellidos, p.nombre
                LIMIT 10";
        $stmt = $conn->prepare($sql);
        $like = "%$search%";
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
        $clientes = [];
        while ($row = $result->fetch_assoc()) {
            $clientes[] = [
                'id' => $row['idCliente'],
                'text' => $row['cedula'] . ' - ' . $row['nombre'] . ' ' . $row['apellidos']
            ];
        }
        echo json_encode($clientes);
        exit();
    }

    if ($action == "agregar_membresia") {
        $tipos = $conn->query("SELECT idTipoMembresia, nombre, duracionDias FROM ttiposmembresias WHERE estado = 1");
        $tiposArray = [];
        while ($t = $tipos->fetch_assoc()) $tiposArray[] = $t;
        ?>
        <div class="form-group">
            <label>Buscar cliente</label>
            <input type="text" id="cliente_search" class="form-control" placeholder="Escriba cédula, nombre o apellido" autocomplete="off">
            <input type="hidden" id="idCliente" value="">
            <div id="search_results" class="list-group mt-1" style="position: relative; z-index: 1000;"></div>
            <small class="form-text text-muted">Escriba al menos 2 caracteres para buscar.</small>
        </div>
        <div class="form-group">
            <label>Tipo membresía</label>
            <select id="idTipoMembresia" class="form-control">
                <?php foreach($tiposArray as $t): ?>
                    <option value="<?= $t['idTipoMembresia'] ?>" data-duracion="<?= $t['duracionDias'] ?>"><?= htmlspecialchars($t['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Fecha inicio</label>
            <input type="date" id="fechaInicio" class="form-control">
        </div>
        <div class="form-group">
            <label>Fecha vencimiento</label>
            <input type="date" id="fechaVencimiento" class="form-control" readonly>
        </div>
        <button class="btn btn-primary" onclick="guardarMembresia()">Guardar</button>
        <script>
            let searchTimeout;
            $('#cliente_search').on('keyup', function() {
                clearTimeout(searchTimeout);
                let query = $(this).val().trim();
                if (query.length < 2) {
                    $('#search_results').empty();
                    return;
                }
                searchTimeout = setTimeout(function() {
                    $.post('usuariosPorMembresia.php', { action: 'buscar_clientes', q: query }, function(data) {
                        let html = '';
                        if (data.length === 0) {
                            html = '<div class="list-group-item">No se encontraron clientes disponibles</div>';
                        } else {
                            $.each(data, function(i, c) {
                                html += '<a href="#" class="list-group-item list-group-item-action" data-id="' + c.id + '">' + escapeHtml(c.text) + '</a>';
                            });
                        }
                        $('#search_results').html(html);
                        $('.list-group-item-action').on('click', function(e) {
                            e.preventDefault();
                            let id = $(this).data('id');
                            let text = $(this).text();
                            $('#idCliente').val(id);
                            $('#cliente_search').val(text);
                            $('#search_results').empty();
                        });
                    }, 'json');
                }, 300);
            });
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#cliente_search, #search_results').length) {
                    $('#search_results').empty();
                }
            });
            function escapeHtml(str) {
                return str.replace(/[&<>]/g, function(m) {
                    if (m === '&') return '&amp;';
                    if (m === '<') return '&lt;';
                    if (m === '>') return '&gt;';
                    return m;
                });
            }
            function calcularFechaVencimiento() {
                const fechaInicio = document.getElementById('fechaInicio').value;
                const select = document.getElementById('idTipoMembresia');
                const duracion = parseInt(select.options[select.selectedIndex].getAttribute('data-duracion'));
                if(fechaInicio && duracion){
                    const fecha = new Date(fechaInicio);
                    fecha.setDate(fecha.getDate() + duracion);
                    const y = fecha.getFullYear(), m = String(fecha.getMonth()+1).padStart(2,'0'), d = String(fecha.getDate()).padStart(2,'0');
                    document.getElementById('fechaVencimiento').value = `${y}-${m}-${d}`;
                } else document.getElementById('fechaVencimiento').value = '';
            }
            document.getElementById('idTipoMembresia').addEventListener('change', calcularFechaVencimiento);
            document.getElementById('fechaInicio').addEventListener('change', calcularFechaVencimiento);
        </script>
        <?php exit();
    }

    if ($action == "editar_membresia") {
        $id = intval($_POST['param']);
        $stmt = $conn->prepare("SELECT * FROM tmembresias WHERE idMembresia = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $m = $stmt->get_result()->fetch_assoc();
        if(!$m){ echo "No encontrada"; exit(); }
        $clienteStmt = $conn->prepare("SELECT p.nombre, p.apellidos FROM tclientes c INNER JOIN tpersonas p ON c.idPersona = p.idPersona WHERE c.idCliente = ?");
        $clienteStmt->bind_param("i", $m['idCliente']);
        $clienteStmt->execute();
        $clienteActual = $clienteStmt->get_result()->fetch_assoc();
        $tipos = $conn->query("SELECT idTipoMembresia, nombre FROM ttiposmembresias WHERE estado = 1");
        ?>
        <input type="hidden" id="idMembresia" value="<?=$m['idMembresia']?>">
        <div class="form-group"><label>Cliente</label><input type="text" class="form-control" value="<?=htmlspecialchars($clienteActual['nombre'].' '.$clienteActual['apellidos'])?>" readonly></div>
        <div class="form-group"><label>Tipo membresía</label><select id="idTipoMembresia" class="form-control"><?php while($t=$tipos->fetch_assoc()){?><option value="<?=$t['idTipoMembresia']?>" <?=($t['idTipoMembresia']==$m['idTipoMembresia'])?'selected':''?>><?=htmlspecialchars($t['nombre'])?></option><?php }?></select></div>
        <div class="form-group"><label>Fecha inicio</label><input type="date" id="fechaInicio" class="form-control" value="<?=$m['fechaInicio']?>"></div>
        <div class="form-group"><label>Fecha vencimiento</label><input type="date" id="fechaVencimiento" class="form-control" value="<?=$m['fechaVencimiento']?>"></div>
        <button class="btn btn-primary" onclick="actualizarMembresia()">Actualizar</button>
        <?php exit();
    }

    if ($action == "actualizar_membresia") {
        $idMembresia = intval($_POST['idMembresia']);
        $idTipo = intval($_POST['idTipoMembresia']);
        $fechaInicio = $_POST['fechaInicio'];
        $fechaVencimiento = $_POST['fechaVencimiento'];

        if(!validarFecha($fechaInicio)) responderError("Fecha inicio inválida");
        if(!validarFecha($fechaVencimiento)) responderError("Fecha vencimiento inválida");

        $stmt = $conn->prepare("UPDATE tmembresias SET idTipoMembresia=?, fechaInicio=?, fechaVencimiento=? WHERE idMembresia=?");
        $stmt->bind_param("issi", $idTipo, $fechaInicio, $fechaVencimiento, $idMembresia);
        if(!$stmt->execute()) responderError("Error al actualizar: ".$conn->error);
        responderExito();
    }

    if ($action == "eliminar_membresia") {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE tmembresias SET estado = 2 WHERE idMembresia = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        exit();
    }

    if ($action == "guardar_membresia") {
        $idCliente = intval($_POST['idCliente']);
        $idTipoMembresia = intval($_POST['idTipoMembresia']);
        $fechaInicio = $_POST['fechaInicio'];

        if (!validarFecha($fechaInicio)) responderError("Fecha inválida");
        $hoyObj = new DateTime('today');
        $fechaObj = new DateTime($fechaInicio);
        if ($fechaObj < $hoyObj) responderError("fecha_pasada");

        $stmt = $conn->prepare("SELECT duracionDias FROM ttiposmembresias WHERE idTipoMembresia = ? AND estado = 1");
        $stmt->bind_param("i", $idTipoMembresia);
        $stmt->execute();
        $tipo = $stmt->get_result()->fetch_assoc();
        if (!$tipo) responderError("Tipo de membresía no válido");
        $duracionDias = $tipo['duracionDias'];
        $fechaVencimiento = date('Y-m-d', strtotime($fechaInicio . " + " . ($duracionDias - 1) . " days"));

        $stmt = $conn->prepare("SELECT * FROM tmembresias WHERE idCliente = ? AND estado = 1 AND (? <= fechaVencimiento AND ? >= fechaInicio)");
        $stmt->bind_param("iss", $idCliente, $fechaInicio, $fechaVencimiento);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) responderError("existe");

        $stmt = $conn->prepare("INSERT INTO tmembresias (idCliente, idTipoMembresia, fechaInicio, fechaVencimiento, estado) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("iiss", $idCliente, $idTipoMembresia, $fechaInicio, $fechaVencimiento);
        if (!$stmt->execute()) responderError("Error al guardar: " . $conn->error);
        responderExito();
    }
}
$titulo = "Membresia de usuarios";
include("../../template/top.php");
?>
<button class="btn btn-primary mb-3" onclick="cargarModal('agregar_membresia','Agregar membresía','','md')">Agregar Membresía</button>
<div id="tabla">
<?php
$sql = "SELECT m.*, p.nombre, p.apellidos, t.nombre as tipo FROM tmembresias m INNER JOIN tclientes c ON m.idCliente = c.idCliente INNER JOIN tpersonas p ON c.idPersona = p.idPersona INNER JOIN ttiposmembresias t ON m.idTipoMembresia = t.idTipoMembresia WHERE m.estado = 1";
$query = mysqli_query($conn, $sql);
?>
<div class="table-responsive">
<table class="table table-sm" id="tablaMembresias">
    <thead>
        <th></th>
        <th>Cliente</th>
        <th>Membresía</th>
        <th>Inicio</th>
        <th>Vencimiento</th>
    </thead>
    <tbody>
        <?php while($row=mysqli_fetch_assoc($query)){ ?>
        <tr>
            <td>
                <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="editarMembresia(<?=$row['idMembresia']?>)"><i class="fa fa-pen"></i></button>
                <button class="btn btn-sm btn-danger mb-1" onclick="eliminarMembresia(<?=$row['idMembresia']?>)"><i class="fa fa-trash"></i></button>
            </td>
            <td><?=htmlspecialchars($row['nombre'].' '.$row['apellidos'])?></td>
            <td><?=htmlspecialchars($row['tipo'])?></td>
            <td><?=$row['fechaInicio']?></td>
            <td><?=$row['fechaVencimiento']?></td>
        </tr>
        <?php } ?>
    </tbody>
</table>
</div>
</div>
<script>
function guardarMembresia() {
    let hoy = new Date();
    let año = hoy.getFullYear();
    let mes = String(hoy.getMonth() + 1).padStart(2, '0');
    let dia = String(hoy.getDate()).padStart(2, '0');
    let fechaActual = `${año}-${mes}-${dia}`;

    let fechaInicio = $("#fechaInicio").val();
    if (!fechaInicio) {
        $("#fechaInicio").val(fechaActual);
        fechaInicio = fechaActual;
    }

    let idCliente = $("#idCliente").val();
    if (!idCliente) {
        Swal.fire("Error", "Debe seleccionar un cliente válido", "error");
        return;
    }

    $.post("usuariosPorMembresia.php", {
        action: "guardar_membresia",
        idCliente: idCliente,
        idTipoMembresia: $("#idTipoMembresia").val(),
        fechaInicio: fechaInicio
    })
    .done(resp => {
        if (resp.error) {
            if (resp.error === "fecha_pasada") {
                Swal.fire("Error", "La fecha de inicio no puede ser anterior a hoy", "error");
            } else if (resp.error === "existe") {
                Swal.fire("Error", "El cliente ya tiene una membresía en ese rango de fechas", "error");
            } else {
                Swal.fire("Error", resp.error, "error");
            }
        } else {
            Swal.fire("Correcto", "Membresía creada correctamente", "success")
                .then(() => {
                    $('#modal').modal('hide');
                    location.reload();
                });
        }
    })
    .fail(() => {
        Swal.fire("Error", "Error de comunicación con el servidor", "error");
    });
}

function eliminarMembresia(id) {
    Swal.fire({
        title: "¿Estás seguro?",
        text: "Esta acción eliminará la membresía",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Sí, eliminar"
    }).then((result) => {
        if (result.isConfirmed) {
            $.post("usuariosPorMembresia.php", { action: "eliminar_membresia", id: id })
                .done(() => location.reload());
        }
    });
}

function editarMembresia(id) {
    cargarModal("editar_membresia", "Editar membresía", id, "md");
}

function actualizarMembresia() {
    $.post("usuariosPorMembresia.php", {
        action: "actualizar_membresia",
        idMembresia: $("#idMembresia").val(),
        idTipoMembresia: $("#idTipoMembresia").val(),
        fechaInicio: $("#fechaInicio").val(),
        fechaVencimiento: $("#fechaVencimiento").val()
    }).done(resp => {
        if (resp.error) Swal.fire("Error", resp.error, "error");
        else {
            $('#modal').modal('hide');
            location.reload();
        }
    });
}

// Inicializar DataTable después de que la página cargue
$(document).ready(function() {
    if ($('#tablaMembresias').length) {
        inicializarDataTable('tablaMembresias');
    }
});
</script>
<?php include("../../template/bottom.php"); ?>