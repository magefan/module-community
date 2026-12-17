<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Block;

use Magefan\Community\Api\BreezeThemeDetectionInterface;
use Magefan\Community\Api\HyvaThemeDetectionInterface;
use Magento\Framework\App\Area;
use Magento\Framework\View\Element\Template;

/**
 * Modal popup rendered from settings, opened in JS with MagefanJs.modal.open(modalId, options)
 *
 * Usage:
 * <?= $block->getLayout()->createBlock(\Magefan\Community\Block\Modal::class)
 *     ->setModalId('my-confirm')
 *     ->setTitle(__('Delete item'))
 *     ->setContent(__('Are you sure?'))
 *     ->setButtons([
 *         ['label' => __('Cancel'), 'action' => 'cancel'],
 *         ['label' => __('OK'), 'action' => 'confirm', 'primary' => true],
 *     ])
 *     ->toHtml() ?>
 *
 * Settings (setData keys): modal_id, title, content (plain text), content_html (HTML, escaped by the caller),
 * buttons (label, action, primary), modal_class, script_attributes (attributes of the script tag of the JS).
 *
 * The block checks the theme: Magento_Ui modal on Luma-based themes, own light dialog on Hyvä and Breeze.
 */
class Modal extends Template
{
    /**
     * Default template
     *
     * @var string
     */
    protected $_template = 'Magefan_Community::modal.phtml';

    /**
     * @var HyvaThemeDetectionInterface
     */
    private $hyvaThemeDetection;

    /**
     * @var BreezeThemeDetectionInterface
     */
    private $breezeThemeDetection;

    /**
     * @param Template\Context $context
     * @param HyvaThemeDetectionInterface $hyvaThemeDetection
     * @param BreezeThemeDetectionInterface $breezeThemeDetection
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        HyvaThemeDetectionInterface $hyvaThemeDetection,
        BreezeThemeDetectionInterface $breezeThemeDetection,
        array $data = []
    ) {
        $this->hyvaThemeDetection = $hyvaThemeDetection;
        $this->breezeThemeDetection = $breezeThemeDetection;
        parent::__construct($context, $data);
    }

    /**
     * Retrieve how the modal opens: "magento" (Magento_Ui modal) or "own" (Hyvä, Breeze: no Magento_Ui modals)
     *
     * @return string
     */
    public function getModalType(): string
    {
        if ($this->getData('modal_type')) {
            return (string)$this->getData('modal_type');
        }
        if ($this->_appState->getAreaCode() === Area::AREA_FRONTEND
            && ($this->hyvaThemeDetection->execute() || $this->breezeThemeDetection->execute())
        ) {
            return 'own';
        }
        return 'magento';
    }

    /**
     * Set modal id
     *
     * @param string $modalId
     * @return $this
     */
    public function setModalId(string $modalId): Modal
    {
        return $this->setData('modal_id', $modalId);
    }

    /**
     * Retrieve modal id: the id of the element MagefanJs.modal.open() opens
     *
     * @return string
     */
    public function getModalId(): string
    {
        if (!$this->getData('modal_id')) {
            $this->setData('modal_id', 'mf-modal-' . substr(sha1(uniqid('', true)), 0, 10));
        }
        return (string)$this->getData('modal_id');
    }

    /**
     * Retrieve title
     *
     * @return string
     */
    public function getTitle(): string
    {
        return (string)$this->getData('title');
    }

    /**
     * Retrieve plain text content
     *
     * @return string
     */
    public function getContent(): string
    {
        return (string)$this->getData('content');
    }

    /**
     * Retrieve HTML content (escaped by the caller)
     *
     * @return string
     */
    public function getContentHtml(): string
    {
        return (string)$this->getData('content_html');
    }

    /**
     * Retrieve buttons: label, action (confirm, cancel, close or any name of options.actions), primary
     *
     * @return array
     */
    public function getButtons(): array
    {
        $buttons = [];
        foreach ((array)$this->getData('buttons') as $button) {
            if (!is_array($button) || !isset($button['label'])) {
                continue;
            }
            $buttons[] = [
                'label' => (string)$button['label'],
                'action' => (string)($button['action'] ?? 'close'),
                'primary' => !empty($button['primary']),
            ];
        }
        if (!$buttons) {
            $buttons[] = ['label' => (string)__('OK'), 'action' => 'close', 'primary' => true];
        }
        return $buttons;
    }

    /**
     * Retrieve additional CSS class of the modal
     *
     * @return string
     */
    public function getModalClass(): string
    {
        return (string)$this->getData('modal_class');
    }
}
