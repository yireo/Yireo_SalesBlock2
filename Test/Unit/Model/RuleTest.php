<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Model\Rule;

class RuleTest extends TestCase
{
    #[DataProvider('getMalformedConditions')]
    public function testMalformedConditionsReturnEmptyArray(string $conditions): void
    {
        $this->assertSame([], $this->createRule($conditions)->getConditions());
    }

    public static function getMalformedConditions(): array
    {
        return [[''], ['{broken'], ['"string"'], ['42'], ['null']];
    }

    public function testNonArrayConditionsAreSkipped(): void
    {
        $rule = $this->createRule('[{"name":"email","value":"a@b.c"},"foo",3]');
        $this->assertSame([['name' => 'email', 'value' => 'a@b.c']], $rule->getConditions());
    }

    public function testLabelsAreStrippedFromTagsAndTrimmed(): void
    {
        $rule = $this->createRule('[]');
        $rule->setLabel(" <b>Label</b>\n");
        $rule->setFrontendLabel("\t<script>Frontend</script> label ");
        $rule->setFrontendText(" <p>Text</p>\x00");

        $this->assertSame('Label', $rule->getLabel());
        $this->assertSame('Frontend label', $rule->getFrontendLabel());
        $this->assertSame('<p>Text</p>', $rule->getFrontendText());
    }

    #[DataProvider('getStatuses')]
    public function testStatusIsZeroOrOne(int $status, int $expected): void
    {
        $rule = $this->createRule('[]');
        $rule->setStatus($status);
        $this->assertSame($expected, $rule->getStatus());
    }

    public static function getStatuses(): array
    {
        return [[0, 0], [1, 1], [2, 1], [-1, 1]];
    }

    public function testConditionsAreStoredAsString(): void
    {
        $rule = $this->createRule('');
        $rule->setConditions('[{"name":"ip","value":"127.0.0.1"}]');
        $this->assertSame([['name' => 'ip', 'value' => '127.0.0.1']], $rule->getConditions());
    }

    public function testEmptyRuleReturnsEmptyValues(): void
    {
        $rule = $this->createRule('');
        $this->assertSame('', $rule->getLabel());
        $this->assertSame('', $rule->getFrontendLabel());
        $this->assertSame('', $rule->getFrontendText());
        $this->assertSame(0, $rule->getStatus());
    }

    private function createRule(string $conditions): Rule
    {
        $rule = $this->getMockBuilder(Rule::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $rule->setData('conditions', $conditions);
        return $rule;
    }
}
