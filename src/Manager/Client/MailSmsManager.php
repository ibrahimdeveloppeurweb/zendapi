<?php

namespace App\Manager\Client;

use App\Utils\Fonctions;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Services\SmsService;
use App\Services\MailService;
use App\Entity\Client\MailSms;
use App\Exception\ExceptionApi;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\MailSmsRepository;
use Symfony\Component\HttpFoundation\Response;

class MailSmsManager
{
    private $em;
    private $fonctions;
    private $smsService;
    private $mailService;
    private $mailSmsRepository;
    public function __construct(
        Fonctions $fonctions,
        SmsService $smsService,
        MailService $mailService,
        EntityManagerInterface $em,
        MailSmsRepository $mailSmsRepository
    ){
        $this->em = $em;
        $this->fonctions = $fonctions;
        $this->smsService = $smsService;
        $this->mailService = $mailService;
        $this->mailSmsRepository = $mailSmsRepository;
    }

    /**
     * Ajouter un Mail/SMS
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return MailSms
     */
    public function create(object $data, Agency $agency): MailSms
    {
       $this->checkRequirements($data);
       $mailSms = new MailSms();
       $mailSms->setType($data->type)
                ->setDestinataire($data->destinataire)
                ->setObjet($data->objet)
                ->setContent($data->content)
                ->setPersonalise($data->personalise)
                ->setAgency($agency);
        $this->em->persist($mailSms);
        $context = html_entity_decode($data->content);
        if(isset($data->type) && ($data->type === 'MAIL') && TypeVariable::is_not_null($data->type)){
            foreach ($data->destinataire as $item) {
                $this->mailService->email($item, ['mail_sms' => $context], $data->objet, 3, 'mail/client/send/_send.twig', $agency);
            }
            $mailSms->setEtat(MailSms::ETAT['ENVOYE']);
        }else if(isset($data->type) && ($data->type === 'SMS') && TypeVariable::is_not_null($data->type)){
            $date = (new \DateTime('now'))->modify("+2 seconds");
            foreach ($data->destinataire as $key => $item) {
                $contact[] = $this->fonctions->indecatif($agency).$item;
                $this->smsService->sms($agency, $data->objet, $context, $contact, $date);
            }
            $mailSms->setEtat(MailSms::ETAT['ENVOYE']);
        }
        $this->em->flush();
        return $mailSms;
    }

    /**
     * Mettre un Mail/SMS dans la corbeille
     * @param object $data
     * @return MailSms
     */
    public function corbeille(object $data): MailSms
    {
        $mailSms = $this->mailSmsRepository->findOneByUuid($data->uuid);
        if($mailSms && isset($data->type) && ($data->type === 'CORBEILLE')){
            $mailSms->setEtat(MailSms::ETAT['CORBEILLE']);
            $this->em->persist($mailSms);
        }else if($mailSms && isset($data->type) && ($data->type === 'RESTAURER')){
            $mailSms->setEtat(MailSms::ETAT['ATTENTE']);
            $this->em->persist($mailSms);
        }
        $this->em->flush();
        return $mailSms;
    }

    /**
     * Emvoyer en tache
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return MailSms
     */
    public function sendBack(object $data, Agency $agency): MailSms
    {
        $this->checkRequirements($data);
        $mailSms = $this->mailSmsRepository->findOneByUuid($data->uuid);
        $context = html_entity_decode($data->content);
        if($mailSms){
            if(isset($data->type) && ($data->type === 'MAIL') && TypeVariable::is_not_null($data->type)){
                foreach ($data->destinataire as $item) {
                    $this->mailService->email($item, ['mail_sms' => $context], $data->objet, 3, 'mail/client/send/_send.twig', $agency);
                }
                $mailSms->setEtat(MailSms::ETAT['ENVOYE']);
            }else if(isset($data->type) && ($data->type === 'SMS') && TypeVariable::is_not_null($data->type)){
                $date = (new \DateTime('now'))->modify("+2 seconds");
                foreach ($data->destinataire as $item) {
                    $this->smsService->sms($agency, $data->objet, $context, $item, $date);
                }
                $mailSms->setEtat(MailSms::ETAT['ENVOYE']);
            }
        }
        return $mailSms;
    }

    /**
     * Supprimer un Mail/SMS
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        $mailSms = $this->mailSmsRepository->findOneByUuid($uuid);
        if (!$mailSms) {
            throw new ExceptionApi(
                "Élément introuvable.",
                ['msg' => "Élément introuvables."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($mailSms);
        $this->em->flush();
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data)
    {
        if (!isset($data->type) || (isset($data->type) && !TypeVariable::is_not_null($data->type))) {
            throw new ExceptionApi(
                "Le type de l'envoi est non défini.",
                ['msg' => "Le type de l'envoi est non défini."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->destinataire) || (isset($data->destinataire) && !TypeVariable::is_not_null($data->destinataire))) {
            throw new ExceptionApi(
                "Destinataire non défini.",
                ['msg' => "Destinataire non défini."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->content) || (isset($data->content) && !TypeVariable::is_not_null($data->content))) {
            throw new ExceptionApi(
                "Contenu non défini.",
                ['msg' => "Contenu non défini."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}