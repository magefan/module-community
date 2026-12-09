<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Block\Adminhtml\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\AuthorizationInterface;

class GenericButton
{
    /**
     * @var Context
     */
    protected $context;

    /**
     * @var AuthorizationInterface
     */
    protected $authorization;

    /**
     * ACL resource required to show the button, empty = always shown
     *
     * @var string
     */
    protected $aclResource;

    /**
     * GenericButton constructor.
     *
     * Pass $aclResource in di.xml (virtualType) to hide the button from admins without the permission:
     * <argument name="aclResource" xsi:type="string">Vendor_Module::entity_delete</argument>
     *
     * @param Context $context
     * @param \Magento\Framework\AuthorizationInterface|null $authorization
     * @param string $aclResource
     */
    public function __construct(
        Context $context,
        $authorization = null,
        string $aclResource = ''
    ) {
        $this->context = $context;
        $this->aclResource = $aclResource;
        $this->authorization = $authorization
            ?: \Magento\Framework\App\ObjectManager::getInstance()->get(
                \Magento\Framework\AuthorizationInterface::class
            );
    }

    /**
     * Return CMS block ID
     *
     * @return int|null
     */
    public function getObjectId()
    {
        return $this->context->getRequest()->getParam('id');
    }

    /**
     * Generate URL by route and parameters
     *
     * @param   string $route
     * @param   array $params
     * @return  string
     */
    public function getUrl($route = '', $params = [])
    {
        if ($storeId = $this->context->getRequest()->getParam('store')) {
            $params['store'] = (int)$storeId;
        }
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }

    /**
     * Current admin user may use the button (no ACL resource set = allowed)
     *
     * @return bool
     */
    public function isButtonAllowed(): bool
    {
        return !$this->aclResource || $this->authorization->isAllowed($this->aclResource);
    }
}
