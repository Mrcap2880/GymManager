<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>GYM Center</title>

    <!-- Custom fonts -->
    <link href="<?=$base_url?>vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <!-- Custom styles -->
    <link href="<?=$base_url?>css/sb-admin-2.min.css" rel="stylesheet">

    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- DataTables -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>

    <style>
        /* === FIJAR SIDEBAR Y TOPBAR AL HACER SCROLL === */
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
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <?php include("../../template/sidebar.php") ?>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars" style="color: #2f2f34 !important;"></i>
                    </button>

                    <ul class="navbar-nav ml-auto">

                        <li class="nav-item dropdown no-arrow d-sm-none">
                            <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-search fa-fw"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in" aria-labelledby="searchDropdown">
                                <form class="form-inline mr-auto w-100 navbar-search">
                                    <div class="input-group">
                                        <input type="text" class="form-control bg-light border-0 small" placeholder="Search for..." aria-label="Search" aria-describedby="basic-addon2">
                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="button">
                                                <i class="fas fa-search fa-sm"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </li>

                        <!-- NOTIFICACIONES -->
                        <?php
                        $totalNotificaciones = 0;
                        $notificaciones = [];

                        if (isset($userRol) && $userRol === 'cliente' && isset($idUsuario)) {
                            $sqlCliente = "SELECT idCliente FROM tclientes WHERE idUsuario = ? AND estado = 1";
                            $stmtCliente = $conn->prepare($sqlCliente);
                            $stmtCliente->bind_param("i", $idUsuario);
                            $stmtCliente->execute();
                            $resCliente = $stmtCliente->get_result();
                            if ($resCliente->num_rows > 0) {
                                $cliente = $resCliente->fetch_assoc();
                                $idCliente = $cliente['idCliente'];

                                $sqlNotif = "SELECT m.idMembresia, m.fechaVencimiento, t.nombre AS tipoMembresia
                                             FROM tmembresias m
                                             INNER JOIN ttiposmembresias t ON m.idTipoMembresia = t.idTipoMembresia
                                             WHERE m.idCliente = ?
                                               AND m.estado = 1
                                               AND m.fechaVencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL t.diasAntesRecordatorio DAY)";
                                $stmtNotif = $conn->prepare($sqlNotif);
                                $stmtNotif->bind_param("i", $idCliente);
                                $stmtNotif->execute();
                                $resNotif = $stmtNotif->get_result();
                                while ($rowNotif = $resNotif->fetch_assoc()) {
                                    $notificaciones[] = $rowNotif;
                                }
                                $totalNotificaciones = count($notificaciones);
                            }
                        }
                        ?>

                        <li class="nav-item dropdown no-arrow mx-1">
                            <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-bell fa-fw"></i>
                                <?php if ($totalNotificaciones > 0): ?>
                                    <span class="badge badge-danger badge-counter"><?= $totalNotificaciones ?></span>
                                <?php endif; ?>
                            </a>
                            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="alertsDropdown">
                                <h6 class="dropdown-header">Notificaciones</h6>
                                <?php if ($totalNotificaciones > 0): ?>
                                    <?php foreach ($notificaciones as $notif): ?>
                                        <a class="dropdown-item d-flex align-items-center" href="#">
                                            <div class="mr-3">
                                                <div class="icon-circle bg-warning">
                                                    <i class="fas fa-exclamation-triangle text-white"></i>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="small text-gray-500"><?= date('d/m/Y', strtotime($notif['fechaVencimiento'])) ?></div>
                                                <span class="font-weight-bold">
                                                    Tu membresía "<?= htmlspecialchars($notif['tipoMembresia']) ?>" está próxima a vencer el <?= date('d/m/Y', strtotime($notif['fechaVencimiento'])) ?>.
                                                    Acércate a un administrador para realizar el pago.
                                                </span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <a class="dropdown-item text-center small text-gray-500" href="#">No hay notificaciones</a>
                                <?php endif; ?>
                            </div>
                        </li>
                        <!-- FIN NOTIFICACIONES -->

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= htmlspecialchars($nombreUsuario) ?></span>
                                <img class="img-profile rounded-circle" src="<?= $base_url ?>img/undraw_profile.svg">
                            </a>
                        </li>

                    </ul>
                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">
                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800"><?= $titulo ?></h1>
                    </div>