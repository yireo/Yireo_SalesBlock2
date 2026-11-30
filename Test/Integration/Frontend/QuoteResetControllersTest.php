<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Frontend;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Message\MessageInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoDataFixture Magento/Checkout/_files/quote_with_simple_product_saved.php
 * @magentoConfigFixture current_store salesblock/settings/enabled 1
 */
class QuoteResetControllersTest extends AbstractController
{
    /**
     * @magentoConfigFixture current_store salesblock/settings/destroy_cart 1
     */
    public function testCartPageDestroysQuoteOfMatchingVisitor(): void
    {
        $this->prepareQuote(true);
        $this->dispatch('checkout/cart/index');

        $this->assertSessionMessages($this->equalTo(['Test match']), MessageInterface::TYPE_WARNING);
        $this->assertEmpty($this->getFixtureQuote()->getAllVisibleItems());
    }

    /**
     * @magentoConfigFixture current_store salesblock/settings/destroy_cart 0
     */
    public function testCartPageKeepsQuoteWhenDestroyCartIsDisabled(): void
    {
        $this->prepareQuote(true);
        $this->dispatch('checkout/cart/index');

        $this->assertSame(1, substr_count($this->getResponse()->getBody(), 'Test match'));
        $this->assertNotEmpty($this->getFixtureQuote()->getAllVisibleItems());
    }

    public function testCartPageWithoutMatchShowsNoWarning(): void
    {
        $this->prepareQuote(false);
        $this->dispatch('checkout/cart/index');

        $this->assertStringNotContainsString('Test match', $this->getResponse()->getBody());
        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_WARNING);
        $this->assertNotEmpty($this->getFixtureQuote()->getAllVisibleItems());
    }

    public function testCheckoutRedirectsMatchingVisitorToCart(): void
    {
        $this->prepareQuote(true);
        $this->dispatch('checkout/index/index');

        $this->assertRedirect($this->stringContains('checkout/cart'));
        $this->assertSessionMessages($this->equalTo(['Test match']), MessageInterface::TYPE_WARNING);
    }

    private function prepareQuote(bool $withMatchingRule): void
    {
        $this->_objectManager->configure([
            MatcherList::class => [
                'arguments' => [
                    'matchers' => [
                        'test_always' => ['instance' => AlwaysMatchMatcher::class],
                    ],
                ],
            ],
        ]);

        $quote = $this->getFixtureQuote();
        $this->assertNotEmpty($quote->getAllVisibleItems());
        $this->_objectManager->get(CheckoutSession::class)->setQuoteId($quote->getId());

        if ($withMatchingRule) {
            $this->_objectManager->get(RuleProvider::class)->createRule(AlwaysMatchMatcher::CODE, '*', true);
        }
    }

    private function getFixtureQuote(): Quote
    {
        $quote = $this->_objectManager->get(QuoteFactory::class)->create();
        $this->_objectManager->get(QuoteResource::class)
            ->load($quote, 'test_order_with_simple_product_without_address', 'reserved_order_id');

        return $quote;
    }
}
