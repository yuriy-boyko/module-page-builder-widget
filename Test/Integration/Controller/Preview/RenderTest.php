<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Integration\Controller\Preview;

use Laminas\Http\Headers;
use MageOS\PageBuilderWidget\Model\Preview\RequestSigner;
use MageOS\PageBuilderWidget\Model\Preview\ResponseParser;
use Magento\Cms\Api\Data\BlockInterface;
use Magento\Cms\Test\Fixture\Block as BlockFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The storefront route that renders the stage previews: it renders signed requests only.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 */
class RenderTest extends AbstractController
{
    private const URI = 'pagebuilderwidget/preview/render';

    /**
     * Test a request signed by the admin is rendered as a storefront page with the widgets
     */
    #[DataFixture(BlockFixture::class, ['content' => '<p>Preview of the fixture block</p>'], 'block')]
    public function testASignedRequestRendersTheWidgets(): void
    {
        $body = $this->body($this->blockDirective());
        $this->post($body, $this->signer()->sign($body));

        $this->assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $preview = $this->get(ResponseParser::class)->parse(
            (string)$this->httpResponse()->getBody(),
            (string)json_decode($body, true)['nonce']
        );
        $this->assertStringContainsString('Preview of the fixture block', $preview['items']['w1']['html']);
        $this->assertFalse($preview['items']['w1']['error']);
    }

    /**
     * Test a request without a signature is refused
     */
    #[DataFixture(BlockFixture::class, ['content' => '<p>Preview of the fixture block</p>'], 'block')]
    public function testAnUnsignedRequestIsRefused(): void
    {
        $this->post($this->body($this->blockDirective()), '');

        $this->assertSame(403, $this->httpResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString('Preview of the fixture block', (string)$this->httpResponse()->getBody());
    }

    /**
     * Test a signed request whose body was changed is refused
     */
    #[DataFixture(BlockFixture::class, ['content' => '<p>Preview of the fixture block</p>'], 'block')]
    public function testAChangedRequestIsRefused(): void
    {
        $body = $this->body($this->blockDirective());
        $signature = $this->signer()->sign($body);

        $this->post(str_replace('"store_id":1', '"store_id":0', $body), $signature);

        $this->assertSame(403, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * Test a signed request with something other than a widget directive is refused
     */
    public function testOnlyWidgetDirectivesAreRendered(): void
    {
        $body = $this->body('{{config path="web/secure/base_url"}}');
        $this->post($body, $this->signer()->sign($body));

        $this->assertSame(403, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * The directive of the CMS Static Block widget for the fixture block
     */
    private function blockDirective(): string
    {
        $block = DataFixtureStorageManager::getStorage()->get('block');
        $this->assertInstanceOf(BlockInterface::class, $block);

        return '{{widget type="Magento\Cms\Block\Widget\Block" template="widget/static_block/default.phtml"'
            . ' block_id="' . (int)$block->getId() . '"}}';
    }

    /**
     * A preview batch as the admin creates it
     *
     * @param string $directive
     */
    private function body(string $directive): string
    {
        return $this->signer()->createBody(['store_id' => 1, 'theme_id' => 0, 'items' => ['w1' => $directive]]);
    }

    /**
     * Posts a batch to the storefront route
     *
     * @param string $body
     * @param string $signature
     */
    private function post(string $body, string $signature): void
    {
        $request = $this->httpRequest();
        $request->setMethod('POST');
        $request->setContent($body);
        if ($signature !== '') {
            $headers = $request->getHeaders();
            $this->assertInstanceOf(Headers::class, $headers);
            $headers->addHeaderLine(RequestSigner::HEADER, $signature);
        }
        $this->dispatch(self::URI);
    }

    /**
     * Request signer
     */
    private function signer(): RequestSigner
    {
        return $this->get(RequestSigner::class);
    }

    /**
     * The HTTP request of the test
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        $this->assertInstanceOf(HttpRequest::class, $request);

        return $request;
    }

    /**
     * The HTTP response of the test
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    /**
     * An object of the application
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function get(string $class): object
    {
        $object = $this->_objectManager->get($class);
        if (!$object instanceof $class) {
            $this->fail($class . ' is not available');
        }

        return $object;
    }
}
