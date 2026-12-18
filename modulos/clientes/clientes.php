<?php
include("../../conn/conn.php");
include("../../conn/validaciones.php");

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // NUEVA ACCIÓN: búsqueda de personas para autocompletar
    if ($action == 'buscar_personas') {
        $search = trim($_POST['q'] ?? '');
        if (strlen($search) < 2) {
            echo json_encode([]);
            exit();
        }

        $sql = "SELECT idPersona, cedula, nombre, apellidos
                FROM tpersonas
                WHERE estado = 1
                AND (cedula LIKE ? OR nombre LIKE ? OR apellidos LIKE ?)
                AND idPersona NOT IN (SELECT idPersona FROM tclientes WHERE estado = 1)
                AND idPersona NOT IN (SELECT idPersona FROM tusuarios WHERE rol = 'cliente' AND estado = 1)
                ORDER BY apellidos, nombre
                LIMIT 10";
        $stmt = $conn->prepare($sql);
        $like = "%$search%";
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
        $personas = [];
        while ($row = $result->fetch_assoc()) {
            $personas[] = [
                'id' => $row['idPersona'],
                'text' => $row['cedula'] . ' - ' . $row['nombre'] . ' ' . $row['apellidos']
            ];
        }
        echo json_encode($personas);
        exit();
    }

    if ($action == 'editar_cliente') {
        $id = intval($_POST['param']);
        $stmt = $conn->prepare("SELECT u.idUsuario, u.nombreUsuario, p.idPersona, p.cedula, p.nombre, p.apellidos, p.telefono, p.correo, p.direccion, p.fechaNacimiento, p.genero
                                FROM tusuarios u
                                INNER JOIN tpersonas p ON u.idPersona = p.idPersona
                                INNER JOIN tclientes c ON u.idUsuario = c.idUsuario
                                WHERE u.idUsuario = ? AND u.rol = 'cliente' AND u.estado = 1 AND c.estado = 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        if (!$row) { echo "Cliente no encontrado"; exit(); }
        ?>
        <input type="hidden" id="editar_id" value="<?= $row['idUsuario'] ?>">
        <input type="hidden" id="editar_idPersona" value="<?= htmlspecialchars($row['idPersona']) ?>">
        <div class="form-group"><label>Identificación</label><input type="text" class="form-control" id="editar_identificacion" value="<?= htmlspecialchars($row['cedula']) ?>" required></div>
        <div class="form-group"><label>Nombre</label><input type="text" class="form-control" id="editar_nombre" value="<?= htmlspecialchars($row['nombre']) ?>" required></div>
        <div class="form-group"><label>Apellidos</label><input type="text" class="form-control" id="editar_apellidos" value="<?= htmlspecialchars($row['apellidos']) ?>" required></div>
        <div class="form-group"><label>Teléfono</label><input type="text" class="form-control" id="editar_telefono" value="<?= htmlspecialchars($row['telefono']) ?>" required></div>
        <div class="form-group"><label>Email</label><input type="email" class="form-control" id="editar_email" value="<?= htmlspecialchars($row['correo']) ?>" required></div>
        <div class="form-group"><label>Usuario</label><input type="text" class="form-control" id="editar_usuario" value="<?= htmlspecialchars($row['nombreUsuario']) ?>" required></div>
        <div class="form-group"><label>Género</label><select class="form-control" id="editar_genero" required><option value="M" <?= ($row['genero']=='M')?'selected':'' ?>>Masculino</option><option value="F" <?= ($row['genero']=='F')?'selected':'' ?>>Femenino</option></select></div>
        <div class="form-group"><label>Dirección</label><textarea class="form-control" id="editar_direccion"><?= htmlspecialchars($row['direccion']) ?></textarea></div>
        <div class="form-group"><label>Fecha de Nacimiento</label><input type="date" class="form-control" id="editar_fechaNac" value="<?= $row['fechaNacimiento'] ?>" required></div>
        <button onclick="modificarCliente()" class="btn btn-primary">Modificar</button>
        <script>
        function modificarCliente() {
            $.post("clientes.php", {
                action: "modificar_cliente",
                id: $('#editar_id').val(),
                identificacion: $('#editar_identificacion').val(),
                nombre: $('#editar_nombre').val(),
                apellidos: $('#editar_apellidos').val(),
                telefono: $('#editar_telefono').val(),
                email: $('#editar_email').val(),
                usuario: $('#editar_usuario').val(),
                direccion: $('#editar_direccion').val(),
                fechaNac: $('#editar_fechaNac').val(),
                genero: $('#editar_genero').val()
            }).done(function(resp) {
                if (resp.error) Swal.fire("Error", resp.error, "error");
                else { cargarClientes(); $('#modal').modal('hide'); }
            }).fail(()=>Swal.fire("Error", "Error de comunicación", "error"));
        }
        </script>
        <?php exit();
    }

    if ($action == 'eliminar_cliente') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE tusuarios SET estado = 2 WHERE idUsuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt2 = $conn->prepare("UPDATE tclientes SET estado = 2 WHERE idUsuario = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        exit();
    }

    if ($action == 'cargar_clientes') {
        $stmt = $conn->prepare("SELECT u.idUsuario, p.cedula, p.nombre, p.apellidos, p.telefono, p.correo
                                FROM tusuarios u
                                INNER JOIN tpersonas p ON u.idPersona = p.idPersona
                                INNER JOIN tclientes c ON u.idUsuario = c.idUsuario
                                WHERE u.rol = 'cliente' AND u.estado = 1 AND c.estado = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        ?>
       <div class="table-responsive">
        <table class="table table-sm" id="tablaClientes">
            <thead>
                <th>Acciones</th>
                <th>Identificación</th>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Email</th>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <th>
                        <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="cargarModal('editar_cliente','Editar cliente',<?= $row['idUsuario'] ?>,'md')"><i class="fa fa-pen"></i></button>
                        <button class="btn btn-sm btn-danger mb-1" onclick="eliminarCliente(<?= $row['idUsuario'] ?>)"><i class="fa fa-trash"></i></button>
                    </th>
                    <td><?= htmlspecialchars($row['cedula']) ?></td>
                    <td><?= htmlspecialchars($row['nombre'].' '.$row['apellidos']) ?></td>
                    <td><?= htmlspecialchars($row['telefono']) ?></td>
                    <td><?= htmlspecialchars($row['correo']) ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        </div>
        <?php exit();
    }

    if ($action == 'modificar_cliente') {
        $id = intval($_POST['id']);
        $identificacion = $_POST['identificacion'];
        $nombre = $_POST['nombre'];
        $apellidos = $_POST['apellidos'];
        $telefono = $_POST['telefono'];
        $email = $_POST['email'];
        $usuario = $_POST['usuario'];
        $direccion = $_POST['direccion'];
        $fechaNac = $_POST['fechaNac'];
        $genero = $_POST['genero'];

        if (!validarCedula($identificacion)) responderError("Identificación inválida.");
        if (!validarTexto($nombre, 2, 25)) responderError("Nombre inválido.");
        if (!validarTexto($apellidos, 2, 75)) responderError("Apellidos inválidos.");
        if (!validarTelefono($telefono)) responderError("Teléfono inválido.");
        if (!validarEmail($email)) responderError("Email inválido.");
        if (!validarTexto($usuario, 3, 15)) responderError("Usuario inválido.");
        if (!validarFecha($fechaNac)) responderError("Fecha de nacimiento inválida.");
        if (!validarGenero($genero)) responderError("Género inválido.");

        $stmt = $conn->prepare("SELECT idPersona FROM tusuarios WHERE idUsuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) responderError("Usuario no encontrado.");
        $idPersona = $row['idPersona'];

        $stmt = $conn->prepare("UPDATE tpersonas SET cedula=?, nombre=?, apellidos=?, telefono=?, correo=?, direccion=?, fechaNacimiento=?, genero=? WHERE idPersona=?");
        $stmt->bind_param("sssssssss", $identificacion, $nombre, $apellidos, $telefono, $email, $direccion, $fechaNac, $genero, $idPersona);
        if (!$stmt->execute()) responderError("Error al actualizar persona: " . $conn->error);

        $stmt = $conn->prepare("UPDATE tusuarios SET nombreUsuario=? WHERE idUsuario=?");
        $stmt->bind_param("si", $usuario, $id);
        if (!$stmt->execute()) responderError("Error al actualizar usuario: " . $conn->error);

        responderExito();
    }

    if ($action == 'form_agregar_cliente') {
        ?>
        <div class="form-group">
            <label>Buscar persona</label>
            <input type="text" id="persona_search" class="form-control" placeholder="Escriba cédula, nombre o apellido" autocomplete="off">
            <input type="hidden" id="persona_id" value="">
            <div id="search_results" class="list-group mt-1" style="position: relative; z-index: 1000;"></div>
            <small class="form-text text-muted">Escriba al menos 2 caracteres para buscar.</small>
        </div>
        <div class="form-group">
            <label>Nombre de usuario</label>
            <input type="text" id="username" class="form-control" maxlength="20" required>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" id="password" class="form-control" minlength="4" required>
        </div>
        <button onclick="guardarNuevoCliente()" class="btn btn-primary">Asignar como cliente</button>
        <script>
        let searchTimeout;
        $('#persona_search').on('keyup', function() {
            clearTimeout(searchTimeout);
            let query = $(this).val().trim();
            if (query.length < 2) {
                $('#search_results').empty();
                return;
            }
            searchTimeout = setTimeout(function() {
                $.post('clientes.php', { action: 'buscar_personas', q: query }, function(data) {
                    let html = '';
                    if (data.length === 0) {
                        html = '<div class="list-group-item">No se encontraron personas disponibles</div>';
                    } else {
                        $.each(data, function(i, p) {
                            html += '<a href="#" class="list-group-item list-group-item-action" data-id="' + p.id + '">' + escapeHtml(p.text) + '</a>';
                        });
                    }
                    $('#search_results').html(html);
                    $('.list-group-item-action').on('click', function(e) {
                        e.preventDefault();
                        let id = $(this).data('id');
                        let text = $(this).text();
                        $('#persona_id').val(id);
                        $('#persona_search').val(text);
                        $('#search_results').empty();
                    });
                }, 'json');
            }, 300);
        });
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#persona_search, #search_results').length) {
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
        function guardarNuevoCliente() {
            var personaId = $('#persona_id').val();
            var username = $('#username').val();
            var password = $('#password').val();
            if (!personaId) {
                Swal.fire("Error", "Debe seleccionar una persona válida", "error");
                return;
            }
            if (!username || !password) {
                Swal.fire("Error", "Complete todos los campos requeridos", "error");
                return;
            }
            $.post("clientes.php", {
                action: "agregar_cliente",
                idPersona: personaId,
                nombreUsuario: username,
                contrasena: password
            }).done(function(resp) {
                if (resp.error) Swal.fire("Error", resp.error, "error");
                else {
                    Swal.fire("Éxito", "Cliente asignado correctamente", "success");
                    cargarClientes();
                    $('#modal').modal('hide');
                }
            }).fail(function() {
                Swal.fire("Error", "Error de comunicación", "error");
            });
        }
        </script>
        <?php exit();
    }

    if ($action == 'agregar_cliente') {
        $idPersona = intval($_POST['idPersona']);
        $nombreUsuario = trim($_POST['nombreUsuario']);
        $contrasena = $_POST['contrasena'];

        if (!validarTexto($nombreUsuario, 3, 15)) responderError("Nombre de usuario inválido.");
        if (strlen($contrasena) < 4) responderError("La contraseña debe tener al menos 4 caracteres.");

        $check = $conn->prepare("SELECT idPersona FROM tclientes WHERE idPersona = ? AND estado = 1");
        $check->bind_param("i", $idPersona);
        $check->execute();
        if ($check->get_result()->num_rows > 0) responderError("La persona ya es cliente.");

        $check2 = $conn->prepare("SELECT idPersona FROM tusuarios WHERE idPersona = ? AND rol = 'cliente' AND estado = 1");
        $check2->bind_param("i", $idPersona);
        $check2->execute();
        if ($check2->get_result()->num_rows > 0) responderError("La persona ya tiene una cuenta de cliente activa.");

        $checkUser = $conn->prepare("SELECT idUsuario FROM tusuarios WHERE nombreUsuario = ?");
        $checkUser->bind_param("s", $nombreUsuario);
        $checkUser->execute();
        if ($checkUser->get_result()->num_rows > 0) responderError("El nombre de usuario ya existe.");

        $password_hash = password_hash($contrasena, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO tusuarios (idPersona, nombreUsuario, contrasena_hash, rol, estado) VALUES (?, ?, ?, 'cliente', 1)");
        $stmt->bind_param("iss", $idPersona, $nombreUsuario, $password_hash);
        if (!$stmt->execute()) responderError("Error al crear usuario: " . $conn->error);
        $idUsuario = $stmt->insert_id;

        $stmt2 = $conn->prepare("INSERT INTO tclientes (idPersona, idUsuario, estado) VALUES (?, ?, 1)");
        $stmt2->bind_param("ii", $idPersona, $idUsuario);
        if (!$stmt2->execute()) responderError("Error al registrar cliente: " . $conn->error);

        responderExito();
    }
}
$titulo = "Clientes";
include("../../template/top.php");
?>
<div class="text-right">
    <button class="btn btn-sm btn-primary mb-3" onclick="cargarModal('form_agregar_cliente', 'Agregar cliente', null, 'md')">
        <i class="fa fa-plus"></i> Agregar cliente
    </button>
</div>
<div id="usuarios"></div>
<script>
function cargarClientes() {
    $.post("clientes.php", { action: "cargar_clientes" }).done(function(data) {
        $("#usuarios").html(data);
        inicializarDataTable('tablaClientes');
    });
}
function eliminarCliente(id) {
    Swal.fire({ title: "¿Estás seguro(a)?", text: "Vas a eliminar un cliente", icon: "warning", showCancelButton: true, confirmButtonColor: "#3085d6", cancelButtonColor: "#d33", confirmButtonText: "Si, eliminalo" }).then(result=>{if(result.isConfirmed)$.post("clientes.php",{action:"eliminar_cliente",id:id}).done(()=>cargarClientes());});
}
cargarClientes();
</script>
<?php include("../../template/bottom.php"); ?>