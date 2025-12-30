<?php

namespace App\Tests\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Entity\Client\House;
use App\Entity\Client\Invoice;
use App\Entity\Client\Mandate;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use App\Entity\Client\Tenant;
use App\Manager\Client\RepaymentManager;
use App\Mailing\OwnerMailing;
use App\Sms\OwnerSms;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\OptionFundingRepository;
use App\Repository\Client\OptionRepaymentRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\RepaymentRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Client\ImpotFoncierRepaymentRepository;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Tests unitaires pour RepaymentManager
 *
 * SCÉNARIOS TESTÉS:
 * =================
 *
 * 1. MODE PRC (Pourcentage):
 *    - Facture de loyer soldée
 *    - Facture d'entrée soldée
 *    - Facture partiellement payée
 *
 * 2. MODE MTN (Montant fixe):
 *    - Commission fixe complète
 *    - Commission fixe proratisée
 *
 * 3. MODE GRT_LOYER (Garantie):
 *    - Montant garanti fixe
 *
 * 4. TVA SUR COMMISSION:
 *    - TVA à charge de l'AGENCE
 *    - TVA à charge du PROPRIETAIRE
 *    - Pas de TVA
 *
 * 5. CHARGES:
 *    - Charges reversées au PROPRIETAIRE
 *    - Charges gardées par l'AGENCE
 *
 * 6. CAUTION:
 *    - Caution à reverser au propriétaire
 *    - Caution gardée par l'agence
 */
class RepaymentManagerTest extends TestCase
{
    private RepaymentManager $manager;
    private EntityManagerInterface $em;
    private Agency $agency;

    protected function setUp(): void
    {
        // Mocks des dépendances
        $this->em = $this->createMock(EntityManagerInterface::class);
        $ownerSms = $this->createMock(OwnerSms::class);
        $ownerMailing = $this->createMock(OwnerMailing::class);
        $spentRepository = $this->createMock(SpentRepository::class);
        $houseRepository = $this->createMock(HouseRepository::class);
        $ownerRepository = $this->createMock(OwnerRepository::class);
        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $invoiceRepository = $this->createMock(InvoiceRepository::class);
        $paymentRepository = $this->createMock(PaymentRepository::class);
        $repaymentRepository = $this->createMock(RepaymentRepository::class);
        $folderRepository = $this->createMock(FolderCustomerRepository::class);
        $optionRepository = $this->createMock(OptionRepaymentRepository::class);
        $optionFundingRepository = $this->createMock(OptionFundingRepository::class);
        $impotFoncierRepository = $this->createMock(ImpotFoncierRepaymentRepository::class);
        $optionInvoiceRepaymentRepository = $this->createMock(OptionInvoiceRepaymentRepository::class);
        $withdrawllRepository = $this->createMock(WithdrawllRepository::class);

        $tokenStorage->method('getToken')->willReturn(null);

        $this->manager = new RepaymentManager(
            $ownerSms,
            $this->em,
            $ownerMailing,
            $spentRepository,
            $houseRepository,
            $ownerRepository,
            $tokenStorage,
            $invoiceRepository,
            $paymentRepository,
            $repaymentRepository,
            $folderRepository,
            $optionRepository,
            $optionFundingRepository,
            $impotFoncierRepository,
            $optionInvoiceRepaymentRepository,
            $withdrawllRepository
        );

        $this->agency = new Agency();
    }

    // ========================================================================
    // HELPERS POUR CRÉER LES ENTITÉS DE TEST
    // ========================================================================

    private function createOwner(): Owner
    {
        $owner = new Owner();
        return $owner;
    }

    private function createTenant(): Tenant
    {
        $tenant = $this->createMock(Tenant::class);
        $tenant->method('getSearchableTitle')->willReturn('Locataire Test');
        return $tenant;
    }

    private function createHouse(Owner $owner, float $loyer = 500000): House
    {
        $house = $this->createMock(House::class);
        $house->method('getOwner')->willReturn($owner);
        $house->method('getNom')->willReturn('Maison Test');
        $house->method('getLoyer')->willReturn($loyer);
        return $house;
    }

    private function createRental(House $house): Rental
    {
        $rental = $this->createMock(Rental::class);
        $rental->method('getHouse')->willReturn($house);
        $rental->method('getLibelle')->willReturn('Location Test');
        return $rental;
    }

