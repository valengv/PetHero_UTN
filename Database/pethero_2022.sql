-- ============================================================
--  PetHero - Esquema de base de datos 
--  Motor: MySQL / MariaDB (XAMPP).  Base: pethero_2022
--  Uso: phpMyAdmin -> Importar, o:  mysql -u root < pethero_2022.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS pethero_2022
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pethero_2022;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS message;
DROP TABLE IF EXISTS reservation_review;
DROP TABLE IF EXISTS pet_file;
DROP TABLE IF EXISTS pets_x_reservation;
DROP TABLE IF EXISTS paymentcoupon;
DROP TABLE IF EXISTS review;
DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS avstay;
DROP TABLE IF EXISTS pets;
DROP TABLE IF EXISTS guardians;
DROP TABLE IF EXISTS owners;
DROP TABLE IF EXISTS sizes;
DROP TABLE IF EXISTS types;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Tablas de referencia ----------
CREATE TABLE sizes (
  id_size INT NOT NULL AUTO_INCREMENT,
  size    VARCHAR(20) NOT NULL,
  PRIMARY KEY (id_size),
  UNIQUE KEY uq_size (size)
) ENGINE=InnoDB;

CREATE TABLE types (
  id_type INT NOT NULL AUTO_INCREMENT,
  type    VARCHAR(20) NOT NULL,
  PRIMARY KEY (id_type),
  UNIQUE KEY uq_type (type)
) ENGINE=InnoDB;

INSERT INTO sizes (id_size, size) VALUES (1, 'Chico'), (2, 'Mediano'), (3, 'Grande');
INSERT INTO types (id_type, type) VALUES (1, 'Perro'), (2, 'Gato');

-- ---------- Usuarios ----------
CREATE TABLE owners (
  id_owner   INT NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(60)  NOT NULL,
  last_name  VARCHAR(60)  NOT NULL,
  dni        VARCHAR(15)  NOT NULL,
  telephone  VARCHAR(25)  NOT NULL,
  email      VARCHAR(120) NOT NULL,
  pass       VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_owner),
  UNIQUE KEY uq_owner_dni (dni),
  UNIQUE KEY uq_owner_email (email)
) ENGINE=InnoDB;

CREATE TABLE guardians (
  id_guardian  INT NOT NULL AUTO_INCREMENT,
  first_name   VARCHAR(60)  NOT NULL,
  last_name    VARCHAR(60)  NOT NULL,
  dni          VARCHAR(15)  NOT NULL,
  telephone    VARCHAR(25)  NOT NULL,
  address      VARCHAR(150) NOT NULL,
  email        VARCHAR(120) NOT NULL,
  pass         VARCHAR(255) NOT NULL,
  care_dogs    TINYINT(1) NOT NULL DEFAULT 0,
  care_cats    TINYINT(1) NOT NULL DEFAULT 0,
  dog_sizes    VARCHAR(30) NOT NULL DEFAULT '',  -- ej: 'Chico,Mediano'
  max_pets     INT NOT NULL DEFAULT 1,           -- cupo de mascotas a la vez
  cost         DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_guardian),
  UNIQUE KEY uq_guardian_dni (dni),
  UNIQUE KEY uq_guardian_email (email)
) ENGINE=InnoDB;

-- ---------- Mascotas ----------
CREATE TABLE pets (
  id_pet          INT NOT NULL AUTO_INCREMENT,
  id_owner        INT NOT NULL,
  img             VARCHAR(255) NULL,
  name            VARCHAR(60)  NOT NULL,
  id_type         INT NOT NULL,
  breed           VARCHAR(60)  NOT NULL,
  id_size         INT NOT NULL,
  plan_vacunacion VARCHAR(255) NULL,
  video           VARCHAR(255) NULL,
  info            TEXT NULL,
  PRIMARY KEY (id_pet),
  CONSTRAINT fk_pet_owner FOREIGN KEY (id_owner) REFERENCES owners (id_owner) ON DELETE CASCADE,
  CONSTRAINT fk_pet_type  FOREIGN KEY (id_type)  REFERENCES types (id_type),
  CONSTRAINT fk_pet_size  FOREIGN KEY (id_size)  REFERENCES sizes (id_size)
) ENGINE=InnoDB;

