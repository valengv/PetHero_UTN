<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Chat </title>

    <link rel="stylesheet" href=" <?php echo CSS_PATH . "styles.css" ?> ">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" />

    <style>
        #chat-box { height: 55vh; overflow-y: auto; background: #f4f6f8; border-radius: .5rem; padding: 1rem; }
        .bubble { max-width: 75%; padding: .5rem .8rem; border-radius: 1rem; margin-bottom: .5rem; word-wrap: break-word; white-space: pre-wrap; }
        .bubble.mine { background: #0d6efd; color: #fff; margin-left: auto; border-bottom-right-radius: .2rem; }
        .bubble.theirs { background: #fff; border: 1px solid #dee2e6; border-bottom-left-radius: .2rem; }
        .bubble small { display: block; opacity: .7; font-size: .7rem; }
    </style>
</head>

<body>
    <?php
        include($role == 'owner' ? 'nav-owner.php' : 'nav-guardian.php');
        $back = $role == 'owner' ? FRONT_ROOT . "Owner/ShowHome_Owner" : FRONT_ROOT . "Guardian/ShowHome_Guardian";
        $base = FRONT_ROOT . "Chat/";
        $res = (int) $reserv->getId_reservation();
        $own = (int) $id_owner;
    ?>

    <br>

    <main class="container" style="max-width: 760px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <h4 class="mb-0"> <i class="bi bi-chat-dots"></i> <?php echo htmlspecialchars($other_name) ?> </h4>
                <small class="text-muted"> Reserva nro. <?php echo $res ?> · <?php echo $reserv->getFirst_day() ?> a <?php echo $reserv->getLast_day() ?> · <?php echo $reserv->getStatus() ?> </small>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo $back ?>"> Volver </a>
        </div>

        <div id="chat-box">
            <?php if (empty($messages)) { ?>
                <p class="text-center text-muted" id="empty-note"> Todavía no hay mensajes. ¡Escribí el primero! </p>
            <?php } ?>
            <?php foreach ($messages as $m) { ?>
                <div class="bubble <?php echo ($m->getSender_role() == $role) ? 'mine' : 'theirs' ?>">
                    <?php echo nl2br(htmlspecialchars($m->getBody())) ?>
                    <small><?php echo htmlspecialchars($m->getSent_at()) ?></small>
                </div>
            <?php } ?>
        </div>

        <?php if ($can_send) { ?>
            <form id="chat-form" class="input-group mt-3" action="<?php echo $base . "Send" ?>" method="POST" autocomplete="off">
                <input type="hidden" name="id_reservation" value="<?php echo $res ?>">
                <input type="hidden" name="id_owner" value="<?php echo $own ?>">
                <input type="text" id="body" name="body" class="form-control" maxlength="500" placeholder="Escribí un mensaje..." required>
                <button class="btn btn-primary" type="submit"> <i class="bi bi-send"></i> Enviar </button>
            </form>
        <?php } else { ?>
            <div class="alert alert-secondary mt-3 mb-0"> Esta conversación está cerrada, solo se puede leer. </div>
        <?php } ?>
        <div id="chat-error" class="text-danger small mt-1"></div>
    </main>

    <script>
        (function () {
            var box = document.getElementById('chat-box');
            var form = document.getElementById('chat-form');
            var errorBox = document.getElementById('chat-error');
            var last = <?php echo (int) $last_id ?>;
            var pollUrl = <?php echo json_encode($base . "Poll/" . $res . "/" . $own . "/") ?>;

            box.scrollTop = box.scrollHeight;

            function addBubble(m) {
                var empty = document.getElementById('empty-note');
                if (empty) { empty.remove(); }

                var div = document.createElement('div');
                div.className = 'bubble ' + (m.mine ? 'mine' : 'theirs');
                div.appendChild(document.createTextNode(m.body));   // textContent: sin riesgo de XSS
                var small = document.createElement('small');
                small.textContent = m.sent_at;
                div.appendChild(small);
                box.appendChild(div);
                last = Math.max(last, m.id);
            }

            function poll() {
                fetch(pollUrl + last, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.ok) { errorBox.textContent = data.error || ''; return; }
                        if (data.messages.length) {
                            var atBottom = box.scrollTop + box.clientHeight >= box.scrollHeight - 40;
                            data.messages.forEach(addBubble);
                            if (atBottom) { box.scrollTop = box.scrollHeight; }
                        }
                    })
                    .catch(function () {});
            }

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var input = document.getElementById('body');
                    if (!input.value.trim()) { return; }

                    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (data.ok) { input.value = ''; errorBox.textContent = ''; poll(); box.scrollTop = box.scrollHeight; }
                            else { errorBox.textContent = data.error || 'No se pudo enviar'; }
                        })
                        .catch(function () { errorBox.textContent = 'No se pudo enviar'; });
                });
            }

            setInterval(poll, 3000);
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM"
        crossorigin="anonymous"></script>
</body>

</html>
