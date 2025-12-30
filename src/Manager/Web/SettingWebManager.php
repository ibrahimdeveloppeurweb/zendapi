<?php

namespace App\Manager\Web;

use App\Entity\Admin\Logo;
use App\Entity\Admin\Site;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Background;
use App\Entity\Admin\Mission;
use App\Entity\Admin\Partenaire;
use App\Exception\ExceptionApi;
use App\Manager\Admin\UserManager;
use App\Manager\Client\ProspectManager;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Response;

class SettingWebManager
{
    private $em;
    private $userManager;
    private $prospectManager;
    private $uploaderManager;
    private $agencyRepository;
    private $prospectRepository;
    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $em,
        UploaderManager $uploaderManager,
        ProspectManager $prospectManager,
        AgencyRepository $agencyRepository,
        ProspectRepository $prospectRepository
    ) {
        $this->em = $em;
        $this->userManager = $userManager;
        $this->uploaderManager = $uploaderManager;
        $this->prospectManager = $prospectManager;
        $this->agencyRepository = $agencyRepository;
        $this->prospectRepository = $prospectRepository;
    }

    /**
     * Ajouter un nouveau prospect depuis le web
     * @param object $data
     * @throws ExceptionApi
     */
    public function logo(object $data)
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);

        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        $this->em->persist($site);

        $path = $site && $site->getLogo() ? $site->getLogo()->getPhotoSrc() : null;

        $logo = $site->getLogo() ? $site->getLogo() : new Logo();
        $logo->setSite($site);
        $logo->setAgency($agency);

        foreach ($data->files as $key => $item) {
            $this->uploaderManager->create($item, $logo);
        }

        $this->em->persist($logo);
        $this->em->flush();

        // suppresion de l'ancien logo
        if($path){
            $this->uploaderManager->deleteFile($path);
        }

        return $this->dataReturn($agency);
    }

    /**
     * Ajouter un nouveau prospect depuis le web
     * @param object $data
     * @throws ExceptionApi
     */
    public function background(object $data)
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);

        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        $this->em->persist($site);

        $path = $site && $site->getBackground() ? $site->getBackground()->getPhotoSrc() : null;

        $background = $site->getBackground() ? $site->getBackground() : new Background();
        $background->setSite($site);
        $background->setAgency($agency);

        foreach ($data->files as $key => $item) {
            $this->uploaderManager->create($item, $background);
        }

        $this->em->persist($background);
        $this->em->flush();

        // suppresion de l'ancien image background
        if($path){
            $this->uploaderManager->deleteFile($path);
        }

        return $this->dataReturn($agency);
    }

    /**
     * @param object $data
     * @throws ExceptionApi
     */
    public function partenaires(object $data)
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);

        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        $this->em->persist($site);
        $oldPartenaires = $site && $site->getPartenaires() ? $site->getPartenaires() : [];
        $oldPath = [];
        foreach ($oldPartenaires as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $site->getPhotoSrc() : null;
            array_push($oldPath, $path);

            $this->em->remove($item);
        }

        foreach ($data->files as $key => $item) {
            $partenaire = new Partenaire();
            $partenaire->setSite($site);
            $partenaire->setAgency($agency);

            $this->uploaderManager->base64($item, $partenaire);
            $this->em->persist($partenaire);
        }

        $this->em->flush();

        foreach ($oldPath as $key => $itpathem) {
            // suppresion de l'ancien image background
            if($path){
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($agency);
    }

    /**
     * @param object $data
     * @throws ExceptionApi
     */
    public function mission(object $data)
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);

        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        $this->em->persist($site);

        $oldMissions = $site->getMissions();
        $pathRow = [];
        foreach ($oldMissions as $key => $item) {
            $path = $item && $item->getPhotoSrc() ? $site->getPhotoSrc() : null;
            array_push($pathRow, $path);

            $this->em->remove($item);
        }

        foreach ($data->options as $key => $item) {
            $mission = new Mission();
            $mission->setSite($site);
            $mission->setAgency($agency);
            $mission->setLibelle($item->libelle);
            $mission->setDescription($item->description);

            foreach ($item->files as $el => $row) {
                $this->uploaderManager->base64($row, $mission);
            }
            $this->em->persist($mission);
        }

        $this->em->flush();

        foreach ($pathRow as $key => $item) {
            // suppresion de l'ancien image background
            if($path){
                $this->uploaderManager->deleteFile($path);
            }
        }

        return $this->dataReturn($agency);
    }

    /**
     * Ajouter un nouveau prospect depuis le web
     * @param object $data
     * @throws ExceptionApi
     */
    public function color(object $data)
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);

        $site = $agency->getSite() ? $agency->getSite() : new Site();
        $site->setAgency($agency);
        $this->em->persist($site);
        $site->setFirstColor($data->firstColor);
        $site->setSecondColor($data->secondColor);

        $this->em->persist($site);
        $this->em->flush();
        return $this->dataReturn($agency);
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

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     */
    public function dataReturn(object $agency)
    {
        $site = $agency->getSite() ? $agency->getSite() : null; 
        $partenaires = [];
        $missions = [];
        foreach ($site->getPartenaires() as $key => $item) {
            array_push($partenaires, $item->getPhotoSrc());
        }
        foreach ($site->getMissions() as $key => $item) {
            $missions[$key]['path'] = $item->getPhotoSrc();
            $missions[$key]['libelle'] = $item->getLibelle();
            $missions[$key]['description'] = $item->getDescription();
        }
        $array = [];
        $array['agencyKey'] = $agency->getUuid();    
        $array['nom'] = $agency->getNom();    
        $array['contact'] = $agency->getContact();    
        $array['email'] = $agency->getEmail();    
        $array['adresse'] = $agency->getAdresse();    
        $array['ville'] = $agency->getVille();    
        $array['commune'] = $agency->getCommune();    
        $array['quartier'] = $agency->getQuartier();    
        $array['templates'] = "corporate";    
        $array['site']['missions'] = $missions; 
        $array['site']['partenaires'] = $partenaires; 
        $array['site']['logo'] = $site && $site->getLogo() ? $site->getLogo()->getPhotoSrc() : null; 
        $array['site']['firstColor'] = $site && $site->getFirstColor() ? $site->getFirstColor() : null; 
        $array['site']['secondColor'] = $site && $site->getSecondColor() ? $site->getSecondColor() : null; 
        $array['site']['background'] = $site && $site->getBackground() ? $site->getBackground()->getPhotoSrc() : null; 
        return $array;
    }
}
