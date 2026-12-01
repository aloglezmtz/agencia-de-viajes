<?php


  trait matriz
  {


      public function __construct()
      {
        //print_r(array_keys( array_column($fechas_plan_comercial, 'fecha'), "2020-01-01"));

        //$pox=array_search('2020-01-01', array_column($fechas_plan_comercial, 'fecha'));
        //echo "pox=".$pox;

      }


      /**
      *@return Infinite
      */
      public function infiniteArguments() {
          // retorna un array con todos los argumentos pasados
          $args = func_get_args();
          foreach ($args as $k => $v) {
              echo "arg".($k+1).": $v\n";
          }
      }

      /**
      *@return INT
			*Esta función busca un valor en un arreglo,en caso de encontrarla devuelve la clave o posición de la primera ocurrencia,
			*si no encuentra devuelve FALSE.
			*recibe como paramtro un array y el valor buscado
			*/
			public static function buscar_valor_en_array(array $areglo,$valor){
				//$areglo= array ('1','10','3','4','5');
				$pos= array_search($valor,$areglo);
				return $pos;
			}



      /**
      *@return STRING
      *		Devuelve un elemento aleatorio de los elementos que se encuentran dentro del array.
      */
      public function obtenerValorRandom(array $arreglo)
      {
        return array_rand($arreglo);
      }




      /**
      *@return ARRAY
			*Ordena un array, si el array es asociativo mantiene la asociación.
			*recibe como parametro un array y devuleve un array ordenado
			*/
			public static function ordenar_array(array $arreglo)
			{
				return asort($arreglo);
			}


      #BEST------------------------------------------->
      // ordena una matriz asociativa en orden descendente, según el valor:
      //$age = array("Peter"=>"35", "Ben"=>"37", "Joe"=>"43");

      /**
      *@return Array
      */
      public static function ordenar_asociativo_desendente_por_valor(array $arreglo)
      {
        return arsort($arreglo);
      }



      /**
      *@return Array   //ordena una matriz asociativa en orden descendente, según la clave:
      */
      public static function ordenar_asociativo_decendente_por_clave(array $arreglo)
      {
        return krsort($arreglo);
      }




      /**
      *@return Array //ordena una matriz asociativa en orden ascendente, según la clave:
      */
      public static function ordenar_asociativo_asendente_por_clave(array $arreglo)
      {
        return ksort($arreglo);
      }




      /**
      *@return Array //ordena una matriz asociativa en orden ascendente, según el valor
      */
      public static function ordenar_asociativo_asendente_por_valor(array $arreglo)
      {
       return asort($arreglo);
      }



      /**
      *@return Array //ordenan los elementos de la matriz $numbers en orden numérico descendente
      */
      public static function ordenar_numerico_en_desendente(array $arreglo)
      {
        return rsort($arreglo);
      }



      /**
      *@return Array //ordenan los elementos de la matriz $cars en orden alfabético descendente
      */
      public static function ordenar_alfabetico_desendente(array $arreglo)
      {
        return rsort($arreglo);
      }

      /**
      *@return  Array //ordenan los elementos de la matriz $numbers en orden numérico ascendente
      */
      public static function ordenar_numerico_en_asendente(array $arreglo)
      {
        return sort($arreglo);
      }

      /**
      *@return Array //ordenan los elementos de la matriz $cars en orden alfabético ascendente
      */
      public static function ordenar_alfabetico_asendente(array $arreglo)
      {
        return sort($arreglo);
      }




      /*BUSCAR UN VALOR DENTRO DE ARRAY ASOCIATIVO
      $pox=array_search('2019-10-26', array_column($fecha_valores, 'fecha'));
      */

      /*devuelve las claves, numéricas y de tipo string, del array.*/
      //array_keys()



  }





?>
