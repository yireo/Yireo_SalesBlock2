<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Ui;

use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Ui\Component\Listing\Column\Rule\Status\Options;

class StatusOptionsTest extends TestCase
{
    public function testToOptionArray(): void
    {
        $options = (new Options($this->createMock(RuleRepositoryInterface::class)))->toOptionArray();

        $this->assertCount(2, $options);
        $this->assertSame(0, $options[0]['value']);
        $this->assertSame('Disabled', (string)$options[0]['label']);
        $this->assertSame(1, $options[1]['value']);
        $this->assertSame('Enabled', (string)$options[1]['label']);
    }
}
