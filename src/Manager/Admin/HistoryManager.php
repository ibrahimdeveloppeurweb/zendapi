<?php

namespace App\Manager\Admin;

use App\Utils\Constants;
use App\Utils\Fonctions;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Entity\Admin\History;
use App\Exception\ExceptionApi;
use App\Entity\Admin\HistoryAgency;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\HistoryRepository;
use Symfony\Component\HttpFoundation\Response;

class HistoryManager
{
    private $em;
    private $userManager;
    private $agencyRepository;
    private $historyRepository;

    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $em,
        AgencyRepository $agencyRepository,
        HistoryRepository $historyRepository
    ) {
        $this->em = $em;
        $this->userManager = $userManager;
        $this->agencyRepository = $agencyRepository;
        $this->historyRepository = $historyRepository;
    }

    /**
     * Ajouter un historique
     * @param object $data
     * @throws ExceptionApi
     * @return History
     */
    public function create(object $data): History
    {
        $this->checkRequirements($data);
        $history = new History();
        $this->add($history, $data);

        $agencies = $this->agencyRepository->findBy(["etat" => Agency::ETAT["ACTIF"]]);
        foreach ($agencies as $key => $item) {
            $opt = new HistoryAgency();
            $opt
                ->setAgency($item)
                ->setHistory($history);
            $this->em->persist($opt);
        }

        $this->em->flush();
        return $history;
    }

    /**
     * Modification d'un historique
     * @param int $id
     * @param object $data
     * @throws ExceptionApi
     * @return History
     */
    public function update(int $id, object $data): History
    {
        $history = $this->historyRepository->find($id);
        if (!$history) {
            throw new ExceptionApi(
                'Cet historique est introuvable.',
                ['msg' => 'Cet historique est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        
        $this->add($history, $data);
        $this->em->persist($history);
        $this->em->flush();
        return $history;
    }

    /**
     * Supprimer un historique
     * @param int $id
     * @throws ExceptionApi
     * @return void
     */
    public function delete(int $id)
    {
        $history = $this->historyRepository->find($id);
        if (!$history) {
            throw new ExceptionApi(
                'Cet historique est introuvable.',
                ['msg' => 'Cet historique est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($history);
        $this->em->flush();
    }

    /**
     * Add function
     * @param History $history
     * @param object $data
     * @return void
     */
    public function add(History $history, object $data)
    {
        $history
            ->setLibelle(isset($data->libelle) ? $data->libelle : null)
            ->setDescription(isset($data->description) ? $data->description : null)
            ->setModule(isset($data->module) ? $data->module : null)
            ->setDateM(isset($data->dateM) ? new \DateTime($data->dateM) : null);
        $this->em->persist($history);
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data): void
    {
        $history = $this->historyRepository->findOneBy(['libelle' => $data->libelle]);
        if ($history) {
            throw new ExceptionApi(
                'Un historique avec ce libellé existe déjà.',
                ['msg' => 'Un historique avec ce libellé existe déjà.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
