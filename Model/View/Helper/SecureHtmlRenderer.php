<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Model\View\Helper;

use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\ObjectManagerInterface;
use Magefan\Community\Api\SecureHtmlRendererInterface;

class SecureHtmlRenderer implements SecureHtmlRendererInterface
{
    /**
     * @var ProductMetadataInterface
     */
    private $productMetadata;

    /**
     * @var ObjectManagerInterface
     */
    private $objectManager;

    /**
     * Whether the CSP forbids inline scripts (null until it is checked)
     *
     * @var bool|null
     */
    private $inlineScriptDisabled = null;

    /**
     * @param ProductMetadataInterface $productMetadata
     * @param ObjectManagerInterface $objectManager
     */
    public function __construct(
        ProductMetadataInterface $productMetadata,
        ObjectManagerInterface $objectManager
    ) {
        $this->productMetadata = $productMetadata;
        $this->objectManager = $objectManager;
    }

    /**
     * Render tag
     *
     * @param string $tagName
     * @param array $attributes
     * @param string|null $content
     * @param bool $textContent
     * @return string
     */
    public function renderTag(
        string $tagName,
        array $attributes,
        ?string $content = null,
        bool $textContent = true
    ) {
        $version = $this->productMetadata->getVersion();
        if (version_compare($version, '2.4.0', ">")) {
            $html = $this->objectManager->get(\Magento\Framework\View\Helper\SecureHtmlRenderer::class)->renderTag(
                $tagName,
                $attributes,
                $content,
                $textContent
            );
            if ($tagName === 'script' && (string)$content !== '' && empty($attributes['src'])) {
                $this->addScriptHash($html);
            }
            return $html;
        } else {
            $attrs = [];
            if ($attributes) {
                foreach ($attributes as $key => $value) {
                    $attrs[] = $key . '="' . $value . '"';
                }
            }
            return '<' . $tagName . ' ' . implode(' ', $attrs) . '>' . $content . '</' . $tagName . '>';
        }
    }

    /**
     * Allow an inline script also by the hash of its content when the CSP forbids inline scripts.
     *
     * Magento allows such a script by the nonce of the request. A block kept in the block cache keeps that nonce,
     * so the next pages show it with a nonce that is not valid any more and the browser blocks the script.
     * Magento keeps the hashes with the cached block (Magento\Csp\Model\BlockCache) and adds them to the CSP header
     * again when the block comes from the cache, so the script stays allowed.
     *
     * @param string $html
     * @return void
     */
    private function addScriptHash(string $html): void
    {
        if (!$this->isInlineScriptDisabled()) {
            return;
        }

        $start = strpos($html, '>');
        $end = strrpos($html, '</script>');
        if ($start === false || $end === false || $end <= $start) {
            return;
        }

        $scriptContent = substr($html, $start + 1, $end - $start - 1);
        if ($scriptContent === '') {
            return;
        }

        try {
            $this->objectManager->get(\Magento\Csp\Model\Collector\DynamicCollector::class)->add(
                new \Magento\Csp\Model\Policy\FetchPolicy(
                    'script-src',
                    false,
                    [],
                    [],
                    false,
                    false,
                    false,
                    [],
                    [base64_encode(hash('sha256', $scriptContent, true)) => 'sha256']
                )
            );
        } catch (\Exception $e) {
            return;
        }
    }

    /**
     * Whether the CSP of the store forbids inline scripts.
     *
     * A hash is added only then: with a hash in the header the browser ignores 'unsafe-inline'
     * and would block every other inline script of the page.
     *
     * @return bool
     */
    private function isInlineScriptDisabled(): bool
    {
        if ($this->inlineScriptDisabled === null) {
            $this->inlineScriptDisabled = false;
            if (class_exists(\Magento\Csp\Model\Collector\ConfigCollector::class)
                && class_exists(\Magento\Csp\Model\Collector\DynamicCollector::class)
            ) {
                try {
                    $policies = $this->objectManager->get(\Magento\Csp\Model\Collector\ConfigCollector::class)
                        ->collect();
                    foreach ($policies as $policy) {
                        if ($policy instanceof \Magento\Csp\Model\Policy\FetchPolicy
                            && $policy->getId() === 'script-src'
                        ) {
                            $this->inlineScriptDisabled = !$policy->isInlineAllowed();
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    $this->inlineScriptDisabled = false;
                }
            }
        }

        return $this->inlineScriptDisabled;
    }
}
