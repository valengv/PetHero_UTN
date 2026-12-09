<?php
    namespace Controllers;
    
    use Models\Pet as Pet;

    use Exception;
    
    use Controllers\FileController as FileController;
    
    // use to bdd
    use DAO_SQL\PetDAO as PetDAO;
    use DAO_SQL\PetFileDAO as PetFileDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\Connection as Connection;

    class PetController 
    {
        public function __construct()
        {
            
        }


        public function ShowList($alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {
                    $petDAO = new PetDAO();
                    $petsList = array();
    
                    $petsList = $petDAO->GetByOwner($_SESSION['idOwner']);
                }
                catch(Exception $ex)
                {
                    $alert = [
                            "type" => "danger",
                            "text" => $ex->getMessage()
                        ];
                }

                require_once(VIEWS_PATH . "PetsProfiles.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        public function ShowView_Profile($id = null, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {
                    $pet = $this->_GetOwnPet($id);
                    $files = (new PetFileDAO())->GetByPet($id);
                }
                catch(Exception $ex)
                {
                    $this->ShowList(["type" => "danger", "text" => $ex->getMessage()]);
                    return;
                }

                require_once(VIEWS_PATH . "PetProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        public function ShowModifyProfile_Pet($id = null, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {
                    $pet = $this->_GetOwnPet($id);
                    $files = (new PetFileDAO())->GetByPet($id);
                }
                catch(Exception $ex)
                {
                    $this->ShowList(["type" => "danger", "text" => $ex->getMessage()]);
                    return;
                }

                require_once(VIEWS_PATH . "ModifyPetProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        /** Devuelve la mascota solo si es del dueño logueado. */
        public function _GetOwnPet($id)
        {
            $pet = (new PetDAO())->GetById($id);

            if ($pet == null || $pet->getId_owner() != $_SESSION['idOwner'])
            {
                throw new Exception("La mascota no existe");
            }

            return $pet;
        }

        /**
         * Si el envio supera post_max_size (PHP lo descarta completo y $_POST llega vacio),
         * se avisa con un mensaje claro en lugar de "Completá todos los datos".
         */
        private function _CheckPostTooLarge()
        {
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0)
            {
                throw new Exception("Los archivos superan el tamaño máximo permitido (fotos: 5 MB cada una, video: 20 MB)");
            }
        }

        /**
         * RF2/RF11 - Alta de mascota (perro o gato) con sus archivos:
         * foto y plan de vacunacion (imagenes, obligatorias) y video (opcional).
         */
        public function CreatePet ($imgFile = null, $name = null, $radio_option = null, $breed = null, $size = null, $pvFile = null, $video = null, $info = '', $video_duration = null)
        {
            if (isset($_SESSION['idOwner']))
            {
                $connection = null;
                $id_pet = null;
                $alert = '';

                try
                {
                    $this->_CheckPostTooLarge();

                    $fileController = new FileController();
                    $petDAO = new PetDAO();
                    $petFileDAO = new PetFileDAO();
                    $pet = new Pet();

                    $name = trim((string) $name);
                    $breed = trim((string) $breed);

                    if ($name == '' || $breed == '' || !in_array($radio_option, array('1', '2'), true) || !in_array($size, array('1', '2', '3'), true))
                    {
                        throw new Exception("Completá todos los datos de la mascota");
                    }

                    if (!\Services\CareRules::IsValidBreed($radio_option == '1' ? 'Perro' : 'Gato', $breed))
                    {
                        throw new Exception("Elegí una raza que corresponda al tipo de mascota");
                    }

                    // se validan los archivos antes de crear la mascota
                    if (!is_array($imgFile) || $imgFile['error'] == UPLOAD_ERR_NO_FILE || !is_array($pvFile) || $pvFile['error'] == UPLOAD_ERR_NO_FILE)
                    {
                        throw new Exception("La foto y el plan de vacunación son obligatorios");
                    }

                    $connection = Connection::GetInstance();
                    $connection->BeginTransaction();

                    // -> SETs PET
                    $pet->setId_owner($_SESSION['idOwner']);
                    $pet->setName($name);
                    $pet->setType($radio_option);
                    $pet->setBreed($breed);
                    $pet->setSize($size);
                    $pet->setInfo($info);
                    // <- SETs PET

                    $id_pet = $petDAO->Add($pet);

                    $img = $fileController->_Upload($imgFile, 'img', $id_pet);
                    $pv = $fileController->_Upload($pvFile, 'pv', $id_pet);
                    $vid = $fileController->_Upload($video, 'video', $id_pet, $video_duration);

                    foreach (array($img, $pv, $vid) as $petFile)
                    {
                        if ($petFile != null)
                        {
                            $petFileDAO->Save($petFile);
                        }
                    }

                    $petDAO->SetFiles($id_pet, $img->getUrl(), $pv->getUrl(), ($vid != null) ? $vid->getUrl() : null);

                    $connection->Commit();

                    $alert = ["type" => "success", "text" => "Mascota agregada"];
                }
                catch(Exception $ex)
                {
                    if ($connection != null)
                    {
                        $connection->RollBack();
                    }

                    if ($id_pet != null)
                    {
                        (new FileController())->_DeletePetFolder($id_pet);
                    }

                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                $this->ShowList($alert);
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        /**
         *  FALTAN AGREGAR LOS PARAMETROS -> $imgFile - $pvFile - $video
         *  AGREGAR A LA VISTA (CUANDO SE LOGRE GUARDAR Y MOSTRAR ARCHIVOS)
         *  PARA LUEGO DAR OPCION A MODIFICARLOS
         */
        /**
         * RF3 - Modifica la mascota. Los archivos son opcionales: si se sube uno nuevo reemplaza al anterior
         * (y la casilla "quitar video" elimina el video).
         */
        public function UpdateProfile_Pet($id = null, $name = null, $breed = null, $size = null, $info = '', $imgFile = null, $pvFile = null, $video = null, $video_duration = null, $remove_video = null)
        {
            if (!isset($_SESSION['idOwner']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            $alert = '';

            try
            {
                $this->_CheckPostTooLarge();

                $current = $this->_GetOwnPet($id);

                $petDAO = new PetDAO();
                $petFileDAO = new PetFileDAO();
                $fileController = new FileController();
                $pet = new Pet();

                if (trim((string) $name) == '' || trim((string) $breed) == '')
                {
                    throw new Exception("Completá todos los datos de la mascota");
                }

                // -> SETs PET
                $pet->setName(trim($name));
                $pet->setBreed(trim($breed));

                if(($size != 1) && ($size != 2) && ($size != 3))
                {
                    $id_size = $petDAO->GetIdSize($size);
                    $pet->setSize($id_size);
                }
                else
                {
                    $pet->setSize($size);
                }
                
                $pet->setInfo($info);
                // <- SETs PET

                if (!\Services\CareRules::IsValidBreed($current->getType(), trim($breed)))
                {
                    throw new Exception("Elegí una raza que corresponda al tipo de mascota");
                }

                // con reservas activas no se cambian los datos con los que el guardian acepto
                $changed = trim($breed) != $current->getBreed() || $pet->getSize() != $petDAO->GetIdSize($current->getSize());

                if ($changed && (new ReservationDAO())->PetHasActiveReservation($id, '1000-01-01', '9999-12-31'))
                {
                    throw new Exception("No podés cambiar la raza o el tamaño de una mascota con reservas activas");
                }

                // primero se validan y suben los archivos nuevos (si falla alguno no se modifica nada)
                $old = $petFileDAO->GetByPet($id);
                $new = array(
                    'img' => $fileController->_Upload($imgFile, 'img', $id),
                    'pv' => $fileController->_Upload($pvFile, 'pv', $id),
                    'video' => $fileController->_Upload($video, 'video', $id, $video_duration)
                );

                $petDAO->Update($id, $pet);

                foreach ($new as $kind => $petFile)
                {
                    if ($petFile != null)
                    {
                        $petFileDAO->Save($petFile);

                        if (isset($old[$kind]))
                        {
                            $fileController->_Delete($old[$kind]->getUrl());
                        }
                    }
                }

                if ($remove_video != null && $new['video'] == null && isset($old['video']))
                {
                    $petFileDAO->RemoveByKind($id, 'video');
                    $fileController->_Delete($old['video']->getUrl());
                }

                $files = $petFileDAO->GetByPet($id);

                $petDAO->SetFiles(
                    $id,
                    isset($files['img']) ? $files['img']->getUrl() : null,
                    isset($files['pv']) ? $files['pv']->getUrl() : null,
                    isset($files['video']) ? $files['video']->getUrl() : null
                );

                $alert = ["type" => "success", "text" => "Mascota modificada"];
            }
            catch(Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            // si el envio llego vacio (por ejemplo, archivos demasiado pesados) no hay id: se vuelve a la lista con el aviso
            if ($id == null)
            {
                $this->ShowList($alert);
                return;
            }

            $this->ShowView_Profile($id, $alert);
        }

        public function Remove ($id = null)
        {
            if (!isset($_SESSION['idOwner']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            try
            {
                $petDAO = new PetDAO();
                $this->_GetOwnPet($id);

                // borrar una mascota arrastraria sus reservas, cupones y reseñas (historial del guardian)
                if ((new ReservationDAO())->PetHasReservations($id))
                {
                    throw new Exception("No se puede eliminar una mascota que tiene reservas (activas o en el historial)");
                }

                $petDAO->Remove($id);
                (new FileController())->_DeletePetFolder($id);

                $alert = ["type" => "success", "text" => "Mascota eliminada"];
            }
            catch(Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            $this->ShowList($alert);
        }

        
    }

?>