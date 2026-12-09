<?php
    namespace Controllers;
    
    use DAO_SQL\PaymentCouponDAO as PaymentCouponDAO;
    use DAO_SQL\GuardianDAO as GuardianDAO;
    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\OwnerDAO as OwnerDAO;
    use DAO_SQL\PetDAO as PetDAO;

    use Models\PaymentCoupon as PaymentCoupon;

    use Services\Mailer as Mailer;

    use Exception;

    class PaymentCouponController 
    {
        // Los metodos que empiezan con "_" son internos: el Router no los expone por URL.

        public function __construct()
        {
            
        }
        
        /**
         * RF12 - Genera el cupon de pago: el 50% del valor del cuidado (costo por dia x dias) de una mascota.
         * @return int id del cupon creado
         */
        public function _CreatePaymentCoupon($id_reservation, $id_pet, $id_owner)
        {
            $paymentCouponDAO = new PaymentCouponDAO();
            $guardianDAO = new GuardianDAO();
            $reservationDAO = new ReservationDAO();

            $paymentCoupon = new PaymentCoupon();

            $reserv = $reservationDAO->GetById($id_reservation);
            $guardian = $guardianDAO->GetById($reserv->getId_guardian());

            $cost = ($guardian->getCost() * $reserv->getTotal_days()) / 2;

            $paymentCoupon->setId_reservation($id_reservation);
            $paymentCoupon->setId_pet($id_pet);
            $paymentCoupon->setId_owner($id_owner);
            $paymentCoupon->setCoupon_cost($cost);

            return $paymentCouponDAO->Add($paymentCoupon);
        }

        /** RF13 - Marca el cupon como pagado (la validacion se hace en OwnerController::PaymentCoupon). */
        public function _Payment($id)
        {
            $paymentCouponDAO = new PaymentCouponDAO();
            $paymentCouponDAO->ChangeToPayment($id);
        }

        /**
         * RF15 - Envia por mail los cupones de pago de una reserva a cada dueño (se llama al aceptar la reserva).
         * @return string resumen para mostrar al guardian
         */
        public function _MailCouponsOfReservation($id_reservation)
        {
            $paymentCouponDAO = new PaymentCouponDAO();
            $reservationDAO = new ReservationDAO();
            $guardianDAO = new GuardianDAO();
            $ownerDAO = new OwnerDAO();
            $petDAO = new PetDAO();

            $reserv = $reservationDAO->GetById($id_reservation);
            $guardian = $guardianDAO->GetById($reserv->getId_guardian());

            // agrupa los cupones por dueño (una reserva puede tener mascotas de varios dueños)
            $byOwner = array();

            foreach ($paymentCouponDAO->GetAllByReservation($id_reservation) as $coupon)
            {
                $row = null;

                foreach ($reservationDAO->GetPetsByIdReservation($id_reservation) as $r)
                {
                    if ($r->getId_pet() == $coupon->getId_pet())
                    {
                        $row = $r;
                    }
                }

                if ($row != null && $coupon->getIs_payment() == 0)
                {
                    $byOwner[$coupon->getId_owner()][] = $coupon;
                }
            }

            $sent = 0;

            foreach ($byOwner as $id_owner => $coupons)
            {
                $owner = $ownerDAO->GetById($id_owner);
                Mailer::Send($owner->getEmail(), 'PetHero - Cupon de pago de tu reserva', $this->BuildCouponMail($reserv, $guardian, $owner, $coupons, $petDAO));

                $sent++;
            }

            if ($sent == 0)
            {
                return "";
            }

            return "Se envió el cupón de pago por mail a $sent dueño(s)";
        }

        /** RF15 - El dueño pide que le reenvien el cupon por mail. */
        public function SendByMail($id_coupon = null)
        {
            $ownerController = new OwnerController();

            if (!isset($_SESSION['idOwner']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            try
            {
                $paymentCouponDAO = new PaymentCouponDAO();
                $reservationDAO = new ReservationDAO();
                $guardianDAO = new GuardianDAO();
                $ownerDAO = new OwnerDAO();
                $petDAO = new PetDAO();

                $coupon = $paymentCouponDAO->GetById($id_coupon);

                if ($coupon == null || $coupon->getId_owner() != $_SESSION['idOwner'])
                {
                    throw new Exception("El cupón no existe");
                }

                $reserv = $reservationDAO->GetById($coupon->getId_reservation());

                if ($reserv->getStatus() != 'Aceptada' || $coupon->getIs_payment() == 1)
                {
                    throw new Exception("Este cupón ya no está pendiente de pago");
                }

                $guardian = $guardianDAO->GetById($reserv->getId_guardian());
                $owner = $ownerDAO->GetById($_SESSION['idOwner']);

                Mailer::Send($owner->getEmail(), 'PetHero - Cupon de pago de tu reserva', $this->BuildCouponMail($reserv, $guardian, $owner, array($coupon), $petDAO));

                $alert = [
                    "type" => "success",
                    "text" => "Enviamos el email (" . $owner->getEmail() . ") con el cupón de pago"
                ];
            }
            catch (Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];
            }

            $ownerController->ShowHome_Owner($alert);
        }

        private function BuildCouponMail($reserv, $guardian, $owner, $coupons, $petDAO)
        {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $link = $scheme . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . FRONT_ROOT . "Auth/ShowLogin";

            $deadline = date('d/m/Y H:i', strtotime($reserv->getAccepted_at() . " +" . ReservationController::UNPAID_HOURS . " hours"));

            $rows = "";
            $total = 0;

            foreach ($coupons as $coupon)
            {
                $pet = $petDAO->GetById($coupon->getId_pet());
                $rows .= "<tr><td>" . htmlspecialchars($pet->getName()) . "</td><td>$ " . number_format($coupon->getCoupon_cost(), 2, ',', '.') . "</td></tr>";
                $total += $coupon->getCoupon_cost();
            }

            return "<h2>Hola " . htmlspecialchars($owner->getName()) . "!</h2>"
                . "<p>" . htmlspecialchars($guardian->getName() . " " . $guardian->getLast_name()) . " aceptó tu reserva nro. " . $reserv->getId_reservation() . ".</p>"
                . "<p><b>Fechas:</b> " . $reserv->getFirst_day() . " al " . $reserv->getLast_day() . " (" . $reserv->getTotal_days() . " días)</p>"
                . "<table border='1' cellpadding='6' cellspacing='0'><tr><th>Mascota</th><th>Cupón de pago (50%)</th></tr>" . $rows
                . "<tr><th>Total a pagar</th><th>$ " . number_format($total, 2, ',', '.') . "</th></tr></table>"
                . "<p>Para confirmar la reserva pagá el cupón antes del <b>" . $deadline . "</b>; pasado ese plazo la reserva vence.</p>"
                . "<p><a href='" . $link . "'>Ingresá a PetHero para pagar</a></p>";
        }
    }
?>
