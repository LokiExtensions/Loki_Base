<?php declare(strict_types=1);

namespace Loki\Base\Test\Integration\Template;

use Loki\Base\Block\ExceptionMessage;
use Loki\Base\Config\Config;
use Loki\Base\Test\Integration\Traits\LayoutLoader;
use Loki\Base\ViewModel\CookieConfig;
use Loki\Base\ViewModel\FormKeyValue;
use Loki\Base\ViewModel\LocaleCode;
use Loki\Base\ViewModel\ModuleConfig;
use Loki\Base\ViewModel\SectionConfig;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\State as AppState;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Escaper;
use Magento\Framework\Session\Config as SessionConfig;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context as TemplateContext;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class TemplateRenderingTest extends TestCase
{
    use LayoutLoader;

    public function testVariablesTemplate(): void
    {
        $html = $this->renderTemplate('Loki_Base::script/variables.phtml', [
            'form_key_value' => $this->get(FormKeyValue::class),
            'locale_code' => $this->get(LocaleCode::class),
        ]);

        $escaper = $this->get(Escaper::class);
        $this->assertStringContainsString('var LOKI_FORM_KEY = ', $html);
        $this->assertStringContainsString("var LOKI_LOCALE = '" . $escaper->escapeJs('en-US') . "';", $html);
        $this->assertStringContainsString('var BASE_URL = ', $html);
        $this->assertStringContainsString('var LOKI_THEME_URL = ', $html);
        $this->assertStringContainsString('< 767;', $html);
    }

    public function testVariablesTemplateDoesNotExposeFormKeyOnCacheablePage(): void
    {
        $html = $this->renderTemplate('Loki_Base::script/variables.phtml', [
            'form_key_value' => $this->get(FormKeyValue::class),
            'locale_code' => $this->get(LocaleCode::class),
        ]);

        $formKey = $this->get(FormKey::class)->getFormKey();
        $this->assertNotEmpty($formKey);
        $this->assertStringNotContainsString($formKey, $html);
        $this->assertStringContainsString("let formKey = '';", $html);
    }

    public function testVariablesTemplateExposesFormKeyOnNonCacheablePage(): void
    {
        $layout = ObjectManager::getInstance()->create(LayoutInterface::class, ['cacheable' => false]);
        $html = $this->renderTemplate('Loki_Base::script/variables.phtml', [
            'form_key_value' => $this->get(FormKeyValue::class),
            'locale_code' => $this->get(LocaleCode::class),
        ], $layout);

        $formKey = $this->get(FormKey::class)->getFormKey();
        $this->assertStringContainsString("let formKey = '" . $formKey . "';", $html);
    }

    public function testVariablesTemplateEscapesJsStrings(): void
    {
        $localeCode = $this->createMock(LocaleCode::class);
        $localeCode->method('getCode')->willReturn("en&'</script>\\");

        $html = $this->renderTemplate('Loki_Base::script/variables.phtml', [
            'form_key_value' => $this->get(FormKeyValue::class),
            'locale_code' => $localeCode,
        ]);

        $escaper = $this->get(Escaper::class);
        $this->assertStringContainsString("var LOKI_LOCALE = '" . $escaper->escapeJs("en&'</script>\\") . "';", $html);
        $this->assertStringNotContainsString("'</script>", $html);
        $this->assertStringNotContainsString('&amp;', $html);
    }

    /**
     * @dataProvider getMobileWidthData
     */
    #[DataProvider('getMobileWidthData')]
    public function testVariablesTemplateMobileWidth(mixed $mobileWidth, int $expectedWidth): void
    {
        $html = $this->renderTemplate('Loki_Base::script/variables.phtml', [
            'form_key_value' => $this->get(FormKeyValue::class),
            'locale_code' => $this->get(LocaleCode::class),
            'mobile_width' => $mobileWidth,
        ]);

        $this->assertStringContainsString('< ' . $expectedWidth . ';', $html);
    }

    public static function getMobileWidthData(): array
    {
        return [
            [1024, 1024],
            ['1024', 1024],
            [50, 767],
            ['abc', 767],
            [null, 767],
        ];
    }

    #[ConfigFixture('loki_base/messages/timeout', 1234, 'store', 'default')]
    public function testMessageComponentTemplateUsesConfiguredTimeout(): void
    {
        $html = $this->renderTemplate('Loki_Base::script/component/message-component.phtml', [
            'config' => $this->get(Config::class),
            'module_config' => $this->get(ModuleConfig::class),
        ]);

        $this->assertStringContainsString("Alpine.data('LokiMessagesComponent'", $html);
        $this->assertStringContainsString('timeout: 1234,', $html);
    }

    #[ConfigFixture('loki_base/messages/timeout', 1234, 'store', 'default')]
    public function testMessageComponentTemplateUsesTimeoutArgument(): void
    {
        $html = $this->renderTemplate('Loki_Base::script/component/message-component.phtml', [
            'config' => $this->get(Config::class),
            'module_config' => $this->get(ModuleConfig::class),
            'timeout' => 99,
        ]);

        $this->assertStringContainsString('timeout: 99,', $html);
    }

    public function testCookiesTemplate(): void
    {
        $sessionConfig = $this->createMock(SessionConfig::class);
        $sessionConfig->method('getCookieLifetime')->willReturn(3600);
        $sessionConfig->method('getCookieDomain')->willReturn('example.com');
        $sessionConfig->method('getCookiePath')->willReturn('/');
        $sessionConfig->method('getCookieHttpOnly')->willReturn(true);
        $sessionConfig->method('getCookieSecure')->willReturn(false);

        $html = $this->renderTemplate('Loki_Base::script/cookies.phtml', [
            'cookie_config' => new CookieConfig($sessionConfig),
            'module_config' => $this->get(ModuleConfig::class),
        ]);

        $this->assertStringContainsString('const MageCookies', $html);
        $this->assertStringContainsString('lifetime: 3600,', $html);
        $escaper = $this->get(Escaper::class);
        $this->assertStringContainsString("domain: '" . $escaper->escapeJs('.example.com') . "',", $html);
        $this->assertStringContainsString("path: '" . $escaper->escapeJs('/') . "',", $html);
        $this->assertStringContainsString('httpOnly: 1,', $html);
        $this->assertStringContainsString('secure: 0,', $html);
        $this->assertStringContainsString("sameSite: 'Lax',", $html);
    }

    public function testLocalStorageStoreTemplate(): void
    {
        $sectionConfig = $this->createMock(SectionConfig::class);
        $sectionConfig->method('getSectionDataLifeTime')->willReturn(60);

        $html = $this->renderTemplate('Loki_Base::script/store/localstorage-store.phtml', [
            'section_config' => $sectionConfig,
            'module_config' => $this->get(ModuleConfig::class),
        ]);

        $this->assertStringContainsString("Alpine.store('LocalStorage'", $html);
        $this->assertStringContainsString('sectionLifetime: 3600,', $html);
    }

    /**
     * @dataProvider getMessageStoreSkipData
     */
    #[DataProvider('getMessageStoreSkipData')]
    public function testMessageStoreTemplateSkipFlags(
        bool $skipLocalStorage,
        bool $skipCookies,
        string $expectedFetchLocalStorage,
        string $expectedFetchCookies
    ): void {
        $html = $this->renderTemplate('Loki_Base::script/store/message-store.phtml', [
            'module_config' => $this->get(ModuleConfig::class),
            'skip_local_storage' => $skipLocalStorage,
            'skip_cookies' => $skipCookies,
        ]);

        $this->assertStringContainsString('fetchLocalStorage: ' . $expectedFetchLocalStorage . ',', $html);
        $this->assertStringContainsString('fetchCookies: ' . $expectedFetchCookies . ',', $html);
    }

    public static function getMessageStoreSkipData(): array
    {
        return [
            [false, false, 'true', 'true'],
            [true, true, 'false', 'false'],
            [false, true, 'true', 'false'],
            [true, false, 'false', 'true'],
        ];
    }

    public function testMessagesTemplate(): void
    {
        $html = $this->renderTemplate('Loki_Base::component/messages.phtml', [
            'module_config' => $this->get(ModuleConfig::class),
        ]);

        $this->assertStringContainsString('x-data="LokiMessagesComponent"', $html);
        $this->assertStringContainsString('x-autoremove="timeout"', $html);
        $this->assertStringContainsString('x-safe-html="message.text"', $html);
        $this->assertMatchesRegularExpression(
            '/x-data="LokiMessagesComponent"\s+role="status"\s+aria-live="polite"/',
            $html
        );
        $this->assertStringContainsString('aria-label="Close&#x20;message"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    /**
     * @dataProvider getAlpineTemplateData
     */
    #[DataProvider('getAlpineTemplateData')]
    public function testAlpineCspTemplate(?bool $defer, bool $expectedDefer): void
    {
        $data = ['module_config' => $this->get(ModuleConfig::class)];
        if ($defer !== null) {
            $data['defer'] = $defer;
        }

        $html = $this->renderTemplate('Loki_Base::script/alpine-csp.phtml', $data);

        $this->assertMatchesRegularExpression('#<script src="[^"]+Loki_Base/js/alpine-csp\.min\.js"#', $html);
        $this->assertSame($expectedDefer ? 1 : 0, substr_count($html, 'defer'));
    }

    public static function getAlpineTemplateData(): array
    {
        return [
            [null, true],
            [true, true],
            [false, false],
        ];
    }

    public function testExceptionTemplate(): void
    {
        $html = $this->renderExceptionTemplate(AppState::MODE_DEVELOPER);

        $this->assertStringContainsString('<summary>Something &lt;b&gt;bad&lt;/b&gt; happened</summary>', $html);
        $this->assertStringContainsString('[/var/www/Foo.php line 42]', $html);
        $this->assertStringContainsString('#0 first()', $html);
        $this->assertStringContainsString('#1 &lt;second&gt;()', $html);
    }

    public function testExceptionTemplateIsEmptyInProductionMode(): void
    {
        $this->assertSame('', trim($this->renderExceptionTemplate(AppState::MODE_PRODUCTION), " \f\n\r\t\v\x00"));
    }

    public function testExceptionTemplateIsEmptyWithRegularBlock(): void
    {
        $html = $this->renderTemplate('Loki_Base::message/exception.phtml', [
            'message' => 'Something bad happened',
            'file' => '/var/www/Foo.php',
        ]);

        $this->assertSame('', trim($html, " \f\n\r\t\v\x00"));
    }

    private function renderExceptionTemplate(string $mode): string
    {
        $appState = $this->createMock(AppState::class);
        $appState->method('getMode')->willReturn($mode);
        $appState->method('getAreaCode')->willReturn('frontend');

        $objectManager = ObjectManager::getInstance();
        $context = $objectManager->create(TemplateContext::class, ['appState' => $appState]);
        $block = $objectManager->create(ExceptionMessage::class, ['context' => $context]);
        $block->setLayout($this->createLayout());
        $block->setTemplate('Loki_Base::message/exception.phtml');
        $block->setData([
            'message' => 'Something <b>bad</b> happened',
            'file' => '/var/www/Foo.php',
            'line' => 42,
            'trace' => ['#0 first()', '#1 <second>()'],
        ]);
        $this->assignCssUtils($block);

        return (string)$block->toHtml();
    }

    /**
     * @dataProvider getMageOsTemplateData
     */
    #[DataProvider('getMageOsTemplateData')]
    public function testTemplatesAreSkippedWhenMageOsModuleIsEnabled(string $template, array $data): void
    {
        $moduleConfig = $this->createMock(ModuleConfig::class);
        $moduleConfig->method('isEnabled')->willReturn(true);

        $data['module_config'] = $moduleConfig;
        $this->assertSame('', trim($this->renderTemplate($template, $data), " \f\n\r\t\v\x00"));
    }

    public static function getMageOsTemplateData(): array
    {
        return [
            ['Loki_Base::script/alpine-csp.phtml', []],
            ['Loki_Base::script/cookies.phtml', []],
            ['Loki_Base::script/store/localstorage-store.phtml', []],
            ['Loki_Base::script/store/message-store.phtml', []],
            ['Loki_Base::script/component/message-component.phtml', []],
            ['Loki_Base::component/messages.phtml', []],
        ];
    }

    private function renderTemplate(string $template, array $data, ?LayoutInterface $layout = null): string
    {
        $block = ($layout ?? $this->createLayout())->createBlock(Template::class, 'loki.test.' . uniqid(), [
            'data' => array_merge(['template' => $template], $data),
        ]);
        $this->assignCssUtils($block);

        return (string)$block->toHtml();
    }

    private function get(string $className): object
    {
        return ObjectManager::getInstance()->get($className);
    }
}
