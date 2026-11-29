<?php
/**
 * Yireo SalesBlock2 for Magento
 *
 * @package     Yireo_SalesBlock2
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2017 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

declare(strict_types=1);

namespace Yireo\SalesBlock2\Configuration;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Configuration
{
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function enabled(): bool
    {
        return $this->getFlag('salesblock/settings/enabled');
    }

    public function isLogging(): bool
    {
        return $this->getFlag('salesblock/settings/logging');
    }

    public function destroyCart(): bool
    {
        return $this->getFlag('salesblock/settings/destroy_cart');
    }

    private function getFlag(string $path): bool
    {
        return (bool)$this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE);
    }
}
