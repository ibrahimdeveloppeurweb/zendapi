<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Client\Rental;
use App\Exception\ExceptionApi;
use App\Entity\Client\Ressource;
use App\Entity\Client\Historique;
use App\Entity\Client\OptionPiece;
use App\Entity\Client\PieceRental;
use App\Manager\Extra\UploaderManager;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\RessourceRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionPieceRepository;
use App\Repository\Client\PieceRentalRepository;
use App\Repository\Client\SousFamilleRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RessourceManager
{
    private $em;
    private $type;
    /** @var User */
    private $user;
    private $optRepository;
    private $fileRepository;
    private $uploaderManager;
    private $pieceRepository;
    private $rentalRepository;
    private $ressourceRepository;
    private $sousFamilleRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        TokenStorageInterface $tokenStorage,
        RentalRepository $rentalRepository,
        OptionPieceRepository $optRepository,
        PieceRentalRepository $pieceRepository,
        RessourceRepository $ressourceRepository,
        SousFamilleRepository $sousFamilleRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->optRepository = $optRepository;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->pieceRepository = $pieceRepository;
        $this->rentalRepository = $rentalRepository;
        $this->ressourceRepository = $ressourceRepository;
        $this->sousFamilleRepository = $sousFamilleRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    { 
        $this->checkRequirements($agency, $data);
        $ressource = new Ressource();
        $ressource->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $ressource = $this->add($data, $ressource, $agency);
        $this->em->persist($ressource);
        $this->upload($data, $ressource, $agency);
        $this->em->flush();
        return $ressource;
    }

    public function assign($data, $agency)
    { 
        /** @var Ressource $ressource */
        $ressource  = $this->ressourceRepository->findOneByUuid($data->ressource);
        if (!$ressource) {  throw new ExceptionApi('La Ressource est introuvable.'); }
        /** @var Rental $rental */
        $rental  = $this->rentalRepository->findOneByUuid($data->rental);
        if (!$rental) {  throw new ExceptionApi('La Locative est introuvable.'); }
        /** @var PieceRental $piece */
        $piece  = $this->pieceRepository->findOneByUuid($data->piece);
        if (!$piece) {  throw new ExceptionApi('La Piece est introuvable.'); }
        /** @var OptionPiece $opt */
        $opt  = $this->optRepository->findOneBy(["piece" => $piece, "ressource" => $ressource]);
        if (!$rental) {  throw new ExceptionApi('La ressource selectionner appartient deja a cette piece de la locative.'); }

        $opt = $opt ? $opt : new OptionPiece();
        $opt
            ->setPiece($piece)
            ->setAgency($agency)
            ->setRessource($ressource)
            ->setAssignBy($this->user)
            ->setAssignAt(new \DateTime('now'))
            ->setEmplacement($data->emplacement);
        $this->em->persist($opt);

        $objet = "Affectation de la ressource à la locative : " . $rental->getLibelle();
        $description = "La ressource N°". $ressource->getCodeGestion(). " a ete affecter a la locative ". $rental->getLibelle();
        
        $history = new Historique();
        $history
            ->setObjet($objet)
            ->setAgency($agency)
            ->setRessource($ressource)
            ->setDescription($description);
        $this->em->persist($history);

       
        $ressource->setEtat(Ressource::ETAT['EN UTILISATION']);
        $ressource->setUtilisation(Ressource::UTILISATION['ACTIF']);

        $this->em->flush();
        return $ressource;
    }

    public function hs($data, $agency)
    { 
        /** @var Ressource $ressource */
        $ressource  = $this->ressourceRepository->findOneByUuid($data->ressource);
        if (!$ressource) {  throw new ExceptionApi('La Ressource est introuvable.'); }
        $history = new Historique();
        $history
            ->setObjet($data->objet)
            ->setAgency($agency)
            ->setRessource($ressource)
            ->setHorsService(Historique::HORS['HORS_SERVICE'])
            ->setDescription($data->description)
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null);
        $this->em->persist($history);

        $ressource->setEtat(Ressource::ETAT['HORS SERVICE'])
                  ->setUtilisation(null);
        $this->upload($data, $history, $agency);
        $this->em->flush();
        return $ressource;
    }

    public function import($data, $agency) {

        foreach($data as $item) {
            $ressource = new Ressource();
            $ressource->setAgency($agency);
            $ressource = $this->add($item, $ressource, $agency);
            $this->em->persist($ressource);
            $this->upload($data, $ressource);
            $this->em->flush();
        }
    }

    public function add($data, $ressource, $agency)
    {
        /** @var SousFamille $sousFamille */
        $sousFamille  = $this->sousFamilleRepository->findOneByUuid($data->sousFamille);
        

        $ressource
            ->setAgency($agency)
            ->setSousFamille($sousFamille)
            ->setPrix(isset($data->prix) ? $data->prix : 0)
            ->setType(isset($data->type) ? $data->type : null)
            ->setUnite(isset($data->unite) ? $data->unite : null)
            ->setLibelle(isset($data->libelle) ? $data->libelle : null)
            ->setMethode(isset($data->methode) ? $data->methode : null)
            ->setCodeGestion(isset($data->codeGestion) ? $data->codeGestion : null)
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setImmobilisation(isset($data->immobilisation) ? $data->immobilisation : null)
        ;
        $this->em->persist($ressource);
        return $ressource;
    }

    public function update($data, $ressource)
    {
        /** @var Ressource $ressource */
        $ressource  = $this->ressourceRepository->findOneByUuid($ressource);
        if (!$ressource) {
            throw new ExceptionApi('Cette ressource est introuvable.');
        }
        $ressource = $this->add($data, $ressource, $ressource->getAgency());
        $this->em->persist($ressource);
        $this->em->flush();
        return $ressource;
    }


    public function utilisation($ressource, $agency)
    {
         /** @var Ressource $ressource */
         $ressource  = $this->ressourceRepository->findOneByUuid($ressource);
         if (!$ressource) {
                throw new ExceptionApi('Cette ressource est introuvable.');
        }

        $objet = "Utilisation à nouveau de la ressource " . $ressource->getLibelle();
        $description = "La ressource N°". $ressource->getCodeGestion(). " a ete utilisée à nouveau ";
        
        $history = new Historique();
        $history
            ->setObjet($objet)
            ->setAgency($agency)
            ->setRessource($ressource)
            ->setDescription($description);
        $this->em->persist($history);

        $ressource->setEtat(Ressource::ETAT['EN UTILISATION'])
                  ->setUtilisation(Ressource::UTILISATION['ACTIF'])
        ;
        $this->em->persist($ressource);
        $this->em->flush();
        return $ressource;
    }

    public function delete($ressource, $agency)
    {
        $ressource = $this->ressourceRepository->findOneByUuid($ressource);
        if ($ressource && $ressource->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($ressource);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette ressource.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Upload d'image
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if(count($data->files) === 0 ){
            if($entity->getPhoto()){
                $src = $entity->getPhoto()->getSrc();
                $entity->setPhoto(null);
                $file = $this->fileRepository->findOneBySrc($src);
                $path = __DIR__ . '/../../../public/' . $entity->getFolderPath() . $src;
                if (file_exists($path)) 
                @unlink($path);
                $this->em->remove($file);
            }
        }
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    public function checkRequirements($agency, $data)
    {
        $check = $this->ressourceRepository->findOneBy(['agency' => $agency,'libelle' => $data->libelle]);
        $code = $this->ressourceRepository->findOneBy(['agency' => $agency,'codeGestion' => $data->codeGestion]);
        if ($check) {
            throw new ExceptionApi('Une ressource avec cet libelle existe déjà.',
                ['msg' => 'Une ressource avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($code) {
            throw new ExceptionApi('Une ressource avec cet code gestion existe déjà.',
                ['msg' => 'Une ressource avec cet code gestion  existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
