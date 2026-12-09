<?php
    namespace Controllers;

    use Controllers\GuardianController as GuardianController;

    use DAO_SQL\AvStayDAO as AvStayDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use Models\AvStay as AvStay;

    use Exception;

    class AvStayController 
    {
        public function __construct()
        {
            
        } 

        public function CreateAvStay ($first_day, $last_day) 
        {   
           $guardianController = new GuardianController();

            try
            {
                if (isset($_SESSION['idGuardian']))
                {  
                    $avStayDAO = new AvStayDAO;
                    $avStay = new AvStay;
        
                    if ($this->checkDiffDays($first_day, $last_day) == true)
                    {
                        if ($this->checkExistStayDays($_SESSION['idGuardian'], $first_day, $last_day) == true)
                        {
                            // -> SETs AvStay
                            $avStay->setId_keeper($_SESSION['idGuardian']);
                            $avStay->setFirst_day($first_day);
                            $avStay->setLast_day($last_day);
                            // <- SETs AvStay
                
                            // -> ADD AvStay TO DB
                            $avStayDAO->Add($avStay);
                            // <- ADD AvStay TO DB

                            $alert = [
                                "type" => "success",
                                "text" => "Estadia creada"
                            ];
                        }
                        else
                        {
                            throw new Exception('Las fechas ingresadas se superponen con otras ya establecidas');
                        }
                    }
                    else
                    {
                        throw new Exception('Las fechas ingresadas no son coherentes coherentes');
                    }
                }
                else
                {
                    header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                }  
            }
            catch (Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            $guardianController->ShowHome_Guardian($alert);
        }

        function checkDiffDays($first_day, $last_day)
        {
            $flag = false;
            
            if ($first_day >= date('Y-m-d'))
            {
                if ($last_day > $first_day)
                {
                    $flag = true;
                }
            }

            return $flag;
        }

        function checkExistStayDays($id_guardian, $first_day, $last_day)
        {
            $avStayDAO = new AvStayDAO;
            $avStay = new AvStay;
            $avStayList = array();

            $flag = true;

            $avStayList = $avStayDAO->GetByKeeper($id_guardian);

            foreach($avStayList as $avStay) 
            {
                if (($first_day >= $avStay->getFirst_day()) && ($last_day <= $avStay->getLast_day())) // si es/esta contenida en otra existente
                {
                    $flag = false; // SI EXISTE (NO SE PODRIA CREAR)
                }
                else if ((($first_day >= $avStay->getFirst_day()) && ($first_day <= $avStay->getLast_day())) && ($last_day >= $avStay->getLast_day())) // una parte contenido (Fd)
                {
                    $flag = false; // SI EXISTE (NO SE PODRIA CREAR)
                }
                else if ($first_day <= $avStay->getFirst_day() && (($last_day >= $avStay->getFirst_day()) && ($last_day <= $avStay->getLast_day()))) // una parte contenido (Ld)
                {
                    $flag = false; // SI EXISTE (NO SE PODRIA CREAR)
                }
                else if ($first_day <= $avStay->getFirst_day() && ($last_day >= $avStay->getLast_day())) // contiene a una existente
                {
                    $flag = false; // SI EXISTE (NO SE PODRIA CREAR)
                }
            }

            return $flag;
        }

        public function RemoveStay($id = null)
        {
            if (!isset($_SESSION['idGuardian']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            $guardianController = new GuardianController();

            try
            {
                $avStayDAO = new AvStayDAO();
                $stay = $avStayDAO->GetById($id);

                if ($stay == null || $stay->getId_keeper() != $_SESSION['idGuardian'])
                {
                    throw new Exception("La estadía no existe");
                }

                // no se puede borrar una estadia que cubre reservas vivas
                foreach ((new ReservationDAO())->GetActiveByGuardian($_SESSION['idGuardian']) as $reserv)
                {
                    if ($reserv->getFirst_day() <= $stay->getLast_day() && $reserv->getLast_day() >= $stay->getFirst_day())
                    {
                        throw new Exception("La estadía tiene reservas activas, cancelalas antes de eliminarla");
                    }
                }

                $avStayDAO->Remove($id);

                $alert = [
                    "type" => "success",
                    "text" => "Estadía eliminada"
                ];
            }
            catch(Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            $guardianController->ShowHome_Guardian($alert);
        }

    }

?>