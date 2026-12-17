<?php

defined('TYPO3') or die();

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

$pluginSignature = ExtensionUtility::registerPlugin(
    'RssDisplay',
    'Pi1',
    'Fetch and display a RSS feed',
    'plugins_tx_rssdisplay_pi1_wizard',   // icon (optional, see below)
    'plugins'                             // group in the "New content element" wizard
);

ExtensionManagementUtility::addPiFlexFormValue(
    '*',
    'FILE:EXT:rss_display/Configuration/FlexForm/feed.xml',
    $pluginSignature
);

ExtensionManagementUtility::addToAllTCAtypes(
    'tt_content',
    '--div--;Configuration,pi_flexform',
    $pluginSignature,
    'after:subheader'
);
