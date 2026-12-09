<?php
    namespace Models;

    class Message
    {
        private $id_message;
        private $id_reservation;
        private $id_owner;
        private $sender_role;
        private $body;
        private $sent_at;
        private $is_read;

        public function getId_message()
        {
            return $this->id_message;
        }

        public function setId_message($id_message)
        {
            $this->id_message = $id_message;
        }

        public function getId_reservation()
        {
            return $this->id_reservation;
        }

        public function setId_reservation($id_reservation)
        {
            $this->id_reservation = $id_reservation;
        }

        public function getId_owner()
        {
            return $this->id_owner;
        }

        public function setId_owner($id_owner)
        {
            $this->id_owner = $id_owner;
        }

        public function getSender_role()
        {
            return $this->sender_role;
        }

        public function setSender_role($sender_role)
        {
            $this->sender_role = $sender_role;
        }

        public function getBody()
        {
            return $this->body;
        }

        public function setBody($body)
        {
            $this->body = $body;
        }

        public function getSent_at()
        {
            return $this->sent_at;
        }

        public function setSent_at($sent_at)
        {
            $this->sent_at = $sent_at;
        }

        public function getIs_read()
        {
            return $this->is_read;
        }

        public function setIs_read($is_read)
        {
            $this->is_read = $is_read;
        }
    }
?>
