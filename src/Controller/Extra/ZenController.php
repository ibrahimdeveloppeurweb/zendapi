<?php

namespace App\Controller\Extra;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use GuzzleHttp\Client;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/zen360")
 */
class ZenController extends AbstractController
{
    public function __construct(
    ) {
    }

    /**
     * @Route("/register", name="register_zen360", methods={"POST"}, 
     * options={"description"="Creer l'utilisateur sur zen 360"})
     */
    public function register(Request $request)
    {
        $content = json_decode($request->getContent());
        $datas = [];
        $url = 'http://zen360.zenapi.immo/api/register.php';
        $httpClient = new Client();
        $response = $httpClient->post($url, [
            'json' => $content,
            // Ajoutez d'autres options de requête si nécessaire
        ]);
        // Traitez la réponse de l'API distante comme nécessaire
        $res = json_decode($response->getBody(), true);

        return $this->json($res, 200, [], ['groups' => ['city']]);
    }

    /**
     * @Route("/login", name="login_zen360", methods={"POST"}, 
     * options={"description"="Connexion sur zen 360"})
     */
    public function login(Request $request)
    {
        $content = json_decode($request->getContent());
        $datas = [];
        $url = 'http://zen360.zenapi.immo/api/login.php';
        $httpClient = new Client();
        $response = $httpClient->post($url, [
            'json' => $content,
            // Ajoutez d'autres options de requête si nécessaire
        ]);
        // Traitez la réponse de l'API distante comme nécessaire
        $res = json_decode($response->getBody(), true);
        return $this->json($res, 200, [], ['groups' => ['city']]);
    }
}