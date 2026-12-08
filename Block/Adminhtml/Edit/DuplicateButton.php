<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Block\Adminhtml\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DuplicateButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * Get button config
     *
     * @return array
     */
    public function getButtonData()
    {
        if (!$this->isButtonAllowed()) {
            return [];
        }

        $data = [];
        if ($this->getObjectId()) {
            $data = [
                'label' => __('Duplicate'),
                'class' => 'duplicate',
                /* Send POST request with form key, duplicate must not be done by GET */
                'on_click' => 'require([\'mage/dataPost\'], function (dataPost) { dataPost().postData({action: \''
                    . $this->getDuplicateUrl() . '\', data: {}}); });',
                'sort_order' => 40,
            ];
        }
        return $data;
    }

    /**
     * Get object duplicate url
     *
     * @return string
     */
    public function getDuplicateUrl()
    {
        return $this->getUrl('*/*/duplicate', ['id' => $this->getObjectId()]);
    }
}
