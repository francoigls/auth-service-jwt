<?php

class AuthjwtModel extends Mysql
{
    private $strNombre;
    private $strApellido;
    private $strEmail;
    private $strPassword;
    private $idcliente;
    private $strScope;
    private $strClientId;
    private $strKeySecret;
    private $intScopeid;
    private $strToken;
    private $strEpires;


    public function __construct()
    {
        parent::__construct();
    }

    public function setCliente(string $nombre, string $apellido, string $email, string $password)
    {
        $this->strNombre   = $nombre;
        $this->strApellido = $apellido;
        $this->strEmail    = $email;
        $this->strPassword = $password;
        $sql = "SELECT id_clientejwt 
                FROM cliente_jwt 
                WHERE email = :email";

        $arrData = [
            ":email" => $this->strEmail
        ];

        $request = $this->select($sql, $arrData);

        if (empty($request)) {

            $queryInsert = "INSERT INTO cliente_jwt(
                                nombres,
                                apellidos,
                                email,
                                password,
                                created_at,
                                status
                            ) VALUES (
                                :nombres,
                                :apellidos,
                                :email,
                                :password,
                                NOW(),
                                1
                            )";

            $arrInsert = [
                ":nombres"   => $this->strNombre,
                ":apellidos" => $this->strApellido,
                ":email"     => $this->strEmail,
                ":password"  => $this->strPassword
            ];

            return $this->insert($queryInsert, $arrInsert);

        } else {

            return "exist";
        }
    }

    public function getCliente(string $email){

            $this->strEmail = $email;

             $sql = "SELECT * FROM cliente_jwt WHERE email = :email AND status = 1";

            $arrData = [
            ":email" => $email
            ];

            return $this->select($sql, $arrData);

    }


    public function setScope(string $scope, string $cliente_id, string $key_secret, int $clientejwt_id)
{
    $this->strScope      = $scope;
    $this->strClientId   = $cliente_id;
    $this->strKeySecret  = $key_secret;
    $this->idcliente     = $clientejwt_id;

    $sql = "SELECT id_scope 
            FROM scope_jwt 
            WHERE scope = :scope 
            AND clientejwt_id = :clienteid 
            AND status != 0";

    $arrData = [
        ":scope"     => $this->strScope,
        ":clienteid" => $this->idcliente
    ];

    $request = $this->select($sql, $arrData);

    if (!empty($request)) {
        return false; 
    }

    $sql_insert = "INSERT INTO scope_jwt
                   (scope, client_id, key_secret, clientejwt_id, created_at, status)
                   VALUES
                   (:scope, :clid, :ksecret, :clienteid, NOW(), 1)";

    $arrInsert = [
        ":scope"     => $this->strScope,
        ":clid"      => $this->strClientId,
        ":ksecret"   => $this->strKeySecret,
        ":clienteid" => $this->idcliente
    ];

    $request_insert = $this->insert($sql_insert, $arrInsert);
    return $request_insert;
}

public function getScopeAuth(string $client_id, string $key_secret){

    $this->strKeySecret = $key_secret;
    $this->strClientId = $client_id;

    $sql = "SELECT s.id_scope, s.scope, c.id_clientejwt, c.email
            FROM scope_jwt s
            INNER JOIN cliente_jwt c
                ON s.clientejwt_id = c.id_clientejwt
            WHERE s.client_id = BINARY :clid
              AND s.key_secret = BINARY :ksecret
              AND s.status = 1";

    $arrData = array(
        ":clid"    => $this->strClientId,
        ":ksecret" => $this->strKeySecret
    );
    

    $request = $this->select($sql, $arrData);
    
   
    return $request;
}

public function setTokenDB(int $clientejwt_id, int $scope_id, string $token, string $expiration){

    $this->idcliente  = $clientejwt_id; 
    $this->intScopeid = $scope_id;  
    $this->strToken   = $token;
    $this->strEpires  = $expiration;

    $sql_insert = "INSERT INTO token_jwt(clientejwt_id,scope_id,access_token,expires_in)
                   VALUES(:clid,:scopeid,:token,:expires)";

    $arrData = array(
        ":clid"    => $this->idcliente,
        ":scopeid" => $this->intScopeid,
        ":token"   => $this->strToken,
        ":expires" => $this->strEpires
    );
    $request_insert = $this->insert($sql_insert,$arrData);
    return $request_insert;
}


public function getToken(string $token){
    $this->strToken = $token;
    $sql = "SELECT * FROM token_jwt WHERE access_token = BINARY :token";
    $arrData = array(":token" => $this->strToken);
    $request = $this->select($sql,$arrData);
    return $request;
}


    }