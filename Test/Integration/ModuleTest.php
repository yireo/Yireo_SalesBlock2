<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration;

use Magento\Framework\Module\ModuleListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    public function testModuleIsEnabled(): void
    {
        $moduleList = Bootstrap::getObjectManager()->get(ModuleListInterface::class);
        $this->assertTrue($moduleList->has('Yireo_SalesBlock2'));
    }
}
