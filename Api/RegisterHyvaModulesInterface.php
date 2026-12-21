<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Api;

use Magento\Framework\DataObject;

/**
 * Register modules in the Hyvä Tailwind config (app/etc/hyva-themes.json).
 *
 * Modules add themselves in their etc/di.xml:
 * <type name="Magefan\Community\Api\RegisterHyvaModulesInterface">
 *     <arguments>
 *         <argument name="moduleNames" xsi:type="array">
 *             <item name="Magefan_Example" xsi:type="string">Magefan_Example</item>
 *         </argument>
 *     </arguments>
 * </type>
 */
interface RegisterHyvaModulesInterface
{
    /**
     * Add the registered module paths to the "extensions" of the Hyvä config.
     *
     * @param DataObject $config
     * @return void
     */
    public function execute(DataObject $config);
}
