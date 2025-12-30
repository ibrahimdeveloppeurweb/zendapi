<?php

namespace App\Manager\Admin;

use App\Entity\Admin\Agency;
use App\Entity\Admin\Disburs;
use App\Exception\ExceptionApi;
use App\Entity\Billing\Transaction;
use App\Entity\Admin\OptionAdditional;
use App\Entity\Admin\OptionDisburs;
use App\Manager\Extra\UploaderManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\DisbursRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\OptionDisbursRepository;
use App\Repository\Billing\TransactionRepository;
use App\Repository\Admin\OptionAdditionalRepository;
use App\Repository\Extra\FileRepository;

class DisbursManager
{
    private $em;
    private $fileRepository;
    private $uploaderManager;
    private $agencyRepository;
    private $optionRepository;
    private $disbursRepository;
    private $transactionRepository;
    private $optionDisbursRepository;
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        AgencyRepository $agencyRepository,
        DisbursRepository $disbursRepository,
        OptionAdditionalRepository $optionRepository,
        TransactionRepository $transactionRepository,
        OptionDisbursRepository $optionDisbursRepository
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->optionRepository = $optionRepository;
        $this->agencyRepository = $agencyRepository;
        $this->disbursRepository = $disbursRepository;
        $this->transactionRepository = $transactionRepository;
        $this->optionDisbursRepository = $optionDisbursRepository;
    }

    /**
     * Ajouter un décaissement
     * @param object $data
     * @throws ExceptionApi
     * @return Disburs
     */
    public function create(object $data): Disburs
    {
        $agency = $this->agencyRepository->findOneByUuid($data->agency);
        $this->checkRequirements($data);
        $disburs = new Disburs();
        $disburs
            ->setAgency($agency)
        ;
        $this->add($disburs, $data);

        // ajout des options au decaissement
        foreach ($data->options as $item) {
            $option = new OptionAdditional();
            $this->addOptions($option, $item, $disburs);
        }

        // ajout des option payment lie a ce reversement
        foreach ($data->optionsDisburs as $item) {
            if ($item->checked) {
                $transaction = $this->transactionRepository->findOneByUuid($item->transaction);
                $opt =  new OptionDisburs();
                $this->addOptionsDisburs($opt, $item, $disburs, $transaction);
                $this->em->persist($opt);
            }
        }
        $this->em->persist($disburs);

        $this->upload($data, $disburs);
        $this->em->flush();
        return $disburs;
    }

    /**
     * Modification d'un décaissement
     * @param Disburs $disburs
     * @param object $data
     * @throws ExceptionApi
     * @return Disburs
     */
    public function update(Disburs $disburs, object $data): Disburs
    {
        $disburs = $this->disbursRepository->findOneByUuid($disburs);
        $this->add($disburs, $data);

        foreach ($disburs->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        //OPTOPNS DE LA REVERSEMENT
        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionAdditional();
                $this->addOptions($option, $item, $disburs);
            }
        }

        if (!empty($data->optionsDisburs)) {
            foreach ($data->optionsDisburs as $item) {
                $check = $this->optionDisbursRepository->findOneByUuid($item->uuid);
                $transaction = $this->transactionRepository->findOneByUuid($item->transaction);
                $option = ($check !== null) ? $check : new OptionDisburs();
                $this->addOptionsDisburs($option, $item, $disburs, $transaction);
            }
        }

        $this->em->persist($disburs);
        $this->em->flush();
        return $disburs;
    }

    /**
     * Supprimer un décaissement
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        $disburs = $this->disbursRepository->findOneByUuid($uuid);
        if (!$disburs) {
            throw new ExceptionApi(
                'Cette décaissement est introuvable.',
                ['msg' => 'Cette décaissement est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $transactions =  [];
        foreach ($disburs->getOptionsDisburs() as $option) {
            $transactions[] = $option->getTransaction();
        }
        if ($transactions && count($transactions) > 0) {
            foreach ($transactions as $transaction) {
                $transaction->setReverse('NON');
                $this->em->persist($transaction);
            }
        }

        $this->em->remove($disburs);
        $this->em->flush();
    }

    /**
     * Add function
     * @param Disburs $disburs
     * @param object $data
     * @return void
     */
    public function add(Disburs $disburs, object $data)
    {
        $disburs
            ->setDateD(new \DateTime($data->dateD))
            ->setDateF(new \DateTime($data->dateF))
            ->setMode(isset($data->mode) ? $data->mode : null)
            ->setImpot(isset($data->impot) ? $data->impot : 0)
            ->setPrcTva(isset($data->prcTva) ? $data->prcTva : 0)
            ->setNumero(isset($data->numero) ? $data->numero : null)
            ->setSource(isset($data->source) ? $data->source : null)
            ->setMontant(isset($data->montant) ? $data->montant : 0)
            ->setPrcImpot(isset($data->prcImpot) ? $data->prcImpot : 0)
            ->setDecaisse(isset($data->decaisse) ? $data->decaisse : 0)
            ->setLibelle(isset($data->libelle) ? $data->libelle : null)
            ->setMontantHt(isset($data->montantHt) ? $data->montantHt : 0)
            ->setADecaisser(isset($data->aDecaisser) ? $data->aDecaisser : 0)
            ->setMontantTva(isset($data->montantTva) ? $data->montantTva : 0)
            ->setDate(isset($data->date) ? new \DateTime($data->date) : null)
            ->setMontantRemise(isset($data->montantRemise) ? $data->montantRemise : 0)
            ->setFrais(isset($data->frais) ? $data->frais : 0)
        ;
    }

    /**
     * Add function option disburs
     * @param OptionAdditional $option
     * @param object $item
     * @param Disburs $disburs
     * @return void
     */
    public function addOptions(OptionAdditional $option, object $item, Disburs $disburs)
    {
        $option
            ->setQte($item->qte)
            ->setTva($item->tva)
            ->setPrix($item->prix)
            ->setDisburs($disburs)
            ->setTotal($item->total)
            ->setRemise($item->remise)
            ->setLibelle($item->libelle)
        ;
        $this->em->persist($option);
    }

    /**
     * Add funcction option payment
     * @param OptionDisburs $option
     * @param object $item
     * @param Disburs $Disburs
     * @param Transaction $transaction
     * @return void
     */
    public function addOptionsDisburs(OptionDisburs $option, object $item, Disburs $disburs, Transaction $transaction)
    {
        $option
            ->setDisburs($disburs)
            ->setFrais($item->frais)
            ->setChecked($item->checked)
            ->setMontant($item->montant)
            ->setConcerne($item->concerne)
            ->setTransaction($transaction)
            ->setReversement($item->reversement)
            ->setReference($item->reference)
            ->setOperateur($item->operateur)
        ;
        if($item->checked == true) {
            $transaction->setReverse(Transaction::REVERSE["OUI"]);
            $this->em->persist($transaction);
        }
        $this->em->persist($option);
    }
    
    /**
     * Filtre des transactions a reverser
     * @param Transaction[]|array $transactions
     * @param Agency $agency
     * @return array
     */
    public function filtre($transactions, Agency $agency): array
    {
        $data = [];
        foreach ($transactions as $item) {
            $data[] = [
                'transaction' => $item->getUuid(),
                'reference' => $item->getReference(),
                'amount' => $item->getAmount(),
                'frais' => $item->getFees(),
                'repayment' => $item->getRepayment(),
                'operator' => $item->getOperator(),
                'concern' => $item->getConcern(),
                'type' => $item->getType(),
                'reverse' => $item->getReverse(),
            ];
        }
        $data = json_decode(json_encode($data));
        return $data;
    }

    /**
     * Upload de fichier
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
        if (isset($data->files)) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    public function validate($uuid)
    {
        /** @var Disburs $disburs */
        $disburs = $this->disbursRepository->findOneByUuid($uuid);
        if ($disburs->getEtat() === Disburs::ETAT['VALIDE']) {
            throw new ExceptionApi("Ce décaissement a été déja validé.", 
            ["msg" => "Ce décaissement a été déja validé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $disburs->setEtat(Disburs::ETAT['VALIDE']);

        // TRANSACTION
        $transaction = new Transaction();
        $transaction
            ->setStatus(Transaction::STATUS['SUCCEEDED'])
            ->setType(Transaction::TYPE['DISBURSEMENT'])
            ->setReverse(Transaction::REVERSE['OUI'])
            ->setAmount($disburs->getDecaisse())
            ->setAgency($disburs->getAgency())
            ->setDisburs($disburs)
        ;
        $this->em->persist($transaction);
        $this->em->persist($disburs);
        $this->em->flush();
        return $disburs;
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return Disburs|null
     */
    public function checkRequirements(object $data): ?Disburs
    {
        // if (isset($data->email) && $data->email)
        //     $this->apiVeriffManager->apiMailer(isset($data->email) ? $data->email : null);

        // if (isset($data->contact) && $data->contact)
        //     $this->apiVeriffManager->apiPhone(isset($data->contact) ? $data->contact : null);

        $disburs = $this->disbursRepository->findOneByUuid(isset($data->uuid) ? $data->uuid : null);
        if ($disburs) {
            throw new ExceptionApi(
                'Ce decaissement existe déja.',
                ['msg' => 'Ce decaissement existe déja.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        return $disburs;
    }
}