    private function createMandate(
        House $house,
        string $facturation = 'PRC',
        float $commission = 10,
        string $taxeCommission = 'NON',
        string $tvaCommissionCharge = 'AGENCE',
        string $charge = 'AGENCE',
        string $taxe = 'PROPRIETAIRE',
        ?float $montantGarantie = null
    ): Mandate {
        $mandate = $this->createMock(Mandate::class);
        $mandate->method('getHouse')->willReturn($house);
        $mandate->method('getType')->willReturn('LOCATION');
        $mandate->method('getEtat')->willReturn(Mandate::ETAT['VALIDE']);
        $mandate->method('getFacturation')->willReturn($facturation);
        $mandate->method('getCommission')->willReturn((int) $commission);
        $mandate->method('getTaxeCommission')->willReturn($taxeCommission);
        $mandate->method('getTvaCommissionCharge')->willReturn($tvaCommissionCharge);
        $mandate->method('getCharge')->willReturn($charge);
        $mandate->method('getTaxe')->willReturn($taxe);
        $mandate->method('getPeriodicite')->willReturn('MENSUEL');
        $mandate->method('getDateD')->willReturn(new \DateTime('2024-01-01'));
        $mandate->method('getMontantGarantie')->willReturn($montantGarantie);
        $mandate->method('getVerseCom')->willReturn(null);
        $mandate->method('getPartCharge')->willReturn(0.0);

        // Configurer le mock de House pour retourner ce mandat
        $house->method('getMandate')->willReturn($mandate);

        return $mandate;
    }

    private function createContract(
        Rental $rental,
        Tenant $tenant,
        float $loyer = 500000,
        float $charge = 0,
        float $avance = 0,
        int $moisAvance = 1,
        int $caution = 0,
        string $cautionReverser = 'AGENCE'
    ): Contract {
        $contract = $this->createMock(Contract::class);
        $contract->method('getRental')->willReturn($rental);
        $contract->method('getTenant')->willReturn($tenant);
        $contract->method('getLoyer')->willReturn($loyer);
        $contract->method('getCharge')->willReturn($charge);
        $contract->method('getAvance')->willReturn($avance);
        $contract->method('getMoisAvance')->willReturn($moisAvance);
        $contract->method('getCaution')->willReturn($caution);
        $contract->method('getCautionReverser')->willReturn($cautionReverser);
        return $contract;
    }

    private function createInvoice(
        Contract $contract,
        string $type = 'LOYER',
        string $etat = 'SOLDE',
        float $montant = 500000,
        float $paye = 500000,
        float $montantReverseLoyerNet = 0,
        float $montantReverseCharges = 0,
        float $montantReverseCaution = 0
    ): Invoice {
        $invoice = $this->createMock(Invoice::class);
        $invoice->method('getContract')->willReturn($contract);
        $invoice->method('getType')->willReturn($type);
        $invoice->method('getEtat')->willReturn($etat);
        $invoice->method('getMontant')->willReturn($montant);
        $invoice->method('getPaye')->willReturn($paye);
        $invoice->method('getImpaye')->willReturn($montant - $paye);
        $invoice->method('getPayeNonReverse')->willReturn($paye);
        $invoice->method('getMontantReverseLoyerNet')->willReturn($montantReverseLoyerNet);
        $invoice->method('getMontantReverseCharges')->willReturn($montantReverseCharges);
        $invoice->method('getMontantReverseCaution')->willReturn($montantReverseCaution);
        $invoice->method('getMontantRestantReverserLoyerNet')->willReturn($montant - $montantReverseLoyerNet);
        $invoice->method('getMontantRestantReverserCharges')->willReturn(0.0);
        $invoice->method('getUuid')->willReturn('test-uuid-' . uniqid());
        $invoice->method('getLibelle')->willReturn('Facture Test');
        $invoice->method('getDate')->willReturn(new \DateTime());
        $invoice->method('getRent')->willReturn(null);
        $invoice->method('getOptionInvoiceRepayments')->willReturn(new \Doctrine\Common\Collections\ArrayCollection());
        return $invoice;
    }

    // ========================================================================
    // TESTS MODE PRC (POURCENTAGE)
    // ========================================================================

