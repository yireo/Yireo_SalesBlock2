<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Model\Rule;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteria;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Model\Rule\Service;

class ServiceTest extends TestCase
{
    public function testOnlyActiveRulesAreRequested(): void
    {
        $searchCriteria = $this->createMock(SearchCriteria::class);
        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->expects($this->once())
            ->method('addFilter')
            ->with($this->callback(function (Filter $filter) {
                return $filter->getField() === 'status'
                    && $filter->getConditionType() === 'eq'
                    && $filter->getValue() === 1;
            }));
        $searchCriteriaBuilder->method('create')->willReturn($searchCriteria);

        $rule = $this->createMock(RuleInterface::class);
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->once())
            ->method('getItems')
            ->with($searchCriteria)
            ->willReturn([$rule]);

        $this->assertSame([$rule], (new Service($ruleRepository, $searchCriteriaBuilder))->getRules());
    }

    public function testRulesAreCached(): void
    {
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->once())->method('getItems')->willReturn([]);

        $service = $this->createService($ruleRepository);
        $this->assertSame([], $service->getRules());
        $this->assertSame([], $service->getRules());
    }

    public function testResetReloadsRules(): void
    {
        $first = $this->createMock(RuleInterface::class);
        $second = $this->createMock(RuleInterface::class);
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->exactly(2))
            ->method('getItems')
            ->willReturnOnConsecutiveCalls([$first], [$first, $second]);

        $service = $this->createService($ruleRepository);
        $this->assertSame([$first], $service->getRules());
        $this->assertSame($service, $service->reset());
        $this->assertSame([$first, $second], $service->getRules());
    }

    public function testAddRuleAddsToLoadedRules(): void
    {
        $first = $this->createMock(RuleInterface::class);
        $second = $this->createMock(RuleInterface::class);
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->method('getItems')->willReturn([$first]);

        $service = $this->createService($ruleRepository);
        $service->getRules();
        $service->addRule($second);
        $this->assertSame([$first, $second], $service->getRules());
    }

    private function createService(RuleRepositoryInterface $ruleRepository): Service
    {
        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));

        return new Service($ruleRepository, $searchCriteriaBuilder);
    }
}
