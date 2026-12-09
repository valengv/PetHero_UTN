<?php
    namespace Controllers;

    use Controllers\OwnerController as OwnerController;
    use Controllers\GuardianController as GuardianController;
    use Controllers\PaymentCouponController as PaymentCouponController;

    use DAO_SQL\Connection as Connection;
    use DAO_SQL\GuardianDAO as GuardianDAO;
    use DAO_SQL\OwnerDAO as OwnerDAO;
    use DAO_SQL\AvStayDAO as AvStayDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\PaymentCouponDAO as PaymentCouponDAO;
    use DAO_SQL\PetDAO as PetDAO;

    use Models\Reservation as Reservation;

    use Services\Mailer as Mailer;
    use Services\CareRules as CareRules;

    use DateTime;
    use Exception;

    class ReservationController 
    {
        // RF18 - horas que tiene el dueño para pagar el cupon desde que el guardian acepta
        const UNPAID_HOURS = 48;

        // RF17 - si el dueño cancela una reserva paga con menos de estas horas de anticipacion, pierde la seña
        const FREE_CANCEL_HOURS = 48;

        // Estados en los que la reserva sigue "viva" (ocupa las fechas del guardian)
        const ACTIVE_STATES = array('Pendiente', 'Aceptada', 'Confirmada', 'En curso');

        // Estados desde los que todavia se puede cancelar
        const CANCELLABLE_STATES = array('Pendiente', 'Aceptada', 'Confirmada');

        // Los metodos que empiezan con "_" son internos: el Router no los expone por URL.

        public function __construct()
        {
            
        }

        /**
         * RF18 - Actualiza el estado de las reservas segun la fecha/hora actual
         * (vencimiento del cupon, en curso, finalizada). Se llama en index.php en cada pedido
         * de un usuario logueado, asi no hace falta ninguna tarea programada.
         */
        public static function RefreshStates()
        {
            if (!isset($_SESSION['idOwner']) && !isset($_SESSION['idGuardian']))
            {
                return;
            }

            try
            {
                $reservationDAO = new ReservationDAO();

                $reservationDAO->RefreshStates(
                    date('Y-m-d H:i:s'),
                    date('Y-m-d'),
                    date('Y-m-d H:i:s', strtotime('-' . self::UNPAID_HOURS . ' hours'))
                );
            }
            catch (Exception $ex)
            {
                // si falla la actualizacion no se interrumpe la navegacion
            }
        }

        /** Crea la reserva y devuelve su id. */
        public function _CreateReserv($id_guardian, $pet_size, $pet_breed, $first_day, $last_day, $diff_days)
        {
            $reservationDAO = new ReservationDAO();
            $reserv = new Reservation();
            
            $reserv->setId_guardian($id_guardian);
            $reserv->setPet_size($pet_size);
            $reserv->setPet_breed($pet_breed);
            $reserv->setFirst_day($first_day);
            $reserv->setLast_day($last_day);
            $reserv->setTotal_days($diff_days);

            return $reservationDAO->AddReservation($reserv);
        }
        
        /**
         * RF8 - El dueño solicita una reserva a un guardian para una de sus mascotas.
         * Escenarios alternativos: tamaño, fechas disponibles, reserva existente y condiciones tamaño/raza.
         */
        public function RequestReservation($first_day = null, $last_day = null, $id_guardian = null, $id_pet = null)
        {
            if (!isset($_SESSION['idOwner']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            $ownerController = new OwnerController();
            $connection = null;

            try
            {
                $reservationDAO = new ReservationDAO();
                $guardianDAO = new GuardianDAO();
                $avstayDAO = new AvStayDAO();
                $paymentCouponDAO = new PaymentCouponDAO();
                $petDAO = new PetDAO();
                $paymentCouponController = new PaymentCouponController();

                if (!$this->IsDate($first_day) || !$this->IsDate($last_day) || $first_day < date('Y-m-d') || $last_day <= $first_day)
                {
                    throw new Exception("Las fechas ingresadas no son coherentes");
                }

                $pet = $petDAO->GetById($id_pet);
                $guardian = $guardianDAO->GetById($id_guardian);

                if ($pet == null || $pet->getId_owner() != $_SESSION['idOwner'])
                {
                    throw new Exception("La mascota seleccionada no es válida");
                }

                if ($guardian == null)
                {
                    throw new Exception("El guardian seleccionado no existe");
                }

                $reason = CareRules::Incompatibility($guardian, $pet->getType(), $pet->getSize());

                if ($reason != null)
                {
                    throw new Exception($reason); // 5.1
                }

                if ($reservationDAO->PetHasActiveReservation($id_pet, $first_day, $last_day))
                {
                    throw new Exception("La mascota ya tiene una reserva en esas fechas");
                }

                $diff = (new DateTime($first_day))->diff(new DateTime($last_day));

                if (!$this->IsExist_Stay($avstayDAO->GetByKeeper($id_guardian), $first_day, $last_day))
                {
                    throw new Exception("El guardian no tiene esas fechas disponibles"); // 5.2
                }

                $newPets = array(array('type' => $pet->getType(), 'breed' => $pet->getBreed()));
                $reason = CareRules::Conflict($reservationDAO->GetOccupancy($id_guardian), $newPets, $first_day, $last_day, $guardian->getMaxPets());

                if ($reason != null)
                {
                    throw new Exception($reason); // 5.3 y 5.4
                }

                // cada pedido es una solicitud propia: el guardian la acepta o la rechaza
                $connection = Connection::GetInstance();
                $connection->BeginTransaction();

                $id_reserv = $this->_CreateReserv($id_guardian, $pet->getSize(), $pet->getBreed(), $first_day, $last_day, $diff->days);
                $successText = "Se envió la solicitud al guardian";

                $id_coupon = $paymentCouponController->_CreatePaymentCoupon($id_reserv, $pet->getId_pet(), $pet->getId_owner());

                $reservationDAO->AddPet_ToReservation($id_reserv, $pet->getId_pet(), $pet->getId_owner(), $id_coupon);

                $connection->Commit();

                $alert = array("type" => "success", "text" => $successText);

                // aviso por mail al guardian (si falla el envio, la solicitud igual queda registrada)
                $total = $guardian->getCost() * $diff->days;
                $this->NotifyGuardian($reservationDAO->GetById($id_reserv), "Nueva solicitud de reserva",
                    "Recibiste una nueva solicitud de reserva nro. " . $id_reserv . " del " . $first_day . " al " . $last_day . " para " . htmlspecialchars($pet->getName()) . " (" . $pet->getType() . ", " . $pet->getBreed() . "). "
                    . "Total del cuidado: $" . $total . " (seña: $" . ($total / 2) . "). Ingresá a Pet Hero para aceptarla o rechazarla.");
            }
            catch (Exception $ex)
            {
                if ($connection != null)
                {
                    $connection->RollBack();
                }

                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            $ownerController->ShowHome_Owner($alert);
        }

        /** RF10 - El guardian acepta la solicitud. RF15: se envia el cupon de pago por mail a los dueños. */
        public function AcceptedReserv($id = null)
        {
            if (!isset($_SESSION['idGuardian']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            $guardianController = new GuardianController();

            try
            {
                $reservationDAO = new ReservationDAO();
                $paymentCouponController = new PaymentCouponController();

                $reservToAccept = $reservationDAO->GetById($id);

                if ($reservToAccept == null || $reservToAccept->getId_guardian() != $_SESSION['idGuardian'])
                {
                    throw new Exception("La reserva no existe");
                }

                if ($reservToAccept->getStatus() != 'Pendiente')
                {
                    throw new Exception("La reserva ya no está pendiente (estado: " . $reservToAccept->getStatus() . ")");
                }

                // al aceptar se vuelven a revisar tipo, raza y cupo contra lo ya aceptado
                $petDAO = new PetDAO();
                $newPets = array();

                foreach ($reservationDAO->GetPetsByIdReservation($id) as $row)
                {
                    $pet = $petDAO->GetById($row->getId_pet());
                    $newPets[] = array('type' => $pet->getType(), 'breed' => $pet->getBreed());
                }

                $guardian = (new GuardianDAO())->GetById($_SESSION['idGuardian']);
                $reason = CareRules::Conflict($reservationDAO->GetOccupancy($_SESSION['idGuardian'], false, $id), $newPets,
                    $reservToAccept->getFirst_day(), $reservToAccept->getLast_day(), $guardian->getMaxPets());

                if ($reason != null)
                {
                    throw new Exception($reason);
                }

                $reservationDAO->ChangeToAccepted($id);

                $text = "Reserva aceptada";

                try
                {
                    $mailText = $paymentCouponController->_MailCouponsOfReservation($id);

                    if ($mailText != "")
                    {
                        $text .= ". " . $mailText;
                    }
                }
                catch (Exception $mailEx)
                {
                    $text .= ", pero no se pudo enviar el cupón por mail (" . $mailEx->getMessage() . ")";
                }

                $alert = [
                    "type" => "success",
                    "text" => $text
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

        /** RF9/RF10 - Pago confirmado: la reserva pasa de Aceptada a Confirmada. */
        public function _ConfirmReserv($id)
        {
            $reservationDAO = new ReservationDAO();
            $reservationDAO->ChangeToConfirm($id);

            // aviso por mail al guardian: el dueño pago la seña y la reserva quedo confirmada
            $reserv = $reservationDAO->GetById($id);
            $this->NotifyGuardian($reserv, "Reserva confirmada",
                "La reserva nro. " . $id . " del " . $reserv->getFirst_day() . " al " . $reserv->getLast_day() . " quedó confirmada: el dueño pagó la seña.");
        }

        /** RF10 - El guardian rechaza una solicitud pendiente (queda en el historial como Rechazada). */
        public function DenyReserv($id = null)
        {
            if (!isset($_SESSION['idGuardian']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            $guardianController = new GuardianController();

            try
            {
                $reservationDAO = new ReservationDAO();

                $reserv = $reservationDAO->GetById($id);

                if ($reserv == null || $reserv->getId_guardian() != $_SESSION['idGuardian'])
                {
                    throw new Exception("La reserva no existe");
                }

                if ($reserv->getStatus() != 'Pendiente')
                {
                    throw new Exception("Solo se pueden rechazar solicitudes pendientes");
                }

                $reservationDAO->ChangeStatus($id, 'Rechazada', 'guardian', 'Rechazada por el guardián');

                $this->NotifyOwners($reserv, "Tu solicitud de reserva fue rechazada", "El guardian rechazó tu solicitud de reserva nro. " . $reserv->getId_reservation() . " (" . $reserv->getFirst_day() . " al " . $reserv->getLast_day() . "). Podés buscar otro guardian disponible.");

                $alert = [
                    "type" => "success",
                    "text" => "Reserva rechazada"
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

        /**
         * RF17 - Cancelacion de reservas por el dueño o por el guardian.
         *  - Dueño: puede cancelar mientras la reserva sea Pendiente, Aceptada o Confirmada.
         *    Si ya pago la seña y faltan menos de 48 hs para el inicio, la seña queda retenida
         *    por el guardian; si no, se reintegra.
         *  - Guardian: puede cancelar una reserva Aceptada o Confirmada y las señas se reintegran siempre.
         * La cancelacion libera las fechas del guardian y anula los cupones.
         */
        public function CancelReservation($id_reservation = null, $reason = '')
        {
            $isOwner = isset($_SESSION['idOwner']);
            $isGuardian = isset($_SESSION['idGuardian']);

            if (!$isOwner && !$isGuardian)
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            try
            {
                $reservationDAO = new ReservationDAO();
                $paymentCouponDAO = new PaymentCouponDAO();

                $reserv = $reservationDAO->GetById($id_reservation);

                if ($reserv == null)
                {
                    throw new Exception("La reserva no existe");
                }

                if (!in_array($reserv->getStatus(), self::CANCELLABLE_STATES))
                {
                    throw new Exception("Esta reserva ya no se puede cancelar (estado: " . $reserv->getStatus() . ")");
                }

                $reason = mb_substr(trim((string) $reason), 0, 200);

                if ($isOwner)
                {
                    $myRows = array();

                    foreach ($reservationDAO->GetPetsByIdReservation($id_reservation) as $row)
                    {
                        if ($row->getId_owner() == $_SESSION['idOwner'])
                        {
                            array_push($myRows, $row);
                        }
                    }

                    if (empty($myRows))
                    {
                        throw new Exception("La reserva no existe");
                    }

                    $hoursToStart = (strtotime($reserv->getFirst_day() . " 00:00:00") - time()) / 3600;
                    $late = $hoursToStart < self::FREE_CANCEL_HOURS;
                    $anyPaid = false;

                    foreach ($myRows as $row)
                    {
                        $coupon = $paymentCouponDAO->GetById($row->getId_coupon());

                        if ($coupon->getIs_payment() == 1)
                        {
                            $anyPaid = true;
                            $paymentCouponDAO->SetRefundStatus($coupon->getId_paymentCoupon(), $late ? 'Retenida' : 'Reintegrada');
                        }
                        else
                        {
                            $paymentCouponDAO->SetRefundStatus($coupon->getId_paymentCoupon(), 'Anulada');
                        }
                    }

                    $reservationDAO->CancelPetsOfOwner($id_reservation, $_SESSION['idOwner']);

                    // si no queda ninguna mascota en la reserva, se cancela completa y se liberan las fechas
                    if (empty($reservationDAO->GetPetsByIdReservation($id_reservation)))
                    {
                        $reservationDAO->ChangeStatus($id_reservation, 'Cancelada', 'owner', ($reason != '') ? $reason : 'Cancelada por el dueño');
                    }

                    $text = "Reserva cancelada";

                    if ($anyPaid)
                    {
                        $text .= $late ? ". Como faltaban menos de " . self::FREE_CANCEL_HOURS . " hs para el inicio, la seña no se reintegra" : ". La seña se reintegra";
                    }

                    $this->NotifyGuardian($reserv, "Una reserva fue cancelada", "El dueño canceló su mascota en la reserva nro. " . $reserv->getId_reservation() . " (" . $reserv->getFirst_day() . " al " . $reserv->getLast_day() . ")." . ($reason != '' ? " Motivo: " . htmlspecialchars($reason) : ""));

                    $alert = array("type" => "success", "text" => $text);
                    $ownerController = new OwnerController();
                    $ownerController->ShowHome_Owner($alert);
                }
                else
                {
                    if ($reserv->getId_guardian() != $_SESSION['idGuardian'])
                    {
                        throw new Exception("La reserva no existe");
                    }

                    if ($reserv->getStatus() == 'Pendiente')
                    {
                        throw new Exception("Las solicitudes pendientes se aceptan o se rechazan");
                    }

                    foreach ($paymentCouponDAO->GetAllByReservation($id_reservation) as $coupon)
                    {
                        if ($coupon->getRefund_status() == null)
                        {
                            $paymentCouponDAO->SetRefundStatus($coupon->getId_paymentCoupon(), ($coupon->getIs_payment() == 1) ? 'Reintegrada' : 'Anulada');
                        }
                    }

                    $reservationDAO->ChangeStatus($id_reservation, 'Cancelada', 'guardian', ($reason != '') ? $reason : 'Cancelada por el guardián');

                    $this->NotifyOwners($reserv, "Tu reserva fue cancelada por el guardian", "El guardian canceló la reserva nro. " . $reserv->getId_reservation() . " (" . $reserv->getFirst_day() . " al " . $reserv->getLast_day() . "). Si habías pagado la seña, se te reintegra." . ($reason != '' ? " Motivo: " . htmlspecialchars($reason) : ""));

                    $alert = array("type" => "success", "text" => "Reserva cancelada. Las señas pagas se reintegran a los dueños");
                    $guardianController = new GuardianController();
                    $guardianController->ShowHome_Guardian($alert);
                }
            }
            catch(Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];

                if ($isOwner)
                {
                    $ownerController = new OwnerController();
                    $ownerController->ShowHome_Owner($alert);
                }
                else
                {
                    $guardianController = new GuardianController();
                    $guardianController->ShowHome_Guardian($alert);
                }
            }
        }

        // ---------- funciones auxiliares (internas) ----------

        private function IsDate($value)
        {
            $d = DateTime::createFromFormat('Y-m-d', (string) $value);
            return $d && $d->format('Y-m-d') === $value;
        }

        /**
        *	@param Array -> listado de estadias
        */
        private function IsExist_Stay($staysForGuardian, $first_day, $last_day)
        {
            foreach($staysForGuardian as $avstay)
            {
                if(($avstay->getFirst_day() <= $first_day) && ($avstay->getLast_day() >= $last_day))
                {
                    return true;
                }
            }
            return false;
        }

        // Los avisos por mail no deben impedir la operacion: si falla el envio se ignora.
        private function NotifyOwners($reserv, $subject, $body)
        {
            try
            {
                $reservationDAO = new ReservationDAO();
                $ownerDAO = new OwnerDAO();
                $sent = array();

                foreach ($reservationDAO->GetPetsByIdReservation($reserv->getId_reservation(), true) as $row)
                {
                    if (!in_array($row->getId_owner(), $sent))
                    {
                        array_push($sent, $row->getId_owner());
                        Mailer::Send($ownerDAO->GetById($row->getId_owner())->getEmail(), "PetHero - " . $subject, $body);
                    }
                }
            }
            catch (Exception $ex)
            {
            }
        }

        private function NotifyGuardian($reserv, $subject, $body)
        {
            try
            {
                $guardianDAO = new GuardianDAO();
                Mailer::Send($guardianDAO->GetById($reserv->getId_guardian())->getEmail(), "PetHero - " . $subject, $body);
            }
            catch (Exception $ex)
            {
            }
        }
    }
?>
