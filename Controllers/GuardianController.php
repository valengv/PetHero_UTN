<?php
    namespace Controllers;

    use Controllers\ReviewController as ReviewController;

    use DAO_SQL\GuardianDAO as GuardianDAO;
    use DAO_SQL\AvStayDAO as AvStayDAO;
    use DAO_SQL\ReviewDAO as ReviewDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\PetDAO as PetDAO;
    use DAO_SQL\OwnerDAO as OwnerDAO;
    use DAO_SQL\MessageDAO as MessageDAO;
    use DAO_SQL\StatsDAO as StatsDAO;
    use DAO_SQL\ReservationReviewDAO as ReservationReviewDAO;

    use Models\Guardian as Guardian;
    use Models\AvStay as AvStay;
    use Models\Review as Review;
    use Models\Reservation as Reservation;
    use Models\ReservationForPet as ReservationForPet;

    use Exception;
    use Services\CareRules as CareRules;

    class GuardianController 
    {
        public function __construct() 
        {
            
        } 

        public function ShowHome_Guardian($alert = '')
        {
            if (isset($_SESSION['idGuardian']))
            {  
                try
                {
                    $guardian_DAO = new GuardianDAO();
                    $avStayDAO = new AvStayDAO();
                    $reservationDAO = new ReservationDAO();
    
                    $dailyReservs = array(); // reservas vivas (pendientes, aceptadas, confirmadas, en curso)
                    $pastReserv = array(); // historial (finalizadas, canceladas, rechazadas, vencidas)
    
                    $user = $guardian_DAO->GetById($_SESSION["idGuardian"]);
                    $avStayList = $avStayDAO->GetByKeeper($_SESSION["idGuardian"]);
                    $reservList = $reservationDAO->GetByGuardian($_SESSION["idGuardian"]);
    
                    $diffReservs = $this->_DiffReservs($reservList);

                    $dailyReservs = $diffReservs['daily'];
                    $pastReserv = $diffReservs['last'];
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "GuardianHome.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }  
        }

        public function ShowProfile_Guardian($alert = '')
        {   
            if (isset($_SESSION['idGuardian']))
            {         
                try
                {
                    $guardian_DAO = new GuardianDAO();
                    $reviewDAO = new ReviewDAO();

                    $user = $guardian_DAO->GetById($_SESSION["idGuardian"]);
                    $user_review = $reviewDAO->GetByIdGuardian($user->getId_guardian());
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "GuardianProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }  

        }

        public function ShowModifyProfile_Guardian($alert = '')
        {
            if (isset($_SESSION['idGuardian']))
            {         
                try
                {
                    $guardian_DAO = new GuardianDAO();
                    $reviewDAO = new ReviewDAO();
    
                    $user = $guardian_DAO->GetById($_SESSION["idGuardian"]);
                    $user_review = $reviewDAO->GetByIdGuardian($user->getId_guardian());
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "ModifyGuardianProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }  
        }

        public function ShowReservation($id = null, $alert = '')
        {
            if (isset($_SESSION['idGuardian']))
            {
                try
                {
                    $reservationDAO = new ReservationDAO();

                    $reserv = $reservationDAO->GetById($id);

                    if ($reserv == null || $reserv->getId_guardian() != $_SESSION['idGuardian'])
                    {
                        throw new Exception("La reserva no existe");
                    }

                    $petsXreserv = $reservationDAO->GetPetsByIdReservation($id);
                    $pets_and_owners = $this->_PutPetsForReservation($petsXreserv);

                    // un chat por cada dueño de la reserva, con sus mensajes sin leer
                    $messageDAO = new MessageDAO();
                    $chats = array();

                    foreach ($pets_and_owners as $pet_and_owner)
                    {
                        $idOwner = $pet_and_owner['owner']->getId_owner();

                        if (!isset($chats[$idOwner]))
                        {
                            $chats[$idOwner] = [
                                "owner" => $pet_and_owner['owner'],
                                "unread" => $messageDAO->CountUnreadConversation($id, $idOwner, 'guardian')
                            ];
                        }
                    }

                    $can_cancel = in_array($reserv->getStatus(), array('Aceptada', 'Confirmada'));
                    $can_decide = ($reserv->getStatus() == 'Pendiente');
                    $can_chat = in_array($reserv->getStatus(), ReservationController::ACTIVE_STATES) || ($reserv->getStatus() == 'Finalizada');

                    // total a cobrar por la reserva y seña (50%), segun el costo por dia del guardian
                    $guardian = (new GuardianDAO())->GetById($_SESSION['idGuardian']);
                    $total = $guardian->getCost() * $reserv->getTotal_days();
                    $deposit = $total / 2;
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];

                    $this->ShowHome_Guardian($alert);
                    return;
                }

                require_once(VIEWS_PATH . "Reservation_ViewGuardian.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        /**
         * RF20 - Panel de ingresos del guardian: señas cobradas e ingresos estimados por mes,
         * reservas por estado y calificacion.
         */
        public function ShowDashboard($alert = '')
        {
            if (isset($_SESSION['idGuardian']))
            {
                try
                {
                    $guardian_DAO = new GuardianDAO();
                    $reviewDAO = new ReviewDAO();
                    $statsDAO = new StatsDAO();
                    $reservationReviewDAO = new ReservationReviewDAO();

                    $user = $guardian_DAO->GetById($_SESSION["idGuardian"]);
                    $user_review = $reviewDAO->GetByIdGuardian($_SESSION["idGuardian"]);
                    $statusCount = $statsDAO->CountByStatus($_SESSION["idGuardian"]);
                    $incomeByMonth = $statsDAO->IncomeByMonth($_SESSION["idGuardian"]);
                    $lastReviews = $reservationReviewDAO->GetByGuardian($_SESSION["idGuardian"], 5);

                    $totalDeposits = 0;
                    $totalExpected = 0;
                    $totalPets = 0;

                    foreach ($incomeByMonth as $month)
                    {
                        $totalDeposits += $month['deposits'];
                        $totalExpected += $month['expected'];
                        $totalPets += $month['pets'];
                    }
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "Dashboard_ViewGuardian.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        public function _RegisterGuardian($name, $last_name, $dni, $tel, $email, $password, $street, $nro, $prefs, $cost)
        {
            try
            {
                $guardianDAO = new GuardianDAO();
                $reviewDAO = new ReviewDAO();
                $guardian = new Guardian();
                $reviewController = new ReviewController();
    
                $last_guardian = new Guardian;
    
                $address = $street . " " . $nro;
                
                // -> SETs GUARDIAN
                $guardian->setName($name);
                $guardian->setLast_name($last_name);
                $guardian->setDni($dni);
                $guardian->setTelephone($tel);
                $guardian->setEmail($email);
                $guardian->setPassword($password);
                $guardian->setAddress($address);
                $guardian->setPreferences($prefs);
                $guardian->setCost($cost);
                // <- SETs GUARDIAN 
    
                // -> ADD GUARDIAN
                $guardianDAO->Add($guardian);
                // <- ADD GUARDIAN
    
                // → GET LAST_GUARDIAN CON EL EMAIL
                $last_guardian = $guardianDAO->GetByEmail($email);
                $last_idGuardian = $last_guardian->getId_guardian();
                // ← GET LAST_GUARDIAN CON EL EMAIL
                
                // → GET LAST_GUARDIAN CON EL EMAIL
                $last_guardian = $guardianDAO->GetByEmail($email);
                $last_idGuardian = $last_guardian->getId_guardian();
                // ← GET LAST_GUARDIAN CON EL EMAIL
    
                $reviewController->_CreateNewReview($last_idGuardian); 
            }
            catch(Exception $ex)
            {
                $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
            }
        }

        public function UpdateProfile_Guardian($id, $name, $last_name, $tel, $password = null, $address = null, $cost = null, $care_dogs = null, $care_cats = null, $dog_sizes = array(), $max_pets = null)
        {
            try
            {
                if (!isset($_SESSION['idGuardian']))
                {
                    header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                    return;
                }

                $id = $_SESSION['idGuardian']; // solo se puede modificar el propio perfil

                $guardianDAO = new GuardianDAO();
                $guardian = new Guardian();

                // clave vacia = no cambiarla; si viene una nueva se valida y se guarda con hash
                if ($password != null && $password !== '')
                {
                    \Services\Validation::CheckPassword($password);
                }

                $hash = ($password == null || $password === '')
                    ? $guardianDAO->GetById($id)->getPassword()
                    : password_hash($password, PASSWORD_DEFAULT);
                
                // -> SETs GUARDIAN
                $guardian->setName($name);
                $guardian->setLast_name($last_name);
                $guardian->setTelephone($tel);
                $guardian->setPassword($hash);
                $guardian->setAddress($address);
    
                $prefs = CareRules::ParsePreferences($care_dogs, $care_cats, $dog_sizes, $max_pets);
                $guardian->setPreferences($prefs);

                // no se puede dejar afuera lo que ya esta comprometido en reservas vivas
                $reservationDAO = new ReservationDAO();

                foreach ($reservationDAO->GetOccupancy($id, true) as $row)
                {
                    if (CareRules::Incompatibility($guardian, $row['type'], $row['size']) != null)
                    {
                        throw new Exception("No podés quitar esa preferencia: tenés reservas activas o pendientes que la usan");
                    }
                }

                if ($prefs['max'] < CareRules::PeakOccupancy($reservationDAO->GetOccupancy($id)))
                {
                    throw new Exception("El cupo no puede ser menor a las mascotas que ya aceptaste para un mismo día");
                }

                $guardian->setCost($cost);
                // <- SETs GUARDIAN 
    
                // -> UPDATE GUARDIAN
                $guardianDAO->Update($id, $guardian);
                // <- UPDATE GUARDIAN
            }
            catch(Exception $ex)
            {
                $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
            }

            $this->ShowProfile_Guardian(isset($alert) ? $alert : '');
        }

        /**
        *	@param Array -> listado de reservas
        */
        /**
        *	@param Array -> listado de reservas del guardian
        *	Separa en reservas vivas e historial y agrega las acciones posibles segun el estado.
        */
        public function _DiffReservs($totalReservs)
        {
            $reservationDAO = new ReservationDAO();
            $messageDAO = new MessageDAO();
            $petDAO = new PetDAO();
            $ownerDAO = new OwnerDAO();
            $guardianDAO = new GuardianDAO();

            $dailyReservs = array();
            $lastReservs = array();

            // costo por dia del guardian de la sesion: se usa para mostrar el total a cobrar
            $guardian = isset($_SESSION['idGuardian']) ? $guardianDAO->GetById($_SESSION['idGuardian']) : null;
            $costPerDay = ($guardian != null) ? $guardian->getCost() : 0;

            foreach($totalReservs as $reserv)
            {
                $unread = 0;
                $owners = array();
                $petLabel = '';
                $ownerLabel = '';

                foreach ($reservationDAO->GetPetsByIdReservation($reserv->getId_reservation()) as $row)
                {
                    if ($petLabel == '')
                    {
                        $pet = $petDAO->GetById($row->getId_pet());
                        $owner = $ownerDAO->getById($row->getId_owner());
                        $petLabel = ($pet != null) ? $pet->getName() . " (" . $pet->getType() . ")" : '';
                        $ownerLabel = ($owner != null) ? $owner->getName() . " " . $owner->getLast_name() : '';
                    }

                    if (!in_array($row->getId_owner(), $owners))
                    {
                        array_push($owners, $row->getId_owner());
                        $unread += $messageDAO->CountUnreadConversation($reserv->getId_reservation(), $row->getId_owner(), 'guardian');
                    }
                }

                $total = $costPerDay * $reserv->getTotal_days();

                $item = [
                    "reserv" => $reserv,
                    "status" => $reserv->getStatus(),
                    "can_decide" => ($reserv->getStatus() == 'Pendiente'),
                    "can_cancel" => in_array($reserv->getStatus(), array('Aceptada', 'Confirmada')),
                    "unread" => $unread,
                    "pet" => $petLabel,
                    "owner" => $ownerLabel,
                    "total" => $total,
                    "deposit" => $total / 2
                ];

                if (in_array($reserv->getStatus(), ReservationController::ACTIVE_STATES))
                {
                    array_push($dailyReservs, $item);
                }
                else
                {
                    array_push($lastReservs, $item);
                }
            }

            return [
                "daily" => $dailyReservs,
                "last" => $lastReservs
            ];
        }

        /**
        *	@param Array -> listado de mascotas por reserva
        */
        /**
        *	@param Array -> listado de mascotas por reserva
        */
        public function _PutPetsForReservation($petsXreserv)
        {
            $ownerDAO = new OwnerDAO();
            $petDAO = new PetDAO();
            $pets_and_owners = array();

            foreach($petsXreserv as $petForReserv)
            {
                $owner = $ownerDAO->getById($petForReserv->getId_owner());
                $pet = $petDAO->GetById($petForReserv->getId_pet());

                array_push($pets_and_owners, [
                    "pet" => $pet,
                    "owner" => $owner
                ]);
            }

            return $pets_and_owners;
        }

    }
?>