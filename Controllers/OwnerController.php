<?php
    namespace Controllers;
    
    use Controllers\ReservationController as ReservationController;
    use Controllers\PaymentCouponController as PaymentCouponController;
    use Controllers\ReviewController as ReviewController;
    
    use DAO_SQL\OwnerDAO as OwnerDAO;
    use DAO_SQL\GuardianDAO as GuardianDAO;
    use DAO_SQL\ReviewDAO as ReviewDAO;
    use DAO_SQL\AvStayDAO as AvStayDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\PetDAO as PetDAO;
    use DAO_SQL\PaymentCouponDAO as PaymentCouponDAO;
    use DAO_SQL\ReservationReviewDAO as ReservationReviewDAO;
    use DAO_SQL\MessageDAO as MessageDAO;

    use Models\Owner as Owner;
    use Models\Guardian as Guardian;
    use Models\Review as Review;
    use Models\AvStay as AvStay;
    use Models\Reservation as Reservation;
    use Models\ReservationForPet as ReservationForPet;
    use Models\Pet as Pet;
    use Models\PaymentCoupon as PaymentCoupon;
    use Models\ReservationReview as ReservationReview;

    use Exception;

    class OwnerController 
    {
        public function __construct() 
        {
            
        }

        public function ShowHome_Owner($alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {                
                    $ownerDAO = new OwnerDAO();
                    $guardianDAO = new GuardianDAO();
                    $reservationDAO = new ReservationDAO();
                    $petDAO = new PetDAO();

                    $dailyReservs = array();
                    $pastReserv = array();
                    
                    $user = $ownerDAO->GetById($_SESSION["idOwner"]);
                    $guardiansList = $guardianDAO->Search(); // todos, con calificacion promedio
                    $filters = array('first_day' => '', 'last_day' => '', 'min_rating' => '', 'max_price' => '', 'order' => 'name');
                    $petsList = $petDAO->GetByOwner($_SESSION['idOwner']);
                    
                    $reservList = $reservationDAO->GetByOwner($_SESSION['idOwner']); // obtengo todas las reservas de pet_x_reservation
                    $diffReservs = $this->_DiffReservs($reservList); // diferencio las reservas y cambio las ids por los objetos
                
                    if (!empty($diffReservs))
                    {
                        $dailyReservs = $diffReservs['daily'];
                        $pastReserv = $diffReservs['last'];
                    }
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "OwnerHome.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        /**
         * RF6/RF7/RF19 - Lista de guardianes con filtros opcionales: rango de fechas disponible,
         * calificacion minima, precio maximo y orden (nombre, precio, calificacion).
         */
        public function ShowHome_FilterGuardians($first_day = '', $last_day = '', $min_rating = '', $max_price = '', $order = 'name', $alert = '') 
        { 
            if (isset($_SESSION['idOwner']))
            {  
                try
                {
                    $guardianDAO = new GuardianDAO();
                    $ownerDAO = new OwnerDAO();
                    $reservationDAO = new ReservationDAO();
                    $petDAO = new PetDAO();

                    $dailyReservs = array();
                    $pastReserv = array();
                    $guardiansList = array();

                    $user = $ownerDAO->GetById($_SESSION["idOwner"]);
                    $petsList = $petDAO->GetByOwner($_SESSION['idOwner']);

                    $reservList = $reservationDAO->GetByOwner($_SESSION['idOwner']);
                    $diffReservs = $this->_DiffReservs($reservList);
                
                    if (!empty($diffReservs))
                    {
                        $dailyReservs = $diffReservs['daily'];
                        $pastReserv = $diffReservs['last'];
                    }

                    $filters = array(
                        'first_day' => $first_day,
                        'last_day' => $last_day,
                        'min_rating' => $min_rating,
                        'max_price' => $max_price,
                        'order' => $order
                    );

                    if (($first_day != '') xor ($last_day != ''))
                    {
                        throw new Exception("Para filtrar por disponibilidad ingresá ambas fechas");
                    }

                    if ($first_day != '' && ($last_day < $first_day))
                    {
                        throw new Exception("Las fechas ingresadas no son coherentes");
                    }

                    if ($first_day != '')
                    {
                        $datesSelect = [
                            "first_day" => $first_day,
                            "last_day" => $last_day
                        ];
                    }

                    $guardiansList = $guardianDAO->Search($first_day, $last_day, $min_rating, $max_price, $order);

                    if (empty($guardiansList) && $alert == '')
                    {
                        $alert = [
                            "type" => "danger",
                            "text" => "No hay guardianes que cumplan con los filtros elegidos"
                        ];
                    }
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "OwnerHome.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        public function ShowProfile_Owner($alert = '')
        {    
            if (isset($_SESSION['idOwner']))
            {        
                try
                {
                    $ownerDAO = new OwnerDAO();

                    $user = $ownerDAO->GetById($_SESSION["idOwner"]);

                    $reservationReviewDAO = new ReservationReviewDAO();
                    $myReviews = $reservationReviewDAO->GetByOwner($_SESSION["idOwner"]);
                }
                catch (Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "OwnerProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }  
        }

        public function ShowModifyProfile_Owner($alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {        
                try
                {
                    $ownerDAO = new OwnerDAO();

                    $user = $ownerDAO->GetById($_SESSION["idOwner"]);
                }
                catch (Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "ModifyOwnerProfile.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            } 
        }

        public function ShowReservation($id_coupon, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {
                    $paymentCouponDAO = new PaymentCouponDAO();
                    $reservationDAO = new ReservationDAO();
                    $petDAO = new PetDAO();
                    $guardianDAO = new GuardianDAO();
                    $reviewDAO = new ReviewDAO();

                    $coupon = new PaymentCoupon();
                    $reserv = new Reservation();
                    $pet = new Pet();
                    $guardian = new Guardian();
                    $review = new Review();
        
                    $coupon = $paymentCouponDAO->GetById($id_coupon); // el cupon de pago

                    if ($coupon == null || $coupon->getId_owner() != $_SESSION['idOwner'])
                    {
                        throw new Exception("La reserva no existe");
                    }

                    $reserv = $reservationDAO->GetById($coupon->getId_reservation()); // la reserva
                    $pet = $petDAO->GetById($coupon->getId_pet()); // la mascota
                    $guardian = $guardianDAO->GetById($reserv->getId_guardian()); // el guardian
                    $review = $reviewDAO->GetByIdGuardian($reserv->getId_guardian()); // la review del guardian

                    $reservForPet = null;
                    foreach ($reservationDAO->GetPetsByIdReservation($reserv->getId_reservation(), true) as $row)
                    {
                        if ($row->getId_Pet() == $coupon->getId_pet() && $row->getId_owner() == $_SESSION['idOwner'])
                        {
                            $reservForPet = $row;
                        }
                    }

                    $status = ($reservForPet != null && $reservForPet->getIs_cancelled() == 1) ? 'Cancelada' : $reserv->getStatus();
                    $can_cancel = in_array($status, ReservationController::CANCELLABLE_STATES);
                    $can_pay = ($status == 'Aceptada') && ($coupon->getIs_payment() == 0);
                    $can_chat = in_array($status, ReservationController::ACTIVE_STATES) || ($status == 'Finalizada');
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            if (!isset($reserv) || $reserv->getId_reservation() == null || !isset($status))
            {
                $this->ShowHome_Owner(isset($alert) ? $alert : '');
                return;
            }

            require_once(VIEWS_PATH . "Reservation_ViewOwner.php");
        }

        public function Show_PaymentCoupon ($id, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {
                try
                {
                    $paymentCouponDAO = new PaymentCouponDAO();
                    $reservationDAO = new ReservationDAO();
                    $petDAO = new PetDAO();
                    $guardianDAO = new GuardianDAO();

                    $coupon = new PaymentCoupon();
                    $reserv = new Reservation();
                    $pet = new Pet();
                    $guardian = new Guardian();
                    $review = new Review();
        
                    $coupon = $paymentCouponDAO->GetById($id); // el cupon de pago

                    if ($coupon == null || $coupon->getId_owner() != $_SESSION['idOwner'])
                    {
                        throw new Exception("El cupón no existe");
                    }

                    $reserv = $reservationDAO->GetById($coupon->getId_reservation()); // la reserva

                    if ($reserv->getStatus() != 'Aceptada' || $coupon->getIs_payment() == 1)
                    {
                        throw new Exception("Este cupón ya no está pendiente de pago");
                    }

                    $pet = $petDAO->GetById($coupon->getId_pet()); // la mascota
                    $guardian = $guardianDAO->GetById($reserv->getId_guardian()); // el guardian
                }
                catch(Exception $ex)
                {
                    $this->ShowHome_Owner(["type" => "danger", "text" => $ex->getMessage()]);
                    return;
                }

                require_once(VIEWS_PATH . "PaymentCoupon_ViewOwner.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            }
        }

        public function ShowViewGuardian($id, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {         
                try
                {
                    $guardianDAO = new GuardianDAO();
                    $reviewDAO = new ReviewDAO();

                    $guardian = $guardianDAO->GetById($id);
                    $guardian_review = $reviewDAO->GetByIdGuardian($id);

                    $avStayDAO = new AvStayDAO();
                    $reservationReviewDAO = new ReservationReviewDAO();
                    $stays = $avStayDAO->GetAvailableByKeeper($id);
                    $comments = $reservationReviewDAO->GetByGuardian($id, 50);
                    $segments = \Services\CareRules::Segments($stays, (new ReservationDAO())->GetOccupancy($id), $guardian->getMaxPets(), date('Y-m-d'));
                }
                    catch (Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                require_once(VIEWS_PATH . "GuardianProfile_ViewOwner.php");
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            } 
        }

        /** RF13 - Simulacion de pago del cupon: confirma la reserva (Aceptada -> Confirmada). */
        public function PaymentCoupon($nro = null, $first_month = null, $last_month = null, $name = null, $cod_seg = null, $id = null)
        {
            if (isset($_SESSION['idOwner']))
            {         
                try
                {
                    $reservationController = new ReservationController();
                    $paymentCouponController = new PaymentCouponController();

                    $paymentCouponDAO = new PaymentCouponDAO();
                    $reservationDAO = new ReservationDAO();

                    $coupon = $paymentCouponDAO->GetById($id);

                    if ($coupon == null || $coupon->getId_owner() != $_SESSION['idOwner'])
                    {
                        throw new Exception("El cupón no existe");
                    }

                    if ($coupon->getIs_payment() == 1)
                    {
                        throw new Exception("Este cupón ya fue pagado");
                    }

                    $reserv = $reservationDAO->GetById($coupon->getId_reservation());

                    if ($reserv->getStatus() != 'Aceptada')
                    {
                        $motivo = ($reserv->getStatus() == 'Vencida') ? "el plazo para pagar el cupón venció" : "la reserva está en estado " . $reserv->getStatus();
                        throw new Exception("No se puede pagar: " . $motivo);
                    }

                    // la tarjeta vale hasta el ultimo dia del mes de vencimiento
                    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $first_month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $last_month))
                    {
                        throw new Exception("Ingresá las fechas de validez de la tarjeta");
                    }

                    if ($last_month < date('Y-m'))
                    {
                        throw new Exception("La tarjeta está vencida: el vencimiento no puede ser anterior al mes actual");
                    }

                    if ($first_month > date('Y-m') || $first_month > $last_month)
                    {
                        throw new Exception("La fecha 'Valida desde' de la tarjeta no es correcta");
                    }

                    $paymentCouponController->_Payment($id);
                    $reservationController->_ConfirmReserv($reserv->getId_reservation());

                    $alert = [
                        "type" => "success",
                        "text" => "Pago realizado"
                    ];
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                $this->ShowHome_Owner($alert);
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            } 
        }

        /**
        *	@param Array -> reserva, cupon y mascota
        */
        /** RF19 - Formulario para calificar: solo cuidados finalizados y todavia sin calificar. */
        public function ShowReviewed_Guardian($id_coupon = null, $alert = '')
        {
            if (isset($_SESSION['idOwner']))
            {         
                try
                {
                    $guardian = $this->_CheckReviewable($id_coupon);
                    $id_coupon = (int) $id_coupon;

                    require_once(VIEWS_PATH . "ReviewedGuardian_ViewOwner.php");
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];

                    $this->ShowHome_Owner($alert);
                }
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            } 
        }

        /**
        *	@param Array -> reserva, cupon y mascota
        */
        /**
        *	RF19 - Guarda la reseña (puntaje 1 a 5 + observaciones). Una por mascota y reserva, solo si el cuidado finalizo.
        */
        public function ReviewedGuardian($rating = null, $id_coupon = null, $comment = '')
        {
            if (isset($_SESSION['idOwner']))
            {         
                try
                {
                    $reviewController = new ReviewController();
                    $reservationDAO = new ReservationDAO();
                    $reservationReviewDAO = new ReservationReviewDAO();
                    $paymentCouponDAO = new PaymentCouponDAO();

                    $this->_CheckReviewable($id_coupon);

                    $rating = (int) $rating;

                    if ($rating < 1 || $rating > 5)
                    {
                        throw new Exception("La calificación debe ser un número entre 1 y 5");
                    }

                    $coupon = $paymentCouponDAO->GetById($id_coupon);
                    $reserv = $reservationDAO->GetById($coupon->getId_reservation());

                    $detail = new ReservationReview();
                    $detail->setId_reservation($coupon->getId_reservation());
                    $detail->setId_pet($coupon->getId_pet());
                    $detail->setId_owner($_SESSION['idOwner']);
                    $detail->setId_guardian($reserv->getId_guardian());
                    $detail->setRating($rating);
                    $detail->setComment(mb_substr(trim((string) $comment), 0, 500));

                    $reservationReviewDAO->Add($detail);
                    $reviewController->_UpdateReview($reserv->getId_guardian(), $rating);
                    $reservationDAO->ChangeToReviewed($coupon->getId_reservation(), $coupon->getId_pet());

                    $alert = [
                        "type" => "success",
                        "text" => "Calificación enviada"
                    ];
                }
                catch(Exception $ex)
                {
                    $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
                }

                $this->ShowHome_Owner($alert);
            }
            else
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
            } 
        }

        /**
         * Verifica que el cupon sea del dueño logueado y que su cuidado se pueda calificar.
         * @return Guardian el guardian a calificar
         */
        public function _CheckReviewable($id_coupon)
        {
            $paymentCouponDAO = new PaymentCouponDAO();
            $reservationDAO = new ReservationDAO();
            $reservationReviewDAO = new ReservationReviewDAO();
            $guardianDAO = new GuardianDAO();

            $coupon = $paymentCouponDAO->GetById($id_coupon);

            if ($coupon == null || $coupon->getId_owner() != $_SESSION['idOwner'])
            {
                throw new Exception("El cupón no existe");
            }

            $reserv = $reservationDAO->GetById($coupon->getId_reservation());

            if ($reserv->getStatus() != 'Finalizada' || $coupon->getIs_payment() != 1 || $coupon->getRefund_status() != null)
            {
                throw new Exception("Solo se pueden calificar cuidados finalizados");
            }

            if ($reservationReviewDAO->Exists($coupon->getId_reservation(), $coupon->getId_pet()))
            {
                throw new Exception("Ya calificaste este cuidado");
            }

            return $guardianDAO->GetById($reserv->getId_guardian());
        }

        public function _RegisterOwner($name, $last_name, $dni, $tel, $email, $password)
        {
            try
            {
                $ownerDAO = new OwnerDAO();
                $owner = new Owner();
    
                // -> SETs OWNER
                $owner->setName($name);
                $owner->setLast_name($last_name);
                $owner->setDni($dni);
                $owner->setTelephone($tel);
                $owner->setEmail($email);
                $owner->setPassword($password);
                // <- SETs OWNER
    
                // -> ADD OWNER
                $ownerDAO->Add($owner);
                // <- ADD OWNER
            }
            catch(Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }
        }

        public function UpdateProfile_Owner($id, $name, $last_name, $tel, $password = null)
        {
            try
            {
                if (!isset($_SESSION['idOwner']))
                {
                    header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                    return;
                }

                $id = $_SESSION['idOwner']; // solo se puede modificar el propio perfil

                $ownerDAO = new OwnerDAO();
                $owner = new Owner();

                // clave vacia = no cambiarla; si viene una nueva se valida y se guarda con hash
                if ($password != null && $password !== '')
                {
                    \Services\Validation::CheckPassword($password);
                }

                $hash = ($password == null || $password === '')
                    ? $ownerDAO->GetById($id)->getPassword()
                    : password_hash($password, PASSWORD_DEFAULT);
    
                // -> SETs OWNER
                $owner->setName($name);
                $owner->setLast_name($last_name);
                $owner->setTelephone($tel);
                $owner->setPassword($hash);
                // <- SETs OWNER
    
                // -> UPDATE OWNER
                $ownerDAO->Update($id, $owner);
                // <- UPDATE OWNER
            }
            catch(Exception $ex)
            {
                $alert = [
                        "type" => "danger",
                        "text" => $ex->getMessage()
                    ];
            }

            $this->ShowProfile_Owner(isset($alert) ? $alert : '');
        }

        /**
        *	@param Array -> listado de reservas
        */
        /**
        *	@param Array -> listado de reservas (pets_x_reservation) del dueño
        *	Separa en reservas activas y pasadas, agrega el estado y las acciones disponibles.
        */
        public function _DiffReservs($totalReservs)
        {
            $reservationDAO = new ReservationDAO();
            $petDAO = new PetDAO();
            $paymentCouponDAO = new PaymentCouponDAO();
            $messageDAO = new MessageDAO();
            
            $dailyReservs = array();
            $pastReserv = array();

            foreach($totalReservs as $reserForPet)
            {
                $reserv = $reservationDAO->GetById($reserForPet->getId_reservation());
                $pet = $petDAO->GetById($reserForPet->getId_Pet());
                $coupon = $paymentCouponDAO->GetById($reserForPet->getId_coupon());

                // si el dueño cancelo solo su mascota, para el su reserva figura Cancelada
                $status = ($reserForPet->getIs_cancelled() == 1) ? 'Cancelada' : $reserv->getStatus();

                $item = [
                    "reserv" => $reserv,
                    "pet" => $pet->getName(),
                    "coupon" => $coupon,
                    "is_reviewed" => $reserForPet->getIs_reviewed(),
                    "status" => $status,
                    "can_cancel" => in_array($status, ReservationController::CANCELLABLE_STATES),
                    "can_pay" => ($status == 'Aceptada') && ($coupon->getIs_payment() == 0),
                    "can_review" => ($status == 'Finalizada') && ($reserForPet->getIs_reviewed() == 0) && ($coupon->getIs_payment() == 1) && ($coupon->getRefund_status() == null),
                    "can_chat" => in_array($status, ReservationController::ACTIVE_STATES) || ($status == 'Finalizada'),
                    "unread" => $messageDAO->CountUnreadConversation($reserv->getId_reservation(), $_SESSION['idOwner'], 'owner')
                ];

                if (in_array($status, ReservationController::ACTIVE_STATES))
                {
                    array_push($dailyReservs, $item);
                }
                else
                {
                    array_push($pastReserv, $item);
                }
            }

            return [
                "daily" => $dailyReservs,
                "last" => $pastReserv
            ];
        }

    }
?>