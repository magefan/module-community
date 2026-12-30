<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Observer;

use Magefan\Community\Api\RegisterHyvaModulesInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Register Magefan modules for Hyvä Tailwind compilation on hyva_config_generate_before.
 */
class RegisterHyvaModules implements ObserverInterface
{
    /**
     * @var RegisterHyvaModulesInterface
     */
    private $registerHyvaModules;

    /**
     * @param RegisterHyvaModulesInterface $registerHyvaModules
     */
    public function __construct(RegisterHyvaModulesInterface $registerHyvaModules)
    {
        $this->registerHyvaModules = $registerHyvaModules;
    }

    /**
     * Pass the Hyvä config object to the registrar.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $config = $observer->getEvent()->getData('config');
        if ($config instanceof DataObject) {
            $this->registerHyvaModules->execute($config);
        }
    }
}
