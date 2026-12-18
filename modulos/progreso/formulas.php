<?php 
class formulas{
    private $peso;
    private $altura;
    private $cadera;
    private $muneca;
    private $cuello;
    private $cintura;
    private $brazo;
    private $pecho;
    private $pierna;
    private $edad;
    private $sexo;

    public function __construct($peso, $altura, $cintura, $cuello, $cadera, $pecho, $edad, $brazo, $pierna, $muneca, $sexo){
    $this->peso = floatval($peso);
    $this->altura = floatval($altura);
    $this->cintura = floatval($cintura);
    $this->cuello = floatval($cuello);
    $this->cadera = floatval($cadera);
    $this->pecho = floatval($pecho);
    $this->edad = intval($edad);
    $this->brazo = floatval($brazo);
    $this->pierna = floatval($pierna);
    $this->muneca = floatval($muneca);  // ← AGREGAR ESTA LÍNEA
    $this->sexo = strtolower(trim($sexo));

}
    
    public function normalizarSexo($sexo){

        $sexo = trim($sexo);
        $sexo = strtolower($sexo);

        if($sexo == "hombre"){
            return "hombre";
        }elseif($sexo == "mujer"){
            return "mujer";
        }else{
            return "otro"; 
        }
    }

    public function IMC(){
    if($this->altura <= 0){
        return 0; 
    }

    $altura_m = $this->altura / 100;
    return $this->peso / ($altura_m * $altura_m);
    }

    public function EstadoIMC(){

    $imc = $this->IMC();

    if ($this->edad <=65 ){
        if($imc == 0){
        return "Datos inválidos";
        }
        elseif($imc < 18.5){
            return "Bajo peso";
        }
        elseif($imc < 25){
            return "Peso normal";
        }
        elseif($imc < 30){
            return "Sobrepeso";
        }
        else{
            return "Obesidad";
        }
    }
    if ($this->edad >=65 ){
        if($imc == 0){
        return "Datos inválidos";
        }
        elseif($imc < 22){
            return "Bajo peso";
        }
        elseif($imc < 27){
            return "Peso normal";
        }
        elseif($imc < 30){
            return "Sobrepeso";
        }
        else{
            return "Obesidad";
        }
    }
    
}
    public function RCA(){
    if($this->altura <= 0){
        return 0;
    }

    return $this->cintura / $this->altura;
    }

    public function EstadoRCA(){

    $rca = $this->RCA();

        if($rca == 0){
        return "Datos inválidos";
        }
        elseif($rca < 0.4){
            return "Delgadez extrema";
        }
        elseif($rca >= 0.4 && $rca <= 0.49){
            return "Saludable";
        }
        elseif($rca >= 0.5 && $rca <= 0.59){
            return "Sobrepeso";
        }
        else{
            return "Obesidad";
        }
    }

    public function ICC(){
        if($this->cintura <= 0 || $this->cadera <= 0){
    return 0;
    }else{
        return $this->cintura / $this->cadera;
    }
    }
    public function EstadoICC(){
    
    $icc = $this->ICC();

        IF($this-> sexo == "hombre")
            if($icc < 0.95){
                return "Bajo";
            }
            elseif($icc >= 0.96 && $icc <= 1.0){
                return "Normal";
            }
            else{
                return "Alto";
            }
        else{
            if($icc < 0.80){
                return "Bajo";
            }
            elseif($icc >= 0.81 && $icc <= 0.85){
                return "Normal";
            }
            else{
                return "Alto";
            }
        }

    }

    public function grasa(){
    
    if($this->altura <= 0){
        return 0;
    }elseif($this->altura > 0 && $this->altura < 3){
    $this->altura = $this->altura * 100;
    }
    elseif(($this->cintura - $this->cuello) <= 0){
        return 0; 
    }

        if($this->sexo == "hombre"){

        if(($this->cintura - $this->cuello) <= 0){
            return 0;
        }

        return 495 / (1.0324 - 0.19077 * log10($this->cintura - $this->cuello) + 0.15456 * log10($this->altura)) - 450;

    } else {

        if(($this->cintura + $this->cadera - $this->cuello) <= 0){
            return 0;
        }

        return 495 / (1.29579 - 0.35004 * log10($this->cintura + $this->cadera - $this->cuello) + 0.22100 * log10($this->altura)) - 450;
    }
}

