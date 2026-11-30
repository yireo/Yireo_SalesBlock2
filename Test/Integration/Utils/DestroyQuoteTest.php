<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Utils;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Utils\DestroyQuote;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoDataFixture Magento/Checkout/_files/quote_with_simple_product_saved.php
 */
class DestroyQuoteTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store salesblock/settings/destroy_cart 0
     */
    public function testQuoteIsKeptWhenDisabled(): void
    {
        $destroyQuote = $this->createDestroyQuote();

        $this->assertFalse($destroyQuote->destroy());
        $this->assertNotEmpty($this->loadQuote()->getAllVisibleItems());
    }

    /**
     * @magentoConfigFixture current_store salesblock/settings/destroy_cart 1
     */
    public function testQuoteIsEmptiedWhenEnabled(): void
    {
        $destroyQuote = $this->createDestroyQuote();

        $this->assertTrue($destroyQuote->destroy());
        $this->assertFalse($destroyQuote->isRunning());
        $this->assertEmpty($this->loadQuote()->getAllVisibleItems());
    }

    private function createDestroyQuote(): DestroyQuote
    {
        $quote = $this->loadQuote();
        $this->assertNotEmpty($quote->getAllVisibleItems());
        Bootstrap::getObjectManager()->get(CheckoutSession::class)->setQuoteId($quote->getId());

        return Bootstrap::getObjectManager()->create(DestroyQuote::class);
    }

    private function loadQuote(): Quote
    {
        $quote = Bootstrap::getObjectManager()->get(QuoteFactory::class)->create();
        Bootstrap::getObjectManager()->get(QuoteResource::class)
            ->load($quote, 'test_order_with_simple_product_without_address', 'reserved_order_id');

        return $quote;
    }
}