-- ---------- Disponibilidad del guardián ----------
CREATE TABLE avstay (
  id_stay     INT NOT NULL AUTO_INCREMENT,
  id_guardian INT NOT NULL,
  first_day   DATE NOT NULL,
  last_day    DATE NOT NULL,
  PRIMARY KEY (id_stay),
  CONSTRAINT fk_stay_guardian FOREIGN KEY (id_guardian) REFERENCES guardians (id_guardian) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Reservas ----------
-- pet_size / pet_breed guardan la condicion (tamaño/raza) que fija la primera mascota.
CREATE TABLE reservation (
  id_reservation INT NOT NULL AUTO_INCREMENT,
  id_guardian    INT NOT NULL,
  pet_size       VARCHAR(20) NOT NULL,
  pet_breed      VARCHAR(60) NOT NULL,
  is_accepted    TINYINT(1) NOT NULL DEFAULT 0,
  is_confirm     TINYINT(1) NOT NULL DEFAULT 0,
  first_day      DATE NOT NULL,
  last_day       DATE NOT NULL,
  total_days     INT NOT NULL,
  -- Estado del ciclo de vida (RF17/RF18): Pendiente, Aceptada, Confirmada, En curso,
  -- Finalizada, Cancelada, Vencida. is_accepted / is_confirm se mantienen sincronizados.
  status         VARCHAR(12) NOT NULL DEFAULT 'Pendiente',
  accepted_at    DATETIME NULL,
  cancelled_by   VARCHAR(10) NULL,
  cancelled_at   DATETIME NULL,
  cancel_reason  VARCHAR(255) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_reservation),
  CONSTRAINT fk_reserv_guardian FOREIGN KEY (id_guardian) REFERENCES guardians (id_guardian) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Cupon de pago (50% del cuidado, uno por mascota y reserva) ----------
CREATE TABLE paymentcoupon (
  id_payment_coupon INT NOT NULL AUTO_INCREMENT,
  id_reservation    INT NOT NULL,
  id_pet            INT NOT NULL,
  id_owner          INT NOT NULL,
  is_payment        TINYINT(1) NOT NULL DEFAULT 0,
  coupon_cost       DECIMAL(10,2) NOT NULL,
  paid_at           DATETIME NULL,
  refund_status     VARCHAR(12) NULL,  -- al cancelar una reserva paga: Reintegrada / Retenida
  PRIMARY KEY (id_payment_coupon),
  CONSTRAINT fk_coupon_reserv FOREIGN KEY (id_reservation) REFERENCES reservation (id_reservation) ON DELETE CASCADE,
  CONSTRAINT fk_coupon_pet    FOREIGN KEY (id_pet)         REFERENCES pets (id_pet) ON DELETE CASCADE,
  CONSTRAINT fk_coupon_owner  FOREIGN KEY (id_owner)       REFERENCES owners (id_owner) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Mascotas incluidas en cada reserva ----------
CREATE TABLE pets_x_reservation (
  id_reservation    INT NOT NULL,
  id_pet            INT NOT NULL,
  id_owner          INT NOT NULL,
  id_payment_coupon INT NOT NULL,
  is_reviewed       TINYINT(1) NOT NULL DEFAULT 0,
  is_cancelled      TINYINT(1) NOT NULL DEFAULT 0,  -- el dueño cancelo solo su mascota (RF17)
  PRIMARY KEY (id_reservation, id_pet),
  CONSTRAINT fk_pxr_reserv FOREIGN KEY (id_reservation)    REFERENCES reservation (id_reservation) ON DELETE CASCADE,
  CONSTRAINT fk_pxr_pet    FOREIGN KEY (id_pet)            REFERENCES pets (id_pet) ON DELETE CASCADE,
  CONSTRAINT fk_pxr_owner  FOREIGN KEY (id_owner)          REFERENCES owners (id_owner) ON DELETE CASCADE,
  CONSTRAINT fk_pxr_coupon FOREIGN KEY (id_payment_coupon) REFERENCES paymentcoupon (id_payment_coupon) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Calificacion acumulada por guardian ----------
CREATE TABLE review (
  id_review        INT NOT NULL AUTO_INCREMENT,
  id_guardian      INT NOT NULL,
  quantity_reviews INT NOT NULL DEFAULT 0,
  sum_reviews      INT NOT NULL DEFAULT 0,
  review           DECIMAL(4,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_review),
  UNIQUE KEY uq_review_guardian (id_guardian),
  CONSTRAINT fk_review_guardian FOREIGN KEY (id_guardian) REFERENCES guardians (id_guardian) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Resena detallada (RF19): puntaje, fecha y observaciones ----------
CREATE TABLE reservation_review (
  id_reservation_review INT NOT NULL AUTO_INCREMENT,
  id_reservation INT NOT NULL,
  id_pet         INT NOT NULL,
  id_owner       INT NOT NULL,
  id_guardian    INT NOT NULL,
  rating         TINYINT NOT NULL,
  comment        VARCHAR(500) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_reservation_review),
  UNIQUE KEY uq_review_once (id_reservation, id_pet),
  CONSTRAINT fk_rr_reserv   FOREIGN KEY (id_reservation) REFERENCES reservation (id_reservation) ON DELETE CASCADE,
  CONSTRAINT fk_rr_pet      FOREIGN KEY (id_pet)         REFERENCES pets (id_pet) ON DELETE CASCADE,
  CONSTRAINT fk_rr_owner    FOREIGN KEY (id_owner)       REFERENCES owners (id_owner) ON DELETE CASCADE,
  CONSTRAINT fk_rr_guardian FOREIGN KEY (id_guardian)    REFERENCES guardians (id_guardian) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Archivos de la mascota: Imagen (foto + plan de vacunacion) y Video ----------
-- kind: 'img' (foto), 'pv' (plan de vacunacion, imagen) y 'video' (0..1)
CREATE TABLE pet_file (
  id_file          INT NOT NULL AUTO_INCREMENT,
  id_pet           INT NOT NULL,
  kind             VARCHAR(10) NOT NULL,
  original_name    VARCHAR(255) NOT NULL,
  url              VARCHAR(255) NOT NULL,
  extension        VARCHAR(10) NOT NULL,
  mime             VARCHAR(80) NULL,
  size_bytes       INT NOT NULL,
  duration_seconds INT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_file),
  UNIQUE KEY uq_pet_file_kind (id_pet, kind),
  CONSTRAINT fk_file_pet FOREIGN KEY (id_pet) REFERENCES pets (id_pet) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Chat (RF14): conversacion entre un dueño y el guardian de una reserva ----------
CREATE TABLE message (
  id_message     INT NOT NULL AUTO_INCREMENT,
  id_reservation INT NOT NULL,
  id_owner       INT NOT NULL,
  sender_role    VARCHAR(10) NOT NULL,  -- 'owner' o 'guardian'
  body           VARCHAR(1000) NOT NULL,
  sent_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_read        TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_message),
  CONSTRAINT fk_msg_reserv FOREIGN KEY (id_reservation) REFERENCES reservation (id_reservation) ON DELETE CASCADE,
  CONSTRAINT fk_msg_owner  FOREIGN KEY (id_owner)       REFERENCES owners (id_owner) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  DATOS DE PRUEBA (todos los usuarios usan la clave: 123456)
--  Los datos son ficticios. Las fechas son relativas a hoy.
-- ============================================================
INSERT INTO owners (id_owner, first_name, last_name, dni, telephone, email, pass) VALUES
 (1, 'Lucia',  'Perez',  '30111222', '2235000001', 'dueno1@pethero.test', '$2y$10$tYeKm1ZpM92MO.9O39bYYe2N4BHjbuu.8Mx7FkL2fB6B5XFr1Z0P6'),
 (2, 'Martin', 'Gomez',  '31222333', '2235000002', 'dueno2@pethero.test', '$2y$10$tYeKm1ZpM92MO.9O39bYYe2N4BHjbuu.8Mx7FkL2fB6B5XFr1Z0P6');

INSERT INTO guardians (id_guardian, first_name, last_name, dni, telephone, address, email, pass, care_dogs, care_cats, dog_sizes, max_pets, cost) VALUES
 (1, 'Ana',    'Lopez',     '28333444', '2235000011', 'Colon 1234', 'guardian1@pethero.test', '$2y$10$tYeKm1ZpM92MO.9O39bYYe2N4BHjbuu.8Mx7FkL2fB6B5XFr1Z0P6', 1, 1, 'Chico', 3, 1500.00),
 (2, 'Bruno',  'Diaz',      '29444555', '2235000012', 'Alem 456',   'guardian2@pethero.test', '$2y$10$tYeKm1ZpM92MO.9O39bYYe2N4BHjbuu.8Mx7FkL2fB6B5XFr1Z0P6', 1, 0, 'Chico,Mediano', 2, 2000.00),
 (3, 'Carla',  'Fernandez', '27555666', '2235000013', 'Luro 789',   'guardian3@pethero.test', '$2y$10$tYeKm1ZpM92MO.9O39bYYe2N4BHjbuu.8Mx7FkL2fB6B5XFr1Z0P6', 1, 1, 'Grande', 2, 2500.00);

-- Calificacion acumulada: Bruno ya tiene 1 resena de 5 estrellas (reserva 4)
INSERT INTO review (id_review, id_guardian, quantity_reviews, sum_reviews, review) VALUES
 (1, 1, 0, 0, 0), (2, 2, 1, 5, 5.00), (3, 3, 0, 0, 0);

INSERT INTO pets (id_pet, id_owner, img, name, id_type, breed, id_size, plan_vacunacion, video, info) VALUES
 (1, 1, NULL, 'Toby',  1, 'Beagle',   1, NULL, NULL, 'Muy carinoso, come dos veces al dia'),
 (2, 1, NULL, 'Mia',   2, 'Siamés',   1, NULL, NULL, 'Tranquila, duerme mucho'),
 (3, 2, NULL, 'Rocky', 1, 'Labrador', 2, NULL, NULL, 'Activo, necesita paseos largos');

INSERT INTO avstay (id_guardian, first_day, last_day) VALUES
 (1, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 20 DAY)),
 (2, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
 (3, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 40 DAY));

-- Reservas de ejemplo en distintos estados (para probar RF17 a RF20)
--  1: Finalizada y paga (Toby con Ana)  -> el dueño puede calificarla
--  2: Confirmada (Rocky con Bruno)      -> se puede cancelar / chatear
--  3: Pendiente (Mia con Ana)           -> el guardian puede aceptar o rechazar
--  4: Finalizada, paga y ya calificada (Rocky con Bruno)
INSERT INTO reservation (id_reservation, id_guardian, pet_size, pet_breed, is_accepted, is_confirm, first_day, last_day, total_days, status, accepted_at) VALUES
 (1, 1, 'Chico',   'Beagle',   1, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 5, 'Finalizada', DATE_SUB(NOW(), INTERVAL 25 DAY)),
 (2, 2, 'Mediano', 'Labrador', 1, 1, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  DATE_ADD(CURDATE(), INTERVAL 13 DAY), 5, 'Confirmada', DATE_SUB(NOW(), INTERVAL 2 DAY)),
 (3, 1, 'Chico',   'Siamés',   0, 0, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 13 DAY), 3, 'Pendiente', NULL),
 (4, 2, 'Mediano', 'Labrador', 1, 1, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 40 DAY), 5, 'Finalizada', DATE_SUB(NOW(), INTERVAL 50 DAY));

INSERT INTO paymentcoupon (id_payment_coupon, id_reservation, id_pet, id_owner, is_payment, coupon_cost, paid_at) VALUES
 (1, 1, 1, 1, 1, 3750.00, DATE_SUB(NOW(), INTERVAL 24 DAY)),
 (2, 2, 3, 2, 1, 5000.00, DATE_SUB(NOW(), INTERVAL 1 DAY)),
 (3, 3, 2, 1, 0, 2250.00, NULL),
 (4, 4, 3, 2, 1, 5000.00, DATE_SUB(NOW(), INTERVAL 49 DAY));

INSERT INTO pets_x_reservation (id_reservation, id_pet, id_owner, id_payment_coupon, is_reviewed) VALUES
 (1, 1, 1, 1, 0),
 (2, 3, 2, 2, 0),
 (3, 2, 1, 3, 0),
 (4, 3, 2, 4, 1);

INSERT INTO reservation_review (id_reservation, id_pet, id_owner, id_guardian, rating, comment, created_at) VALUES
 (4, 3, 2, 2, 5, 'Excelente atencion, Rocky volvio feliz', DATE_SUB(NOW(), INTERVAL 38 DAY));

INSERT INTO message (id_reservation, id_owner, sender_role, body, sent_at, is_read) VALUES
 (2, 2, 'owner',    'Hola Bruno! Rocky necesita salir a pasear dos veces al dia, es posible?', DATE_SUB(NOW(), INTERVAL 20 HOUR), 1),
 (2, 2, 'guardian', 'Hola Martin, sin problema. Tengo patio grande y salgo a caminar a la manana y a la tarde.', DATE_SUB(NOW(), INTERVAL 19 HOUR), 0);