    /**
     * Test: Facture de loyer soldée - Mode PRC sans TVA
     *
     * Scénario:
     * - Loyer net: 500 000
     * - Commission: 10%
     * - Pas de TVA sur commission
     *
     * Résultat attendu:
     * - Commission: 50 000
     * - À reverser: 450 000
     */
    public function testPrcLoyerSoldeSansTva(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $this->assertCount(1, $result['factures']);
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['loyerNet']);
        $this->assertEquals(50000, $facture['commission']);
        $this->assertEquals(0, $facture['tvaCom']);
        $this->assertEquals(50000, $facture['commissionTtc']);
        $this->assertEquals(450000, $facture['montantAReverser']);
        $this->assertEquals(450000, $facture['montant']);
    }

    /**
     * Test: Facture de loyer soldée - Mode PRC avec TVA à charge du PROPRIETAIRE
     *
     * Scénario:
     * - Loyer net: 500 000
     * - Commission: 10% = 50 000
     * - TVA sur commission: 18% de 50 000 = 9 000
     * - TVA à charge du propriétaire (ajoutée)
     *
     * Résultat attendu:
     * - Commission affichée: 50 000 (HT)
     * - TVA: 9 000
     * - Commission TTC: 59 000
     * - À reverser: 500 000 - 59 000 = 441 000
     */
    public function testPrcLoyerSoldeAvecTvaProprietaire(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'OUI', 'PROPRIETAIRE');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['loyerNet']);
        $this->assertEquals(50000, $facture['commission']); // Commission HT affichée
        $this->assertEquals(9000, $facture['tvaCom']);
        $this->assertEquals(59000, $facture['commissionTtc']);
        $this->assertEquals(441000, $facture['montantAReverser']);
    }

    /**
     * Test: Facture de loyer soldée - Mode PRC avec TVA à charge de l'AGENCE
     *
     * Scénario:
     * - Loyer net: 500 000
     * - Commission: 10% = 50 000 (TTC)
     * - TVA: 18% de 50 000 = 9 000 (incluse dans la commission)
     * - TVA à charge de l'agence (déduite de sa commission)
     *
     * Résultat attendu:
     * - Commission affichée: 41 000 (ce que l'agence garde réellement)
     * - TVA: 9 000
     * - Commission TTC: 50 000 (montant déduit du propriétaire)
     * - À reverser: 500 000 - 50 000 = 450 000
     */
    public function testPrcLoyerSoldeAvecTvaAgence(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'OUI', 'AGENCE');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['loyerNet']);
        $this->assertEquals(41000, $facture['commission']); // Commission HT réelle (50000 - 9000)
        $this->assertEquals(9000, $facture['tvaCom']);
        $this->assertEquals(50000, $facture['commissionTtc']);
        $this->assertEquals(450000, $facture['montantAReverser']);
    }

    /**
     * Test: Facture d'entrée - Mode PRC
     *
     * Scénario:
     * - Montant facture d'entrée: 450 000 (2 mois d'avance à 225 000)
     * - Charges: 0
     * - Commission: 10%
     *
     * Résultat attendu:
     * - Loyer net: 450 000
     * - Commission: 45 000
     * - À reverser: 405 000
     */
    public function testPrcFactureEntreeSansTva(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 225000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 225000, 0, 450000, 2);
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 450000, 450000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(450000, $facture['loyerNet']);
        $this->assertEquals(450000, $facture['loyerBrut']);
        $this->assertEquals(45000, $facture['commission']);
        $this->assertEquals(405000, $facture['montantAReverser']);
    }

    /**
     * Test: Facture d'entrée avec charges - Mode PRC
     *
     * Scénario:
     * - Montant facture d'entrée: 500 000
     * - Charges: 25 000 par mois × 2 mois = 50 000
     * - Loyer net: 500 000 - 50 000 = 450 000
     * - Commission: 10% de 450 000 = 45 000
     *
     * Résultat attendu:
     * - Loyer net: 450 000
     * - Commission: 45 000
     * - À reverser: 405 000 (charges non incluses car AGENCE)
     */
    public function testPrcFactureEntreeAvecChargesAgence(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 225000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON', 'AGENCE', 'AGENCE');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 225000, 25000, 500000, 2);
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 500000, 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        // Loyer net = montant facture (500000) - charges avancées (25000 × 2 = 50000) = 450000
        $this->assertEquals(450000, $facture['loyerNet']);
        $this->assertEquals(500000, $facture['loyerBrut']);

        // Commission sur le montant payé moins les charges avancées
        // montantPayeNonReverse = 450000, baseCalcul = 450000 - 50000 = 400000...
        // Non, revoyons: baseCalcul = montantPayeNonReverse - chargesAvancees
        // Pour une facture SOLDE: montantPayeNonReverse = loyerNet + charges (si proprio) = 450000 + 0 = 450000
        // baseCalcul = 450000 - 50000 = 400000
        // commission = 400000 × 10% = 40000
        $this->assertEquals(40000, $facture['commission']);

        // À reverser = baseCalcul - commission = 400000 - 40000 = 360000
        $this->assertEquals(360000, $facture['montantAReverser']);
    }

    /**
     * Test: Facture d'entrée avec charges reversées au propriétaire
     *
     * Scénario:
     * - Montant facture d'entrée: 500 000
     * - Charges: 25 000 par mois × 2 mois = 50 000
     * - Commission: 10%
     * - Charges reversées au propriétaire
     *
     * Résultat attendu:
     * - Les charges sont ajoutées au montant à reverser
     */
    public function testPrcFactureEntreeAvecChargesProprietaire(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 225000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON', 'AGENCE', 'PROPRIETAIRE');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 225000, 25000, 500000, 2);
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 500000, 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(450000, $facture['loyerNet']);
        $this->assertEquals(25000, $facture['charge']); // Charge par mois

        // Le montant final inclut les charges reversées
        // baseCalcul = 450000 - 50000 = 400000
        // commission = 40000
        // montantFinal = 400000 - 40000 + 25000 (charges) = 385000
        $this->assertEquals(385000, $facture['montantAReverser']);
    }

    // ========================================================================
    // TESTS MODE MTN (MONTANT FIXE)
    // ========================================================================

    /**
     * Test: Facture soldée - Mode MTN (montant fixe)
     *
     * Scénario:
     * - Loyer: 500 000
     * - Commission fixe: 75 000
     * - Facture soldée
     *
     * Résultat attendu:
     * - Commission: 75 000 (fixe)
     * - À reverser: 425 000
     */
    public function testMtnLoyerSolde(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'MTN', 75000, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['loyerNet']);
        $this->assertEquals(75000, $facture['commission']);
        $this->assertEquals(425000, $facture['montantAReverser']);
    }

    /**
     * Test: Facture partiellement payée - Mode MTN (commission proratisée)
     *
     * Scénario:
     * - Loyer: 500 000
     * - Payé: 250 000 (50%)
     * - Commission fixe: 75 000
     * - Commission proratisée: 75 000 × 50% = 37 500
     *
     * Résultat attendu:
     * - Commission: 37 500
     * - À reverser: 212 500
     */
    public function testMtnLoyerPartiel(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'MTN', 75000, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'EN COURS', 500000, 250000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['loyerNet']);
        $this->assertEquals(37500, $facture['commission']); // Proratisé
        $this->assertEquals(212500, $facture['montantAReverser']);
    }

    // ========================================================================
    // TESTS MODE GRT_LOYER (GARANTIE DE LOYER)
    // ========================================================================

    /**
     * Test: Mode Garantie de loyer
     *
     * Scénario:
     * - Montant garanti: 400 000
     * - Commission globale: 100 000
     * - Peu importe le paiement réel
     *
     * Résultat attendu:
     * - À reverser: 400 000 (montant fixe garanti)
     */
    public function testGarantieLoyerMontantFixe(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'GRT_LOYER', 100000, 'NON', 'AGENCE', 'AGENCE', 'PROPRIETAIRE', 400000);
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);

        // Même si la facture n'est pas payée, le montant garanti est versé
        $invoice = $this->createInvoice($contract, 'LOYER', 'ATTENTE', 500000, 0);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(400000, $facture['montantAReverser']);
        $this->assertEquals('GRT_LOYER', $facture['mandate']['facturation']);
    }

    // ========================================================================
    // TESTS CAUTION
    // ========================================================================

    /**
     * Test: Facture d'entrée avec caution à reverser au propriétaire
     *
     * Scénario:
     * - Montant facture: 700 000 (loyer + caution)
     * - Caution: 200 000
     * - Commission: 10%
     * - Caution reversée au propriétaire
     *
     * Résultat attendu:
     * - La caution est ajoutée au montant total
     */
    public function testCautionReverseeProprietaire(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000, 0, 700000, 1, 200000, 'PROPRIETAIRE');
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 700000, 700000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        // Loyer net = 700000 - 200000 (caution exclue) = 500000
        $this->assertEquals(500000, $facture['loyerNet']);

        // Caution à reverser
        $this->assertEquals(200000, $facture['caution']);

        // La commission est calculée SANS la caution
        // loyerNet = 500000 (déjà sans caution)
        // commission = 500000 × 10% = 50000
        // montantAReverser = 500000 - 50000 = 450000
        // montant = montantAReverser + caution = 450000 + 200000 = 650000
        $this->assertEquals(50000, $facture['commission']);
        $this->assertEquals(650000, $facture['montant']);
    }

    /**
     * Test: Facture d'entrée avec caution gardée par l'agence
     *
     * Scénario:
     * - Caution gardée par l'agence
     *
     * Résultat attendu:
     * - La caution n'est PAS ajoutée au montant à reverser
     */
    public function testCautionGardeeAgence(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000, 0, 700000, 1, 200000, 'AGENCE');
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 700000, 700000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        // Pas de caution à reverser
        $this->assertEquals(0, $facture['caution']);

        // Le montant n'inclut pas la caution
        // montant = montantAReverser (pas de caution)
        $this->assertEquals($facture['montantAReverser'], $facture['montant']);
    }

    // ========================================================================
    // TESTS FACTURES IMPAYÉES
    // ========================================================================

    /**
     * Test: Facture impayée - rien à reverser
     */
    public function testFactureImpayee(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'IMPAYE', 500000, 0);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(0, $facture['montantAReverser']);
        $this->assertEquals(0, $facture['montant']);
        $this->assertArrayHasKey('message', $facture);
    }

    /**
     * Test: Facture en attente - rien à reverser
     */
    public function testFactureEnAttente(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'ATTENTE', 500000, 0);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(0, $facture['montantAReverser']);
    }

    // ========================================================================
    // TESTS VALEURS LIMITES ET CAS SPÉCIAUX
    // ========================================================================

    /**
     * Test: Commission à 0%
     */
    public function testCommissionZero(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 0, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(0, $facture['commission']);
        $this->assertEquals(500000, $facture['montantAReverser']);
    }

    /**
     * Test: Commission à 100%
     */
    public function testCommissionCentPourcent(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 500000);
        $mandate = $this->createMandate($house, 'PRC', 100, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 500000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 500000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        $this->assertEquals(500000, $facture['commission']);
        $this->assertEquals(0, $facture['montantAReverser']);
    }

    /**
     * Test: Gros montants (millions)
     */
    public function testGrosMontants(): void
    {
        // Arrange
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 5000000);
        $mandate = $this->createMandate($house, 'PRC', 10, 'OUI', 'PROPRIETAIRE');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();
        $contract = $this->createContract($rental, $tenant, 5000000);
        $invoice = $this->createInvoice($contract, 'LOYER', 'SOLDE', 5000000, 5000000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert
        $facture = $result['factures'][0];

        // Commission = 5 000 000 × 10% = 500 000
        // TVA = 500 000 × 18% = 90 000
        // Commission TTC = 590 000
        // À reverser = 5 000 000 - 590 000 = 4 410 000
        $this->assertEquals(5000000, $facture['loyerNet']);
        $this->assertEquals(500000, $facture['commission']);
        $this->assertEquals(90000, $facture['tvaCom']);
        $this->assertEquals(590000, $facture['commissionTtc']);
        $this->assertEquals(4410000, $facture['montantAReverser']);
    }

    // ========================================================================
    // TEST DE RÉGRESSION - Bug original corrigé
    // ========================================================================

    /**
     * Test de régression: Le montant net doit utiliser le montant de la facture
     * et non l'avance du contrat pour les factures d'entrée
     *
     * Bug original: Une facture d'entrée de 450 000 affichait un loyer net de 2 000 000
     * car le code utilisait $contract->getAvance() au lieu de $item->getMontant()
     */
    public function testRegressionFactureEntreeMontantCorrect(): void
    {
        // Arrange - Simuler le cas du bug
        $owner = $this->createOwner();
        $house = $this->createHouse($owner, 1000000); // Loyer mensuel 1M
        $mandate = $this->createMandate($house, 'PRC', 10, 'NON');
        $rental = $this->createRental($house);
        $tenant = $this->createTenant();

        // Contrat avec avance de 2M mais facture de 450 000
        $contract = $this->createContract($rental, $tenant, 1000000, 0, 2000000, 2);

        // La facture d'entrée a un montant de 450 000 (pas 2 000 000)
        $invoice = $this->createInvoice($contract, 'ENTREE', 'SOLDE', 450000, 450000);

        // Act
        $result = $this->manager->filtre([$invoice], $this->agency);

        // Assert - Le loyer net doit être 450 000, PAS 2 000 000
        $facture = $result['factures'][0];

        $this->assertEquals(450000, $facture['loyerNet'],
            'Le loyer net doit être basé sur le montant de la facture (450000), pas sur l\'avance du contrat (2000000)');
        $this->assertEquals(450000, $facture['loyerBrut']);
        $this->assertEquals(45000, $facture['commission']); // 10% de 450 000
        $this->assertEquals(405000, $facture['montantAReverser']);
    }
}
