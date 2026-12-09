Proyecto desarrollado para Laboratorio IV. Esta aplicación Web (PetHero) permitirá organizar el cuidado de una mascota entre un usuario y un cuidador. Al usuario se le permitirá cargar las mascotas (perro/gato) que desee y, a su vez, ver los cuidadores que hay registrados en el sitio y así elegir uno para organizar un cuidado para su mascota.

Desde el otro lado, el cuidador al recibir una notificación solicitando sus servicios puede ver el perfil de la mascota y así decidir si la quiere cuidar o no. El cuidado de dos mascotas distintas (si es perro o gato y por raza) no está permitido, por ende para cuyo caso se presentaran empedimentos para que un usuario o cuidador no continue con el servicio.

## Reglas de cuidado

- El guardián elige si cuida perros, gatos o ambos, los tamaños de perro que acepta y su cupo máximo.
- En un mismo día solo cuida mascotas del mismo tipo y raza, sin superar el cupo.
- Cada mascota es una solicitud aparte, que el guardián acepta o rechaza. Solo las aceptadas ocupan lugar.
- Las contraseñas deben tener al menos 6 caracteres.
- El dueño ve el total y la seña (50%) antes de solicitar; el guardián ve el total a cobrar de cada reserva.
- Fotos de hasta 5 MB y video de hasta 20 MB (se controla antes de subir y en el servidor).
- La persistencia es únicamente en MySQL.
- El guardián recibe un mail por cada solicitud nueva y cuando la reserva queda confirmada tras el pago de la seña.

## Cómo correrlo (XAMPP)

1. Copiar el proyecto en `htdocs/PetHero` (o el nombre que quieras) e iniciar Apache y MySQL.
2. En phpMyAdmin, importar `Database/pethero_2022.sql` (crea la base `pethero_2022` con datos de ejemplo).
3. Mails: la cuenta SMTP se configura en `Config/Config.local.php` (si falta, copiar `Config/Config.local.example.php` y completarlo). Ese archivo no se sube a git.
4. Abrir `http://localhost/PetHero/`. Usuarios de ejemplo (contraseña `123456`): `dueno1@pethero.test`, `dueno2@pethero.test`, `guardian1@pethero.test`, `guardian2@pethero.test`, `guardian3@pethero.test`.

----------------------------------------------------------------------------------------------------------------------------------------

Project developed for Laboratory IV. This Web application (PetHero) will allow you to organize the care of a pet between a users and a keeper. The user will be allowed to upload the pets (dog / cat) they want and, in turn, see the caregivers that are registered on the site and thus choose one to organize a care for their pet.

From the other side, the keeper when receiving a notification requesting their services can see the profile of the pet and thus decide if you want to take care or not. The care of two different pets (if it is a dog or cat and by breed) is not allowed, so for which case empediments will be presented so that a user or caregiver does not continue with the service.  

The database is rebuilt by `Database/pethero_2022.sql` (see the XAMPP steps above).
