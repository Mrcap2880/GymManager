<?php


function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validarTelefono($telefono) {
    return preg_match('/^[0-9\s\-\(\)]{7,20}$/', $telefono);
}

function validarTexto($texto, $min = 1, $max = 100) {
    $texto = trim($texto);
    $longitud = strlen($texto);
    return $longitud >= $min && $longitud <= $max;
}

function validarFecha($fecha, $formato = 'Y-m-d') {
    $d = DateTime::createFromFormat($formato, $fecha);
    return $d && $d->format($formato) === $fecha;
}

function validarCedula($cedula) {
    return preg_match('/^[0-9\-]{6,20}$/', $cedula);
}

function validarRol($rol) {
    $rolesPermitidos = ['administrador', 'cliente', 'entrenador'];
    return in_array($rol, $rolesPermitidos);
}

function validarGenero($genero) {
    return in_array($genero, ['M', 'F']);
}

function validarDuracionDias($dias) {
    return is_numeric($dias) && $dias > 0;
}

// Respuestas JSON
function responderError($mensaje) {
    header('Content-Type: application/json');
    echo json_encode(['error' => $mensaje]);
    exit();
}

function responderExito($mensaje = 'ok') {
    header('Content-Type: application/json');
    echo json_encode(['success' => $mensaje]);
    exit();
}

function validarNombre($nombre) {
    return preg_match('/^[a-zA-ZáéíóúñÁÉÍÓÚÑ\s]{3,50}$/', trim($nombre));
}

function validarID($id) {
    return is_numeric($id) && $id > 0;
}

function validarHora($hora) {
    return preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $hora);
}

function validarRangoHoras($inicio, $fin) {
    return strtotime($inicio) < strtotime($fin);
}
?>