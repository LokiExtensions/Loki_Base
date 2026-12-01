<?php declare(strict_types=1);

namespace Loki\Base\Test\Integration;

use Loki\Base\Util\Block\TransferableAncestorBlockProperties;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Element\Message\MessageConfigurationsPool;
use Magento\Framework\View\Element\Message\Renderer\BlockRenderer;
use Magento\Framework\View\Element\Message\Renderer\RenderersPool;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class DiConfigurationTest extends TestCase
{
    public function testLokiComponentExceptionMessageConfiguration(): void
    {
        $pool = ObjectManager::getInstance()->create(MessageConfigurationsPool::class);
        $configuration = $pool->getMessageConfiguration('lokiComponentException');

        $this->assertIsArray($configuration);
        $this->assertSame('loki_exception_renderer', $configuration['renderer']);
        $this->assertSame('Loki_Base::message/exception.phtml', $configuration['data']['template']);
    }

    public function testLokiExceptionRendererIsRegistered(): void
    {
        $pool = ObjectManager::getInstance()->create(RenderersPool::class);
        $this->assertInstanceOf(BlockRenderer::class, $pool->get('loki_exception_renderer'));
        $this->assertInstanceOf(BlockRenderer::class, $pool->get(BlockRenderer::CODE));
    }

    public function testTransferableAncestorBlockPropertiesDoNotContainCssClasses(): void
    {
        $properties = ObjectManager::getInstance()->create(TransferableAncestorBlockProperties::class);
        $this->assertNotContains('css_classes', $properties->getProperties());
    }
}
