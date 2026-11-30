<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Observer;

use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Observer\MatchRule;
use Yireo\SalesBlock2\Observer\PreventSaveOrder;
use Yireo\SalesBlock2\Observer\PreventSubmit;

class EventConfigTest extends TestCase
{
    #[DataProvider('getObservers')]
    public function testObserverIsRegistered(string $eventName, string $observerName, string $instance): void
    {
        $observers = Bootstrap::getObjectManager()->get(EventConfig::class)->getObservers($eventName);

        $this->assertArrayHasKey($observerName, $observers);
        $this->assertSame($instance, $observers[$observerName]['instance']);
    }

    public static function getObservers(): array
    {
        return [
            ['salesblock_rule_match_after', 'yireo_salesblock2_rule_match_log', MatchRule::class],
            ['sales_order_save_before', 'yireo_salesblock2_prevent_save', PreventSaveOrder::class],
            ['checkout_submit_before', 'yireo_salesblock2_prevent_submit', PreventSubmit::class],
        ];
    }
}
