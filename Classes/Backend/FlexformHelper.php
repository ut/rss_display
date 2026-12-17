<?php

declare(strict_types=1);

namespace Fab\RssDisplay\Backend;

/*
 * This file is part of the Fab/RssDisplay project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManager;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;

/**
 * Helper functions for Flexform
 */
class FlexformHelper
{
    /**
     * itemsProcFunc for the FlexForm: adds all configured templates to the select list.
     */
    public function populateTemplatesList(array &$config): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof ServerRequestInterface) {
            return;
        }

        // Give the ConfigurationManager the page of the content element,
        // so it resolves the TypoScript of the right site/template.
        $pid = (int)($config['flexParentDatabaseRow']['pid'] ?? 0);
        if ($pid > 0) {
            $request = $request->withQueryParams(
                array_merge($request->getQueryParams(), ['id' => $pid])
            );
        }

        $configurationManager = GeneralUtility::makeInstance(ConfigurationManager::class);
        $configurationManager->setRequest($request);

        $setup = $configurationManager->getConfiguration(
            ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT
        );
        $templates = $setup['plugin.']['tx_rssdisplay.']['settings.']['templates.'] ?? [];

        foreach ($templates as $values) {
            if (!is_array($values) || !isset($values['path'])) {
                continue;
            }
            $config['items'][] = [
                'label' => $values['label'] ?? $values['path'],
                'value' => $values['path'],
            ];
        }
    }
}
