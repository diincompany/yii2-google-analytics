<?php

namespace diincompany\yii2googleanalytics;

use yii\base\InvalidConfigException;
use yii\base\Widget;
use yii\helpers\Json;
use yii\web\View;

/**
 * GoogleAnalyticsWidget injects the Google Analytics 4 (GA4) global site tag
 * into the page <head>. Place it once in your main layout.
 *
 * Usage:
 * ```php
 * use diincompany\yii2googleanalytics\GoogleAnalyticsWidget;
 *
 * GoogleAnalyticsWidget::widget(['measurementId' => 'G-XXXXXXXXXX']);
 * ```
 */
class GoogleAnalyticsWidget extends Widget
{
    /**
     * @var string GA4 Measurement ID (required). Format: G-XXXXXXXXXX
     */
    public $measurementId;

    /**
     * @var string Default currency for e-commerce events (ISO 4217).
     * Used as a reference; actual currency is passed per event via EcommerceTracker.
     */
    public $currency = 'HNL';

    /**
     * @var bool Whether GA4 should send the automatic page_view event on load.
     * Set to false if you manage page_view firing manually (e.g. SPA).
     */
    public $sendPageView = true;

    /**
     * @var bool Enable GA4 DebugView. Only enable in development environments.
     */
    public $debugMode = false;

    /**
     * @var array Additional key-value pairs passed to the gtag('config', ...) call.
     * Example: ['user_id' => Yii::$app->user->id]
     */
    public $configParams = [];

    public function init()
    {
        parent::init();

        if (empty($this->measurementId)) {
            throw new InvalidConfigException(
                'GoogleAnalyticsWidget: measurementId is required.'
            );
        }

        if (!preg_match('/^G-[A-Z0-9]+$/i', $this->measurementId)) {
            throw new InvalidConfigException(
                'GoogleAnalyticsWidget: measurementId must match the format G-XXXXXXXXXX.'
            );
        }
    }

    public function run()
    {
        $measurementId = htmlspecialchars($this->measurementId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // 1. Register the external gtag.js loader (async, in <head>)
        $this->view->registerJsFile(
            'https://www.googletagmanager.com/gtag/js?id=' . $measurementId,
            ['async' => true, 'position' => View::POS_HEAD]
        );

        // 2. Build gtag('config', ...) params
        $config = $this->configParams;

        if (!$this->sendPageView) {
            $config['send_page_view'] = false;
        }

        if ($this->debugMode) {
            $config['debug_mode'] = true;
        }

        $configJson        = empty($config) ? '{}' : Json::htmlEncode($config);
        $measurementIdJson = Json::htmlEncode($measurementId);

        $initJs = <<<JS
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', {$measurementIdJson}, {$configJson});
JS;

        $this->view->registerJs($initJs, View::POS_HEAD);

        return '';
    }
}
