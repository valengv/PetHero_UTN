<?php
    namespace Controllers;

    use Controllers\OwnerController as OwnerController;
    use Controllers\GuardianController as GuardianController;

    use DAO_SQL\GuardianDAO as GuardianDAO;
    use DAO_SQL\OwnerDAO as OwnerDAO;

    use Services\Mailer as Mailer;

    use Exception;

    class AuthController
    {
        public function Index($message = "")
        {
            if ((isset($_SESSION['idOwner'])) || (isset($_SESSION['idGuardian'])))
            {
                session_destroy();
            }

            require_once(VIEWS_PATH."Home.php");
        }
        
        // -> PUBLIC FUNCTIONs

        // VISTA REGISTRO
        
        public function ShowRegist()
        {
            require_once(VIEWS_PATH . "Register.php");
        }

        // VISTA LOGIN (INICIO)

        public function ShowLogin()
        {
            require_once(VIEWS_PATH . "Home.php");
        }

        // VISTA RECOVER PASSWORD (RECUPERAR CONTRASEÑA)

        public function ShowRecoverPassword()
        {
            require_once(VIEWS_PATH . "RecoverPassword.php");
        }

        // FUNCION -> INICIAR SESION

        public function Login($email = null, $password = null)
        {
            try
            {
                if ($email == null || $password == null) // VALIDACION X SEGURIDAD
                {
                    header("location: " . FRONT_ROOT . "Auth/ShowLogin"); 
                }
                else
                {   
                    $ownerDAO = new OwnerDAO;
                    $guardianDAO = new GuardianDAO;
        
                    $user1 = $ownerDAO->GetByEmail($email); // USER1 → OWNER
                    $user2 = $guardianDAO->GetByEmail($email); // USER2 → GUARDIAN
    
                    if ($user1 != null) // LOGIN -> OWNER
                    {
                        if ($this->CheckPassword($password, $user1->getPassword(), $ownerDAO, $user1->getId_owner()))
                        {
                            session_regenerate_id(true); // NEW SESSION ID
                            $_SESSION = array();
                            $_SESSION['idOwner'] = $user1->getId_owner(); // SET ID_OWNER IN $_SESSION
        
                            // -> REDIRECTION TO HOME_OWNER
                            header("location: " . FRONT_ROOT . "Owner/ShowHome_Owner");
                            // <- REDIRECTION TO HOME_OWNER
                        }
                        else
                        {
                            throw new Exception('Usuario y/o Contraseña incorrectos');
                        }
                    }
                    else if ($user2 != null) // LOGIN -> GUARDIAN
                    {
                        if ($this->CheckPassword($password, $user2->getPassword(), $guardianDAO, $user2->getId_guardian()))
                        {
                            session_regenerate_id(true); // NEW SESSION ID
                            $_SESSION = array();
                            $_SESSION['idGuardian'] = $user2->getId_guardian(); // SET ID_GUARDIAN IN $_SESSION
        
                            // -> REDIRECTION TO HOME_GUARDIAN
                            header("location: " . FRONT_ROOT . "Guardian/ShowHome_Guardian");
                            // <- REDIRECTION TO HOME_GUARDIAN
                        }
                        else
                        {
                            throw new Exception('Usuario y/o Contraseña incorrectos');
                        }
        
                    }
                    else
                    {
                        throw new Exception('Usuario y/o Contraseña incorrectos');
                    }
                }
            } 
            catch (Exception $ex)
            {
                if (strcmp($ex->getMessage(), "Usuario y/o Contraseña incorrectos") === 0)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage(),
                        "text2" => "Recuperar contraseña"
                    ];
                }
                else
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                // -> REDIRECTION TO LOGIN_VIEW
                require_once(VIEWS_PATH . "Home.php");
                // <- REDIRECTION TO LOGIN_VIEW
            }
        }

        // FUCTION -> RECUPERAR CONTRASEÑA (RF16)
        // Las contraseñas se guardan con hash (no se pueden leer), por eso se genera una
        // contraseña temporal, se guarda su hash y se envia esa contraseña por mail.

        public function RecoverPassword($email = null, $dni = null)
        {
            try
            {
                $ownerDAO = new OwnerDAO;
                $guardianDAO = new GuardianDAO;
    
                $user1 = $ownerDAO->GetByEmail($email); // USER1 → OWNER
                $user2 = $guardianDAO->GetByEmail($email); // USER2 → GUARDIAN

                if ($user1 != null)
                {
                    $user = $user1;
                    $dao = $ownerDAO;
                    $id = $user1->getId_owner();
                }
                else if ($user2 != null)
                {
                    $user = $user2;
                    $dao = $guardianDAO;
                    $id = $user2->getId_guardian();
                }
                else
                {
                    throw new Exception('El email ingresado no se encuentra entre los usuarios registrados');
                }

                if ($user->getDni() != $dni)
                {
                    throw new Exception('El dni no es valido');
                }

                $newPassword = $this->GenerateTemporaryPassword();

                Mailer::Send(
                    $user->getEmail(),
                    'Restauracion de contrasenia',
                    'Tu nueva contrasenia temporal es: <b>' . $newPassword . '</b><br>Ingresa con ella y cambiala desde tu perfil.'
                );

                // Recien si el mail salio bien se cambia la clave
                $dao->UpdatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT));

                $alert = [
                    "type" => "success", 
                    "text" => "Enviamos el email a " . $user->getEmail() . " con la nueva contraseña"
                ];

                // -> REDIRECTION TO LOGIN_VIEW
                require_once(VIEWS_PATH . "Home.php");
                // <- REDIRECTION TO LOGIN_VIEW
            } 
            catch (Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
                // -> REDIRECTION TO RECOVER_VIEW
                require_once(VIEWS_PATH . "RecoverPassword.php");
                // <- REDIRECTION TO RECOVER_VIEW
            }
        }

        // FUNCION -> CERRAR SESION

        public function Logout()
        {
            session_destroy();

            // -> REDIRECTION TO LOGIN_VIEW
            header ("location: " . FRONT_ROOT . "Auth/ShowLogin"); 
            // <- REDIRECTION TO LOGIN_VIEW
        }

        // REGISTRO DE UN OWNER/GUARDIAN
        
        public function Register($name = null, $last_name = null, $dni = null, $tel = null, $email = null, $password = null, $radio_option = null, $street = '', $nro = '', $cost = '', $care_dogs = null, $care_cats = null, $dog_sizes = array(), $max_pets = null)
        {
            try
            {
                // VALIDACION X SEGURIDAD
                if ($name == null || $last_name == null || $dni == null || $tel == null || $email == null || $password == null || $radio_option == null)
                {
                    header("location: " . FRONT_ROOT . "Auth/ShowRegist"); 
                }
                else
                {   
                    // VALIDACION 'SI EXISTE' UN EMAIL O DNI 
                    if (($this->checkExistenceEmail($email) == false) && ($this->checkExistenceDni($dni) == false))
                    {
                        // se valida antes de crear la cuenta
                        $prefs = ($radio_option == 'guardian') ? \Services\CareRules::ParsePreferences($care_dogs, $care_cats, $dog_sizes, $max_pets) : null;

                        \Services\Validation::CheckPassword($password);

                        $hash = password_hash($password, PASSWORD_DEFAULT);

                        if ($radio_option == 'dueño')
                        {
                            $ownerController = new OwnerController();
                            $ownerController->_RegisterOwner($name, $last_name, $dni, $tel, $email, $hash);
                        } 
                        else if ($radio_option == 'guardian')
                        {
                            $guardianController = new GuardianController();
                            $guardianController->_RegisterGuardian($name, $last_name, $dni, $tel, $email, $hash, $street, $nro, $prefs, $cost);
                        }
                        else 
                        {
                            header("location: " . FRONT_ROOT . "Auth/ShowRegist"); 
                            return;
                        }
                        
                        $alert = array("type" => "success", "text" => "Registro exitoso");
                        
                        // -> REDIRECTION TO LOGIN_VIEW
                        require_once(VIEWS_PATH . "Home.php");
                        // <- REDIRECTION TO LOGIN_VIEW
                    }
                    else
                    {
                        throw new Exception('El Email o DNI ya estan registrados');
                    }
                }
            }
            catch (Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];

                // -> REDIRECTION TO REGISTER_VIEW
                require_once(VIEWS_PATH . "Register.php");
                // <- REDIRECTION TO REGISTER_VIEW
            }
        }
        
        // <- PUBLIC FUNCTIONs
        
        // -> THIS FUNCTIONs

        /**
         * Compara la clave ingresada con la guardada. Si la guardada es una clave vieja en
         * texto plano (base anterior a este cambio), la acepta y la reemplaza por su hash.
         */
        private function CheckPassword($typed, $stored, $dao, $id)
        {
            if (password_get_info($stored)['algo'] !== null && password_get_info($stored)['algo'] !== 0)
            {
                return password_verify($typed, $stored);
            }

            if (hash_equals((string) $stored, (string) $typed))
            {
                $dao->UpdatePassword($id, password_hash($typed, PASSWORD_DEFAULT));
                return true;
            }

            return false;
        }

        private function GenerateTemporaryPassword()
        {
            $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $password = '';

            for ($i = 0; $i < 10; $i++)
            {
                $password .= $chars[random_int(0, strlen($chars) - 1)];
            }

            return $password;
        }
        
        private function checkExistenceEmail($email)
        {
            $ownerDAO = new OwnerDAO;
            $guardianDAO = new GuardianDAO;

            if ($ownerDAO->getByEmail($email) || $guardianDAO->getByEmail($email))
            {
                return true; // EXISTE
            }
            else
            {
                return false; // NO EXISTE
            }
        }

        private function checkExistenceDni($dni)
        {
            $ownerDAO = new OwnerDAO;
            $guardianDAO = new GuardianDAO;

            if ($ownerDAO->getByDni($dni) || $guardianDAO->getByDni($dni))
            {
                return true; // EXISTE
            }
            else
            {
                return false; // NO EXISTE
            }
        }

        // <- THIS  FUNCTIONs

    }

?>
