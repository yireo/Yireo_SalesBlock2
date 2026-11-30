<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\RuleMatch;

use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class RuleMatchTest extends TestCase
{
    public function testVariablesAreStrippedFromControlCharacters(): void
    {
        $match = new RuleMatch('Fallback');
        $match->setRule($this->createRule('Blocked: %email%'));
        $match->setVariables(['email' => "evil@example.org\r\nInjected"]);

        $this->assertSame('Blocked: evil@example.org Injected', $match->getMessage());
    }

    public function testFrontendLabelOfRuleWins(): void
    {
        $match = new RuleMatch('Fallback');
        $match->setRule($this->createRule('Rule label'));

        $this->assertSame('Rule label', $match->getMessage());
    }

    public function testMessageIsUsedWithoutFrontendLabel(): void
    {
        $match = new RuleMatch('Fallback %ip%');
        $match->setRule($this->createRule(''));
        $match->setVariables(['ip' => '127.0.0.1']);

        $this->assertSame('Fallback 127.0.0.1', $match->getMessage());
    }

    public function testMessageIsUsedWithoutRule(): void
    {
        $match = new RuleMatch('Fallback');

        $this->assertNull($match->getRule());
        $this->assertSame('Fallback', $match->getMessage());
    }

    public function testSetRuleReturnsMatch(): void
    {
        $match = new RuleMatch();
        $rule = $this->createRule('');

        $this->assertSame($match, $match->setRule($rule));
        $this->assertSame($rule, $match->getRule());
        $this->assertSame('', $match->getMessage());
    }

    private function createRule(string $frontendLabel): RuleInterface
    {
        $rule = $this->createMock(RuleInterface::class);
        $rule->method('getFrontendLabel')->willReturn($frontendLabel);

        return $rule;
    }
}
