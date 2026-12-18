<?php
include("conn/conn.php");

if (isset($_POST['entrar'])){
    $user = htmlspecialchars($_POST['usuario'], ENT_QUOTES, 'UTF-8');
    $password = $_POST['password'];  

    $stmt = $conn->prepare("SELECT idUsuario, rol, contrasena_hash FROM tusuarios WHERE nombreUsuario = ? AND estado = 1");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $hash_almacenado = $row['contrasena_hash'];
        
        $password_correcta = false;
        
        if (preg_match('/^[a-f0-9]{64}$/', $hash_almacenado)) {
            $password_correcta = (hash('sha256', $password) === $hash_almacenado);
        } 
        elseif (strpos($hash_almacenado, '$2y$') === 0) {
            $password_correcta = password_verify($password, $hash_almacenado);
        }
        
        if ($password_correcta) {
            $id = $row['idUsuario'];
            $rol = $row['rol'];
            
            $codigo = rand(100000, 999999);
            $lastIP = getClientIP();
            
            $update = $conn->prepare("UPDATE tusuarios SET token = ?, lastIP = ? WHERE idUsuario = ?");
            $update->bind_param("isi", $codigo, $lastIP, $id);
            $update->execute();
            $update->close();
            
            setcookie("usuario", $id, time() + 86400, "/"); // 1 día
            setcookie("token", $codigo, time() + 86400, "/");
            setcookie("rol", $rol, time() + 86400, "/");
            
            header('location: /proyectoProgra/index.php');
            exit;
        } else {
            $error = 1;
        }
    } else {
        $error = 1;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>ProjectCore - UISIL</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="css/sb-admin-2.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block bg-login-image"></div>
                            <div class="col-lg-6">
                                <div class="p-5">
                                    <div class="text-center">
                                        <img src="img/logopc.png" class="img-fluid">
                                    </div>
                                    <form action="login.php" method="post" class="user">
                                        <div class="form-group">
                                            <input type="text" name="usuario" class="form-control form-control-user" placeholder="Digite su usuario">
                                        </div>
                                        <div class="form-group">
                                            <input type="password" name="password" class="form-control form-control-user" placeholder="Contraseña">
                                        </div>
                                        <div class="form-group">
                                            <div class="custom-control custom-checkbox small">
                                                <input type="checkbox" class="custom-control-input" id="customCheck">
                                                <label class="custom-control-label" for="customCheck">Remember Me</label>
                                            </div>
                                        </div>
                                        <button name="entrar" type="submit" class="btn btn-primary btn-user btn-block">Entrar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script>
    <?php if (isset($error) && $error == 1){ ?>
        Swal.fire({ icon: "error", title: "Oops...", text: "El usuario y la contraseña no coinciden" });
    <?php } ?>
    </script>
</body>
</html>