<?php declare(strict_types=1);

namespace Loki\Base\Block;

use Magento\Framework\App\State as AppState;
use Magento\Framework\View\Element\Message\Renderer\BlockRenderer\Template;

class ExceptionMessage extends Template
{
    public function isDeveloperMode(): bool
    {
        return $this->_appState->getMode() === AppState::MODE_DEVELOPER;
    }
}
