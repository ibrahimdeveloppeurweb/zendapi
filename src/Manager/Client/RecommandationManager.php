<?php

namespace App\Manager\Client;

use App\Sms\OthersSms;
use App\Entity\Extra\Country;
use App\Mailing\OthersMailing;
use App\Exception\ExceptionApi;
use App\Entity\Client\Recommandation;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\CountryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\RecommandationRepository;

class RecommandationManager
{
    /** @var EntityManagerInterface $em */
    private $em;
    public $othersSms;
    private $othersMailing;
    private $countryRepository;
    private $recommandationRepository;
    public function __construct(
        OthersSms $othersSms,
        EntityManagerInterface $em,
        OthersMailing $othersMailing,
        CountryRepository $countryRepository,
        RecommandationRepository $recommandationRepository
    ) {
        $this->em = $em;
        $this->othersSms = $othersSms;
        $this->othersMailing = $othersMailing;
        $this->countryRepository = $countryRepository;
        $this->recommandationRepository = $recommandationRepository;
    }

    /**
     * Ajouter un recommandation
     * @param object $data
     * @throws ExceptionApi
     * @return Recommandation
     */
    public function create(object $data): Recommandation
    {
        $this->checkRequirements($data);
        $recommandation = new Recommandation();
        $this->add($data, $recommandation);
        $this->em->flush();

        //envoi de Mails & Sms
        $this->othersMailing->recommendation($recommandation);
        $this->othersSms->recommendation($recommandation);

        return $recommandation;
    }

    /**
     * Modifier une recommandation
     * @param object $data
     * @param string $uuid
     * @return Recommandation
     */
    public function update(object $data, string $uuid): Recommandation
    {
        $this->checkRequirements($data);
        /** @var Recommandation $recommandation */
        $recommandation = $this->recommandationRepository->findOneByUuid($uuid);
        if (!$recommandation) {
            throw new ExceptionApi(
                "La recommandation est introuvble.",
                ["msg" => "La recommandation est introuvble."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->add($data, $recommandation);
        $this->em->flush();
        return $recommandation;
    }

    /**
     * Supprimer un recommandation
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Recommandation $recommandation */
        $recommandation = $this->recommandationRepository->findOneByUuid($uuid);
        if (!$recommandation) {
            throw new ExceptionApi(
                "La recommandation est introuvble.",
                ["msg" => "La recommandation est introuvble."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($recommandation);
        $this->em->flush();
    }

    /**
     * Fonction Add
     * @param object $data
     * @param Recommandation $recommandation
     * @return void
     */
    public function add(object $data, Recommandation $recommandation)
    {
        /** @var Country $country */
        $country = $this->countryRepository->findOneByIndicatif($data->country);
        $recommandation
            ->setCountry($country)
            ->setNom($data->nom)
            ->setContact($data->contact)
            ->setInitiateur($data->initiateur)
            ->setType(Recommandation::TYPE[$data->type])
            ->setEmail(isset($data->email) && $data->email ? $data->email : null);
        $this->em->persist($recommandation);
    }

    /**
     * Validation
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data)
    {
        /** @var Country $country */
        $country = $this->countryRepository->findOneByIndicatif($data->country);
        if (!$country) {
            throw new ExceptionApi(
                "L'indicatif du pays n'est pas reconnu.",
                ["msg" => "L'indicatif du pays n'est pas reconnu."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->type)) {
            throw new ExceptionApi(
                "Veuillez spécifier à qui vous faites la recommandation.",
                ["msg" => "Veuillez spécifier à qui vous faites la recommandation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->nom)) {
            throw new ExceptionApi(
                "Veuillez spécifier la personne à qui vous faites la recommandation.",
                ["msg" => "Veuillez spécifier la personne à qui vous faites la recommandation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->contact)) {
            throw new ExceptionApi(
                "Veuillez spécifier le contact de la personne à qui vous faites la recommandation.",
                ["msg" => "Veuillez spécifier le contact de la personne à qui vous faites la recommandation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->initiateur)) {
            throw new ExceptionApi(
                "Veuillez spécifier le nom et prénoms de celui qui fait la recommandation.",
                ["msg" => "Veuillez spécifier le nom et prénoms de celui qui fait la recommandation."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
