<?php
    namespace Services;

    use PHPMailer\PHPMailer\PHPMailer;
    use Exception;

    /**
     * Envio de mails con PHPMailer (RF15 y RF16).
     * La cuenta se configura en Config/Config.local.php (M_USER / M_PASS).
     */
    class Mailer
    {
        /**
         * @throws Exception si falta la configuracion o falla el envio SMTP
         */
        public static function Send($to, $subject, $htmlBody)
        {
            if (M_USER == "" || M_PASS == "")
            {
                throw new Exception("Falta configurar la cuenta de mail en Config/Config.local.php");
            }

            $mail = new PHPMailer(true);

            try
            {
                $mail->isSMTP();
                $mail->Host = M_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = M_USER;
                $mail->Password = M_PASS;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port = M_PORT;
                $mail->CharSet = 'UTF-8';

                $mail->setFrom(M_USER, 'PET HERO');
                $mail->addAddress($to);

                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $htmlBody;
                $mail->send();
            }
            catch (\PHPMailer\PHPMailer\Exception $e)
            {
                throw new Exception("No se pudo enviar el mail: " . $mail->ErrorInfo);
            }

        }
    }
?>
