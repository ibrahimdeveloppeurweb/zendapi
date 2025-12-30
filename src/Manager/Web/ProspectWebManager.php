<?php

namespace App\Manager\Web;

use App\Entity\Admin\Agency;
use App\Entity\Client\Prospect;
use App\Exception\ExceptionApi;
use App\Manager\Admin\UserManager;
use App\Manager\Client\ProspectManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\TunnelRepository;
use Symfony\Component\HttpFoundation\Response;

class ProspectWebManager
{
    private $em;
    private $userManager;
    private $prospectManager;
    private $agencyRepository;
    private $tunnelRepository;
    private $prospectRepository;
    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $em,
        ProspectManager $prospectManager,
        AgencyRepository $agencyRepository,
        TunnelRepository $tunnelRepository,
        ProspectRepository $prospectRepository
    ) {
        $this->em = $em;
        $this->userManager = $userManager;
        $this->prospectManager = $prospectManager;
        $this->agencyRepository = $agencyRepository;
        $this->tunnelRepository = $tunnelRepository;
        $this->prospectRepository = $prospectRepository;
    }

    /**
     * Ajouter un nouveau prospect depuis le web
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function register(object $data): Prospect
    {
        // $this->checkRequirements($data);
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        $tunnel = $this->tunnelRepository->findOneBy(["type" => "VENTE", "agency" => $agency]);
        if($data->status === 'LOCATION'){
            $tunnel = $this->tunnelRepository->findOneBy(["type" => "LOCATION", "agency" => $agency]);
        }
        $etape = $tunnel->getEtapes()->first();
        $prospect = new Prospect();
        $prospect
            ->setAgency($agency)
            ->setNom($data->nom)
            ->setEmail($data->email)
            ->setEtape($etape->getLibelle())
            ->setTelephone($data->telephone)
            ->setStatus(Prospect::STATUS[$data->status])
        ;
        $data->username = $data->email;
        $user = $this->prospectManager->createUser($prospect, $data, false);
        $user->setAgency($agency);
        $prospect->setUser($user);
        $this->em->persist($prospect);
        $this->em->flush();

        return $prospect;
    }

    /**
     * Modifier les informations d'un prospect depuis le web
     * @param object $data
     * @throws ExceptionApi
     * @return Prospect
     */
    public function edit(object $data): Prospect
    {
        // $this->checkRequirements($data);
        $check = $this->prospectRepository->findOneByUuid($data->uuid);
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        $prospect = $check ? $check : new Prospect();
        $prospect
            ->setAgency($agency)
            ->setNom($data->nom)
            ->setLot($data->lot)
            ->setPays($data->pays)
            ->setEmail($data->email)
            ->setTypeL($data->typeL)
            ->setVille($data->ville)
            ->setAutre($data->autre)
            ->setMaison($data->maison)
            ->setEmploi($data->emploi)
            ->setTotalR($data->totalR)
            ->setAutreC($data->autreC)
            ->setRevenu($data->revenu)
            ->setSecteur($data->secteur)
            ->setTotalRC($data->totalRC)
            ->setPension($data->pension)
            ->setRevenuC($data->revenuC)
            ->setRevenuS($data->revenuS)
            ->setRevenuF($data->revenuF)
            ->setCivilite($data->civilite)
            ->setParcelle($data->parcelle)
            ->setQuartier($data->quartier)
            ->setPensionR($data->pensionR)
            ->setPensionC($data->pensionC)
            ->setRevenuSC($data->revenuSC)
            ->setRevenuFC($data->revenuFC)
            ->setCategorie($data->categorie)
            ->setIndicatif($data->indicatif)
            ->setTelephone($data->telephone)
            ->setSituation($data->situation)
            ->setTypologie($data->typologie)
            ->setEmployeur($data->employeur)
            ->setPensionRC($data->pensionRC)
            ->setTelephoneO($data->telephoneO)
            // ->setNbOccupant($data->nbOccupant)
            ->setNumeroRccm($data->numeroRccm)
            ->setNationalite($data->nationalite)
            ->setDepartement($data->departement)
            ->setAutreSecteur($data->autreSecteur)
            ->setDateN(new \DateTime($data->dateN))
            ->setOptionSecteur($data->optionSecteur)
            ->setAdresseEmployeur($data->adresseEmployeur)
        ;
        $this->em->persist($prospect);
        $this->em->flush();

        return $prospect;
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return Agency|null
     */
    public function checkRequirements(object $data): ?Agency
    {
        return $data;
    }
}
