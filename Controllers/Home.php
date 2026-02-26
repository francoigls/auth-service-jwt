<?php


    class Home extends Controllers{

        public function __construct()
        {       
               parent::__construct();
                
    
        }


        public function home($params){

            $data['datosPersonales'] = $this->model->datosPersonales();
           $this->Views->getView($this,"Home",$data);
        }

       
    }