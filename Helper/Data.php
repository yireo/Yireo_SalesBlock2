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

namespace Yireo\SalesBlock2\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

/**
 * Class Data
 *
 * @package Yireo\SalesBlock2\Helper
 * @todo: Remove this helper
 */
class Data extends AbstractHelper
{
    /**
     * Determine whether the current request is AJAX
     *
     * @return bool
     */
    public function isAjax(): bool
    {
        /** @var \Magento\Framework\App\RequestInterface $request */
        $request = $this->_request;
        if ($request->isAjax()) {
            return true;
        }

        return false;
    }

    /**
     * Convert a string into an array
     *
     * @param string $string
     * @return array
     */
    public function stringToArray(string $string): array
    {
        $data = preg_split("/(\n|,|;|\|)/", $string);
        $newData = [];

        foreach ($data as $value) {
            $value = trim($value, " \f\n\r\t\v\x00");
            if (!empty($value)) {
                $newData[] = $value;
            }
        }

        return $newData;
    }
}
