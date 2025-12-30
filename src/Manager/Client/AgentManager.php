<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\User;
use App\Utils\TypeVariable;
use App\Entity\Client\Agent;
use App\Exception\ExceptionApi;
use App\Mailing\SecurityMailing;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\AgentRepository;
use App\Repository\Client\ProspectRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class AgentManager
{
    private $em;
    /** @var User $user */
    private $user;
    private $type;
    private $userRepository;
    private $passwordEncoder;
    private $securityMailing;
    private $agentRepository;
    private $prospectRepository;
    public function __construct(
        TypeVariable $type,
        EntityManagerInterface $em,
        UserRepository $userRepository,
        AgentRepository $agentRepository,
        SecurityMailing $securityMailing,
        TokenStorageInterface $tokenStorage,
        ProspectRepository $prospectRepository,
        UserPasswordEncoderInterface $passwordEncoder
    ){
        $this->em = $em;
        $this->type = $type;
        $this->userRepository = $userRepository;
        $this->passwordEncoder = $passwordEncoder;
        $this->agentRepository = $agentRepository;
        $this->securityMailing = $securityMailing;
        $this->prospectRepository = $prospectRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $agent = new Agent();
        $agent->setAgency($agency);
        $this->add($agent, $data);
        $user = $this->createUser($agent, $data);
        $agent->setUser($user);
        $this->em->persist($agent);
        $this->em->flush();
        return $agent;
    }

    public function update($data, $uuid)
    {
        $agent = $this->agentRepository->findOneByUuid($uuid);
        $agent->hydrate([$data]);
        $this->em->persist($agent);
        return $agent;
    }

    public function delete($agent)
    {
        $user = $this->user;
        if ($user->getAgency() === $agent->getCreateBy()->getAgency()) {
            $this->em->remove($agent);
        }else{
            throw new ExceptionApi("Vous n'avez pas les accès pour supprimer ce proprietaire.",
                ['msg' => "Vous n'avez pas les accès pour supprimer ce proprietaire."], Response::HTTP_FORBIDDEN);
        }
        return $agent;
    }

    /**
     * Ajout d'un utilisateur pour un agent
     * @param Agent $agent
     * @param object $data
     * @return User
     */
    public function createUser(Agent $agent, object $data): User
    {
        // $password = Fonctions::password(8);
        $password = $agent->getTelephone();
        /** @var User */
        $user = $agent->getUser();
        $user = $user ? $user : new User();
        $user
            ->setNom($agent->getNom())
            ->setEmail(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : null)
            ->setIsEnabled(true)
            ->setTelephone($agent->getTelephone())
            ->setCivilite($agent->getCivilite())
            ->setUsername(isset($data->email) && TypeVariable::is_not_null($data->email) ? $data->email : $this->type->not_carractere($data->telephone))
            ->setPassword($this->passwordEncoder->encodePassword($user, $password))
        ;
        $this->em->persist($user);
        $this->securityMailing->userCreate($user, $password, $agent->getAgency());
        return $user;
    }

    /**
     * Liste des agents
     * @param object $data
     * @param Agency $agency
     * @return array agents
     */
    public function agentList(Object $data, Agency $agency)
    {
        $agents = [];
        // La liste des agents liées a un prospect
        if(isset($data->prospect) && TypeVariable::is_not_null($data->prospect) && $data->prospect){
            $prospect = $this->prospectRepository->findOneByUuid($data->prospect);
            if ($prospect) {
                $agents = $this->agentRepository->findProspect($agency, $prospect, $data);
            }
        }
        // La liste des Prospects
        else{
            if (isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL') {
                $agents = $this->agentRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC']);
            }else{
                $agents = $this->agentRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
            }
        }
        return $agents;
    }

    public function add($agent, $data)
    {
        $agent
            ->setCivilite(isset($data->civilite) ? $data->civilite : null )
            ->setNom($data->nom)
            ->setDomicile(isset($data->domicile) ? $data->domicile : null )
            ->setSexe(isset($data->sexe) ? $data->sexe : null )
            ->setNaturePiece(isset($data->naturePiece) ? $data->naturePiece : null )
            ->setNumPiece(isset($data->numPiece) ? $data->numPiece   : null )
            ->setTelephone($data->telephone)
            ->setEmail(isset($data->email) ? $data->email : null )
            ->setCodePostal(isset($data->codePostal) ? $data->codePostal : null )
        ;
    }

    public function checkRequirements($data, Agency $agency, ?Agent $agent = null)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à ces données.",
                ["msg" => "Vous n'avez pas accès à ces données."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        //Si l'email existe
        if (isset($data->email) && TypeVariable::is_not_null($data->email)) {
            //S'il existe un user avec le meme email
            /** @var User */
            $checkEmail = $this->userRepository->findOneByEmail($data->email);
            if (!($agent && $agent->getUser()->getEmail() === $data->email)) {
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
            if (!($agent && $agent->getUser()->getUsername() === $data->email)) {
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
            if (!($agent && $agent->getTelephone() === $this->type->not_carractere($data->telephone))) {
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
