<?php
    namespace Controllers;

    use DAO_SQL\ReservationDAO as ReservationDAO;
    use DAO_SQL\MessageDAO as MessageDAO;
    use DAO_SQL\OwnerDAO as OwnerDAO;
    use DAO_SQL\GuardianDAO as GuardianDAO;

    use Models\Message as Message;

    use Exception;

    /**
     * RF14 - Chat entre dueño y guardian.
     * Cada conversacion pertenece a una reserva y a un dueño. Solo pueden verla el dueño
     * y el guardian de esa reserva. Los mensajes nuevos se piden cada pocos segundos (polling).
     */
    class ChatController
    {
        const MAX_LENGTH = 1000;

        // Estados en los que ya no se puede escribir (la conversacion queda solo de lectura)
        const CLOSED_STATES = array('Cancelada', 'Vencida', 'Rechazada');

        public function __construct()
        {

        }

        /** Pantalla del chat. Para el dueño $id_owner es el propio; el guardian lo recibe en la URL. */
        public function Show($id_reservation = null, $id_owner = null)
        {
            if (!isset($_SESSION['idOwner']) && !isset($_SESSION['idGuardian']))
            {
                header("location: " . FRONT_ROOT . "Auth/ShowLogin");
                return;
            }

            try
            {
                $ctx = $this->_Resolve($id_reservation, $id_owner);

                $messageDAO = new MessageDAO();
                $messageDAO->MarkAsRead($id_reservation, $ctx['id_owner'], $ctx['role']);

                $messages = $messageDAO->GetConversation($id_reservation, $ctx['id_owner']);

                $role = $ctx['role'];
                $reserv = $ctx['reserv'];
                $id_owner = $ctx['id_owner'];
                $other_name = $ctx['other_name'];
                $can_send = $ctx['can_send'];
                $last_id = empty($messages) ? 0 : end($messages)->getId_message();

                require_once(VIEWS_PATH . "Chat.php");
            }
            catch (Exception $ex)
            {
                $alert = [
                    "type" => "danger",
                    "text" => $ex->getMessage()
                ];

                if (isset($_SESSION['idOwner']))
                {
                    (new OwnerController())->ShowHome_Owner($alert);
                }
                else
                {
                    (new GuardianController())->ShowHome_Guardian($alert);
                }
            }
        }

        /** Envia un mensaje (se usa con fetch desde la pantalla, o con un POST comun). */
        public function Send($id_reservation = null, $id_owner = null, $body = '')
        {
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'fetch';

            if (!isset($_SESSION['idOwner']) && !isset($_SESSION['idGuardian']))
            {
                $this->Json(array('ok' => false, 'error' => 'Sesión vencida'), 401);
                return;
            }

            try
            {
                $ctx = $this->_Resolve($id_reservation, $id_owner);

                if (!$ctx['can_send'])
                {
                    throw new Exception("Esta conversación está cerrada: la reserva fue " . strtolower($ctx['reserv']->getStatus()));
                }

                $body = trim((string) $body);

                if ($body === '')
                {
                    throw new Exception("Escribí un mensaje");
                }

                $message = new Message();
                $message->setId_reservation($id_reservation);
                $message->setId_owner($ctx['id_owner']);
                $message->setSender_role($ctx['role']);
                $message->setBody(mb_substr($body, 0, self::MAX_LENGTH));

                (new MessageDAO())->Add($message);

                if ($isAjax)
                {
                    $this->Json(array('ok' => true));
                }
                else
                {
                    header("location: " . FRONT_ROOT . "Chat/Show/" . (int) $id_reservation . "/" . (int) $ctx['id_owner']);
                }
            }
            catch (Exception $ex)
            {
                if ($isAjax)
                {
                    $this->Json(array('ok' => false, 'error' => $ex->getMessage()), 400);
                }
                else
                {
                    header("location: " . FRONT_ROOT . "Chat/Show/" . (int) $id_reservation . "/" . (int) $id_owner);
                }
            }
        }

        /** Devuelve en JSON los mensajes nuevos (id mayor a $after) y marca como leidos los de la otra parte. */
        public function Poll($id_reservation = null, $id_owner = null, $after = 0)
        {
            if (!isset($_SESSION['idOwner']) && !isset($_SESSION['idGuardian']))
            {
                $this->Json(array('ok' => false, 'error' => 'Sesión vencida'), 401);
                return;
            }

            try
            {
                $ctx = $this->_Resolve($id_reservation, $id_owner);

                $messageDAO = new MessageDAO();
                $messageDAO->MarkAsRead($id_reservation, $ctx['id_owner'], $ctx['role']);

                $list = array();

                foreach ($messageDAO->GetConversation($id_reservation, $ctx['id_owner'], $after) as $m)
                {
                    array_push($list, array(
                        'id' => (int) $m->getId_message(),
                        'mine' => ($m->getSender_role() == $ctx['role']),
                        'body' => $m->getBody(),
                        'sent_at' => $m->getSent_at()
                    ));
                }

                $this->Json(array('ok' => true, 'messages' => $list, 'can_send' => $ctx['can_send']));
            }
            catch (Exception $ex)
            {
                $this->Json(array('ok' => false, 'error' => $ex->getMessage()), 403);
            }
        }

        /**
         * Verifica que el usuario logueado participe de la conversacion.
         * @return array role, id_owner, reserv, other_name, can_send
         */
        public function _Resolve($id_reservation, $id_owner)
        {
            $reservationDAO = new ReservationDAO();

            $reserv = $reservationDAO->GetById($id_reservation);

            if ($reserv == null)
            {
                throw new Exception("La reserva no existe");
            }

            $ownersInReservation = array();

            foreach ($reservationDAO->GetPetsByIdReservation($id_reservation, true) as $row)
            {
                array_push($ownersInReservation, $row->getId_owner());
            }

            if (isset($_SESSION['idOwner']))
            {
                $role = 'owner';
                $id_owner = $_SESSION['idOwner'];

                if (!in_array($id_owner, $ownersInReservation))
                {
                    throw new Exception("La reserva no existe");
                }

                $guardian = (new GuardianDAO())->GetById($reserv->getId_guardian());
                $other_name = $guardian->getName() . " " . $guardian->getLast_name() . " (guardian)";
            }
            else
            {
                $role = 'guardian';

                if ($reserv->getId_guardian() != $_SESSION['idGuardian'] || !in_array($id_owner, $ownersInReservation))
                {
                    throw new Exception("La reserva no existe");
                }

                $owner = (new OwnerDAO())->GetById($id_owner);
                $other_name = $owner->getName() . " " . $owner->getLast_name() . " (dueño)";
            }

            return array(
                'role' => $role,
                'id_owner' => (int) $id_owner,
                'reserv' => $reserv,
                'other_name' => $other_name,
                'can_send' => !in_array($reserv->getStatus(), self::CLOSED_STATES)
            );
        }

        private function Json($data, $status = 200)
        {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($data);
        }
    }
?>
