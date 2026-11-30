<?php declare(strict_types=1);
/**
 * Yireo SalesBlock2 for Magento
 *
 * @package     Yireo_SalesBlock2
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2017 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2\Plugin;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Framework\Exception\NotFoundException;
use Magento\Quote\Model\Quote;
use Yireo\SalesBlock2\Exception\RuleMatchedException;
use Yireo\SalesBlock2\Exception\RuleMatchedExceptionFactory;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class PreventAddToQuote
{
    public function __construct(
        private readonly RuleHelper $ruleHelper,
        private readonly RuleMatchedExceptionFactory $ruleMatchedExceptionFactory
    ) {
    }

    /**
     * @param Quote $subject
     * @param Product $product
     * @param mixed $request
     * @param string $processMode
     * @return array
     * @throws RuleMatchedException
     */
    public function beforeAddProduct(
        Quote $subject,
        Product $product,
        $request = null,
        $processMode = AbstractType::PROCESS_MODE_FULL
    ) {
        try {
            $match = $this->ruleHelper->findMatch();
        } catch (NotFoundException $exception) {
            return [$product, $request, $processMode];
        }

        throw $this->getException($match);
    }

    private function getException(RuleMatch $match): RuleMatchedException
    {
        $message = $match->getMessage();
        if (empty($message)) {
            $message = (string)__('You are not allowed to purchase any products');
        }

        return $this->ruleMatchedExceptionFactory->create($message);
    }
}
