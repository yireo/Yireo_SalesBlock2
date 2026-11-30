<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Plugin;

use PHPUnit\Framework\Attributes\DataProvider;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Phrase;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Exception\RuleMatchedException;
use Yireo\SalesBlock2\Exception\RuleMatchedExceptionFactory;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Plugin\PreventAddToQuote;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class PreventAddToQuoteTest extends TestCase
{
    public function testArgumentsArePassedWithoutMatch(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No match')));

        $factory = $this->createMock(RuleMatchedExceptionFactory::class);
        $factory->expects($this->never())->method('create');

        $product = $this->createMock(Product::class);
        $plugin = new PreventAddToQuote($ruleHelper, $factory);

        $this->assertSame(
            [$product, 'request', 'lite'],
            $plugin->beforeAddProduct($this->createMock(Quote::class), $product, 'request', 'lite')
        );
    }

    #[DataProvider('getMatchMessages')]
    public function testMatchThrowsExceptionWithMessage(string $matchMessage, string $expectedMessage): void
    {
        $match = $this->createMock(RuleMatch::class);
        $match->method('getMessage')->willReturn($matchMessage);

        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn($match);

        $exception = new RuleMatchedException(new Phrase('%1', [$expectedMessage]));
        $factory = $this->createMock(RuleMatchedExceptionFactory::class);
        $factory->expects($this->once())->method('create')->with($expectedMessage)->willReturn($exception);

        $plugin = new PreventAddToQuote($ruleHelper, $factory);

        $this->expectExceptionObject($exception);
        $plugin->beforeAddProduct($this->createMock(Quote::class), $this->createMock(Product::class));
    }

    public static function getMatchMessages(): array
    {
        return [
            ['Blocked by rule', 'Blocked by rule'],
            ['', 'You are not allowed to purchase any products'],
        ];
    }
}
