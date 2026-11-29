<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Frontend;

use Magento\Framework\Exception\NotFoundException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

/**
 * @magentoAppArea frontend
 */
class RuleHelperTest extends TestCase
{
    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store salesblock/settings/enabled 0
     */
    public function testFindMatchFailsWhenDisabledOnStoreLevel(): void
    {
        $this->registerAlwaysMatchMatcher();
        $this->getRuleProvider()->createRule(AlwaysMatchMatcher::CODE, '*', true);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('SalesBlock is not enabled');
        $this->createRuleHelper()->findMatch();
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testFindRuleWithoutAnyRules(): void
    {
        $ruleHelper = $this->createRuleHelper();
        $this->assertEmpty($ruleHelper->getRules());

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No rules are found');
        $ruleHelper->findMatch();
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testFindRuleWithAtLeastOneRuleButNoMatch(): void
    {
        $this->getRuleProvider()->createRule('ip', '127.0.0.1', true);

        $ruleHelper = $this->createRuleHelper();
        $this->assertNotEmpty($ruleHelper->getRules());

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('No rule is applicable');
        $ruleHelper->findMatch();
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testDisabledRulesAreIgnored(): void
    {
        $this->registerAlwaysMatchMatcher();
        $this->getRuleProvider()->createRule(AlwaysMatchMatcher::CODE, '*', false);

        $ruleHelper = $this->createRuleHelper();
        $this->assertEmpty($ruleHelper->getRules());

        $this->expectException(NotFoundException::class);
        $ruleHelper->findMatch();
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testMatchingRuleIsReturnedAndLogged(): void
    {
        $this->registerAlwaysMatchMatcher();
        $rule = $this->getRuleProvider()->createRule(AlwaysMatchMatcher::CODE, '*', true);

        $messages = [];
        $debugger = $this->createMock(Debugger::class);
        $debugger->method('debug')->willReturnCallback(function (string $message) use (&$messages) {
            $messages[] = $message;
            return true;
        });
        Bootstrap::getObjectManager()->addSharedInstance($debugger, Debugger::class);

        $match = $this->createRuleHelper()->findMatch();

        $this->assertEquals($rule->getId(), $match->getRule()->getId());
        $this->assertSame('Test match', $match->getMessage());
        $this->assertContains('RuleMatch ' . $rule->getId() . ' = Test match', $messages);
    }

    private function createRuleHelper(): Rule
    {
        return Bootstrap::getObjectManager()->create(Rule::class);
    }

    private function registerAlwaysMatchMatcher(): void
    {
        Bootstrap::getObjectManager()->configure([
            MatcherList::class => [
                'arguments' => [
                    'matchers' => [
                        'test_always' => ['instance' => AlwaysMatchMatcher::class],
                    ],
                ],
            ],
        ]);
    }

    private function getRuleProvider(): RuleProvider
    {
        return Bootstrap::getObjectManager()->get(RuleProvider::class);
    }
}
