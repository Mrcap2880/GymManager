<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<?php 
include("conn/conn.php");
include("template/rootTop.php"); 
?>

<style>
    .carousel {
        max-width: 1000px;
        margin: 0 auto;
    }
    .carousel-item img {
        height: 200px; 
        object-fit: cover;
    }
    .card-membresia {
        transition: transform 0.3s;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        height: 100%;
        color: #404744;
    }
    .card-membresia:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
    }
    .carousel-caption {
        color: #ffffff;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
}
    .card-membresia .card-title,
    .card-membresia .card-text,
    .card-membresia .precio,
    .card-membresia .duracion {
        color: #404744;
    }
    .card-membresia .text-muted {
        color: #404744 !important;
        opacity: 0.9;
    }
    .precio {
        font-size: 1.5rem;
        font-weight: bold;
    }
    .duracion {
        font-size: 0.9rem;
    }
    .btn-outline-success {
        color: #404744;
        border-color: #404744;
    }
    .btn-outline-success:hover {
        background-color: #404744;
        border-color: #404744;
        color: #fff;
    }
    
    .titulo-membresias {
        color: #404744;
    }
</style>

<div class="container my-4">
    <div id="carouselExampleCaptions" class="carousel slide" data-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-target="#carouselExampleCaptions" data-slide-to="0" class="active"></button>
            <button type="button" data-target="#carouselExampleCaptions" data-slide-to="1"></button>
            <button type="button" data-target="#carouselExampleCaptions" data-slide-to="2"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="img/carrusel_1.jpg" class="d-block w-100" alt="...">
                <div class="carousel-caption d-none d-md-block">
                    <h5> Entrena sin límites</h5>
                    <p>Accede a nuestras instalaciones 24/7 con la membresía que mejor se adapte a ti.</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="img/carrusel_2.jpg" class="d-block w-100" alt="...">
                <div class="carousel-caption d-none d-md-block">
                    <h5> Clases grupales incluidas</h5>
                    <p>Yoga, spinning, crossfit y más. Todos los niveles, todos los días.</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="img/carrusel_3.jpg" class="d-block w-100" alt="...">
                <div class="carousel-caption d-none d-md-block">
                    <h5>Y Objetivo: tu mejor versión</h5>
                    <p>Entrenadores profesionales y seguimiento personalizado para lograr tus metas.</p>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-target="#carouselExampleCaptions" data-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="sr-only">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-target="#carouselExampleCaptions" data-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="sr-only">Next</span>
        </button>
    </div>
</div>

<div class="container my-5">
    <h2 class="text-center mb-4 titulo-membresias"> Nuestras Membresías</h2>
    <div class="row">
        <?php
        $sql_membresias = "SELECT idTipoMembresia, nombre, beneficios, precio, duracionDias 
                           FROM ttiposmembresias 
                           WHERE estado = 1 
                           ORDER BY precio ASC";
        $result_membresias = $conn->query($sql_membresias);

        if ($result_membresias && $result_membresias->num_rows > 0) {
            while ($row = $result_membresias->fetch_assoc()) {
                $nombre = htmlspecialchars($row['nombre']);
                $beneficios = htmlspecialchars($row['beneficios'] ?? 'Sin descripción detallada.');
                $precio = number_format($row['precio'], 2);
                $duracion = (int)$row['duracionDias'];
                $duracionTexto = ($duracion == 30) ? '1 mes' : (($duracion == 365) ? '1 año' : $duracion . ' días');
                
                echo '
                <div class="col-md-4 col-sm-5 mb-4">
                    <div class="card card-membresia h-100 border-0 rounded-4">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-center font-weight-bold">' . $nombre . '</h5>
                            <p class="card-text text-center small">' . $beneficios . '</p>
                            <hr>
                            <div class="text-center mb-2">
                                <span class="precio">$' . $precio . '</span>
                                <div class="duracion"><i class="fas fa-clock" style="color: #404744;"></i> ' . $duracionTexto . '</div>
                            </div>
                            
                        </div>
                    </div>
                </div>
                ';
            }
        } else {
            echo '<div class="col-12 text-center text-muted">No hay membresías disponibles en este momento.</div>';
        }
        ?>
    </div>
</div>

<?php include("template/bottom.php"); ?>