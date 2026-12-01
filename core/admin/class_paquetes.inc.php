<?php 
    class Paquetes
    {
        public function guardar()
        {
            $id_agencia = $_POST['c_id_agencia'];
            $titulo = $_POST['c_titulo'];
            $descripcion_corta = $_POST['c_descripcion_corta'];
            $descripcion_completa = $_POST['c_descripcion_completa'];
            $precio = $_POST['c_precio'];
            $precio_oferta = $_POST['c_precio_oferta'];
            $duracion_dias = $_POST['c_duracion_dias'];
            $duracion_noches = $_POST['c_duracion_noches'];
            $destacado = $_POST['c_destacado'];
            $estado = $_POST['c_estado'];
            $fecha_inicio_vigencia = $_POST['c_fecha_inicio_vigencia'];
            $fecha_fin_vigencia = $_POST['c_fecha_fin_vigencia'];

            print_r($_FILES['imagenes']);exit;
            if(isset($_FILES['imagenes'])){
                $files = $_FILES['imagenes'];
                
                /*


                foreach($files['tmp_name'] as $i => $tmp){
                    if($files['error'][$i] == UPLOAD_ERR_OK){


                        $extension = strtolower(
                            pathinfo(
                                $files['name'][$i],
                                PATHINFO_EXTENSION
                            )
                        );

                        $nombre = md5(uniqid()) .".". $extension;
                        $carpeta = __DIR__ ."/../assets/upload/paquetes/";

                        if(!is_dir($carpeta)){
                            mkdir($carpeta,0777, true);
                        }

                        move_uploaded_file(
                            $tmp, 
                            $carpeta . $nombre
                        );

                        $ruta = "assets/upload/paquetes/" . $nombre;
                        $crud->insert("paquetes_imagenes")
                            ->columns(
                                "id_paquete",
                                "imagen_url"
                        )
                        ->values(
                            "'{$id_paquete}'",
                            "'{$ruta}'"
                        )
                        ->execute();
                    }

                }*/
            }


            $crud = new Crud;
            $resultado = $crud
            ->insert("paquetes")
            ->columns(
                "id_agencia",
                "titulo",
                "descripcion_corta",
                "descripcion_completa",
                "precio",
                "precio_oferta",
                "duracion_dias",
                "duracion_noches",
                "destacado",
                "estado",
                "fecha_inicio_vigencia",
                "fecha_fin_vigencia"
            )
            ->values(
                "'{$id_agencia}'",
                "'{$titulo}'",
                "'{$descripcion_corta}'",
                "'{$descripcion_completa}'",
                "'{$precio}'",
                "'{$precio_oferta}'",
                "'{$duracion_dias}'",
                "'{$duracion_noches}'",
                "'{$destacado}'",
                "'{$estado}'",
                "'{$fecha_inicio_vigencia}'",
                "'{$fecha_fin_vigencia}'"
            )
            ->execute();

        }
    }

?>