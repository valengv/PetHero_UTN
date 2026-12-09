<?php
    namespace Models;

    class ReservationReview
    {
        private $id_reservation_review;
        private $id_reservation;
        private $id_pet;
        private $id_owner;
        private $id_guardian;
        private $rating;
        private $comment;
        private $created_at;
        private $owner_name;

        public function getId_reservation_review()
        {
            return $this->id_reservation_review;
        }

        public function setId_reservation_review($id_reservation_review)
        {
            $this->id_reservation_review = $id_reservation_review;
        }

        public function getId_reservation()
        {
            return $this->id_reservation;
        }

        public function setId_reservation($id_reservation)
        {
            $this->id_reservation = $id_reservation;
        }

        public function getId_pet()
        {
            return $this->id_pet;
        }

        public function setId_pet($id_pet)
        {
            $this->id_pet = $id_pet;
        }

        public function getId_owner()
        {
            return $this->id_owner;
        }

        public function setId_owner($id_owner)
        {
            $this->id_owner = $id_owner;
        }

        public function getId_guardian()
        {
            return $this->id_guardian;
        }

        public function setId_guardian($id_guardian)
        {
            $this->id_guardian = $id_guardian;
        }

        public function getRating()
        {
            return $this->rating;
        }

        public function setRating($rating)
        {
            $this->rating = $rating;
        }

        public function getComment()
        {
            return $this->comment;
        }

        public function setComment($comment)
        {
            $this->comment = $comment;
        }

        public function getCreated_at()
        {
            return $this->created_at;
        }

        public function setCreated_at($created_at)
        {
            $this->created_at = $created_at;
        }

        public function getOwner_name()
        {
            return $this->owner_name;
        }

        public function setOwner_name($owner_name)
        {
            $this->owner_name = $owner_name;
        }
    }
?>
