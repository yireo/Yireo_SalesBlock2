<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Exception;

use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Exception\RuleMatchedException;
use Yireo\SalesBlock2\Exception\RuleMatchedExceptionFactory;

class RuleMatchedExceptionFactoryTest extends TestCase
{
    public function testCreatePassesMessageAsPhraseArgument(): void
    {
        $exception = new RuleMatchedException(new Phrase('Blocked'));
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->once())
            ->method('create')
            ->with(RuleMatchedException::class, $this->callback(function (array $data) {
                return $data['phrase'] instanceof Phrase
                    && $data['phrase']->getText() === '%1'
                    && $data['phrase']->getArguments() === ['Blocked %1 100%']
                    && (string)$data['phrase'] === 'Blocked %1 100%';
            }))
            ->willReturn($exception);

        $this->assertSame($exception, (new RuleMatchedExceptionFactory($objectManager))->create('Blocked %1 100%'));
    }
}
