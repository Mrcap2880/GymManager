<?php 

if (!function_exists('getClientIP')) {
    function getClientIP() {
        $ipAddress = 'UNKNOWN';
        if (isset($_SERVER['HTTP_CLIENT_IP']) && filter_var($_SERVER['HTTP_CLIENT_IP'], FILTER_VALIDATE_IP)) {
            $ipAddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            foreach ($ipList as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    $ipAddress = $ip;
                    break;
                }
            }
        } elseif (isset($_SERVER['HTTP_X_FORWARDED']) && filter_var($_SERVER['HTTP_X_FORWARDED'], FILTER_VALIDATE_IP)) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED'];
        } elseif (isset($_SERVER['HTTP_FORWARDED_FOR']) && filter_var($_SERVER['HTTP_FORWARDED_FOR'], FILTER_VALIDATE_IP)) {
            $ipAddress = $_SERVER['HTTP_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_FORWARDED']) && filter_var($_SERVER['HTTP_FORWARDED'], FILTER_VALIDATE_IP)) {
            $ipAddress = $_SERVER['HTTP_FORWARDED'];
        } elseif (isset($_SERVER['REMOTE_ADDR']) && filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP)) {
            $ipAddress = $_SERVER['REMOTE_ADDR'];
        }
        return $ipAddress;
    }
}

$server = "localhost";
$user = "root";
$pass = "";
$database = "base_gym";

$conn = mysqli_connect($server, $user, $pass, $database); 

$base_url = "http://localhost/proyectoProgra/";   

if (isset($_COOKIE['usuario']) && $_COOKIE['usuario'] != '') {
    $idUsuario = $_COOKIE['usuario'];
    $tokenCookie = $_COOKIE['token'];

    $sql = "SELECT * FROM tusuarios WHERE idUsuario = $idUsuario AND estado = 1";
    $query = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($query)) {
        $nombreUsuario = $row['nombreUsuario']; 
        $token = $row['token'];
        $lastIP = $row['lastIP'];
        $userRol = $row['rol'];          
        $userId = $row['idUsuario'];
    } else {
        header('location: '.$base_url.'logout.php');
        exit();
    }

    if ($tokenCookie != $token) {
        header('location: '.$base_url.'logout.php');
        exit();
    }

    if (getClientIP() != $lastIP) {
        header('location: '.$base_url.'logout.php');
        exit();
    }
} else {
    if (basename($_SERVER['REQUEST_URI']) != 'login.php') {
        header('location: '.$base_url.'login.php');
        exit();
    }
}
?>