    public function EstadoGrasa(){

    $grasa = $this ->Grasa(); 

    if($grasa == 0){
        return "Datos inválidos";
    }

    elseif ($this -> sexo == "hombre"){
            if($this -> edad >= 20 && $this -> edad <= 29){
                if($grasa >= 8 && $grasa <= 19){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 8){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 8-19%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 8-19%";
                }
                
            }elseif($this -> edad >= 30 && $this -> edad <= 39){
                if($grasa >= 11 && $grasa <= 21){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 11){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 11-21%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 11-21%";
                }
                
            }elseif($this -> edad >= 40 && $this -> edad <= 49){
                if($grasa >= 14 && $grasa <= 23){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 14){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 14-23%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 14-23%";
                }
                
            }elseif($this -> edad >= 50 && $this -> edad <= 59){
                if($grasa >= 16 && $grasa <= 24){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 16){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 16-24%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 16-24%";
                }
                
            }elseif($this -> edad >= 60){
                if($grasa >= 17 && $grasa <= 25){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 17){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 17-25%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 17-25%";
                }
                
            }   
    }else{
            if($this -> edad >= 20 && $this -> edad <= 29){
                if($grasa >= 21 && $grasa <= 32){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 21){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 21-32%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 21-32%";
                }
                
            }elseif($this -> edad >= 30 && $this -> edad <= 39){
                if($grasa >= 23 && $grasa <= 33){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 23){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 23-33%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 23-33%";
                }
                
            }elseif($this -> edad >= 40 && $this -> edad <= 49){
                if($grasa >= 24 && $grasa <= 34){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 24){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 24-34%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 24-34%";
                }
                
            }elseif($this -> edad >= 50 && $this -> edad <= 59){
                if($grasa >= 25 && $grasa <= 35){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 25){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 25-35%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 25-35%";
                }
                
            }elseif($this -> edad >= 60){
                if($grasa >= 26 && $grasa <= 36){
                    return "El porcentaje tuyo es ideal";
                }elseif($grasa < 26){
                    return "El porcentaje de grasa tuyo es menor al recomendado, lo ideal es de 26-36%";
                }else{
                    return"El porcentaje de grasa tuyo es mayor al recomendado, lo ideal es de 26-36%";
                }
                
            }   
        }
    }

    public function TMB(){

    if($this->sexo == "hombre"){

        return 88.362 + (13.397 * $this->peso) + (4.799 * $this->altura) - (5.677 * $this->edad);

    }else{

        return 447.593 + (9.247 * $this->peso) + (3.098 * $this->altura) - (4.330 * $this->edad);

    }

}
    public function EstadoTMB(){

        $tmb = $this->TMB();

        if($tmb < 1500){
            return "Metabolismo bajo";
        }
        elseif($tmb < 2000){
            return "Metabolismo normal";
        }
        else{
            return "Metabolismo activo";
        }

}
    public function Contextura(){

    if($this->muneca <= 0 || $this->altura <= 0){
        return 0;
    }

    $contextura = $this->altura / $this->muneca;

    return $contextura;
}

    public function EstadoContextura(){
        $contextura = $this ->Contextura();

        if($contextura > 10.4){
            return "Contextura pequeña";
        }elseif($contextura >= 9.6 && $contextura <=10.4){
            return "Contextura mediana";
        }else{
            return "Contextura grande";
        }

    }

    public function PesoIdeal(){
        if ($this-> sexo == "hombre"){
            return 52 + ((1.9 * ($this-> altura-152.4))/2.54);
        }   {
            return 49 + ((1.7 * ($this-> altura-152.4))/2.54);
        }

        
    }
    public function calcularTodo(){

        return [
            "imc" => round($this->IMC(),2),
            "estadoImc" => $this->EstadoIMC(),

            "rca" => round($this->RCA(),2),
            "estadoRca" => $this->EstadoRCA(),

            "icc" => round($this->ICC(),2),
            "estadoIcc" => $this->EstadoICC(),

            "grasa" => round($this->Grasa(),2),
            "estadoGrasa" => $this->EstadoGrasa(),

            "tmb" => round($this->TMB(),2),
            "estadoTmb" => $this->EstadoTMB(),

            "contextura" => round($this->Contextura(),2),
            "estadoContextura" => $this->EstadoContextura(),

            "pesoIdeal" => round($this->PesoIdeal(),2)
        ];

    }
}