<?php

namespace App\Services;

use App\Utils\Fonctions;
use App\Entity\Admin\Agency;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MailService
{
    public $mailer;
    public $fonctions;
    public function __construct(
        Fonctions $fonctions,
        MailerInterface $mailer
    ) {
        $this->mailer = $mailer;
        $this->fonctions = $fonctions;
    }

    /**
     * @param mixed $to
     * @param array $context
     * @param string $subject
     * @param int $priority (Peut recevoir 1|2|3|4|5)
     * @param string $path
     * @param Agency|null $agency
     * @return void
     */
    public function email($to, array $context, string $subject, int $priority = 3, string $path, ?Agency $agency)
    {
        $sender = $_ENV['MAILER_SENDER'];
        $admin = $agency ? $agency->getAdmin() : null;
        try {
            $check = !$agency ? true : $this->fonctions->checkNotif($agency);
            if ($check && $to) {
                $mail = (new TemplatedEmail())
                    ->from($sender)
                    ->to($to)
                    // ->bcc("rollins@ondiliv.com", "t.amadou@zenapi.net", "infos@zenapi.net")
                    ->priority(isset($priority) && $priority ? $priority : 3)
                    ->subject($subject)
                    ->context($context)
                    ->htmlTemplate($path)
                ;
                if ($admin) {
                    // $mail->cc($admin->getEmail());
                }
                if ($this->checkEmail($to)) {
                    $this->mailer->send($mail);
                }
            }
        } catch (TransportExceptionInterface $e) {
            // return $e->getMessage();
            // dump($to);
        }
    }


    public function checkEmail($email): bool {
        $sendEmail = true;
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            list($user, $domain) = explode('@', $email);
            if (checkdnsrr($domain, 'MX')) {
                $sendEmail = true;
            } else {
                $sendEmail = false;
            }
        } else {
            $sendEmail = false;
        }
        return $sendEmail;
    }
}
