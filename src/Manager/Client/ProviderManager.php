<?php

namespace App\Manager\Client;

use App\Entity\Accounting\Account;
use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Repository\Provider\JobRepository;
use App\Utils\TypeVariable;
use App\Entity\Client\Provider;
use App\Exception\ExceptionApi;
use App\Helpers\EntityHelper;
use App\Repository\Accounting\AccountingSettingRepository;
use App\Repository\Accounting\AccountRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CountryRepository;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProviderManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $jobRepository;
    private $countryRepository;
    private $providerRepository;    
    private $accountRepository;
    private $accountingSettingRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        JobRepository $jobRepository,
        TokenStorageInterface $tokenStorage,
        CountryRepository $countryRepository,
        ProviderRepository $providerRepository,
        AccountRepository $accountRepository,
        AccountingSettingRepository $accountingSettingRepository
    ){
        $this->em = $em;
        $this->type = $type;
        $this->jobRepository = $jobRepository;
        $this->countryRepository = $countryRepository;
        $this->providerRepository = $providerRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->accountRepository = $accountRepository;
        $this->accountingSettingRepository = $accountingSettingRepository;
    }

    public function create($data, $agency)
    {
        $country = $this->countryRepository->findOneByUuid($data->pays);
        $job = $this->jobRepository->findOneByUuid($data->job);
        $this->checkRequirements($data, $agency);
        $provider = new Provider();
        $provider
            ->setAgency($agency)
            ->setCountry($country)
            ->setJob($job)
        ;

        $this->add($provider, $data);
        $this->em->persist($provider);
        $this->em->flush();
        return $provider;
    }

    public function add($provider, $data)
    {
        $provider
            ->setCivilite(isset($data->civilite) ? $data->civilite : null )
            ->setNom($data->nom)
            ->setDomicile(isset($data->domicile) ? $data->domicile : null )
            ->setSexe(isset($data->sexe) ? $data->sexe : null )
            ->setService($data->service)
            ->setNaturePiece(isset($data->naturePiece) ? $data->naturePiece : null )
            ->setNumPiece(isset($data->numPiece) ? $data->numPiece   : null )
            ->setNrc(isset($data->nrc) ? $data->nrc : null )
            ->setNcc(isset($data->ncc) ? $data->ncc : null )
            ->setType(Provider::TYPE[$data->type])
            ->setTelephone($data->telephone)
            ->setEmail(isset($data->email) ? $data->email : null )
            ->setSiegeSocial(isset($data->siegeSocial) ? $data->siegeSocial : null )
            ->setCodePostal(isset($data->codePostal) ? $data->codePostal : null )
            ->setGroupe(isset($data->groupe) ? $data->groupe : null )
            ->setVille(isset($data->ville) ? $data->ville : null )
            ->setQuartier(isset($data->quartier) ? $data->quartier : null )
            ->setCommune(isset($data->commune) ? $data->commune : null )
            ->setNumRegistre(isset($data->numRegistre) ? $data->numRegistre : null )
            //->setRegistreCommune(isset($data->registreCommune) ? $data->registreCommune : null )
            ->setStatutEntreprise( isset($data->statutEntprise)? $data->statutEntprise : null )
            //->setDfe(isset($data->dfe) ? $data->dfe : null )
            ->setDateDelivre(isset($data->dateDelivre) ? new \DateTime($data->dateDelivre) : null)
            ->setDateExpire(isset($data->dateExpire) ? new \DateTime($data->dateExpire) : null)
            //->setPieceRepresentants(isset($data->pieceRepresentants) ? $data->pieceRepresentants : null)
            ->setJuridique(isset($data->juridique) ? $data->juridique : null)
            ->setCompte(isset($data->compte) ? $data->compte : null)
            ->setPrestation(isset($data->prestation) ? $data->prestation : null)
        ;

        if (isset($data->account) && $data->account !== null) {
            $account = is_object($data->account) ? $this->accountRepository->findOneByUuid($data->account->uuid) :
            $this->accountRepository->findOneByUuid($data->account);
            $provider->setAccount($account);
            $this->createAuxiliaryAccount($provider, $account, $data->numero);
        }
    }

    public function update($data, $uuid)
    {
        $provider = $this->providerRepository->findOneByUuid($uuid);
        $this->add($provider,$data);
        $this->em->persist($provider);
    }

    public function delete($provider)
    {
        $user = $this->user;
        if (!$provider instanceof Provider) {
            throw new ExceptionApi('Proprietaire introuvable',
                ['msg' => 'Proprietaire introuvable'], Response::HTTP_FORBIDDEN);
        }
        if ($user->getAgency() === $provider->getCreateBy()->getAgency()) {
            $this->em->remove($provider);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $provider;
    }

    public function createAuxiliaryAccount(Provider $provider, Account $parent, $customNumber) {
        $numero =  $this->genererNumero($this->user->getAgency(), $customNumber);
        $auxiliary = $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) ? $this->accountRepository->findOneBy([
            'agency' => $this->user->getAgency(),
            'numero' => $numero
        ]) : new Account();

        $auxiliary->setAgency($this->user->getAgency())
            ->setIsAuxiliary(true)
            ->setLibelle($provider->getNom())
            ->setClasseParent($parent)
            ->setModel($parent->getModel())
            ->setBaseNumero($customNumber)
            ->setNumero($numero)
            ->setProvider($provider)
            ->setEtat(EntityHelper::ETAT['ACTIF'])
        ;

        $this->em->persist($auxiliary);
    }

    public function addPaddingToCode(string $code, int $maxLength = 6): string {
        $codeLength = strlen($code);
        if ($codeLength >= $maxLength) {
            return $code; // code is already at or above the desired length
        }

        $paddingLength = $maxLength - $codeLength;
        $padding = str_repeat('0', $paddingLength); // add '0' padding

        return $code . $padding;
    }

    public function genererNumero(Agency $agency, $numero) {

        $accountingSetting = $this->accountingSettingRepository->findByAgency($agency);

        $settings =  (count($accountingSetting) > 0) ? $accountingSetting[0] : null;

        $accountLength = $settings ? $settings->getGeneralAccountLength() : 6;

        return $numero = $this->addPaddingToCode($numero, $accountLength);
    }

    public function checkRequirements($data, $agency)
    {
        $checkNom = $this->providerRepository->findOneBy(["nom" => $data->nom, "nom" => $agency]);
        if ($checkNom) {
            throw new ExceptionApi('Il existe déjà un prestataire avec ce nom',
                ['msg' => 'Il existe déjà un prestataire avec ce nom'], Response::HTTP_FORBIDDEN);
        }
        $checkTel = $this->providerRepository->findOneBy(["nom" => $data->telephone, "nom" => $agency]);
        if ($checkTel) {
            throw new ExceptionApi('Il existe déjà un prestataire avec ce numero de telephone',
                ['msg' => 'Il existe déjà un prestataire avec ce numero de telephone'], Response::HTTP_FORBIDDEN);
        }
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi("Vous n'avez pas les accès a cette platform.",
                ['msg' => "Vous n'avez pas les accès a cette platform."], Response::HTTP_FORBIDDEN);
        }
    }
}
