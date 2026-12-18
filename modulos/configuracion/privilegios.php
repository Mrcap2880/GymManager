<?php
include("../../conn/conn.php");

if (isset($_POST['action']) && $_POST['action'] == 'agregar_privilegio'){
    ?>
    <div class="form-group">
        <label for="nombre">Nombre</label>
        <input type="text" class="form-control" id="nombre" maxlength="25" required>
    </div>
    <div class="form-group">
        <label for="url">URL</label>
        <input type="text" class="form-control" id="url" maxlength="75" required>
    </div>
    <div class="form-group">
        <label for="icono">Ícono</label>
        <input type="text" class="form-control" id="icono" maxlength="75" required>
    </div>
    <button type="submit" onclick="guardarPrivilegio()" class="btn btn-primary">Guardar privilegio</button>
    <?php
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'editar_privilegio'){
    $id = intval($_POST['param']);

    $sqlPrivilegio = "SELECT * FROM tprivilegios WHERE idPrivilegio = $id";
    $queryPrivilegio = mysqli_query($conn, $sqlPrivilegio);

    if ($rowPrivilegio = mysqli_fetch_assoc($queryPrivilegio)) {
        ?>
        <input type="hidden" name="id" id="editar_id" value="<?= $rowPrivilegio['idPrivilegio'] ?>">
        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" class="form-control" id="editar_nombre" maxlength="25" required value="<?= $rowPrivilegio['nombre'] ?>">
        </div>
        <div class="form-group">
            <label for="url">URL</label>
            <input type="text" class="form-control" id="editar_url" maxlength="75" required value="<?= $rowPrivilegio['url'] ?>">
        </div>
        <div class="form-group">
            <label for="icono">Ícono</label>
            <input type="text" class="form-control" id="editar_icono" maxlength="20" required value="<?= $rowPrivilegio['icono'] ?>">
        </div>
        <button type="submit" onclick="modificarPrivilegio()" class="btn btn-primary">Modificar privilegio</button>

        <script>
        function modificarPrivilegio(){
            var id = $('#editar_id').val();
            var nombre = $('#editar_nombre').val();
            var url = $('#editar_url').val();
            var icono = $('#editar_icono').val();

            $.post("privilegios.php", { 
                action: "modificar_privilegio", 
                id: id,
                nombre: nombre, 
                url: url,
                icono: icono
            })
            .done(function( data ) {
                cargarPrivilegios();
                $('#modal').modal('hide');
            });
        }
        </script>
        <?php
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'eliminar_privilegio'){
    $id = intval($_POST['id']);
    $sql = "UPDATE tprivilegios SET estado = 2 WHERE idPrivilegio = $id";
    mysqli_query($conn, $sql);
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'cargar_privilegios'){
    $sql = "SELECT * FROM tprivilegios WHERE estado = 1";
    $query = mysqli_query($conn, $sql);

    if (mysqli_num_rows($query) == 0){
        ?>
        <div class="row">
            <div class="col-12 text-center">
                No hay privilegios.
            </div>
        </div>
        <?php
    } else {
        ?>
        <div class="table-responsive">
        <table class="table table-sm" id="tablaPrivilegios">
            <thead>
                <th></th>
                <th>Id</th>
                <th>Nombre</th>
                <th>URL</th>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($query)){ ?>
                <tr>
                    <th>
                        <button class="btn btn-sm btn-secondary mr-1" onclick="cargarModal('editar_privilegio', 'Editar privilegio', <?= $row['idPrivilegio'] ?>, 'md')"><i class="fa fa-pen"></i></button>
                        <button class="btn btn-sm btn-danger" onclick="eliminarPrivilegio(<?= $row['idPrivilegio'] ?>)"><i class="fa fa-trash"></i></button>
                    </th>
                    <td><?= $row['idPrivilegio'] ?></td>
                    <td><i class="fa <?= $row['icono'] ?>"></i> <?= $row['nombre'] ?></td>
                    <td><?= $row['url'] ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        </div>
        <?php
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'guardar_privilegio'){
    $nombre = mysqli_real_escape_string($conn, $_POST['nombre']);
    $url = mysqli_real_escape_string($conn, $_POST['url']);
    $icono = mysqli_real_escape_string($conn, $_POST['icono']);

    $sql = "INSERT INTO tprivilegios (nombre, url, icono, estado) VALUES ('$nombre', '$url', '$icono', 1)";
    mysqli_query($conn, $sql);
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'modificar_privilegio'){
    $id = intval($_POST['id']);
    $nombre = mysqli_real_escape_string($conn, $_POST['nombre']);
    $url = mysqli_real_escape_string($conn, $_POST['url']);
    $icono = mysqli_real_escape_string($conn, $_POST['icono']);
    
    $sql = "UPDATE tprivilegios SET 
            nombre = '$nombre', 
            url = '$url', 
            icono = '$icono' 
            WHERE idPrivilegio = $id";
    mysqli_query($conn, $sql);
    exit();
}
$titulo = "Configuracion";
?>

<?php include("../../template/top.php"); ?>

<div class="text-right">
    <button class="btn btn-sm btn-secondary mb-3" onclick="cargarModal('agregar_privilegio', 'Agregar privilegio')">
        <i class="fa fa-plus"></i> Agregar privilegio
    </button>
</div>
<div class="row">
    <div class="col-12">
        <div id="privilegios"></div>
    </div>
</div>

<script>
function cargarPrivilegios(){
    $.post("privilegios.php", { action: "cargar_privilegios" })
    .done(function( data ) {
        $('#privilegios').html(data);
        if ($('#tablaPrivilegios').length) {
            inicializarDataTable('tablaPrivilegios');
        }
    });
}

cargarPrivilegios();

function guardarPrivilegio(){
    var nombre = $('#nombre').val();
    var url = $('#url').val();
    var icono = $('#icono').val();
    
    $.post("privilegios.php", { 
        action: "guardar_privilegio", 
        nombre: nombre, 
        url: url,
        icono: icono
    })
    .done(function( data ) {
        cargarPrivilegios();
        $('#modal').modal('hide');
    });
}

function eliminarPrivilegio(id){
    Swal.fire({
        title: "¿Estás seguro(a)?",
        text: "Vas a eliminar un privilegio",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Si, eliminalo"
    }).then((result) => {
        if (result.isConfirmed) {
            $.post("privilegios.php", { action: "eliminar_privilegio", id: id })
            .done(function( data ) {
                cargarPrivilegios();
            });
        }
    });
}
</script>

<?php include("../../template/bottom.php"); ?>