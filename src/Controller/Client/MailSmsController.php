<?php

namespace App\Controller\Client;

use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Helpers\JsonHelper;
use App\Manager\Client\MailSmsManager;
use App\Repository\Client\MailSmsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route(path="/api/private/agency/mailsms")
 */
class MailSmsController extends AbstractController
{

    private $mailSmsManager;
    private $mailSmsRepository;
    public function __construct(
        MailSmsManager $mailSmsManager,
        MailSmsRepository $mailSmsRepository
    )
    {
        $this->mailSmsManager = $mailSmsManager;
        $this->mailSmsRepository = $mailSmsRepository;
    }
    
     /**
     * @Route("/", name="index_mail_sms", methods={"GET"},
     * options={"description"="Liste des mails et sms"},)
     */
    public function index(Request $request)
    {
        try{
            $data = \json_decode(json_encode($request->query->all()));
            $agency = AgencyHelper::agency($this->getUser());
            $mailSms = null;
            if (isset($data->type) && ($data->etat === 'ENVOYE') && ($data->type === 'MAIL') || ($data->type === 'SMS') ) {
                $mailSms = $this->mailSmsRepository->findBy(["type" => $data->type, "etat" => $data->etat, 'agency' => $agency], ['createdAt' => 'DESC']);
                return $this->json($mailSms, 200, [], ['groups' => ['mailSms']]);
            }
            if(isset($data->type) && ($data->type === 'TOUT') && ($data->etat === 'ATTENTE')){
                $mailSms = $this->mailSmsRepository->findBy(["etat" => $data->etat, 'agency' => $agency], ['createdAt' => 'DESC']);
                return $this->json($mailSms, 200, [], ['groups' => ['mailSms']]);
            }
            if(isset($data->type) && ($data->type === 'TOUT') && ($data->etat === 'CORBEILLE')){
                $mailSms = $this->mailSmsRepository->findBy(["etat" => $data->etat, 'agency' => $agency], ['createdAt' => 'DESC']);
                return $this->json($mailSms, 200, [], ['groups' => ['mailSms']]);
            }
            $mailSms = $this->mailSmsRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms']]);
        }
        return $this->json($mailSms, 200, [], ['groups' => ['mailSms']]);
    }


     /**
     * @Route("/new", name="new_mail_sms", methods={"POST"},
     * options={"description"="Envoi SMS ou MAIL"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mailSms = $this->mailSmsManager->create($data, $agency);
            $response = (new JsonHelper($mailSms, $data->type === 'MAIL' ? 'Mail envoyé avec succès' : 'SMS envoyé avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mailSms']]);
    }

      /**
     * @Route("/{uuid}/corbeille", name="corbeille_mail_sms", methods={"POST"},
     * options={"description"="Envoi SMS ou MAIL"})
     */
    public function corbeille(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $mailSms = $this->mailSmsManager->corbeille($data);
            $response = (new JsonHelper($mailSms, $data->type === 'CORBEILLE' ? 'Placer dans la corbeille avec succès' : 'Restauration avec succès depuis la corbeille', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['mailSms']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mailSms']]);

    }

    /**
     * @Route("/{uuid}/renvoyer", name="renvoyer_mail_sms", methods={"POST"},
     * options={"description"="Renvoyer SMS ou mail"})
     */
    public function sendBack(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $data = \json_decode($request->getContent());
            $mailSms = $this->mailSmsManager->sendBack($data, $agency);
            $response = (new JsonHelper($mailSms, 'modifié avec succès', 'bad_request', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mailSms']]);
    }

     /**
     * @Route("/{uuid}/delete", name="delete_mail_sms", methods={"DELETE"},
     * options={"description"="Supprimer un sms ou MAIL"})
     */
    public function delete($uuid)
    {
        try {
            $this->mailSmsManager->delete($uuid);
            $response = (new JsonHelper(null, 'Message supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms']]);
        }
        return $this->json($response, 200, [], ['groups' => ['mailSms']]);
    }

}