<?php

namespace App\Helpers;

use Psr\Log\LoggerInterface;
use Symfony\Component\Templating\EngineInterface;

class MailerHelper
{
    /**
     * @var \Swift_Mailer
     */
    private $mailer;

    /**
     * @var EngineInterface
     */
    private $templating;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var string
     */
    private $noReply;

    /**
     * Mailer constructor.
     * @param \Swift_Mailer $mailer
     * @param EngineInterface $templating
     * @param LoggerInterface $logger
     * @param string $noReply
     */
    public function __construct(\Swift_Mailer $mailer, EngineInterface $templating, LoggerInterface $logger, string $noReply)
    {
        $this->mailer = $mailer;
        $this->templating = $templating;
        $this->logger = $logger;
        $this->noReply = $noReply;
    }

    public function send($to, $subject, $body, $messageId, $noReply = null)
    {
        $message = (new \Swift_Message($subject))
            ->setFrom($noReply?:$this->noReply, 'PROTIC')
            ->setTo($to)
            ->setBody($body, 'text/html');
        $message->getHeaders()->addTextHeader('X-Message-ID', $messageId);

        return $this->mailer->send($message);
    }
}
