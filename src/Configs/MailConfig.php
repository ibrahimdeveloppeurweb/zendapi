<?php

namespace App\Configs;

use Twig\Environment;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;

class MailConfig
{
    public $em;
    /** @var MailerInterface $mailer */
    public $mailer;
    /** @var Twig $templating */
    protected $templating;
    public function __construct(
		MailerInterface $mailer,
        Environment $templating,
        EntityManagerInterface $em    
    )
    {
        $this->em = $em;
        $this->mailer = $mailer;
        $this->templating = $templating;
    }
   
    public function send($params, $to, $from, $fromName){
		$path = (count($params["tabPathFich"])) ? $params["tabPathFich"] : null;
        return $this->message($from, $to, $params["sujet"], $params['template'], $fromName, $path);
    }	

    protected function message($from, $to, $subject, $template , $fromName, $tabPiece = null)
    {
        $email = new Email();
		if($tabPiece){
			foreach($tabPiece as $pathPiece) {
				$email->attach(\Swift_Attachment::fromPath($pathPiece));				
			}
		}		     
		
        $email
            ->from(new Address($from, $fromName))
            ->to($to)
            ->subject($subject)
            ->html($template)				
		;
        return $this->mailer->send($email);
    }
}
