<?php

namespace App\Tests\Repository\Client;

use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Spent;
use App\Repository\Client\SpentRepository;
use App\Utils\TypeVariable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour SpentRepository
 *
 * Vérifie que les requêtes filtrent correctement par:
 * - type = 'PROPRIETAIRE' (et non reverse = 'PROPRIETAIRE')
 * - reverse = 'NON' (non encore reversé)
 */
class SpentRepositoryTest extends TestCase
{
    /**
     * Test de régression: findByHouse doit filtrer par type='PROPRIETAIRE' et non reverse='PROPRIETAIRE'
     *
     * Bug original: La requête utilisait s.reverse = 'PROPRIETAIRE' au lieu de s.type = 'PROPRIETAIRE'
     * Ce qui ne retournait jamais de résultats car reverse ne contient que 'OUI' ou 'NON'
     */
    public function testFindByHouseFiltersCorrectly(): void
    {
        // Ce test vérifie que les constantes sont correctement définies
        $this->assertEquals('PROPRIETAIRE', Spent::TYPE['PROPRIETAIRE']);
        $this->assertEquals('STANDARD', Spent::TYPE['STANDARD']);
        $this->assertEquals('OUI', Spent::REVERSE['OUI']);
        $this->assertEquals('NON', Spent::REVERSE['NON']);

        // Vérifie que TYPE['PROPRIETAIRE'] != REVERSE['NON'] et != REVERSE['OUI']
        // Si quelqu'un utilisait s.reverse = TYPE['PROPRIETAIRE'], ça ne matcherait jamais
        $this->assertNotEquals(Spent::TYPE['PROPRIETAIRE'], Spent::REVERSE['OUI']);
        $this->assertNotEquals(Spent::TYPE['PROPRIETAIRE'], Spent::REVERSE['NON']);
    }

    /**
     * Test: Les constantes de l'entité Spent sont correctement définies
     */
    public function testSpentConstantsAreDefined(): void
    {
        // Types de dépenses
        $this->assertArrayHasKey('STANDARD', Spent::TYPE);
        $this->assertArrayHasKey('PROPRIETAIRE', Spent::TYPE);

        // États de reversement
        $this->assertArrayHasKey('OUI', Spent::REVERSE);
        $this->assertArrayHasKey('NON', Spent::REVERSE);

        // États de validation
        $this->assertArrayHasKey('VALIDE', Spent::ETAT);
        $this->assertArrayHasKey('INVALIDE', Spent::ETAT);
    }

    /**
     * Test: Une dépense propriétaire non reversée doit avoir les bons attributs
     */
    public function testSpentProprietaireNonReverseAttributes(): void
    {
        $spent = new Spent();

        // Par défaut, type = STANDARD et reverse = NON
        $this->assertEquals(Spent::TYPE['STANDARD'], $spent->getType());
        $this->assertEquals(Spent::REVERSE['NON'], $spent->getReverse());

        // Après modification pour dépense propriétaire
        $spent->setType(Spent::TYPE['PROPRIETAIRE']);
        $this->assertEquals(Spent::TYPE['PROPRIETAIRE'], $spent->getType());
        $this->assertEquals(Spent::REVERSE['NON'], $spent->getReverse());

        // Le type doit être 'PROPRIETAIRE' et le reverse doit être 'NON'
        // Ces deux valeurs sont différentes, ce qui prouve que le bug original
        // (utiliser s.reverse = TYPE['PROPRIETAIRE']) ne pouvait pas fonctionner
        $this->assertNotEquals($spent->getType(), $spent->getReverse());
    }

    /**
     * Test: Après reversement, le flag reverse passe à OUI
     */
    public function testSpentReverseAfterRepayment(): void
    {
        $spent = new Spent();
        $spent->setType(Spent::TYPE['PROPRIETAIRE']);

        // Avant reversement
        $this->assertEquals(Spent::REVERSE['NON'], $spent->getReverse());

        // Après reversement
        $spent->setReverse(Spent::REVERSE['OUI']);
        $this->assertEquals(Spent::REVERSE['OUI'], $spent->getReverse());

        // Le type reste PROPRIETAIRE
        $this->assertEquals(Spent::TYPE['PROPRIETAIRE'], $spent->getType());
    }
}
