<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ValidateControllerTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_SalesBlock2::rules';
        $this->uri = 'backend/salesblock/rule/validate';
        $this->httpMethod = HttpRequest::METHOD_POST;
    }

    public function testValidInputHasNoErrors(): void
    {
        $response = $this->validate(['label' => 'Valid', 'conditions' => '']);

        $this->assertEmpty($response['error']);
        $this->assertSame([], $response['messages']);
    }

    public function testInvalidInputReturnsMessages(): void
    {
        $response = $this->validate(['label' => '', 'conditions' => '[{"name":"unknown_matcher","value":"x"}]']);

        $this->assertTrue($response['error']);
        $this->assertSame(
            ['Label can not be empty', 'Unknown matcher "unknown_matcher"'],
            $response['messages']
        );
    }

    private function validate(array $data): array
    {
        $data['form_key'] = $this->_objectManager->get(FormKey::class)->getFormKey();
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue($data);
        $this->dispatch($this->uri);

        return json_decode($this->getResponse()->getBody(), true);
    }
}
