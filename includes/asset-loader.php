<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_AssetLoader')) {
  class TRUNKRS_WC_AssetLoader
  {
    var $pluginRootDir;

    public function __construct()
    {
      $something = explode('/', rtrim(dirname(__FILE__), '/'));
      array_pop($something);
      $this->pluginRootDir = implode('/', $something);

      add_action('wp_enqueue_scripts', [$this, 'loadCheckoutAssets']);
      add_action('admin_enqueue_scripts', [$this, 'loadAdminAssets']);
    }

    public function loadCheckoutAssets()
    {
      if (!$this->isCheckout()) {
        return;
      }

      $assetTag    = TRUNKRS_WC_Bootstrapper::DOMAIN . '-checkout';
      $assetPhpPath = '/build/checkout.asset.php';
      $scriptPath  = '/build/checkout.js';
      $stylePath   = '/build/checkout.css';

      $this->addStylesForTag($assetTag, $stylePath);
      $this->addScriptsForTag($assetTag, $assetPhpPath, $scriptPath);

      // Inject logo URL and text color per page type so BlockShippingLabels.ts
      // can render them without relying on WC Blocks settings.
      $isCart    = is_cart();
      $useDark   = $isCart ? TRUNKRS_WC_Settings::getCartUseDarkLogo() : TRUNKRS_WC_Settings::getCheckoutUseDarkLogo();
      $textColor = $isCart ? TRUNKRS_WC_Settings::getCartTextColor()   : TRUNKRS_WC_Settings::getCheckoutTextColor();
      $logoUrl   = $useDark
        ? TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-light.svg')
        : TRUNKRS_WC_Utils::createAssetUrl('icons/trunkrs-small-indigo.svg');
      wp_add_inline_script($assetTag, 'window.trunkrsLogoUrl = ' . wp_json_encode($logoUrl) . ';', 'before');
      wp_add_inline_script($assetTag, 'window.trunkrsUseBigText = ' . wp_json_encode(TRUNKRS_WC_Settings::isBigCheckoutTextEnabled()) . ';', 'before');
      wp_add_inline_script($assetTag, 'window.trunkrsTextColor = ' . wp_json_encode($textColor) . ';', 'before');
    }

    public function loadAdminAssets()
    {
      $assetTag = TRUNKRS_WC_Bootstrapper::DOMAIN . '-admin';

      $assetPhpPath = '/build/admin.asset.php';
      $scriptPath = '/build/admin.js';
      $stylePath = '/build/admin.css';

      $this->addStylesForTag($assetTag, $stylePath);

      $screen = get_current_screen();
      $isTrunkrsAdminPage = $screen && $screen->id === 'woocommerce_page_trunkrs-wc-settings';

      if ($isTrunkrsAdminPage) {
        $this->addScriptsForTag($assetTag, $assetPhpPath, $scriptPath);
        wp_add_inline_script(
          $assetTag,
          'window.trunkrsAdminConfig = ' . wp_json_encode(TRUNKRS_WC_AdminPage::getInitialConfig()) . ';',
          'before'
        );
      }
    }

    private function isCheckout()
    {
      // Loaded before the WooCommerce check, so WC may be absent here.
      return function_exists('is_checkout') && (is_checkout() || is_cart());
    }

    private function addScriptsForTag($assetTag, $assetPhpPath, $scriptPath)
    {
      $fullAssetPhpPath = $this->pluginRootDir . $assetPhpPath;
      $assetDetails = file_exists($fullAssetPhpPath)
        ? require($fullAssetPhpPath)
        : [
          'dependencies' => [],
          'version' => filemtime($scriptPath),
        ];
      $scriptUrl = plugins_url($scriptPath, $this->pluginRootDir . '/something.php');

      wp_register_script(
        $assetTag,
        $scriptUrl,
        $assetDetails['dependencies'],
        $assetDetails['version'],
        true
      );
      wp_enqueue_script($assetTag);
    }

    private function addStylesForTag($assetTag, $stylePath)
    {
      wp_register_style(
        $assetTag,
        plugins_url($stylePath, $this->pluginRootDir . '/something.php'),
        [],
        filemtime($this->pluginRootDir . $stylePath)
      );

      wp_enqueue_style($assetTag);
    }
  }
}

new TRUNKRS_WC_AssetLoader();
