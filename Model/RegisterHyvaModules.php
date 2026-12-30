<?php
/**
 * Copyright © Magefan (support@magefan.com). All rights reserved.
 * Please visit Magefan.com for license details (https://magefan.com/end-user-license-agreement).
 */

declare(strict_types=1);

namespace Magefan\Community\Model;

use Magefan\Community\Api\RegisterHyvaModulesInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\DataObject;

class RegisterHyvaModules implements RegisterHyvaModulesInterface
{
    /**
     * @var ComponentRegistrarInterface
     */
    private $componentRegistrar;

    /**
     * Module names to register, set via di.xml.
     *
     * @var string[]
     */
    private $moduleNames;

    /**
     * @param ComponentRegistrarInterface $componentRegistrar
     * @param array $moduleNames
     */
    public function __construct(
        ComponentRegistrarInterface $componentRegistrar,
        array $moduleNames = []
    ) {
        $this->componentRegistrar = $componentRegistrar;
        $this->moduleNames = $moduleNames;
    }

    /**
     * Add the registered module paths, relative to the Magento root, to the Hyvä config extensions.
     *
     * @param DataObject $config
     * @return void
     */
    public function execute(DataObject $config)
    {
        if (!$this->moduleNames) {
            return;
        }

        $extensions = $config->hasData('extensions') ? (array)$config->getData('extensions') : [];
        $registered = [];
        foreach ($extensions as $extension) {
            if (isset($extension['src'])) {
                $registered[$extension['src']] = true;
            }
        }

        $root = rtrim(BP, '/') . '/';
        foreach (array_unique(array_values($this->moduleNames)) as $moduleName) {
            $path = (string)$this->componentRegistrar->getPath(ComponentRegistrar::MODULE, (string)$moduleName);
            if (!$path) {
                continue;
            }
            if (strpos($path, $root) === 0) {
                $path = substr($path, strlen($root));
            }
            if (isset($registered[$path])) {
                continue;
            }

            $extensions[] = ['src' => $path];
            $registered[$path] = true;
        }

        $config->setData('extensions', $extensions);
    }
}
