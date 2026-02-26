<?php

    require_once __DIR__ . '/../vendor/autoload.php';

    use Firebase\JWT\JWT;
    use Firebase\JWT\Key;
    class Authjwt extends Controllers{

        public function __construct()
        {
            parent::__construct();
        }

        public function registrocliente()
        {
              try {
                            $method = $_SERVER['REQUEST_METHOD'];
                            $response = [];

                            if ($method === "POST") {

                            $_POST = json_decode(file_get_contents('php://input'),true);

                                    if(empty($_POST['nombre']))
                                    {
                                        
                                        $response = [
                                         'status' => false,
                                         'msg' => 'nombre es requerido'
                                         ];
                                        JsonResponse($response,200);
                                        die();
                                    }

                                    if(!TestString($_POST['apellido']))
                                    {
                                        $response = [
                                         'status' => false,
                                         'msg' => 'el nombre es requerido'
                                         ];
                                        JsonResponse($response,200);
                                        die();
                                    }    

                                    if(!TestString($_POST['apellido']))
                                    {
                                        $response = [
                                         'status' => false,
                                         'msg' => 'el apellido es requerido'
                                         ];
                                        JsonResponse($response,200);
                                        die();
                                    }


                                    if(!testEmail($_POST['email']))
                                    {
                                        $response = [
                                         'status' => false,
                                         'msg' => 'el email es requerido'
                                         ];
                                        JsonResponse($response,200);
                                        die();
                                    }

                                    if(empty($_POST['password']))
                                    {
                                        
                                        $response = [
                                         'status' => false,
                                         'msg' => 'el password es requerido'
                                         ];
                                        JsonResponse($response,200);
                                        die();
                                    }




                                    $strNombre = ucwords(strtolower($_POST['nombre']));
                                    $strApellido = ucwords(strtolower($_POST['apellido']));
                                    $strpsw = hash("SHA256", $_POST['password']);
                                    $strEmail = strClean($_POST['email']);



                                    $request = $this->model->setCliente(
                                                                        $strNombre,
                                                                        $strApellido,
                                                                        $strEmail,
                                                                        $strpsw
                                                                    );

            if ($request > 0) {

                $response = [
                    'status' => true,
                    'msg' => 'Usuario registrado correctamente',
                    'id_usuario' => $request
                ];

            } else {

                $response = [
                    'status' => false,
                    'msg' => 'No fue posible registrar el usuario'
                ];
            }



                            $code = 200;

                            }  else {

                                $response = [
                                'status' => false,
                                'msg' => 'Método no permitido: ' . $method
                                ];

                            $code = 400;
                            }

                            JsonResponse($response,$code);
                            die();

                        } catch (Exception $e) {

                        http_response_code(500);
                         echo json_encode([
                        'status' => false,
                        'msg' => $e->getMessage()
                        ]);
                        } die();
        }

           public function index()
    {
        echo "Authjwt funcionando";
    }


           public function crearapp(){

    try {

        $method = $_SERVER['REQUEST_METHOD'];
        $response = [];

        if ($method === "POST") {

            $_POST = json_decode(file_get_contents('php://input'), true);

            if(empty($_POST['email']) || !testEmail($_POST['email'])){
                JsonResponse([
                    'status' => false,
                    'msg' => 'Email inválido o requerido'
                ],200);
                die();
            }

            if(empty($_POST['scope'])){
                JsonResponse([
                    'status' => false,
                    'msg' => 'El scope es requerido'
                ],200);
                die();
            }

            $strEmail = strClean($_POST['email']);
            $strScope = strClean($_POST['scope']);

            $arrCliente = $this->model->getCliente($strEmail);

            if(empty($arrCliente)){

                $response = [
                    'status' => false,
                    'msg' => 'El usuario no existe'
                ];

            } else {

                $intClienteJwtId = $arrCliente['id_clientejwt'];

                $nombreCompleto = $arrCliente['nombres'].' '.$arrCliente['apellidos'];
                $strScopeApp = $strEmail.' '.$strScope;

                $client_id = hash("SHA256",$nombreCompleto).hash("SHA256",$strScopeApp);
                $key_secret = hash("SHA256",$strScopeApp).hash("SHA256",$nombreCompleto);

                $request = $this->model->setScope(
                    $strScope,
                    $client_id,
                    $key_secret,
                    $intClienteJwtId
                );

                if($request){
    $response = [
        "status" => true,
        "msg" => "Scope creado correctamente",
        "client_id" => $client_id,
        "key_secret" => $key_secret
    ];
}else{
    $response = [
        "status" => false,
        "msg" => "El scope ya existe"
    ];
                }
            }

            $code = 200;

        } else {

            $response = [
                'status' => false,
                'msg' => 'Método no permitido: ' . $method
            ];

            $code = 400;
        }

        JsonResponse($response,$code);
        die();

    } catch (Exception $e) {

        http_response_code(500);
        echo json_encode([
            'status' => false,
            'msg' => $e->getMessage()
        ]);
        die();
    }
}


public function token(){
    try {
        $method = $_SERVER['REQUEST_METHOD'];
        
        if($method == "POST") {
      
            $user = $_SERVER['PHP_AUTH_USER'] ?? '';
            $pass = $_SERVER['PHP_AUTH_PW'] ?? '';
            $grantType = $_POST['grant_type'] ?? '';

            if(empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW'])){
            $response = array('status' => false, 'msg' => 'Autorización requerida');
            jsonResponse($response,200);
            die();
            }

            if(empty($_POST['grant_type']) || $_POST['grant_type'] != 'client_credentials'){
            $response = array('status' => false, 'msg' => 'Error en los parámetros requeridos');
            jsonResponse($response,200);
            die();
            }

            ob_clean();
            $request = $this->model->getScopeAuth($user, $pass);
            $code = 200;


            if($request > 0){

                   $idScope      = $request['id_scope'];
                   $scope        = $request['scope'];
                   $idclientejwt = $request['id_clientejwt'];
                   $email        = $request['email'];

                   $time = time();

                    // 1 M = 60
                    // 1 H = 3600
                    // 1 D = 86400
                    // 1 S = 604800
   
                    $expires_in = $time + (60 * 60 * 24 * 7); // es 604800

                    $arrPayLoad = array(
                        'id_sp' => $idScope,
                        'scope' => $scope,
                        'email' => $email,
                        'iat'   => $time,
                        'exp'   => $expires_in
                    );

                    $tokenJWT = JWT::encode($arrPayLoad, KEYJWT, 'HS256');
                    $insertToken = $this->model->setTokenDB($idclientejwt,$idScope,$tokenJWT,$expires_in);

                 //   $toke = "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpZF9zcCI6MSwic2NvcGUiOiJiYXNpYyIsImVtYWlsIjoiZnJhbmNvMkBpbmZvMy5jb20iLCJpYXQiOjE3NzE5ODY5NzUsImV4cCI6MTc3MjU5MTc3NX0.7mQITDdTb9CfksmVsSvzDW7uK-r9wFKVurv9Wm7ivyw";
                 //   $decoded = JWT::decode($toke, new Key(KEYJWT, 'HS256'));

                  //  dep($tokenJWT);
                  //  dep($decoded);
                    if($insertToken > 0){
                    $arrData = array('id' => $idScope,
                    'access_token' => $tokenJWT,
                    'token_type' => "Bearer",
                    'expires_in' => $expires_in,
                    'scope' => $scope
                    );
                     $response = array('status' => true , 'msg' => 'Token generado', 'data' => $arrData);
                    }else{
                     $response = array('status' => false , 'msg' => 'Error al registrar token, consulte al administrador');
                    }


            }else{
                $response = array('status' => false , 'msg' => 'error de autenticacion');
            }


        } else {
            $response = array('status' => false , 'msg' => 'Método no permitido');
            $code = 405; 
        }

        jsonResponse($response, $code);
        die();

    } catch (Exception $e) {
        jsonResponse(['status' => false, 'msg' => $e->getMessage()], 500);
        die();
    }
}


public function tokenValidate($token){
    try {
        $method = $_SERVER['REQUEST_METHOD'];
        $response = [];
        if($method == "GET")
        {
            if(empty($token)){
             $response = array('status' => false , 'msg' => 'Error en el parametro ');
            jsonResponse($response,200);
            die();
            }

            $tokenJwt = strClean($token);
            $request = $this->model->getToken($token);
            if(empty($request)){
                $response = array('status' => false , 'msg' => 'el token no es valido');
            }else{

                $token = $request['access_token'];
                $decoded = JWT::decode($token, new Key(KEYJWT, 'HS256'));

                $response = array(
                    'status' => true, 
                    'msg' => 'Token válido',
                    'data' => $decoded
                );
            }
            $code = 200;
        }else{
            $response = array('status' => false , 'msg' => 'Error en la solicitud '.$method);
            $code = 400;
        }
        jsonResponse($response,$code);
        die();
    } catch (Exception $e) {
        $response = array('status' => false , 'msg' => $e->getMessage());

    }
    die();
}


    
    }