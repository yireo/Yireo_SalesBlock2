<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Configuration\Configuration;

class ConfigurationTest extends TestCase
{
    #[DataProvider('getFlags')]
    public function testFlagIsReadFromStoreScope(string $method, string $path): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->exactly(2))
            ->method('getValue')
            ->with($path, ScopeInterface::SCOPE_STORE)
            ->willReturnOnConsecutiveCalls('1', '0');

        $configuration = new Configuration($scopeConfig);
        $this->assertTrue($configuration->$method());
        $this->assertFalse($configuration->$method());
    }

    public static function getFlags(): array
    {
        return [
            ['enabled', 'salesblock/settings/enabled'],
            ['isLogging', 'salesblock/settings/logging'],
            ['destroyCart', 'salesblock/settings/destroy_cart'],
        ];
    }

    public function testMissingValueIsFalse(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $this->assertFalse((new Configuration($scopeConfig))->enabled());
    }
}
