<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Observer;

use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class PreventSubmitTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testSubmitIsBlockedByMatchingRule(): void
    {
        $this->createMatchingRule();

        try {
            $this->dispatchSubmit();
            $this->fail('Expected the submit to be blocked');
        } catch (LocalizedException $exception) {
            $this->assertSame('Test match', $exception->getMessage());
        }

        $messages = Bootstrap::getObjectManager()->get(MessageManager::class)->getMessages();
        $this->assertSame(1, $messages->getCount());
    }

    /**
     * @magentoConfigFixture current_store salesblock/settings/enabled 0
     */
    public function testSubmitIsAllowedWhenModuleIsDisabled(): void
    {
        $this->createMatchingRule();
        $this->dispatchSubmit();

        $messages = Bootstrap::getObjectManager()->get(MessageManager::class)->getMessages();
        $this->assertSame(0, $messages->getCount());
    }

    private function createMatchingRule(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->configure([
            MatcherList::class => [
                'arguments' => [
                    'matchers' => [
                        'test_always' => ['instance' => AlwaysMatchMatcher::class],
                    ],
                ],
            ],
        ]);

        $objectManager->get(RuleProvider::class)->createRule(AlwaysMatchMatcher::CODE, '*', true);
    }

    private function dispatchSubmit(): void
    {
        $quote = Bootstrap::getObjectManager()->create(Quote::class);
        Bootstrap::getObjectManager()->get(EventManager::class)
            ->dispatch('checkout_submit_before', ['quote' => $quote]);
    }
}
