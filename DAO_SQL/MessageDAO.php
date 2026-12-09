<?php
    namespace DAO_SQL;

    use DAO_SQL\Connection as Connection;
    use Models\Message as Message;
    use Exception;

    /**
     * RF14 - Chat entre dueño y guardian. Una conversacion = (reserva, dueño).
     */
    class MessageDAO
    {
        private $connection;
        private $tableName = "message";

        public function Add(Message $message)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "INSERT INTO $this->tableName (id_reservation, id_owner, sender_role, body, sent_at)
                          VALUES (:id_reservation, :id_owner, :sender_role, :body, :sent_at)";

                $parameters['id_reservation'] = $message->getId_reservation();
                $parameters['id_owner'] = $message->getId_owner();
                $parameters['sender_role'] = $message->getSender_role();
                $parameters['body'] = $message->getBody();
                $parameters['sent_at'] = date('Y-m-d H:i:s');

                $this->connection->ExecuteNonQuery($query, $parameters);

                return $this->connection->LastInsertId();
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /**
         * @param int $afterId solo devuelve los mensajes con id mayor (para actualizar sin recargar)
         */
        public function GetConversation($id_reservation, $id_owner, $afterId = 0)
        {
            $list = array();

            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT * FROM $this->tableName
                          WHERE id_reservation = :id_reservation AND id_owner = :id_owner AND id_message > :after
                          ORDER BY id_message ASC";

                $parameters['id_reservation'] = $id_reservation;
                $parameters['id_owner'] = $id_owner;
                $parameters['after'] = (int) $afterId;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            foreach ($rta as $row)
            {
                array_push($list, $this->map($row));
            }

            return $list;
        }

        /** Marca como leidos los mensajes que mando la otra parte ($reader = 'owner' o 'guardian'). */
        public function MarkAsRead($id_reservation, $id_owner, $reader)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET is_read = 1
                          WHERE id_reservation = :id_reservation AND id_owner = :id_owner AND sender_role <> :reader AND is_read = 0";

                $parameters['id_reservation'] = $id_reservation;
                $parameters['id_owner'] = $id_owner;
                $parameters['reader'] = $reader;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /** Mensajes sin leer de una conversacion puntual (para el globito del listado). */
        public function CountUnreadConversation($id_reservation, $id_owner, $reader)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT COUNT(*) FROM $this->tableName
                          WHERE id_reservation = :id_reservation AND id_owner = :id_owner AND sender_role <> :reader AND is_read = 0";
                $parameters['id_reservation'] = $id_reservation;
                $parameters['id_owner'] = $id_owner;
                $parameters['reader'] = $reader;

                $rta = $this->connection->Execute($query, $parameters);

                return (int) $rta[0][0];
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /** Mensajes sin leer para mostrar en la barra de navegacion. */
        public function CountUnread($role, $id_user)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                if ($role == 'owner')
                {
                    $query = "SELECT COUNT(*) FROM $this->tableName WHERE id_owner = :id AND sender_role = 'guardian' AND is_read = 0";
                }
                else
                {
                    $query = "SELECT COUNT(*) FROM $this->tableName m
                              INNER JOIN reservation r ON r.id_reservation = m.id_reservation
                              WHERE r.id_guardian = :id AND m.sender_role = 'owner' AND m.is_read = 0";
                }

                $parameters['id'] = $id_user;

                $rta = $this->connection->Execute($query, $parameters);

                return (int) $rta[0][0];
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        protected function map($row)
        {
            $m = new Message();

            $m->setId_message($row['id_message']);
            $m->setId_reservation($row['id_reservation']);
            $m->setId_owner($row['id_owner']);
            $m->setSender_role($row['sender_role']);
            $m->setBody($row['body']);
            $m->setSent_at($row['sent_at']);
            $m->setIs_read($row['is_read']);

            return $m;
        }
    }
?>
