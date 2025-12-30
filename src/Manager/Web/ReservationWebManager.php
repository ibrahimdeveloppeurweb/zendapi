<?php

namespace App\Manager\Web;

use App\Entity\Admin\User;
use App\Entity\Admin\Bill;
use App\Entity\Admin\Site;
use App\Entity\Admin\Logo;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Mailing\AgencyMailing;
use App\Billing\AgencyBilling;
use App\Entity\Admin\Domicile;
use App\Entity\Admin\PiedPage;
use App\Entity\Admin\Identite;
use App\Exception\ExceptionApi;
use App\Entity\Client\Prospect;
use App\Entity\Admin\Partenaire;
use App\Entity\Admin\Revenu;
use App\Mailing\SecurityMailing;
use App\Entity\Client\Reservation;
use App\Entity\Admin\Subscription;
use App\Entity\Admin\ServiceClient;
use App\Manager\Extra\UploaderManager;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\SiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\logoRepository;
use App\Repository\Admin\UserRepository;
use App\Manager\Admin\SubscriptionManager;
use App\Entity\Client\InvoicePreservation;
use App\Repository\Admin\RevenuRepository;
use App\Repository\Admin\DomicileRepository;
use App\Repository\Admin\IdentiteRepository;
use App\Repository\Admin\PiedPageRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\ReservationRepository;
use App\Repository\Client\InvoicePreservationRepository;
use App\Repository\Admin\PartenaireRepository;
use App\Entity\Admin\SituationProfessionnelle;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\AttribuateRepository;
use App\Repository\Admin\ServiceClientRepository;
use App\Repository\Admin\SituationProfessionnelleRepository;
use App\Repository\Client\OffreRepository;
use App\Entity\Client\Offre;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ReservationWebManager
{
    private $em;
    /** @var User */
    private $user;
    private $type;
    private $userRepository;
    private $siteRepository;
    private $fileRepository;
    private $logoRepository;
    private $piedRepository;
    private $uploaderManager;
    private $passwordEncoder;
    private $securityMailing;
    private $agentRepository;
    private $offreRepository;
    private $agencyRepository;
    private $revenuRepository;
    private $serviceRepository;
    private $identiteRepository;
    private $domicileRepository;
    private $prospectRepository;
    private $situationRepository;
    private $partenaireRepository;
    private $attribuateRepository;
    private $reservationRepository;
    private $invoicePreservationRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        logoRepository $logoRepository,
        SiteRepository $siteRepository,
        OffreRepository $offreRepository,
        SecurityMailing $securityMailing,
        UploaderManager $uploaderManager,
        AgencyRepository $agencyRepository,
        PiedPageRepository $piedRepository,
        RevenuRepository $revenuRepository,
        TokenStorageInterface $tokenStorage,
        DomicileRepository $domicileRepository,
        ProspectRepository $prospectRepository,
        IdentiteRepository $identiteRepository,
        ServiceClientRepository $serviceRepository,
        PartenaireRepository $partenaireRepository,
        ReservationRepository $reservationRepository,
        AttribuateRepository $attribuateRepository,
        UserPasswordEncoderInterface $passwordEncoder,
        SituationProfessionnelleRepository $situationRepository,
        InvoicePreservationRepository $invoicePreservationRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->userRepository = $userRepository;
        $this->siteRepository = $siteRepository;
        $this->logoRepository = $logoRepository;
        $this->piedRepository = $piedRepository;
        $this->offreRepository = $offreRepository;
        $this->passwordEncoder = $passwordEncoder;
        $this->uploaderManager = $uploaderManager;
        $this->securityMailing = $securityMailing;
        $this->agencyRepository = $agencyRepository;
        $this->revenuRepository = $revenuRepository;
        $this->serviceRepository = $serviceRepository;
        $this->domicileRepository = $domicileRepository;
        $this->prospectRepository = $prospectRepository;
        $this->identiteRepository = $identiteRepository;
        $this->situationRepository = $situationRepository;
        $this->partenaireRepository = $partenaireRepository;
        $this->attribuateRepository = $attribuateRepository;
        $this->reservationRepository = $reservationRepository;
        $this->invoicePreservationRepository = $invoicePreservationRepository;

        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * Ajouter un prospect
     * @param object $data
     * @param Agency $agency
     * @param string|null $mode
     * @throws ExceptionApi
     * @return Reservation|void
     */
    public function create(object $data, Agency $agency)
    {
        $prospect = new Prospect();
        $reservation = new Reservation();
        $prospect->setAgency($agency);
        $reservation->setAgency($agency);

        $prospect = $this->addProspect($prospect, $data->basic);
        $this->checkRequirements($data->basic, $agency, $prospect);
        $user = $this->createUser($prospect, $data->basic);
        $reservation = $this->addReservation($reservation, $prospect,  $data);
        $prospect->setUser($user);

        $this->em->persist($prospect);
        $this->em->persist($reservation);

        $this->em->flush();

        //Envoi d'SMS & MAIL
        // $this->prospectSms->create($prospect);
        return $reservation;
    }

    /**
     * Faire une pre-reservation
     * @param object $data
     * @throws ExceptionApi
     * @return Reservation
     */
    public function prereservation(object $data): Reservation
    {
        $numero = date('Ymd') . '-' . sprintf('%04d', mt_rand(0, 9999));
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        $prospect = $this->prospectRepository->findOneByUuid($data->prospect);

        $reservation = new Reservation();
        $reservation
            ->setNumero('DOS-' . $numero)
            ->setAgency($agency)
            ->setProspect($prospect)
            ->setMontant($data->total)
            ->setDate(new \DateTime('now'))
            ->setMode(Reservation::MODE[$data->mode])
            ->setStatus(Reservation::STATUS['ATTENTE']);
        $this->em->persist($reservation);

        if (!empty($data->offres)) {
            foreach ($data->offres as $item) {
                $offre = $this->offreRepository->findOneByUuid($item->list->uuid);
                if (isset($item->list->uuid) && (!$offre)) {
                    throw new ExceptionApi(
                        "Offre introuvable.",
                        ["msg" => "Offre introuvable."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
                $offre->setReservation($reservation);
                $offre->setEtat(Offre::ETAT['RESERVE']);
                $this->em->persist($offre);
            }
        }

        $this->createFacture($data, $reservation, $agency);

        $this->em->flush();
        return $reservation;
    }

    public function createFacture($data, $reservation, $agency)
    {

        $fature = $this->invoicePreservationRepository->findOneByReservation($reservation);
        $fature = $fature ? $fature : new InvoicePreservation();

        $fature
            ->setAgency($agency)
            ->setReservation($reservation)
            ->setDate(new \DateTime('now'))
            ->setEtat(InvoicePreservation::ETAT['ATTENTE'])
            ->setLibelle('FACT-' . $reservation->getNumero())
            ->setMontant(isset($data->total) ? $data->total : 0)
            ->setPrixUnit(isset($data->frais) ? $data->frais : 0)
            ->setQte($data->offres ? count($data->offres) : 0)
        ;

        $this->em->persist($fature);
    }

    /**
     * Ajout d'un utilisateur prospect
     * @param Prospect $prospect
     * @param object $data
     * @return User
     */
    public function createUser(Prospect $prospect, object $data): User
    {
        // $password = Fonctions::password(8);
        $password = $prospect->getTelephone();
        /** @var User */
        $user = $prospect->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($prospect->getNom())
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setIsEnabled(true)
            ->setTelephone($prospect->getTelephone())
            ->setCivilite($prospect->getCivilite())
            ->setUsername(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : $this->type->not_carractere($data->email))
            ->setPassword($this->passwordEncoder->encodePassword($user, $password));
        $this->em->persist($user);
        // $this->securityMailing->userCreate($user, $password, $prospect->getAgency());
        return $user;
    }


    /**
     * Add function
     * @param Prospect $prospect
     * @param object $data
     * @return Prospect
     */
    public function addProspect(object $data, $agency)
    {
        $user = $this->userRepository->findOneByUuid($data->user);
        $checkProspect = $this->prospectRepository->findOneByUser($user);
        $prospect = ($checkProspect !== null) ? $checkProspect : new Prospect();

        $telephone = null;
        if (isset($data->telephone) && TypeVariable::is_not_null($data->telephone)) {
            $telephone = $data->telephone;
        } else if (isset($data->contactP) && TypeVariable::is_not_null($data->contactP)) {
            $telephone = $data->contactP;
        } else {
            $telephone = null;
        }

        $prospect
            ->setAgency(isset($agency) && TypeVariable::is_not_null($agency) ? $agency : null)
            ->setSexe(isset($data->sexe) && TypeVariable::is_not_null($data->sexe) ? $data->sexe : null)
            ->setCivilite(isset($data->civilite) && TypeVariable::is_not_null($data->civilite) ? $data->civilite : null)
            ->setNom(isset($data->nom) && TypeVariable::is_not_null($data->nom) ? $data->nom : null)
            ->setDateN(isset($data->dateN) && TypeVariable::is_not_null($data->dateN) ? new \DateTime($data->dateN) : null)
            ->setNationalite(isset($data->nationalite) && TypeVariable::is_not_null($data->nationalite) ? $data->nationalite : null)
            ->setProfession(isset($data->profession) && TypeVariable::is_not_null($data->profession) ? $data->profession : null)
            ->setPiece(isset($data->piece) && TypeVariable::is_not_null($data->piece) ? $data->piece : null)
            ->setNumPiece(isset($data->numPiece) && TypeVariable::is_not_null($data->numPiece) ? $data->numPiece : null)
            ->setAdresse(isset($data->adresse) && TypeVariable::is_not_null($data->adresse) ? $data->adresse : null)
            ->setTelephone($telephone)
            ->setContactP(isset($data->contactP) && TypeVariable::is_not_null($data->contactP) ? $data->contactP : null)
            ->setContactS(isset($data->contactS) && TypeVariable::is_not_null($data->contactS) ? $data->contactS : null)
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setIndicatif(isset($data->indicatif) && TypeVariable::is_not_null($data->indicatif) ? $data->indicatif : null)
            ->setSituation(isset($data->situation) && TypeVariable::is_not_null($data->situation) ? $data->situation : null)
            ->setBio(isset($data->bio) && TypeVariable::is_not_null($data->bio) ? $data->bio : null)
            ->setSecteur(isset($data->secteur) && TypeVariable::is_not_null($data->secteur) ? $data->secteur : null)
            ->setOptionSecteur(isset($data->optionSecteur) && TypeVariable::is_not_null($data->optionSecteur) ? $data->optionSecteur : null)
            ->setAutreSecteur(isset($data->autreSecteur) && TypeVariable::is_not_null($data->autreSecteur) ? $data->autreSecteur : null)
            ->setEmploi(isset($data->emploi) && TypeVariable::is_not_null($data->emploi) ? $data->emploi : null)
            ->setEmployeur(isset($data->employeur) && TypeVariable::is_not_null($data->employeur) ? $data->employeur : null)
            ->setAdresseEmployeur(isset($data->adresseEmployeur) && TypeVariable::is_not_null($data->adresseEmployeur) ? $data->adresseEmployeur : null)
            ->setNumeroRccm(isset($data->numeroRccm) && TypeVariable::is_not_null($data->numeroRccm) ? $data->numeroRccm : null)
            ->setSecondaireRemuneration(isset($data->secondaireRemuneration) && TypeVariable::is_not_null($data->secondaireRemuneration) ? $data->secondaireRemuneration : null)
            ->setRevenu(isset($data->revenu) && TypeVariable::is_not_null($data->revenu) ? $data->revenu : null)
            ->setRevenuC(isset($data->revenuC) && TypeVariable::is_not_null($data->revenuC) ? $data->revenuC : null)
            ->setRevenuS(isset($data->revenuS) && TypeVariable::is_not_null($data->revenuS) ? $data->revenuS : null)
            ->setRevenuSC(isset($data->revenuSC) && TypeVariable::is_not_null($data->revenuSC) ? $data->revenuSC : null)
            ->setPension(isset($data->pension) && TypeVariable::is_not_null($data->pension) ? $data->pension : null)
            ->setPensionC(isset($data->pensionC) && TypeVariable::is_not_null($data->pensionC) ? $data->pensionC : null)
            ->setPensionR(isset($data->pensionR) && TypeVariable::is_not_null($data->pensionR) ? $data->pensionR : null)
            ->setPensionRC(isset($data->pensionRC) && TypeVariable::is_not_null($data->pensionRC) ? $data->pensionRC : null)
            ->setRevenuF(isset($data->revenuF) && TypeVariable::is_not_null($data->revenuF) ? $data->revenuF : null)
            ->setRevenuFC(isset($data->revenuFC) && TypeVariable::is_not_null($data->revenuFC) ? $data->revenuFC : null)
            ->setAutre(isset($data->autre) && TypeVariable::is_not_null($data->autre) ? $data->autre : null)
            ->setAutreC(isset($data->autreC) && TypeVariable::is_not_null($data->autreC) ? $data->autreC : null)
            ->setTotalR(isset($data->totalR) && TypeVariable::is_not_null($data->totalR) ? $data->totalR : null)
            ->setTotalRC(isset($data->totalRC) && TypeVariable::is_not_null($data->totalRC) ? $data->totalRC : null);

        $this->em->persist($prospect);

        $path = $prospect->getPhotoSrc() ? $prospect->getPhotoSrc() : null;

        if (isset($data->files) && $data->files) {
            foreach ($data->files as $key => $item) {
                $this->uploaderManager->create($item, $prospect);
            }
        }
        $this->em->flush();

        // suppresion de l'ancien logo
        if ($path) {
            $this->uploaderManager->deleteFile($path);
        }

        return $this->dataReturn($prospect);
    }

    /**
     * Add function
     * @param Prospect $prospect
     * @param Reservation $prospect
     * @param object $data
     * @return Reservation
     */
    public function addReservation(Reservation $reservation, Prospect $prospect, object $data)
    {
        $reservation
            ->setProspect($prospect)
            ->setNumero('DOS-8837')
            ->setMontant(13400000300030000)
            ->setDate(new \DateTime('now'));
        return $reservation;
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function block(object $data, Agency $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        // if ($data->type === "ONE")
        //     $site
        //         ->setTitleOne($data->title)
        //         ->setDescriptionOne($data->description);
        // if ($data->type === "TWO")
        //     $site
        //         ->setTitleTwo($data->title)
        //         ->setDescriptionTwo($data->description);
        // if ($data->type === "THREE")
        //     $site
        //         ->setTitleThree($data->title)
        //         ->setDescriptionThree($data->description);
        // if ($data->type === "FOUR")
        //     $site
        //         ->setTitleFour($data->title)
        //         ->setDescriptionFour($data->description);

        $this->em->persist($site);
        $this->em->flush();
        return $site;
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function partenaire(object $data, Agency $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : new Site();
        foreach ($data->files as $key => $item) {
            $check = $this->partenaireRepository->findOneByUuid($data->uuid);
            $partenaire = $check ? $check : new Partenaire();
            $partenaire
                ->setSite($site)
                ->setAgency($agency);
            $this->uploaderManager->create($item, $partenaire);
            $this->em->persist($partenaire);
        }
        $this->em->persist($site);
        $this->em->flush();
        return $site;
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function service(object $data, Agency $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $service = $site->getServiceClient() ? $site->getServiceClient() : new ServiceClient();
        $service
            ->setSite($site)
            ->setAgency($agency);
        foreach ($data->files as $key => $item) {
            $this->uploaderManager->create($item, $service);
            $this->em->persist($service);
        }
        $this->em->persist($site);
        $this->em->flush();
        return $site;
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function logo(object $data, Agency $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $logo = $site->getLogo() ? $site->getLogo() : new Logo();
        $logo
            ->setSite($site)
            ->setAgency($agency);
        foreach ($data->files as $key => $item) {
            $this->uploaderManager->create($item, $logo);
            $this->em->persist($logo);
        }
        $this->em->persist($site);
        $this->em->flush();
        return $site;
    }

    /**
     * Add function
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function pied(object $data, Agency $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $pied = $site->getPiedPage() ? $site->getPiedPage() : new PiedPage();
        $pied
            ->setSite($site)
            ->setAgency($agency);
        foreach ($data->files as $key => $item) {
            $this->uploaderManager->create($item, $pied);
            $this->em->persist($pied);
        }
        $this->em->persist($site);
        $this->em->flush();
        return $site;
    }

    /**
     * Justificatif d'identité en cours de validité
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function identite(object $data, Agency $agency)
    {

        $user = $this->userRepository->findOneByUuid($data->user);
        $prospect = $this->prospectRepository->findOneByUser($user);
        $oldIdentites = $prospect && $prospect->getIdentites() ? $prospect->getIdentites() : [];
        $oldPath = [];

        foreach ($oldIdentites as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $prospect->getPhotoSrc() : null;
            array_push($oldPath, $path);

            $this->em->remove($item);
        }

        if (isset($data->files) && $data->files) {
            foreach ($data->files as $key => $item) {
                $identite = new Identite();
                $identite->setProspect($prospect);
                $identite->setAgency($agency);

                $this->uploaderManager->base64($item, $identite);
                $this->em->persist($identite);
            }
        }

        $this->em->flush();

        foreach ($oldPath as $key => $itpathem) {
            if ($path) {
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($prospect);
    }

    /**
     * Justificatif de domicile de - 3 mois
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function domicile(object $data, Agency $agency)
    {

        $user = $this->userRepository->findOneByUuid($data->user);
        $prospect = $this->prospectRepository->findOneByUser($user);
        $oldDomiciles = $prospect && $prospect->getDomiciles() ? $prospect->getDomiciles() : [];
        $oldPath = [];

        foreach ($oldDomiciles as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $prospect->getPhotoSrc() : null;
            array_push($oldPath, $path);

            $this->em->remove($item);
        }

        if (isset($data->files) && $data->files) {
            foreach ($data->files as $key => $item) {
                $domicile = new Domicile();
                $domicile->setProspect($prospect);
                $domicile->setAgency($agency);

                $this->uploaderManager->base64($item, $domicile);
                $this->em->persist($domicile);
            }
        }

        $this->em->flush();

        foreach ($oldPath as $key => $itpathem) {
            if ($path) {
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($prospect);
    }

    /**
     * Justificatif de situation professionnelle
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function situation(object $data, Agency $agency)
    {
        $user = $this->userRepository->findOneByUuid($data->user);
        $prospect = $this->prospectRepository->findOneByUser($user);
        $oldSituations = $prospect && $prospect->getSituationProfessionnelles() ? $prospect->getSituationProfessionnelles() : [];
        $oldPath = [];

        foreach ($oldSituations as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $prospect->getPhotoSrc() : null;
            array_push($oldPath, $path);

            $this->em->remove($item);
        }

        if (isset($data->files) && $data->files) {
            foreach ($data->files as $key => $item) {
                $situation = new SituationProfessionnelle();
                $situation->setProspect($prospect);
                $situation->setAgency($agency);

                $this->uploaderManager->base64($item, $situation);
                $this->em->persist($situation);
            }
        }

        $this->em->flush();

        foreach ($oldPath as $key => $itpathem) {
            if ($path) {
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($prospect);
    }

    /**
     * Justificatif de revenus
     * @param Agency $agency
     * @param object $data
     * @return Site
     */
    public function revenu(object $data, Agency $agency)
    {

        $user = $this->userRepository->findOneByUuid($data->user);
        $prospect = $this->prospectRepository->findOneByUser($user);
        $oldRevenus = $prospect && $prospect->getRevenuFiles() ? $prospect->getRevenuFiles() : [];
        $oldPath = [];

        foreach ($oldRevenus as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $prospect->getPhotoSrc() : null;
            array_push($oldPath, $path);

            $this->em->remove($item);
        }

        if (isset($data->files) && $data->files) {
            foreach ($data->files as $key => $item) {
                $revenu = new Revenu();
                $revenu->setProspect($prospect);
                $revenu->setAgency($agency);

                $this->uploaderManager->base64($item, $revenu);
                $this->em->persist($revenu);
            }
        }

        $this->em->flush();

        foreach ($oldPath as $key => $itpathem) {
            if ($path) {
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($prospect);
    }


    public function delete(string $reservation)
    {
        $reservation = $this->reservationRepository->findOneByUuid($reservation);
        if (!$reservation) {
            throw new ExceptionApi("Cette reservation est introuvable.", ["msg" => "Cette reservation est introuvable."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        foreach ($reservation->getOffres() as $option) {
            $option->setReservation(null);
            $this->em->persist($option);
        }

        foreach ($reservation->getInvoicePreservation() as $option) {
            $this->em->remove($option);
        }

        $this->em->flush();

        $this->em->remove($reservation);
        $this->em->flush();
    }



    public function deleteOffre(string $offre)
    {
        // on retire loffre 
        $offre = $this->offreRepository->findOneByUuid($offre);
        if (!$offre) {
            throw new ExceptionApi("Cette offre est introuvable.", ["msg" => "Cette offre est introuvable."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $reservation = $offre->getReservation();

        $cpt = 0;
        // on recalcule les montants de la facture
        if ($reservation) {
            $invoice = $reservation->getInvoicePreservation()->first();  
            if ($invoice) {
                $cpt = count($reservation->getOffres()) - 1;
                $montant = $cpt * $invoice->getPrixUnit();                
                $reservation->setMontant($montant);
                $invoice->setMontant($montant)                
                        ->setQte($cpt);
            } 
            $this->em->persist($reservation);
            $this->em->persist($invoice);
        }   
        // si il nya plus doffre on supprime la reservation     
        if($cpt == 0) {
            $this->delete($reservation->getUuid());
        }
        
        $offre->setReservation(null);    
        
        $this->em->persist($offre);
        $this->em->persist($reservation);
        $this->em->flush();        
    }




    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     */
    public function dataReturn(object $prospect)
    {
        $revenus = [];
        $identites = [];
        $domiciles = [];
        $situations = [];

        foreach ($prospect->getRevenuFiles() as $key => $item) {
            array_push($revenus, $item->getPhotoSrc());
        }
        foreach ($prospect->getIdentites() as $key => $item) {
            array_push($identites, $item->getPhotoSrc());
        }
        foreach ($prospect->getDomiciles() as $key => $item) {
            array_push($domiciles, $item->getPhotoSrc());
        }
        foreach ($prospect->getSituationProfessionnelles() as $key => $item) {
            array_push($situations, $item->getPhotoSrc());
        }

        $array = [];
        $array['agencyKey'] = $prospect->getAgency()->getUuid();
        $array['civilite'] = $prospect->getCivilite();
        $array['nom'] = $prospect->getNom();
        $array['dateN'] = $prospect->getDateN();
        $array['nationalite'] = $prospect->getNationalite();
        $array['email'] = $prospect->getEmail();
        $array['indicatif'] = $prospect->getIndicatif();
        $array['contactP'] = $prospect->getContactP();
        $array['contactS'] = $prospect->getContactS();
        $array['situation'] = $prospect->getSituation();
        $array['adresse'] = $prospect->getAdresse();
        $array['bio'] = $prospect->getBio();
        $array['secteur'] = $prospect->getSecteur();
        $array['optionSecteur'] = $prospect->getOptionSecteur();
        $array['autreSecteur'] = $prospect->getAutreSecteur();
        $array['emploi'] = $prospect->getEmploi();
        $array['employeur'] = $prospect->getEmployeur();
        $array['adresseEmployeur'] = $prospect->getAdresseEmployeur();
        $array['numeroRccm'] = $prospect->getNumeroRccm();
        $array['secondaireRemuneration'] = $prospect->getSecondaireRemuneration();
        $array['revenu'] = $prospect->getRevenu();
        $array['revenuC'] = $prospect->getRevenuC();
        $array['revenuS'] = $prospect->getRevenuS();
        $array['revenuSC'] = $prospect->getRevenuSC();
        $array['pension'] = $prospect->getPension();
        $array['pensionC'] = $prospect->getPensionC();
        $array['pensionR'] = $prospect->getPensionR();
        $array['pensionRC'] = $prospect->getPensionRC();
        $array['revenuF'] = $prospect->getRevenuF();
        $array['revenuFC'] = $prospect->getRevenuFC();
        $array['autre'] = $prospect->getAutre();
        $array['autreC'] = $prospect->getAutreC();
        $array['totalR'] = $prospect->getTotalR();
        $array['totalRC'] = $prospect->getTotalRC();
        $array['totalRC'] = $prospect->getTotalRC();
        $array['file']['profil'] = $prospect->getPhotoSrc() ? $prospect->getPhotoSrc() : null;
        $array['file']['revenus'] = $revenus;
        $array['file']['identites'] = $identites;
        $array['file']['domiciles'] = $domiciles;
        $array['file']['situations'] = $situations;
        return $array;
    }

    /**
     * Vaidation
     * @param object $data
     * @param string|null $type
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency, ?Prospect $prospect = null)
    { {
            //Si l'email existe
            if (isset($data->email) && TypeVariable::is_not_null($data->email)) {
                //S'il existe un user avec le meme email
                /** @var User */
                $checkEmail = $this->userRepository->findOneByEmail($data->email);
                if (!($prospect && $prospect->getUser() && $prospect->getUser()->getEmail() === $data->email)) {
                    if ($checkEmail) {
                        throw new ExceptionApi(
                            'L\'email ' . $data->email . ' est déjà lié à un compte utilisateur.',
                            ['msg' => 'L\'email ' . $data->email . ' est déjà lié à un compte utilisateur.'],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
                //S'il existe un user avec le meme username
                /** @var User */
                $checkUsername = $this->userRepository->findOneByUsername($data->email);
                if (!($prospect && $prospect->getUser() && $prospect->getUser()->getUsername() === $data->email)) {
                    if ($checkUsername) {
                        throw new ExceptionApi(
                            'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.',
                            ['msg' => 'Ce nom d\'utilisateur ' . $data->email . ' est déjà lié à un compte utilisateur.'],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
            }
            if (isset($data->email) && !TypeVariable::is_not_null($data->email) && TypeVariable::is_not_null($data->telephone)) {
                //S'il existe un user avec le meme username, mais cette fois avec le numero de telephone
                /** @var User */
                $checkContact = $this->userRepository->findOneByUsername($this->type->not_carractere($data->telephone));
                if (!($prospect && $prospect->getTelephone() === $this->type->not_carractere($data->telephone))) {
                    if ($checkContact) {
                        throw new ExceptionApi(
                            'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.',
                            ['msg' => 'Le contact ' . $data->telephone . ' est déjà lié à un compte utilisateur.'],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
            }
        }
    }
}
