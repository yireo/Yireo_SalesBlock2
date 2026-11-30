<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Helper;

use PHPUnit\Framework\Attributes\DataProvider;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NotFoundException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\MatcherInterface;
use Yireo\SalesBlock2\Configuration\Configuration;
use Yireo\SalesBlock2\Exception\NoMatchException;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Model\Rule\Service as RuleService;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class RuleTest extends TestCase
{
    private ManagerInterface&MockObject $eventManager;

    protected function setUp(): void
    {
        $this->eventManager = $this->createMock(ManagerInterface::class);
    }

    public function testFindMatchFailsWhenDisabled(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('SalesBlock is not enabled');
        $this->createHelper([$this->createRule([['name' => 'yes', 'value' => 'x']])], false)->findMatch();
    }

    public function testFindMatchFailsWithoutRules(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No rules are found');
        $this->createHelper([])->findMatch();
    }

    public function testFirstMatchingRuleWins(): void
    {
        $nonMatchingRule = $this->createRule([['name' => 'no', 'value' => 'x']]);
        $matchingRule = $this->createRule([['name' => 'yes', 'value' => 'first']]);
        $otherMatchingRule = $this->createRule([['name' => 'yes', 'value' => 'second']]);

        $this->eventManager->expects($this->once())
            ->method('dispatch')
            ->with('salesblock_rule_match_after', $this->callback(function (array $arguments) use ($matchingRule) {
                return $arguments['match'] instanceof RuleMatch && $arguments['match']->getRule() === $matchingRule;
            }));

        $match = $this->createHelper([$nonMatchingRule, $matchingRule, $otherMatchingRule])->findMatch();
        $this->assertSame($matchingRule, $match->getRule());
        $this->assertSame('Matched first', $match->getMessage());
    }

    public function testAllConditionsNeedToMatch(): void
    {
        $rules = [
            $this->createRule([['name' => 'yes', 'value' => 'a'], ['name' => 'no', 'value' => 'b']]),
            $this->createRule([['name' => 'no', 'value' => 'c'], ['name' => 'yes', 'value' => 'd']]),
        ];

        $this->eventManager->expects($this->never())->method('dispatch');
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No rule is applicable');
        $this->createHelper($rules)->findMatch();
    }

    public function testRuleWithAllConditionsMatchingReturnsFirstMatch(): void
    {
        $rule = $this->createRule([['name' => 'yes', 'value' => 'a'], ['name' => 'yes', 'value' => 'b']]);

        $match = $this->createHelper([$rule])->findMatch();
        $this->assertSame($rule, $match->getRule());
        $this->assertSame('Matched a', $match->getMessage());
    }

    #[DataProvider('getInvalidConditions')]
    public function testInvalidConditionsNeverMatch(array $conditions): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No rule is applicable');
        $this->createHelper([$this->createRule($conditions)])->findMatch();
    }

    public static function getInvalidConditions(): array
    {
        return [
            [[]],
            [[['name' => 'yes']]],
            [[['value' => 'x']]],
            [[['name' => 'yes', 'value' => ['x']]]],
            [[['name' => ['yes'], 'value' => 'x']]],
            [[['name' => 'unknown', 'value' => 'x']]],
            [[['name' => 'yes', 'value' => 'x'], ['name' => 'unknown', 'value' => 'x']]],
        ];
    }

    public function testGetRulesReturnsRulesOfService(): void
    {
        $rule = $this->createRule([]);
        $this->assertSame([$rule], $this->createHelper([$rule])->getRules());
    }

    private function createHelper(array $rules, bool $enabled = true): RuleHelper
    {
        $configuration = $this->createMock(Configuration::class);
        $configuration->method('enabled')->willReturn($enabled);

        $ruleService = $this->createMock(RuleService::class);
        $ruleService->method('getRules')->willReturn($rules);

        $matcherList = new MatcherList([$this->createMatcher('yes', true), $this->createMatcher('no', false)]);

        return new RuleHelper($matcherList, $configuration, $ruleService, $this->eventManager);
    }

    private function createMatcher(string $code, bool $matches): MatcherInterface
    {
        $matcher = $this->createMock(MatcherInterface::class);
        $matcher->method('getCode')->willReturn($code);
        $matcher->method('match')->willReturnCallback(function (string $value) use ($matches) {
            if (!$matches) {
                throw new NoMatchException(__('No match found'));
            }

            return new RuleMatch('Matched ' . $value);
        });

        return $matcher;
    }

    private function createRule(array $conditions): RuleInterface
    {
        $rule = $this->createMock(RuleInterface::class);
        $rule->method('getConditions')->willReturn($conditions);
        $rule->method('getFrontendLabel')->willReturn('');

        return $rule;
    }
}
