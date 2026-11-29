<?php declare(strict_types=1);

namespace Loki\Base\ViewModel\Block;

use InvalidArgumentException;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Text;
use RuntimeException;

class ChildRenderer extends AbstractRenderer
{
    public function all(
        AbstractBlock $parentBlock,
        string $blockAliasPrefix = '',
    ): string {
        $html = '';
        $childNames = $parentBlock->getChildNames();
        $children = [];

        $layout = $parentBlock->getLayout();
        foreach ($childNames as $childName) {
            if ($blockAliasPrefix && 0 !== strpos($childName, $blockAliasPrefix)) {
                continue;
            }

            $childBlock = $layout->getBlock($childName);
            if ($childBlock instanceof AbstractBlock) {
                $children[] = $childBlock;
                continue;
            }

            $childHtml = $layout->renderElement($childName);
            if (!empty($childHtml)) {
                /** @var Text $block */
                $block = $layout->createBlock(Text::class);
                $block->setText($childHtml);
                $children[] = $block;
                continue;
            }

            if ($this->isDeveloperMode()) {
                $html .= '<!-- WARNING: No child found "' . str_replace(['--', '>'], '', $childName) . '" -->';
            }
        }

        $sortedChildren = $this->sortBlocks($children);

        foreach ($sortedChildren as $sortedChild) {
            $sortedChild->setAncestorBlock($parentBlock);
            $html .= $sortedChild->toHtml()."\n";
        }

        return $html;
    }

    public function get(
        AbstractBlock $ancestorBlock,
        string $blockAlias,
        array $data = [],
    ): AbstractBlock {
        $this->ancestorBlock = $ancestorBlock;
        $block = $this->ancestorBlock->getChildBlock($blockAlias);

        if (false === $block instanceof AbstractBlock) {
            throw new RuntimeException(
                (string)__(
                    'No child alias "%1" for parent "%2"',
                    $blockAlias,
                    $this->ancestorBlock->getNameInLayout()
                )
            );
        }

        $block->setAlias($blockAlias);
        $this->setNameInLayout($block);
        $this->populateBlock($block, $data, $this->ancestorBlock);

        return $block;
    }

    public function any(
        AbstractBlock $ancestorBlock,
        string $groupName
    ): string
    {
        $html = $this->html($ancestorBlock, $groupName);

        $layout = $ancestorBlock->getLayout();
        foreach ($ancestorBlock->getGroupChildNames($groupName) as $childName) {
            $html .= $layout->renderElement($childName);
        }

        return $html;
    }

    public function html(
        AbstractBlock $ancestorBlock,
        string $blockAlias,
        array $data = []
    ): string {
        try {
            return (string)$this->get($ancestorBlock, $blockAlias, $data)->toHtml();
        } catch (RuntimeException|InvalidArgumentException $e) {
            return (string) $ancestorBlock->getChildHtml($blockAlias);
        }
    }

    private function sortBlocks(array $blocks): array
    {
        usort($blocks, function (AbstractBlock $blockA, AbstractBlock $blockB) {
            return (int)$blockA->getSortOrder() <=> (int)$blockB->getSortOrder();
        });

        return $blocks;
    }
}
