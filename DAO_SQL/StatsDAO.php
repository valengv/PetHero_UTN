<?php
    namespace DAO_SQL;

    use DAO_SQL\Connection as Connection;

    use Exception;

    /**
     * RF20 - Consultas de agregacion para el panel de ingresos del guardian.
     * "Seña cobrada" = cupones pagos (50% del cuidado). Si la reserva se cancelo,
     * solo cuenta la seña que quedo retenida (cancelacion tardia del dueño).
     */
    class StatsDAO
    {
        private $connection;

        /** Cantidad de reservas por estado. @return array estado => cantidad */
        public function CountByStatus($id_guardian)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT status, COUNT(*) AS qty FROM reservation WHERE id_guardian = :id GROUP BY status";
                $parameters['id'] = $id_guardian;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            $result = array();

            foreach ($rta as $row)
            {
                $result[$row['status']] = (int) $row['qty'];
            }

            return $result;
        }

        /**
         * Ingresos por mes de inicio de la reserva.
         * @return array de ['month' => 'YYYY-MM', 'deposits' => seña cobrada, 'expected' => total estimado, 'pets' => mascotas]
         */
        public function IncomeByMonth($id_guardian)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT SUBSTR(r.first_day, 1, 7) AS ym,
                                 SUM(CASE WHEN c.is_payment = 1 AND COALESCE(c.refund_status, '') <> 'Reintegrada'
                                          THEN c.coupon_cost ELSE 0 END) AS deposits,
                                 SUM(CASE WHEN r.status IN ('Confirmada', 'En curso', 'Finalizada') AND c.refund_status IS NULL
                                          THEN c.coupon_cost * 2 ELSE 0 END) AS expected,
                                 COUNT(CASE WHEN r.status IN ('Confirmada', 'En curso', 'Finalizada') AND c.refund_status IS NULL
                                          THEN 1 END) AS pets
                          FROM reservation r
                          INNER JOIN paymentcoupon c ON c.id_reservation = r.id_reservation
                          WHERE r.id_guardian = :id
                          GROUP BY SUBSTR(r.first_day, 1, 7)
                          ORDER BY ym DESC";

                $parameters['id'] = $id_guardian;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            $result = array();

            foreach ($rta as $row)
            {
                array_push($result, array(
                    'month' => $row['ym'],
                    'deposits' => (float) $row['deposits'],
                    'expected' => (float) $row['expected'],
                    'pets' => (int) $row['pets']
                ));
            }

            return $result;
        }
    }
?>
