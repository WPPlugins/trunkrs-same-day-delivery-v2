<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_PortalCallback')) {
  /**
   * Registers a WordPress REST API endpoint that receives portal-side
   * callback notifications (schedule changes, plan updates, etc.)
   * and takes action in the plugin accordingly.
   *
   * Endpoint: POST /wp-json/trunkrs/v1/portal-callback
   *
   * The request must carry the header:
   *   X-Callback-Token: <value matching the stored callback token>
   *
   * Expected payload:
   * {
   *   "event": "integration_updated" | "plan_changed",
   *   "integrationId": "...",
   *   "organizationId": "...",
   *   ...optional event-specific data
   * }
   */
  class TRUNKRS_WC_PortalCallback
  {
    const NAMESPACE = 'trunkrs/v1';
    const ROUTE     = '/portal-callback';

    public function __construct()
    {
      add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
      register_rest_route(self::NAMESPACE, self::ROUTE, [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this, 'handleCallback'],
        'permission_callback' => [$this, 'validateToken'],
      ]);
    }

    /**
     * Validates the incoming request by comparing the X-Callback-Token header
     * against the stored callback token using a timing-safe comparison.
     */
    public function validateToken(WP_REST_Request $request): bool
    {
      $storedToken = TRUNKRS_WC_Settings::getOrCreateCallbackToken();

      if (empty($storedToken)) {
        return false;
      }

      $token = $request->get_header('X-Callback-Token') ?? '';

      return hash_equals($storedToken, $token);
    }

    /**
     * Handles incoming portal callback events.
     */
    public function handleCallback(WP_REST_Request $request): WP_REST_Response
    {
      $payload = $request->get_json_params();
      $event   = sanitize_text_field($payload['event'] ?? '');

      switch ($event) {
        case 'integration_updated':
          $this->handleIntegrationUpdated();
          break;

        case 'plan_changed':
          $this->handlePlanChanged($payload);
          break;

        default:
          return new WP_REST_Response(['status' => 'unknown_event'], 200);
      }

      return new WP_REST_Response(['status' => 'ok'], 200);
    }

    /**
     * Handles schedule/visibility/pricing changes: clear all rate caches
     * so the checkout immediately reflects the new portal configuration.
     * Also pulls the current cutoffTimeOverride from the portal so the
     * local setting stays in sync when the portal side changes it.
     */
    private function handleIntegrationUpdated(): void
    {
      TRUNKRS_WC_AdminEndpoints::clearAllTrunkrsTransients();

      // Pull cutoff override from portal and update local setting if it differs.
      $portalCutoff = TRUNKRS_WC_Api::fetchPortalCutoffOverride();
      if ($portalCutoff !== TRUNKRS_WC_Settings::getCutoffTimeOverride()) {
        TRUNKRS_WC_Settings::setCutoffTimeOverride($portalCutoff);
      }
    }

    /**
     * Handles plan changes: update the stored merchant plan and root org flag.
     * If a new plan name is provided in the payload, use it directly;
     * otherwise the merchant will see the update on next reconnect.
     */
    private function handlePlanChanged(array $payload): void
    {
      $plan = sanitize_text_field($payload['plan'] ?? '');
      if (!empty($plan)) {
        TRUNKRS_WC_Settings::setMerchantPlan($plan);
      }

      $isRoot = $payload['isRootOrganization'] ?? null;
      if (is_bool($isRoot)) {
        TRUNKRS_WC_Settings::setIsRootOrganization($isRoot);
      }

      // Also clear caches since plan changes may affect available rates.
      TRUNKRS_WC_AdminEndpoints::clearAllTrunkrsTransients();
    }
  }
}

new TRUNKRS_WC_PortalCallback();
