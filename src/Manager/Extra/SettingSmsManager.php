<?php

namespace App\Manager\Extra;

use App\Entity\Admin\Agency;
use App\Entity\Extra\Setting;
use App\Exception\ExceptionApi;
use App\Entity\Extra\SettingSms;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Extra\SettingSmsRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SettingSmsManager
{
    /**
    * @var EntityManagerInterface
    */
    private $em;
    private $settingSmsRepository;
    public function __construct(
        EntityManagerInterface $em,
        SettingSmsRepository $settingSmsRepository,
        TokenStorageInterface $tokenStorage,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository
    ) {
        $this->em = $em;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->settingSmsRepository = $settingSmsRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajout des paramteres SMS
     * @param object $data
     * @param Agency|null $agency
     * @return SettingSms
     */
    public function create(object $data, ?Agency $agency): SettingSms
    {
        $setting = $this->agencyRepository->findOneByAgency($agency);
        $setting = $setting ? $setting : new Setting();
        $sms = new SettingSms();
        $sms->setSetting($setting);
        $sms = $this->add($sms, $data);
        $setting->setSms($sms);
        $this->em->persist($sms);
        $this->em->persist($setting);
        $this->em->flush();
        return $sms;
    }

    /**
     * Modifier les paramteres SMS
     * @param object $data
     * @param Agency|null $agency
     * @throws ExceptionApi
     * @return SettingSms
     */
    public function update(object $data, ?Agency $agency): SettingSms
    {
        $this->checkVerification($data);  
        $this->checkRequirements($data, $agency);
        /** @var SettingSms $sms */
        $sms = $this->settingSmsRepository->findOneByUuid($data->uuid);
        $sms = $this->add($sms, $data);
        $this->em->persist($sms);
        $this->em->flush();
        return $sms;
    }

    /**
     * Add function
     * @param SettingSms $sms
     * @param object $data
     * @return SettingSms
     */
    public function add(SettingSms $sms, object $data): SettingSms
    {
        /** @var SettingSms $sms */
        $sms
            ->setReversement(isset($data->reversement) && TypeVariable::is_not_null($data->reversement) ? $data->reversement: null)
            ->setPaiement(isset($data->paiement) && TypeVariable::is_not_null($data->paiement) ? $data->paiement: null)
            ->setContrat(isset($data->contrat) && TypeVariable::is_not_null($data->contrat) ? $data->contrat: null)
            ->setTicket(isset($data->ticket) && TypeVariable::is_not_null($data->ticket) ? $data->ticket: null)
            ->setAkwaba(isset($data->akwaba) && TypeVariable::is_not_null($data->akwaba) ? $data->akwaba: null)
            ->setForgotPassword(isset($data->forgotPassword) && TypeVariable::is_not_null($data->forgotPassword) ? $data->forgotPassword: null)
            ->setFacture(isset($data->facture) && TypeVariable::is_not_null($data->facture) ? $data->facture: null)
            ->setAvis(isset($data->avis) && TypeVariable::is_not_null($data->avis) ? $data->avis: null)
            ->setAnniversaire(isset($data->anniversaire) && TypeVariable::is_not_null($data->anniversaire) ? $data->anniversaire: null)
        ;
        $this->em->persist($sms);
        return $sms;
    }
    
    /**
     * Validation
     * @param object $data
     * @param Agency|null $agency
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, ?Agency $agency)
    {
        /** @var SettingSms $sms */
        $sms = $this->settingSmsRepository->findOneByUuid($data->uuid);
        if (!$sms) {
            throw new ExceptionApi(
                "Ce paramètre n'existe pas.",
                ["msg" => "Ce paramètre n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($agency !== null && $sms->getSetting() !== $agency->getSetting()) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux sms de cette agence.",
                ["msg" => "Vous ne pouvez pas avoir accès aux sms de cette agence."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($agency !== null && $this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Validation des variables importantes
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkVerification(object $data)
    {
        $forgotPassword = ['Z_NOM','Z_MDP'];
        $akwaba = ['Z_NOM','Z_MDP','Z_LOGIN'];
        $anniversaire = ['Z_NOM', 'Z_AGENCY'];
        $avis = ['Z_NOM', 'Z_TITRE','Z_MONTANT'];
        $ticket = ['Z_MOTIF','Z_DATE','Z_TICKET_ID'];
        $reversement = ['Z_NOM', 'Z_MOIS', 'Z_RESTE'];
        $facture = ['Z_NOM', 'Z_TITRE', 'Z_MONTANT','Z_RESTE','Z_DATE'];
        $paiement = ['Z_NOM', 'Z_DEPOSANT', 'Z_TITRE', 'Z_MONTANT', 'Z_RESTE', 'Z_DATE'];
        $contrat = ['Z_NOM', 'Z_LOCATIVE','Z_DEBUT_CONTRAT','Z_FIN_CONTRAT','Z_LOYERS','Z_FACTURE_ENTRE'];
        
        if(!empty($data->akwaba)) {
            foreach ($akwaba as $value) {
                if (strpos($data->akwaba, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Akwaba"],                  
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        } 
        if(!empty($data->forgotPassword)) {
            foreach ($forgotPassword as $value) {
                if (strpos($data->forgotPassword, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc  Mot de passe oublié."],                  
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->anniversaire)) {
            foreach ($anniversaire as $value) {
                if (strpos($data->anniversaire, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Anniversaire"],                  
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->paiement)) {
            foreach ($paiement as $value) {
                if (strpos($data->paiement, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Paiement"],                                    
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->facture)) {
            foreach ($facture as $value) {
                if (strpos($data->facture, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Facture"],                  
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->ticket)) {
            foreach ($ticket as $value) {
                if (strpos($data->ticket, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Ticket"],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->contrat)) {
            foreach ($contrat as $value) {
                if (strpos($data->contrat, $value) === false) {
                    throw new ExceptionApi(
                    "Ce paramètre n'existe pas",
                    ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Contrat"],                  
                    Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                    break;
                }
            }
        }
        if(!empty($data->reversement)) {
            foreach ($reversement as $value) {
                if (strpos($data->reversement, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Reversement"],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
        if(!empty($data->avis)) {
            foreach ($avis as $value) {
                if (strpos($data->avis, $value) === false) {
                    throw new ExceptionApi(
                        "Ce paramètre n'existe pas",
                        ["msg" => "Ce paramètre ".$value." n'existe pas dans le bloc Avis"],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    break;
                }
            }
        }
    }
}
