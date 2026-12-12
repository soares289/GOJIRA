<?php

   class Engine extends GojiraCore{

      static function Render( $class, $proc, $param ){

         $class   = strtolower( $class );
         $proc    = strtolower( $proc );
         $globals = $GLOBALS['globals'];

         try{

            //Esses valores devem vir do [systemPath]/init.php
            $objData = Controller::Call( $class, $proc, $param, $globals );

            //Retorna o view
            $template_ext = $globals->cfg->getConfig( PROJECT_ID . '_ENGINE', 'TEMPLATE_EXTENSION', '.tpl,.html');
            $template_ext = explode(',', $template_ext);

            if( isset( $objData->view_file ) ){
               $file = $objData->view_file;
            } else {
               $file = $class . '/' . $proc;
            }
            
            //Aceita mais de uma extensão de arquivo
            $view_file = '';
            foreach( $template_ext as $ext ){
               if( file_exists( $globals->environment->viewPath . $file . $ext ) ){
                  $view_file = $globals->environment->viewPath . $file . $ext;
                  break;
               }
            }


            //Renderiza o view
            if( !empty( $view_file ) ){
            
               //Variáveis ficam no escopo do template para que renders aninhados não sobrescrevam as do template pai
               $template = $globals->smarty->createTemplate( $view_file, null, null, $globals->smarty );

               $template->assign( 'class'      , $class );
               $template->assign( 'proc'       , $proc );
               $template->assign( 'param'      , $param );
               $template->assign( 'objData'    , $objData );
               $template->assign( 'globals'    , $globals );
               $template->assign( 'env'        , $globals->environment );

               foreach( $globals as $index => $obj ){
                  if( !preg_match('/db|database|conn|connection|smarty/i', $index) ){
                     $template->assign( $index, $globals->$index );
                  }
               }

               return $template->fetch();
            } elseif( is_object($objData) || is_array($objData) ){
               header('Content-Type: application/json; charset=utf-8');
               return json_encode( $objData );
            } elseif( !is_object( $objData ) ){
               return $objData;
            }

         
         //Se der erro em alguma coisa, faz com que todos fiquem sabendo
         } catch( ControllerException $e ){
            
            if( Controller::Exists('Error') ){
               
               $error = Controller::Load( 'Error' );
               $param['class'] = $class;
               $param['proc']  = $proc;
               $param['error'] = $e;
               
               switch( $e->getCode() ){
                  case 0x1001:
                  case 0x1011:
                     header("HTTP/1.0 404 Not Found");
                     if( method_exists( $error, 'error_404' ) ){
                        echo Engine::Render( 'Error', 'error_404', $param );
                        exit;
                     } else {
                        throw( $e );
                     }
                     break;
                  case 0x1012:
                     header('HTTP/1.0 403 Forbidden');
                     if( method_exists( $error, 'error_403' ) ){
                        echo Engine::Render( 'Error', 'error_403', $param );
                        exit;
                     } else {
                        throw( $e );
                     }
                     break;
                  case 0x1002:
                     header('HTTP/1.1 500 Internal Server Error');
                     if( method_exists( $error, 'error_500' ) ){
                        echo Engine::Render( 'Error', 'error_500', $param );
                        exit;
                     } else {
                        throw( $e );
                     }
                     break;
                  default:
                     header('HTTP/1.1 500 Internal Server Error');
                     if( method_exists( $error, 'error_unknow' ) ){
                        echo Engine::Render( 'Error', 'error_unknow', $param );
                        exit;
                     } else {
                        throw( $e );
                     }
               }
            } else {
               header('HTTP/1.1 500 Internal Server Error');
               throw( $e );
            }

         } catch( Exception $e ){
            
            if( Controller::Exists('Error') ){
               
               $error = Controller::Load( 'Error' );
               $param['class'] = $class;
               $param['proc']  = $proc;
               $param['error'] = $e;
               
               header('HTTP/1.1 500 Internal Server Error');
               if( method_exists( $error, 'error_500' ) ){
                  echo Engine::Render( 'Error', 'error_500', $param );
               } elseif( method_exists( $error, 'error_unknow' ) ){
                  echo Engine::Render( 'Error', 'error_unknow', $param );
               } else {
                  throw( $e );
               }
            } else {
               throw( $e );
            }
         }
         
      }
      
      
   }
