<?php
declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Helper\Bootstrap;

use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Repository\RuleRepository;

/**
 * Class RepositoryTest
 * @package Yireo\SalesBlock2\Test\Integration
 */
class RepositoryTest extends TestCase
{
    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * @var RuleRepositoryInterface
     */
    private $repository;

    /**
     * Setup
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->objectManager = Bootstrap::getObjectManager();
        $this->repository = $this->objectManager->get(RuleRepositoryInterface::class);
    }

    /**
     * Test if the repository returns multiple items
     *
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     */
    public function testIfRepositoryReturnsMultipleItems()
    {
        $this->assertInstanceOf(RuleRepository::class, $this->repository);
        $items = $this->repository->getAll();
        $this->assertEmpty($items);

        $this->createRule('John Doe', 1);
        $this->createRule('Jane Doe', 1);
        $rules = $this->repository->getAll();
        $this->assertCount(2, $rules);
    }

    /**
     * Test if the repository loads, saves and deletes properly
     *
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     */
    public function testIfRepositoryLoadsAndSavesAndDeletes()
    {
        $rule = $this->createRule('Foobar', 1);
        $this->assertNotEmpty($rule->getId());
        $this->assertTrue($rule->getId() > 0);
        $newRule = $this->repository->getById((int)$rule->getId());
        $this->assertSame($rule->getId(), $newRule->getId());

        $this->assertSame('Foobar', $newRule->getLabel());
        $this->assertSame(1, $newRule->getStatus());

        $newRule->setLabel('Faabor');
        $newRule->setStatus(0);
        $this->repository->save($newRule);

        $newestRule = $this->repository->getById((int)$rule->getId());
        $this->assertSame('Faabor', $newestRule->getLabel());
        $this->assertSame(0, $newestRule->getStatus());

        $this->repository->delete($newestRule);
        $items = $this->repository->getAll();
        $this->assertEmpty($items);
    }

    /**
     * Test if the repository returns multiple items
     *
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     */
    public function testIfRepositoryReturnsZeroItems()
    {
        $this->assertInstanceOf(RuleRepository::class, $this->repository);
        $items = $this->repository->getAll();
        $this->assertEmpty($items);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testUnknownIdThrowsException(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->repository->getById(999999);
    }

    public function testEmptyIdThrowsException(): void
    {
        $this->expectException(InputException::class);
        $this->repository->get(0);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testDeleteById(): void
    {
        $rule = $this->createRule('Delete me', 1);
        $this->assertTrue($this->repository->deleteById((int)$rule->getId()));

        $this->expectException(NoSuchEntityException::class);
        $this->objectManager->create(RuleRepositoryInterface::class)->getById((int)$rule->getId());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testGetListFiltersByStatus(): void
    {
        $this->createRule('Enabled', 1);
        $this->createRule('Disabled', 0);

        $searchCriteria = $this->repository->getSearchCriteriaBuilder()->addFilter('status', 1)->create();
        $searchResults = $this->repository->getList($searchCriteria);

        $this->assertSame(1, $searchResults->getTotalCount());
        $this->assertSame(['Enabled'], array_values(array_map(
            fn (RuleInterface $rule) => $rule->getLabel(),
            $searchResults->getItems()
        )));
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testConditionsAndFrontendFieldsAreStored(): void
    {
        $rule = $this->repository->create();
        $rule->setLabel('Stored');
        $rule->setStatus(1);
        $rule->setConditions('[{"name":"ip","value":"127.0.0.1"}]');
        $rule->setFrontendLabel('Blocked');
        $rule->setFrontendText('Please contact us');
        $this->repository->save($rule);

        $loadedRule = $this->objectManager->create(RuleRepositoryInterface::class)->getById((int)$rule->getId());
        $this->assertSame([['name' => 'ip', 'value' => '127.0.0.1']], $loadedRule->getConditions());
        $this->assertSame('Blocked', $loadedRule->getFrontendLabel());
        $this->assertSame('Please contact us', $loadedRule->getFrontendText());
    }

    /**
     * @param string $label
     * @param int $status
     * @return RuleInterface
     */
    private function createRule(string $label, int $status): RuleInterface
    {
        $rule = $this->repository->getEmpty();
        $rule->setLabel($label);
        $rule->setStatus($status);
        $this->repository->save($rule);
        return $rule;
    }
}
