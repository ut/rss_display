<?php

declare(strict_types=1);

namespace Fab\RssDisplay\Controller;

/*
 * This file is part of the Fab/RssDisplay project under GPLv2 or later.
 *
 * For the full copyright and license information, please read the
 * LICENSE.md file that was distributed with this source code.
 */

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * RSS display that will fetch the content of a RSS Feed and display it onto the Frontend.
 */
class FeedController extends ActionController
{
    public const PLUGIN_TYPE_USER_INT = 'USER_INT';

    public const PLUGIN_TYPE_USER = 'USER';

    /**
     * @throws \RuntimeException
     */
    public function initializeAction(): void
    {
        if (empty($this->settings['template'])) {
            $this->settings['template'] = 'EXT:rss_display/Resources/Private/Templates/Feed/Show.html';
        }

        $feedUrl = (string)($this->settings['feedUrl'] ?? '');
        if (filter_var($feedUrl, FILTER_VALIDATE_URL) === false) {
            $message = sprintf('Feed URL is not valid "%s". Update your settings.', $feedUrl);
            throw new \RuntimeException($message, 1320651278);
        }
    }

    public function showAction(): ResponseInterface
    {
        // @todo better add check if the Feed URL is alive. If not log it and send an email to the webmaster.

        if ($this->canFetchResultFromCache()) {
            $result = (string)$this->getCacheInstance()->get($this->getCacheIdentifier());
            return $this->htmlResponse($result);
        }

        // Configure the template path dynamically (v13: the view is a FluidViewAdapter)
        $pathAbs = GeneralUtility::getFileAbsFileName((string)$this->settings['template']);
        if (method_exists($this->view, 'getRenderingContext')) {
            $this->view->getRenderingContext()->getTemplatePaths()->setTemplatePathAndFilename($pathAbs);
        } elseif (method_exists($this->view, 'setTemplatePathAndFilename')) {
            $this->view->getRenderingContext()->getTemplatePaths()->setTemplatePathAndFilename($pathAbs);
        }

        $feed = $this->getSimplePie((string)$this->settings['feedUrl']);

        $cObj = $this->request->getAttribute('currentContentObject');

        $this->view->assign('title', $feed->get_title());
        $this->view->assign('items', $feed->get_items(0, (int)($this->settings['numberOfItems'] ?? 0)));
        $this->view->assign('settings', $this->settings);
        $this->view->assign('data', $cObj?->data ?? []);
        $result = $this->view->render();

        if ($this->isResultCachedForUserIntPlugin()) {
            $lifetime = isset($this->settings['cacheDuration']) && $this->settings['cacheDuration'] !== ''
                ? (int)$this->settings['cacheDuration']
                : null;
            $this->getCacheInstance()->set($this->getCacheIdentifier(), $result, ['type' => 'result'], $lifetime);
        }

        return $this->htmlResponse($result);
    }

    /**
     * Tell whether the result must be cached in the Caching Framework.
     */
    protected function isResultCachedForUserIntPlugin(): bool
    {
        return $this->getPluginType() === self::PLUGIN_TYPE_USER_INT;
    }

    /**
     * Tell whether the caching framework can be used to fetch the result.
     */
    protected function canFetchResultFromCache(): bool
    {
        return $this->getPluginType() === self::PLUGIN_TYPE_USER_INT
            && empty($this->request->getQueryParams()['no_cache'])
            && $this->getCacheInstance()->has($this->getCacheIdentifier());
    }

    /**
     * Return a SimplePie object.
     */
    protected function getSimplePie(string $feedUrl): object
    {
        // SimplePie >= 1.8 is namespaced; older versions use the global \SimplePie class.
        $feed = class_exists(\SimplePie\SimplePie::class) ? new \SimplePie\SimplePie() : new \SimplePie();

        $rawData = GeneralUtility::getUrl($feedUrl);
        if ($rawData === false) {
            throw new \RuntimeException(sprintf('Could not fetch feed "%s".', $feedUrl), 1734450000);
        }

        $feed->set_raw_data($rawData);
        $feed->set_cache_location(Environment::getVarPath() . '/cache');
        $feed->enable_cache(false); // TYPO3's caching framework handles caching
        $feed->init();

        return $feed;
    }

    /**
     * Return the feed identifier for the caching framework.
     */
    protected function getCacheIdentifier(): string
    {
        return md5(
            ($this->settings['feedUrl'] ?? '')
            . ($this->settings['template'] ?? '')
            . ($this->settings['numberOfItems'] ?? '')
        );
    }

    /**
     * Return whether the plugin is of type USER_INT (default) OR USER.
     */
    protected function getPluginType(): string
    {
        try {
            $pluginType = GeneralUtility::makeInstance(ExtensionConfiguration::class)
                ->get('rss_display', 'plugin_type');
        } catch (ExtensionConfigurationExtensionNotConfiguredException|ExtensionConfigurationPathDoesNotExistException) {
            $pluginType = self::PLUGIN_TYPE_USER_INT;
        }

        return (string)($pluginType ?: self::PLUGIN_TYPE_USER_INT);
    }

    protected function getCacheInstance(): FrontendInterface
    {
        return GeneralUtility::makeInstance(CacheManager::class)->getCache('rssdisplay');
    }
}
