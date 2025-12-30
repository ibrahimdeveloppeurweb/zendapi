<?php

namespace App\Manager\Client;

use App\Exception\ExceptionApi;
use App\Entity\Client\Production;
use App\Entity\Client\Construction;
use App\Entity\Client\OptionProduction;
use App\Repository\Client\OptionQuoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\QuoteRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ProductionRepository;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\OptionProductionRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Extra\FolderRepository;
use App\Manager\Extra\UploaderManager;
use App\Entity\Extra\Folder;
use App\Entity\Extra\File;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProductionManager
{
    private $em;
    /** @var User */
    private $user;
    private $quoteRepository;
    private $productionRepository;
    private $optionQuoteRepository;
    private $constructionRepository;
    private $optionProductionRepository;
    private $uploaderManager;
    private $fileRepository;
    private $folderRepository;
    
    public function __construct(
        EntityManagerInterface $em,
        QuoteRepository $quoteRepository,
        TokenStorageInterface $tokenStorage,
        ProductionRepository $productionRepository,
        OptionQuoteRepository $optionQuoteRepository,
        ConstructionRepository $constructionRepository,
        OptionProductionRepository $optionProductionRepository,
        UploaderManager $uploaderManager,
        FileRepository $fileRepository,
        FolderRepository $folderRepository
    )
    {
        $this->em = $em;
        $this->quoteRepository = $quoteRepository;
        $this->productionRepository = $productionRepository;
        $this->optionQuoteRepository = $optionQuoteRepository;
        $this->constructionRepository = $constructionRepository;
        $this->optionProductionRepository = $optionProductionRepository;
        $this->uploaderManager = $uploaderManager;
        $this->fileRepository = $fileRepository;
        $this->folderRepository = $folderRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
       
        $construction =  $this->constructionRepository->findOneByUuid($data->construction);
        if ($this->productionRepository->findOneBy(["construction" => $construction])){
            throw new ExceptionApi("Cette intervention est  déja liée a une réalisation.", 
            ["msg" => "Cette intervention est  déja liée a une réalisation."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $production =  new Production();
        $production
            ->setAgency($agency)
            ->setConstruction($construction)   
            ->setLibelle('Realisation du chantier '. $construction->getNom())   
        ;
 
        foreach ($data->options as $item) {
                $quote = $this->quoteRepository->findOneByUuid($item->uuid);
                $production->addQuote($quote);
                $this->em->persist($production);
                $this->checkRequirements($agency, $data);
                foreach ($item->suboptions as $suboption) {
                     $optionProduction =  new OptionProduction();
                     $optionProduction->setLibelle($suboption->libelle)
                                        ->setProduction($production)
                                        ->setConstruction($construction)
                                        ->setQuote($quote)
                                        ->setAgency($agency)
                                        ->setEvolution($suboption->checked ?? false);
                    
                    // Gérer l'upload du fichier si présent
                    if (isset($suboption->fileSrc) && !empty($suboption->fileSrc)) {
                        $this->handleFileUpload($suboption, $optionProduction);
                    }
                            
                    $this->em->persist($optionProduction);
                    $quote->addOptionProduction($optionProduction);
                }
            
        }
        $construction->setEtat(Construction::ETAT[$data->etat]);
        $this->em->persist($construction);
        $this->em->persist($production);
       
        $this->em->flush();
        return $production;
    }

    public function validate($uuid)
    {        
        $production = $this->productionRepository->findOneByUuid($uuid);
        if ($production->getEtat() !== Production::ETAT['VALIDE']) {

            $production->setEtat(Production::ETAT['VALIDE']);
            $this->em->persist($production);
           
            foreach ($production->getQuotes() as  $quote) {
                $quote->setEvolution(true);
                $this->em->persist($quote);
            }

            $construction = $production->getConstruction();
            $construction->setEtat(Construction::ETAT['TERMINER']);
            $this->em->persist($construction);

            $this->em->flush();
            return $production;
        }else {
            throw new ExceptionApi("Cette realisation a été déja validé.", 
            ["msg" => "Cette realisation a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update($data, $production, $agency)
    {
        $production = $this->productionRepository->findOneByUuid($production);
        $construction = $production->getConstruction();
        $construction->setEtat(Construction::ETAT[$data->etat]);
        $this->em->persist($construction);

        // Récupérer toutes les OptionProduction existantes pour cette production
        $existingOptions = $this->optionProductionRepository->findBy([
            'production' => $production,
            'construction' => $construction
        ]);
        
        // Créer un tableau des IDs des options à conserver
        $optionsToKeep = [];

        foreach ($data->options as $item) {
            $quote = $this->quoteRepository->findOneByUuid($item->uuid);
            $production->addQuote($quote);
            $this->em->persist($production);
            $this->checkRequirements($agency, $data);
            
            foreach ($item->suboptions as $suboption) {
                // Vérifier si c'est une nouvelle option (sans ID) ou une existante
                $optionProduction = null;
                if (isset($suboption->id) && $suboption->id) {
                    $optionProduction = $this->optionProductionRepository->findOneById($suboption->id);
                }
                
                // Si l'option n'existe pas, créer une nouvelle
                if (!$optionProduction) {
                    $optionProduction = new OptionProduction();
                }
                
                // Supprimer l'ancien fichier si un nouveau est fourni ou si le fichier est supprimé
                if ($optionProduction->getId() && $optionProduction->getPhoto()) {
                    if ((isset($suboption->fileSrc) && empty($suboption->fileSrc)) || 
                        (!isset($suboption->fileSrc) && isset($suboption->fileName) && empty($suboption->fileName))) {
                        $this->deleteOptionProductionFile($optionProduction);
                    }
                }
                
                $optionProduction->setLibelle($suboption->libelle ?? '')
                    ->setProduction($production)
                    ->setConstruction($construction)
                    ->setQuote($quote)
                    ->setAgency($agency)
                    ->setEvolution($suboption->checked ?? false);
                
                // Gérer l'upload du fichier si présent et nouveau
                if (isset($suboption->fileSrc) && !empty($suboption->fileSrc)) {
                    // Vérifier si c'est un nouveau fichier (base64) ou un fichier existant
                    if (strpos($suboption->fileSrc, 'data:') === 0) {
                        // Nouveau fichier base64
                        $this->handleFileUpload($suboption, $optionProduction);
                    } else {
                        // Fichier existant, juste mettre à jour les références
                        $optionProduction->setFileSrc($suboption->fileSrc);
                        if (isset($suboption->fileName)) {
                            $optionProduction->setFileName($suboption->fileName);
                        }
                        if (isset($suboption->filePath)) {
                            $optionProduction->setFilePath($suboption->filePath);
                        }
                    }
                }
                
                $this->em->persist($optionProduction);
                $quote->addOptionProduction($optionProduction);
                
                // Ajouter l'ID à la liste des options à conserver
                if ($optionProduction->getId()) {
                    $optionsToKeep[] = $optionProduction->getId();
                }
            }
        }

        // Supprimer les options qui ne sont plus dans la liste
        foreach ($existingOptions as $existingOption) {
            if (!in_array($existingOption->getId(), $optionsToKeep)) {
                // Supprimer le fichier associé s'il existe
                $this->deleteOptionProductionFile($existingOption);
                $this->em->remove($existingOption);
            }
        }

        $this->em->persist($construction);
        $this->em->flush();
        
        return $production;
    }

    public function delete($production, $agency)
    {
        if ($production && $production->getAgency()->getUuid() === $agency->getUuid()) {
            // Supprimer tous les fichiers associés aux OptionProduction
            foreach ($production->getOptionProductions() as $optionProduction) {
                $this->deleteOptionProductionFile($optionProduction);
            }
            
            $this->em->remove($production);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cette realisation.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette realisation."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function checkRequirements($agency, $data)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", 
                ["msg" => "Vous n'avez pas accès à cette ressource."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Gère l'upload d'un fichier base64 pour une OptionProduction
     * Utilise FolderTrait pour stocker les fichiers dans un Folder
     * 
     * @param object $suboption Données de la sous-option contenant fileSrc et fileName
     * @param OptionProduction $optionProduction L'entité OptionProduction
     * @return void
     */
    private function handleFileUpload($suboption, OptionProduction $optionProduction)
    {
        if (!isset($suboption->fileSrc) || empty($suboption->fileSrc)) {
            return;
        }

        // Extraire les données base64
        $base64Data = $suboption->fileSrc;
        if (strpos($base64Data, 'data:') === 0) {
            $parts = explode(',', $base64Data);
            if (count($parts) !== 2) {
                return;
            }
            
            // Extraire le type MIME et les données
            $mimeType = explode(';', explode(':', $parts[0])[1])[0];
            $fileContent = base64_decode($parts[1]);
            
            if ($fileContent === false) {
                return;
            }
            
            // Créer ou récupérer le Folder pour cette OptionProduction
            $folder = $optionProduction->getFolder();
            if (!$folder) {
                $folder = new Folder();
                $this->em->persist($folder);
                $optionProduction->setFolder($folder);
                $optionProduction->setFolderUuid($folder->getUuid());
            }
            
            // Déterminer l'extension
            $extension = $this->getExtensionFromMimeType($mimeType);
            if (!$extension) {
                if (isset($suboption->fileName)) {
                    $extension = pathinfo($suboption->fileName, PATHINFO_EXTENSION);
                }
                if (!$extension) {
                    $extension = 'bin';
                }
            }
            
            // Créer le chemin de destination
            $path = __DIR__ . '/../../../public/' . $optionProduction->getFolderPath();
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            
            // Générer un nom de fichier unique
            $uniqId = uniqid('file_', true);
            $src = $uniqId . '.' . $extension;
            $filePath = $path . $src;
            
            // Sauvegarder le fichier
            if (file_put_contents($filePath, $fileContent) !== false) {
                // Créer l'entité File
                $file = new File();
                $file->setSrc($src);
                $file->setCreateBy($this->user);
                $file->setRealName($suboption->fileName ?? 'file_' . $uniqId);
                $file->setType($mimeType);
                $file->setFolder($folder);
                
                $this->em->persist($file);
                $folder->addFile($file);
                
                // Stocker les informations dans les champs personnalisés pour compatibilité frontend
                $optionProduction->setFileName($file->getRealName());
                $optionProduction->setFileSrc($suboption->fileSrc); // Conserver le base64 pour l'affichage
                $optionProduction->setFilePath($optionProduction->getFolderPath() . $src);
            }
        } else {
            // Si ce n'est pas du base64, c'est peut-être juste un chemin
            $optionProduction->setFileSrc($suboption->fileSrc);
            if (isset($suboption->fileName)) {
                $optionProduction->setFileName($suboption->fileName);
            }
            if (isset($suboption->filePath)) {
                $optionProduction->setFilePath($suboption->filePath);
            }
        }
    }

    /**
     * Supprime le fichier associé à une OptionProduction
     * Utilise FolderTrait et FileRepository comme les autres managers
     * 
     * @param OptionProduction $optionProduction L'entité OptionProduction
     * @return void
     */
    private function deleteOptionProductionFile(OptionProduction $optionProduction)
    {
        // Supprimer les fichiers du Folder
        if ($optionProduction->getFolder()) {
            $folder = $optionProduction->getFolder();
            foreach ($folder->getFiles() as $file) {
                // Supprimer le fichier physique
                $path = __DIR__ . '/../../../public/' . $optionProduction->getFolderPath() . $file->getSrc();
                if (file_exists($path)) {
                    @unlink($path);
                }
                // Supprimer l'entité File
                $this->em->remove($file);
            }
            // Supprimer le Folder s'il est vide
            $this->em->remove($folder);
            $optionProduction->setFolder(null);
            $optionProduction->setFolderUuid(null);
        }
        
        // Nettoyer les champs personnalisés
        $optionProduction->setFileName(null);
        $optionProduction->setFileSrc(null);
        $optionProduction->setFilePath(null);
    }

    /**
     * Détermine l'extension à partir du type MIME
     * 
     * @param string $mimeType Le type MIME
     * @return string|null L'extension ou null
     */
    private function getExtensionFromMimeType(string $mimeType): ?string
    {
        $mimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/plain' => 'txt',
        ];
        
        return $mimeTypes[$mimeType] ?? null;
    }

    /**
     * Calcule le pourcentage de progression d'une production
     * 
     * @param Production $production La production
     * @return int Le pourcentage (0-100)
     */
    public function calculateProgress(Production $production): int
    {
        $total = 0;
        $completed = 0;
        
        foreach ($production->getOptionProductions() as $optionProduction) {
            $total++;
            if ($optionProduction->getEvolution()) {
                $completed++;
            }
        }
        
        if ($total === 0) {
            return 0;
        }
        
        return (int) floor(($completed * 100) / $total);
    }
}
