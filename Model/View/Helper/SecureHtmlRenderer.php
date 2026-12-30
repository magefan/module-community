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
                $this->addScriptHash($html, $attributes);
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
     * Allow an inline script by the hash of its content
     *
     * @param string $html
     * @param array $attributes
     * @return void
     */
    private function addScriptHash(string $html, array $attributes): void
    {
        $type = strtolower((string)($attributes['type'] ?? ''));
        if (!in_array($type, ['', 'text/javascript', 'application/javascript', 'module'], true)
            || !class_exists(\Magento\Csp\Model\Collector\DynamicCollector::class)
        ) {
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
}
