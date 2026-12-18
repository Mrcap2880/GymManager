<?php
include("../../conn/conn.php");
include("../../conn/validaciones.php");

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action == 'agregar_usuario') {
        ?>
        <div class="form-group"><label>Identificación</label><input type="text" class="form-control" id="identificacion" maxlength="20" required></div>
        <div class="form-group"><label>Nombre</label><input type="text" class="form-control" id="nombre" maxlength="25" required></div>
        <div class="form-group"><label>Apellidos</label><input type="text" class="form-control" id="apellidos" maxlength="75" required></div>
        <div class="form-group"><label>Teléfono</label><input type="text" class="form-control" id="telefono" maxlength="20" required></div>
        <div class="form-group"><label>Email</label><input type="email" class="form-control" id="email" maxlength="100" required></div>
        <div class="form-group"><label>Usuario</label><input type="text" class="form-control" id="usuario" maxlength="15" required></div>
        <div class="form-group"><label>Contraseña</label><input type="password" class="form-control" id="password" maxlength="270" required ></div>
        <div class="form-group">
            <label>Rol</label>
            <select class="form-control" id="rol" required onchange="toggleEspecialidad(this)">
                <option value="cliente">Cliente</option>
                <option value="entrenador">Entrenador</option>
                <option value="administrador">Administrador</option>
            </select>
        </div>
        <div class="form-group" id="especialidadGroup" style="display: none;">
            <label>Especialidad </label>
            <input type="text" class="form-control" id="especialidad" maxlength="50">
        </div>
        <div class="form-group"><label>Dirección</label><textarea class="form-control" id="direccion" rows="3" required></textarea></div>
        <div class="form-group"><label>Fecha de Nacimiento</label><input type="date" class="form-control" id="fechaNac" required></div>
        <div class="form-group"><label>Género</label><select class="form-control" id="genero" required><option value="M">Masculino</option><option value="F">Femenino</option></select></div>
        <button onclick="guardarUsuario()" class="btn btn-primary">Enviar</button>

        <script>
            window.toggleEspecialidad = function(select) {
                const group = document.getElementById('especialidadGroup');
                const especialidadInput = document.getElementById('especialidad');
                if (select.value === 'entrenador') {
                    group.style.display = 'block';
                    especialidadInput.required = true;
                } else {
                    group.style.display = 'none';
                    especialidadInput.required = false;
                    especialidadInput.value = '';
                }
            };
            document.addEventListener('DOMContentLoaded', function() {
                const select = document.getElementById('rol');
                if (select) window.toggleEspecialidad(select);
            });
        </script>
        <?php
        exit();
    }

    if ($action == 'editar_usuario') {
        $id = intval($_POST['param']);
        $stmt = $conn->prepare("SELECT u.idUsuario, u.nombreUsuario, u.rol, p.idPersona, p.cedula, p.nombre, p.apellidos, p.telefono, p.correo, p.direccion, p.fechaNacimiento, p.genero
                                FROM tusuarios u
                                INNER JOIN tpersonas p ON u.idPersona = p.idPersona
                                WHERE u.idUsuario = ? AND u.estado = 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) { echo "Usuario no encontrado"; exit(); }
        $especialidad = '';
        if ($row['rol'] == 'entrenador') {
            $stmtEsp = $conn->prepare("SELECT especialidad FROM tentrenadores WHERE idPersona = ?");
            $stmtEsp->bind_param("i", $row['idPersona']);
            $stmtEsp->execute();
            $esp = $stmtEsp->get_result()->fetch_assoc();
            if ($esp) $especialidad = $esp['especialidad'];
        }
        ?>
        <input type="hidden" id="editar_id" value="<?= $row['idUsuario'] ?>">
        <input type="hidden" id="editar_idPersona" value="<?= htmlspecialchars($row['idPersona']) ?>">
        <div class="form-group"><label>Identificación</label><input type="text" class="form-control" id="editar_identificacion" value="<?= htmlspecialchars($row['cedula']) ?>" required></div>
        <div class="form-group"><label>Nombre</label><input type="text" class="form-control" id="editar_nombre" value="<?= htmlspecialchars($row['nombre']) ?>" required></div>
        <div class="form-group"><label>Apellidos</label><input type="text" class="form-control" id="editar_apellidos" value="<?= htmlspecialchars($row['apellidos']) ?>" required></div>
        <div class="form-group"><label>Teléfono</label><input type="text" class="form-control" id="editar_telefono" value="<?= htmlspecialchars($row['telefono']) ?>" required></div>
        <div class="form-group"><label>Email</label><input type="email" class="form-control" id="editar_email" value="<?= htmlspecialchars($row['correo']) ?>" required></div>
        <div class="form-group"><label>Usuario</label><input type="text" class="form-control" id="editar_usuario" value="<?= htmlspecialchars($row['nombreUsuario']) ?>" required></div>
        <div class="form-group"><label>Contraseña (dejar vacío para no cambiar)</label><input type="password" class="form-control" id="editar_password" maxlength="270"></div>
        <div class="form-group"><label>Rol</label><input type="text" class="form-control" value="<?= htmlspecialchars($row['rol']) ?>" readonly></div>
        <div class="form-group"><label>Género</label><select class="form-control" id="editar_genero" required><option value="M" <?= ($row['genero']=='M')?'selected':'' ?>>Masculino</option><option value="F" <?= ($row['genero']=='F')?'selected':'' ?>>Femenino</option></select></div>
        <?php if ($row['rol'] == 'entrenador') { ?>
        <div class="form-group"><label>Especialidad</label><input type="text" class="form-control" id="editar_especialidad" value="<?= htmlspecialchars($especialidad) ?>"></div>
        <?php } ?>
        <div class="form-group"><label>Dirección</label><textarea class="form-control" id="editar_direccion" rows="3" required><?= htmlspecialchars($row['direccion']) ?></textarea></div>
        <div class="form-group"><label>Fecha de Nacimiento</label><input type="date" class="form-control" id="editar_fechaNac" value="<?= $row['fechaNacimiento'] ?>" required></div>
        <button onclick="modificarUsuario()" class="btn btn-primary">Modificar</button>
        <script>
        function modificarUsuario() {
            $.post("usuarios.php", {
                action: "modificar_usuario",
                id: $('#editar_id').val(),
                identificacion: $('#editar_identificacion').val(),
                nombre: $('#editar_nombre').val(),
                apellidos: $('#editar_apellidos').val(),
                telefono: $('#editar_telefono').val(),
                email: $('#editar_email').val(),
                usuario: $('#editar_usuario').val(),
                password: $('#editar_password').val(),
                direccion: $('#editar_direccion').val(),
                fNac: $('#editar_fechaNac').val(),
                genero: $('#editar_genero').val(),
                especialidad: $('#editar_especialidad').val()
            }).done(resp=>{if(resp.error) Swal.fire("Error",resp.error,"error"); else { cargarUsuarios(); $('#modal').modal('hide'); }});
        }
        </script>
        <?php exit();
    }

    if ($action == 'eliminar_usuario') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("SELECT rol, idPersona FROM tusuarios WHERE idUsuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $rol = $row['rol'];
        $idPersona = $row['idPersona'];

        $stmt = $conn->prepare("UPDATE tusuarios SET estado = 2 WHERE idUsuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($rol == 'cliente') {
            $stmt2 = $conn->prepare("UPDATE tclientes SET estado = 2 WHERE idUsuario = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
        } elseif ($rol == 'entrenador') {
            $stmt2 = $conn->prepare("UPDATE tentrenadores SET estado = 2 WHERE idPersona = ?");
            $stmt2->bind_param("i", $idPersona);
            $stmt2->execute();
        }
        exit();
    }

    if ($action == 'cargar_usuarios') {
        $stmt = $conn->prepare("SELECT u.idUsuario, u.nombreUsuario, u.rol, p.cedula, p.nombre, p.apellidos, p.telefono, p.correo
                                FROM tusuarios u
                                INNER JOIN tpersonas p ON u.idPersona = p.idPersona
                                WHERE u.estado = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 0) { echo "<div class='text-center'>No hay usuarios.</div>"; exit(); }
        ?>
        <div class="table-responsive">
        <table class="table table-sm" id="tablaUsuarios">
            <thead>
                <th></th>
                <th>Identificación</th>
                <th>Nombre</th>
                <th>Usuario</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Rol</th>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <th>
                        <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="cargarModal('editar_usuario','Editar usuario',<?= $row['idUsuario'] ?>,'md')"><i class="fa fa-pen"></i></button>
                        <button class="btn btn-sm btn-danger mr-1 mb-1" onclick="eliminarUsuario(<?= $row['idUsuario'] ?>)"><i class="fa fa-trash"></i></button>
                        <button class="btn btn-sm btn-secondary mr-1 mb-1" onclick="cargarModal('asignar_privilegios','Asignar privilegios',<?= $row['idUsuario'] ?>,'md')"><i class="fa fa-bars"></i></button>
                    </th>
                    <td><?= htmlspecialchars($row['cedula']) ?></td>
                    <td><?= htmlspecialchars($row['nombre'].' '.$row['apellidos']) ?></td>
                    <td><?= htmlspecialchars($row['nombreUsuario']) ?></td>
                    <td><?= htmlspecialchars($row['telefono']) ?></td>
                    <td><?= htmlspecialchars($row['correo']) ?></td>
                    <td><?= htmlspecialchars($row['rol']) ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        </div>
        <?php exit();
    }

    if ($action == 'guardar_usuario') {
        $identificacion = $_POST['identificacion'];
        $nombre = $_POST['nombre'];
        $apellidos = $_POST['apellidos'];
        $telefono = $_POST['telefono'];
        $email = $_POST['email'];
        $usuario = $_POST['usuario'];
        $password = $_POST['password'];
        $direccion = $_POST['direccion'];
        $fNac = $_POST['fNac'];
        $rol = $_POST['rol'];
        $genero = $_POST['genero'];
        $especialidad = isset($_POST['especialidad']) ? $_POST['especialidad'] : '';

        if (!validarCedula($identificacion)) responderError("Identificación inválida.");
        if (!validarTexto($nombre, 2, 25)) responderError("Nombre inválido.");
        if (!validarTexto($apellidos, 2, 75)) responderError("Apellidos inválidos.");
        if (!validarTelefono($telefono)) responderError("Teléfono inválido.");
        if (!validarEmail($email)) responderError("Email inválido.");
        if (!validarTexto($usuario, 3, 15)) responderError("Usuario inválido.");
        if (strlen($password) < 4) responderError("Contraseña debe tener al menos 4 caracteres.");
        if (!validarFecha($fNac)) responderError("Fecha de nacimiento inválida.");
        if (!validarGenero($genero)) responderError("Género inválido.");
        if (!validarRol($rol)) responderError("Rol inválido.");
        if ($rol == 'entrenador' && !validarTexto($especialidad, 0, 50)) responderError("Especialidad inválida.");

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO tpersonas (cedula, nombre, apellidos, telefono, correo, fechaNacimiento, genero, direccion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssssssss", $identificacion, $nombre, $apellidos, $telefono, $email, $fNac, $genero, $direccion);
        if (!$stmt->execute()) responderError("Error al insertar persona: " . $conn->error);
        $idPersona = $stmt->insert_id;

        $stmt = $conn->prepare("INSERT INTO tusuarios (idPersona, nombreUsuario, contrasena_hash, rol, estado) VALUES (?, ?, ?, ?, 1)");
        $stmt->bind_param("isss", $idPersona, $usuario, $password_hash, $rol);
        if (!$stmt->execute()) responderError("Error al insertar usuario: " . $conn->error);
        $idUsuario = $stmt->insert_id;

        if ($rol == 'entrenador') {
            $stmt = $conn->prepare("INSERT INTO tentrenadores (idPersona, especialidad, estado) VALUES (?, ?, 1)");
            $stmt->bind_param("is", $idPersona, $especialidad);
            if (!$stmt->execute()) responderError("Error al insertar entrenador: " . $conn->error);
        } elseif ($rol == 'cliente') {
            $stmt = $conn->prepare("INSERT INTO tclientes (idPersona, idUsuario, estado) VALUES (?, ?, 1)");
            $stmt->bind_param("ii", $idPersona, $idUsuario);
            if (!$stmt->execute()) responderError("Error al insertar cliente: " . $conn->error);
        }

        responderExito();
    }

    if ($action == 'modificar_usuario') {
        $id = intval($_POST['id']);
        $identificacion = $_POST['identificacion'];
        $nombre = $_POST['nombre'];
        $apellidos = $_POST['apellidos'];
        $telefono = $_POST['telefono'];
        $email = $_POST['email'];
        $usuario = $_POST['usuario'];
        $direccion = $_POST['direccion'];
        $fNac = $_POST['fNac'];
        $genero = $_POST['genero'];
        $especialidad = isset($_POST['especialidad']) ? $_POST['especialidad'] : '';

        if (!validarCedula($identificacion)) responderError("Identificación inválida.");
        if (!validarTexto($nombre, 2, 25)) responderError("Nombre inválido.");
        if (!validarTexto($apellidos, 2, 75)) responderError("Apellidos inválidos.");
        if (!validarTelefono($telefono)) responderError("Teléfono inválido.");
        if (!validarEmail($email)) responderError("Email inválido.");
        if (!validarTexto($usuario, 3, 15)) responderError("Usuario inválido.");
        if (!validarFecha($fNac)) responderError("Fecha de nacimiento inválida.");
        if (!validarGenero($genero)) responderError("Género inválido.");
        if (!empty($_POST['password']) && strlen($_POST['password']) < 4) responderError("Contraseña debe tener al menos 4 caracteres.");

        $stmt = $conn->prepare("SELECT idPersona, rol FROM tusuarios WHERE idUsuario = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) responderError("Usuario no encontrado.");
        $idPersona = $row['idPersona'];
        $rol = $row['rol'];

        $stmt = $conn->prepare("UPDATE tpersonas SET cedula=?, nombre=?, apellidos=?, telefono=?, correo=?, direccion=?, fechaNacimiento=?, genero=? WHERE idPersona=?");
        $stmt->bind_param("sssssssss", $identificacion, $nombre, $apellidos, $telefono, $email, $direccion, $fNac, $genero, $idPersona);
        if (!$stmt->execute()) responderError("Error al actualizar persona: " . $conn->error);

        if (!empty($_POST['password'])) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE tusuarios SET nombreUsuario=?, contrasena_hash=? WHERE idUsuario=?");
            $stmt->bind_param("ssi", $usuario, $password_hash, $id);
        } else {
            $stmt = $conn->prepare("UPDATE tusuarios SET nombreUsuario=? WHERE idUsuario=?");
            $stmt->bind_param("si", $usuario, $id);
        }
        if (!$stmt->execute()) responderError("Error al actualizar usuario: " . $conn->error);

        if ($rol == 'entrenador') {
            $stmt = $conn->prepare("UPDATE tentrenadores SET especialidad=? WHERE idPersona=?");
            $stmt->bind_param("ss", $especialidad, $idPersona);
            if (!$stmt->execute()) responderError("Error al actualizar especialidad: " . $conn->error);
        }

        responderExito();
    }

    if ($action == 'asignar_privilegios') {
        $idUsuario = intval($_POST['param']);
        $stmt = $conn->prepare("SELECT * FROM tprivilegios WHERE estado = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        ?>
        <table class="table table-sm"><thead><th></th><th>Privilegio</th></thead>
        <?php while ($row = $result->fetch_assoc()) {
            $idPrivilegio = $row['idPrivilegio'];
            $stmt2 = $conn->prepare("SELECT * FROM tprivilegiosusuario WHERE idUsuario = ? AND idPrivilegio = ?");
            $stmt2->bind_param("ii", $idUsuario, $idPrivilegio);
            $stmt2->execute();
            $checked = ($stmt2->get_result()->num_rows != 0) ? 'checked' : '';
            ?>
            <tr>
                <td><input type="checkbox" <?= $checked ?> onclick="asignarPrivilegio(<?= $idUsuario ?>, <?= $idPrivilegio ?>)" name="privilegio_<?= $row['idPrivilegio'] ?>" id="privilegio_<?= $row['idPrivilegio'] ?>"></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
            </tr>
        <?php } ?>
        </table>
        <?php exit();
    }

    if ($action == 'asignar_privilegio') {
        $idUsuario = intval($_POST['idUsuario']);
        $idPrivilegio = intval($_POST['idPrivilegio']);
        $estado = intval($_POST['estado']);

        if ($estado == 1) {
            $stmt = $conn->prepare("INSERT INTO tprivilegiosusuario (idUsuario, idPrivilegio) VALUES (?, ?)");
            $stmt->bind_param("ii", $idUsuario, $idPrivilegio);
        } else {
            $stmt = $conn->prepare("DELETE FROM tprivilegiosusuario WHERE idUsuario = ? AND idPrivilegio = ?");
            $stmt->bind_param("ii", $idUsuario, $idPrivilegio);
        }
        $stmt->execute();
        exit();
    }
}
$titulo ="Usuarios";
include("../../template/top.php");
?>

<style>
    #usuarios table td,
    #usuarios table th {
        text-transform: none !important;
    }
</style>

<div class="text-right"><button class="btn btn-sm btn-secondary mb-3" onclick="cargarModal('agregar_usuario','Agregar usuario')"><i class="fa fa-plus"></i> Agregar usuario</button></div>
<div id="usuarios"></div>
<script>
function cargarUsuarios() {
    $.post("usuarios.php", { action: "cargar_usuarios" }).done(function(data) {
        $('#usuarios').html(data);
        if ($('#tablaUsuarios').length) {
            inicializarDataTable('tablaUsuarios');
        }
    });
}
function guardarUsuario() {
    $.post("usuarios.php", {
        action: "guardar_usuario",
        identificacion: $('#identificacion').val(),
        nombre: $('#nombre').val(),
        apellidos: $('#apellidos').val(),
        telefono: $('#telefono').val(),
        email: $('#email').val(),
        usuario: $('#usuario').val(),
        password: $('#password').val(),
        rol: $('#rol').val(),
        especialidad: $('#especialidad').val(),
        direccion: $('#direccion').val(),
        fNac: $('#fechaNac').val(),
        genero: $('#genero').val()
    }).done(resp=>{if(resp.error) Swal.fire("Error",resp.error,"error"); else { cargarUsuarios(); $('#modal').modal('hide'); }});
}
function eliminarUsuario(id) {
    Swal.fire({ title: "¿Estás seguro(a)?", text: "Vas a eliminar un usuario", icon: "warning", showCancelButton: true, confirmButtonColor: "#3085d6", cancelButtonColor: "#d33", confirmButtonText: "Si, eliminalo" }).then(result=>{if(result.isConfirmed)$.post("usuarios.php",{action:"eliminar_usuario",id:id}).done(()=>cargarUsuarios());});
}
function asignarPrivilegio(idUsuario, idPrivilegio) {
    var estado = $("#privilegio_" + idPrivilegio).is(':checked') ? 1 : 0;
    $.post("usuarios.php", { action: "asignar_privilegio", idUsuario: idUsuario, idPrivilegio: idPrivilegio, estado: estado });
}
cargarUsuarios();
</script>
<?php include("../../template/bottom.php"); ?>