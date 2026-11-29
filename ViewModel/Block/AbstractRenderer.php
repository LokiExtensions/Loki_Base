<?php declare(strict_types=1);

namespace Loki\Base\ViewModel\Block;

use Loki\Base\Util\Block\TransferableAncestorBlockProperties;
use Magento\Framework\App\State as AppState;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\LayoutInterface;

abstract class AbstractRenderer implements ArgumentInterface
{
    protected ?AbstractBlock $ancestorBlock = null;
    protected ?ArgumentInterface $ancestorViewModel = null;

    public function __construct(
        protected LayoutInterface $layout,
        protected AppState $appState,
        protected ChildCounter $childCounter,
        protected TransferableAncestorBlockProperties $transferableAncestorBlock
    ) {
    }

    public function populateBlock(
        AbstractBlock $block,
        array $data = [],
        ?AbstractBlock $ancestorBlock = null,
    ): void {
        if ($ancestorBlock instanceof AbstractBlock) {
            $this->ancestorBlock = $ancestorBlock;

            foreach ($this->transferableAncestorBlock->getProperties() as $propertyName) {
                $propertyValue = $ancestorBlock->getData($propertyName);
                if (!empty($propertyValue)) {
                    $block->setData($propertyName, $propertyValue);
                }
            }
        }

        $block->addData($data);
        $block->setAncestorBlock($this->getAncestorBlock());
        $block->setAncestorViewModel($this->getAncestorViewModel());
        $block->setUniqId($this->getUniqId($block, $data));
    }

    public function getAncestorViewModel(): ?ArgumentInterface
    {
        if ($this->ancestorViewModel instanceof ArgumentInterface) {
            return $this->ancestorViewModel;
        }

        if ($this->ancestorBlock instanceof AbstractBlock) {
            $viewModel = $this->ancestorBlock->getViewModel();
            if ($viewModel instanceof ArgumentInterface) {
                return $viewModel;
            }
        }

        return null;
    }

    public function getAncestorBlock(): ?AbstractBlock
    {
        return $this->ancestorBlock;
    }

    protected function getCounter(AbstractBlock $block): int
    {
        return $this->childCounter->getCounter($block->getNameInLayout());
    }

    protected function getBlockAlias(
        ?AbstractBlock $block = null,
        array $data = []
    ): string {
        if ($block instanceof AbstractBlock) {
            $alias = $block->getAlias();
            if (!empty($alias)) {
                return $alias;
            }
        }

        if (isset($data['alias'])) {
            return $data['alias'];
        }

        if ($this->ancestorBlock instanceof AbstractBlock) {
            return 'block' . $this->getCounter($this->ancestorBlock);
        }

        return '';
    }

    protected function setNameInLayout(AbstractBlock $block): void
    {
        $currentName = $block->getNameInLayout();
        if ($currentName || false === $this->ancestorBlock instanceof AbstractBlock) {
            return;
        }

        $alias = $this->getBlockAlias($block);
        $block->setNameInLayout(
            $this->ancestorBlock->getNameInLayout() . '.' . $alias
        );
    }

    protected function getUniqId(AbstractBlock $block, array $data = []): string
    {
        if (isset($data['uniq'])) {
            $uniq = preg_replace('/([^a-zA-Z0-9\-]+)/', '-', $data['uniq']);
        } else {
            $blockParts = explode('.', (string)$block->getNameInLayout());
            $uniq = preg_replace('/([^a-zA-Z0-9\-_]+)/', '-', (string)array_pop($blockParts));
        }

        if (false === $this->ancestorBlock instanceof AbstractBlock) {
            return $uniq;
        }

        $ancestorName = (string)$this->ancestorBlock->getNameInLayout();
        $blockName = (string)$block->getNameInLayout();
        if ($blockName !== '' && false === str_starts_with($blockName, $ancestorName . '.')) {
            return preg_replace('/([^a-zA-Z0-9\-]+)/', '-', $blockName);
        }

        $ancestorId = preg_replace('/([^a-zA-Z0-9\-]+)/', '-', $ancestorName);
        return $ancestorId . '-' . $uniq;
    }

    protected function isDeveloperMode(): bool
    {
        return $this->appState->getMode() === AppState::MODE_DEVELOPER;
    }
}
