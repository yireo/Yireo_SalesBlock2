<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Observer;

use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Utils\DestroyQuote;

/**
 * Redirect matching visitors from the checkout page to the cart, for any controller handling checkout_index_index
 */
class RedirectCheckoutToCart implements ObserverInterface
{
    public function __construct(
        private readonly RuleHelper $ruleHelper,
        private readonly ManagerInterface $messageManager,
        private readonly DestroyQuote $destroyQuote,
        private readonly ActionFlag $actionFlag,
        private readonly ResponseInterface $response,
        private readonly UrlInterface $url,
        private readonly Debugger $debugger
    ) {
    }

    public function execute(Observer $observer)
    {
        try {
            $match = $this->ruleHelper->findMatch();
        } catch (NotFoundException $exception) {
            $this->debugger->debug('Observer "' . $observer->getEvent()->getName() . '": No match found');
            return;
        }

        $this->messageManager->addWarningMessage($match->getMessage());
        $this->destroyQuote->destroy();

        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        if ($this->response instanceof HttpResponse) {
            $this->response->setRedirect($this->url->getUrl('checkout/cart'));
        }
    }
}
