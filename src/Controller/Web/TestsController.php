<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Mailing\AgencyMailing;
use App\Repository\Admin\AgencyRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * @Route(path="/tests", 
 * options={"description"="Tests envoie de mails"})
 */
class TestsController extends AbstractController
{
    private $mailer;
    private $agencyMailing;
    private $agencyRepository;
    public function __construct(
        MailerInterface $mailer,
        AgencyRepository $agencyRepository,
        AgencyMailing $agencyMailing
    ) {
        $this->mailer = $mailer;
        $this->agencyRepository = $agencyRepository;
        $this->agencyMailing = $agencyMailing;
    }

    /**
     * @Route("/mails", name="tests_mails", methods={"POST"})
     */
    public function index(Request $request)
    {
        // $mail = null;
        // $agency = $this->agencyRepository->findOneById(9);
        // $this->agencyMailing->create($agency);

        $sender = $_ENV['MAILER_SENDER'];
        $data = \json_decode($request->get('data'));
        $mail = new TemplatedEmail();
        $mail->from($sender);
        $mail->subject("Mail de test ZenAPI avec MailChimp");
        $mail->text('Ceci est un mail de test ZenAPI avec MailChimp.');
        $mail->to($data->email);

        try {
            $this->mailer->send($mail);
        } catch (TransportExceptionInterface $e) {
            return $e->getMessage();
        }

        $response = (new JsonHelper($mail, 'Mail envoyé avec succès.', 'success', 200, []))->serialize();
        return $this->json($response, 200, [], []);
    }

    /**
     * @Route("/template", name="tests_templates", methods={"GET"})
     */
    public function renderTemplate(Request $request)
    {
        return $this->render('mail/client/tenant/_oneDayBeforeRent.html.twig');
    }
}
