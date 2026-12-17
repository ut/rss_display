<?php

declare(strict_types=1);

namespace Fab\RssDisplay\Backend;

/*
 * This file is part of the Fab/RssDisplay project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;

/**
 * Backend integration with FormEngine: renders the template selector.
 */
class TceForms extends AbstractFormElement
{
    public function render(): array
    {
        $result = $this->initializeResultArray();
        $result['html'] = $this->renderTemplateMenu($this->data['databaseRow'] ?? []);
        return $result;
    }

    protected function renderTemplateMenu(array $row): string
    {
        $configuration = $this->getPluginConfiguration('rssdisplay');
        $templates = $configuration['settings']['templates'] ?? null;

        if (!is_array($templates)) {
            return '';
        }

        $selectedItem = '';
        $flexForm = $row['pi_flexform'] ?? null;
        if (is_array($flexForm)) {
            $selectedItem = (string)($flexForm['data']['sDEF']['lDEF']['settings.template']['vDEF'] ?? '');
        }

        $options = [];
        foreach ($templates as $template) {
            $path = (string)($template['path'] ?? '');
            $options[] = sprintf(
                '<option value="%s"%s>%s</option>',
                htmlspecialchars($path),
                $selectedItem === $path ? ' selected="selected"' : '',
                htmlspecialchars((string)($template['label'] ?? $path))
            );
        }

        $name = $this->data['parameterArray']['itemFormElName']
            ?? sprintf('data[tt_content][%s][pi_flexform][data][sDEF][lDEF][settings.template][vDEF]', $row['uid'] ?? '');

        return sprintf(
            '<select class="form-select" name="%s">%s</select>',
            htmlspecialchars($name),
            implode("\n", $options)
        );
    }

    protected function getPluginConfiguration(string $extensionName): array
    {
        $configurationManager = GeneralUtility::makeInstance(ConfigurationManagerInterface::class);
        $request = $this->data['request'] ?? $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request !== null) {
            $configurationManager->setRequest($request);
        }

        $setup = $configurationManager->getConfiguration(
            ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT
        );

        $key = 'tx_' . strtolower($extensionName) . '.';
        if (!is_array($setup['plugin.'][$key] ?? null)) {
            return [];
        }

        return GeneralUtility::makeInstance(TypoScriptService::class)
            ->convertTypoScriptArrayToPlainArray($setup['plugin.'][$key]);
    }
}
