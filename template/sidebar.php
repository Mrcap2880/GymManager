<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?=$base_url?>index.php">
        <img src="<?=$base_url?>img/logopc_blanco.png" class="img-fluid">
    </a>

    <hr class="sidebar-divider my-0">

    <!-- Inicio -->
    <li class="nav-item active">
        <a class="nav-link" href="<?=$base_url?>index.php">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Inicio</span>
        </a>
    </li>

    <?php
    $idUsuario = isset($_COOKIE['usuario']) ? intval($_COOKIE['usuario']) : 0;

    $grupos = [
        "Usuarios" => ["Usuarios","Administradores","Clientes","Entrenadores"],
        "Membresías" => ["Tipos de membresía","Membresía de usuarios"]
    ];

    $sql = "SELECT * FROM tprivilegios WHERE estado = 1 ORDER BY nombre ASC";
    $query = mysqli_query($conn, $sql);

    $items = [];
    while($row = mysqli_fetch_assoc($query)){
        $idPrivilegio = $row['idPrivilegio'];

        $sqlUsuario = "SELECT 1 FROM tprivilegiosusuario 
                       WHERE idUsuario = $idUsuario 
                       AND idPrivilegio = $idPrivilegio";

        $queryUsuario = mysqli_query($conn, $sqlUsuario);

        if (mysqli_num_rows($queryUsuario) != 0){
            $items[] = $row;
        }
    }
    ?>

    <?php foreach($grupos as $nombreGrupo => $privilegiosGrupo): 

        $tieneItems = false;
        foreach($items as $item){
            if(in_array($item['nombre'], $privilegiosGrupo)){
                $tieneItems = true;
                break;
            }
        }

        if(!$tieneItems) continue;
    ?>

    <li class="nav-item">
        <a class="nav-link collapsed" href="#" 
           data-toggle="collapse" 
           data-target="#collapse<?=md5($nombreGrupo)?>">

            <i class="fas fa-folder"></i>
            <span><?=$nombreGrupo?></span>
        </a>

        <div id="collapse<?=md5($nombreGrupo)?>" 
             class="collapse" 
             data-parent="#accordionSidebar">

            <div class="py-2 collapse-inner rounded" style="background: rgba(0,0,0,0.4); backdrop-filter: blur(8px);">

            <?php foreach($items as $item){
                if(in_array($item['nombre'], $privilegiosGrupo)){ ?>
                <a class="collapse-item" href="<?=$base_url.$item['url']?>">
                    <i class="fa <?=$item['icono']?>"></i>
                    <?=$item['nombre']?>
                </a>
            <?php } } ?>

            </div>
        </div>
    </li>

    <?php endforeach; ?>

    <?php
    foreach($items as $item){
        $estaEnGrupo = false;

        foreach($grupos as $g){
            if(in_array($item['nombre'],$g)){
                $estaEnGrupo = true;
                break;
            }
        }

        if(!$estaEnGrupo){
    ?>
    <li class="nav-item">
        <a class="nav-link" href="<?=$base_url.$item['url']?>">
            <i class="fa <?=$item['icono']?>"></i>
            <span><?=$item['nombre']?></span>
        </a>
    </li>
    <?php
        }
    }
    ?>

    <li class="nav-item">
        <a class="nav-link" href="<?=$base_url?>logout.php">
            <i class="fa fa-lock"></i>
            <span>Cerrar sesión</span>
        </a>
    </li>

</ul>

<style>
    .sidebar-dark .nav-link,
    .sidebar-dark .collapse-item {
        color: #ffffff !important;
        opacity: 1 !important;
        font-weight: 400;
    }

    .sidebar-dark .nav-link i,
    .sidebar-dark .collapse-item i {
        color: #ffffff !important;
    }

    .sidebar-dark .nav-link:hover,
    .sidebar-dark .collapse-item:hover {
        color: #f8f9fc !important;
        background-color: rgba(255,255,255,0.15);
    }

    .collapse-inner .collapse-item {
        color: #ffffff !important;
        background-color: transparent !important;
    }

    .collapse-inner .collapse-item:hover {
        background-color: rgba(255,255,255,0.2) !important;
    }

    .collapse-inner {
        transition: all 0.2s ease;
        border: 1px solid rgba(255,255,255,0.2);
    }

    .sidebar.bg-gradient-primary {
        background: #2f2f34 !important;
        background-image: none !important;
    }


    .sidebar {
        position: fixed !important;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: 1030;
        overflow-y: auto;
        width: 250px;
    }

    #content-wrapper {
        margin-left: 250px;
        transition: margin-left 0.3s ease;
    }

    .navbar.topbar {
        position: sticky !important;
        top: 0;
        z-index: 1020;
        background-color: white;
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    }

    @media (max-width: 768px) {
        .sidebar {
            position: relative !important;
            width: 100%;
            height: auto;
        }
        #content-wrapper {
            margin-left: 0;
        }
        .navbar.topbar {
            position: relative !important;
        }
    }
</style>