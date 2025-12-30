<?php

namespace App\Tests\Services;

use App\Entity\Client\Mandate;
use App\Entity\Client\Repayment;
use App\Entity\Client\RepaymentNotification;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Admin\Agency;
use App\Repository\Client\MandateRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\RepaymentNotificationRepository;
use App\Services\RepaymentNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RepaymentNotificationServiceTest extends TestCase
{
    private $entityManager;
    private $notificationRepository;
    private $mandateRepository;
    private $repaymentRepository;
    private $logger;
    private $service;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->notificationRepository = $this->createMock(RepaymentNotificationRepository::class);
        $this->mandateRepository = $this->createMock(MandateRepository::class);
        $this->repaymentRepository = $this->createMock(RepaymentRepository::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->service = new RepaymentNotificationService(
            $this->entityManager,
            $this->notificationRepository,
            $this->mandateRepository,
            $this->repaymentRepository,
            $this->logger
        );
    }

    public function testMarkAsRead(): void
    {
        $notificationId = 1;
        $notification = new RepaymentNotification();
        $notification->setStatus(RepaymentNotification::STATUS['PENDING']);

        $this->notificationRepository
            ->expects($this->once())
            ->method('find')
            ->with($notificationId)
            ->willReturn($notification);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->service->markAsRead($notificationId);

        $this->assertEquals(RepaymentNotification::STATUS['READ'], $notification->getStatus());
        $this->assertNotNull($notification->getReadAt());
    }

    public function testDismiss(): void
    {
        $notificationId = 1;
        $notification = new RepaymentNotification();
        $notification->setStatus(RepaymentNotification::STATUS['PENDING']);

        $this->notificationRepository
            ->expects($this->once())
            ->method('find')
            ->with($notificationId)
            ->willReturn($notification);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->service->dismiss($notificationId);

        $this->assertEquals(RepaymentNotification::STATUS['DISMISSED'], $notification->getStatus());
    }

    public function testCleanOldNotifications(): void
    {
        $expectedCount = 5;

        $this->notificationRepository
            ->expects($this->once())
            ->method('deleteOldReadNotifications')
            ->willReturn($expectedCount);

        $result = $this->service->cleanOldNotifications();

        $this->assertEquals($expectedCount, $result);
    }

    /**
     * Test helper pour créer un mandat de test
     */
    private function createTestMandate(): Mandate
    {
        $agency = new Agency();
        $owner = new Owner();
        $house = new House();
        $house->setOwner($owner);
        $house->setNom('Test House');
        $house->setValeurLocatives(500000);

        $mandate = new Mandate();
        $mandate->setType('LOCATION');
        $mandate->setEtat(Mandate::ETAT['VALIDE']);
        $mandate->setLimiteR(5); // Le 5 de chaque mois
        $mandate->setPeriodiciteR(Mandate::PERIODICITE['MENSUEL']);
        $mandate->setDateD(new \DateTime('2024-01-01'));
        $mandate->setCommission(10); // 10%
        $mandate->setHouse($house);
        $mandate->setAgency($agency);

        return $mandate;
    }
}
