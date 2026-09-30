<?php

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('TRUNKRS_WC_WebhookReceiver')) {
  /**
   * Registers a WordPress REST API endpoint that receives Trunkrs V2 shipment
   * events and syncs them back to the corresponding WooCommerce order.
   *
   * Endpoint: POST /wp-json/trunkrs/v1/webhook
   *
   * The request must carry the header:
   *   X-API-Token: <value matching the stored webhook secret>
   *
   * Expected V2 payload (event envelope):
   * {
   *   "count": 1,
   *   "events": [
   *     {
   *       "type": "onStateUpdate",
   *       "recordedAt": "2024-06-01T18:00:00.000Z",
   *       "data": {
   *         "trunkrsNr": 123456,
   *         "orderReference": "wc_order_...",
   *         "state": {
   *           "code": "SHIPMENT_DELIVERED",
   *           "reasonCode": null,
   *           "timestamp": "2024-06-01T18:00:00.000Z"
   *         }
   *       }
   *     }
   *   ]
   * }
   */
  class TRUNKRS_WC_WebhookReceiver
  {
    const NAMESPACE = 'trunkrs/v1';
    const ROUTE     = '/webhook';

    /**
     * Shipment states that are final for a parcel. Events arrive via a
     * standard (non-FIFO) SQS queue, so an older in-transit event can be
     * delivered after a terminal one — especially during a DLQ redrive.
     */
    const TERMINAL_STATES = [
      'SHIPMENT_DELIVERED',
      'SHIPMENT_DELIVERED_TO_NEIGHBOR',
      'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER',
      'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS',
    ];

    /**
     * Whether an incoming state would regress a terminal state and must be
     * ignored (out-of-order delivery). Terminal → terminal is allowed.
     */
    public static function isStateRegression(string $currentState, string $incomingState): bool
    {
      return in_array($currentState, self::TERMINAL_STATES, true)
        && !in_array($incomingState, self::TERMINAL_STATES, true);
    }

    public function __construct()
    {
      add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
      register_rest_route(self::NAMESPACE, self::ROUTE, [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this, 'handleEvent'],
        'permission_callback' => [$this, 'validateToken'],
      ]);
    }

    /**
     * Validates the incoming request by comparing the X-API-Token header
     * against the stored webhook secret using a timing-safe comparison.
     */
    public function validateToken(WP_REST_Request $request): bool
    {
      $secret = TRUNKRS_WC_Settings::getWebhookSecret();

      if (empty($secret)) {
        return false;
      }

      $token = $request->get_header('X-API-Token') ?? '';

      return hash_equals($secret, $token);
    }

    /**
     * Handles incoming Trunkrs V2 webhook events.
     * Processes each event in the envelope independently.
     */
    public function handleEvent(WP_REST_Request $request): WP_REST_Response
    {
      $payload = $request->get_json_params();
      $events  = $payload['events'] ?? [];

      if (empty($events)) {
        return new WP_REST_Response(['status' => 'no_events'], 200);
      }

      foreach ($events as $event) {
        $type      = sanitize_text_field($event['type'] ?? '');
        $data      = $event['data'] ?? [];
        $trunkrsNr = sanitize_text_field((string) ($data['trunkrsNr'] ?? ''));

        if (empty($trunkrsNr)) {
          continue;
        }

        $wcOrder = TRUNKRS_WC_Order::findByTrunkrsNr($trunkrsNr);
        if (is_null($wcOrder)) {
          // Unknown shipment — return 200 so Trunkrs does not retry.
          continue;
        }

        $trunkrsOrder = new TRUNKRS_WC_Order($wcOrder);

        if ($type === 'onStateUpdate') {
          $stateCode = sanitize_text_field($data['state']['code'] ?? '');
          if (!empty($stateCode)) {
            // Ignore out-of-order events: never let an in-transit state
            // overwrite a terminal one (standard SQS queue → no ordering
            // guarantee, particularly during DLQ redrives).
            $currentState = (string) TRUNKRS_WC_Utils::getOrderMeta($wcOrder, '_trunkrs_wc_shipment_state');
            if (self::isStateRegression($currentState, $stateCode)) {
              continue;
            }

            // Queue the badge state update BEFORE applyStatusUpdate so it is
            // included in whichever save() fires first (update_status saves
            // internally, which would otherwise run before we queued this change).
            TRUNKRS_WC_Utils::updateOrderMeta($wcOrder, '_trunkrs_wc_shipment_state', $stateCode);
            $trunkrsOrder->applyStatusUpdate($stateCode);
            // Also update the state in the multi-parcel array (saves the order).
            $trunkrsOrder->updateParcelState($trunkrsNr, $stateCode);
          }
        } elseif ($type === 'onCancellation') {
          $stateCode = sanitize_text_field($data['state']['code'] ?? 'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS');
          // Mark the shipment as cancelled in order meta.
          $trunkrsOrder->isCancelled = true;
          TRUNKRS_WC_Utils::updateOrderMeta($wcOrder, '_trunkrs_wc_shipment_state', $stateCode);
          $trunkrsOrder->save();
          $trunkrsOrder->applyStatusUpdate($stateCode);
          $trunkrsOrder->updateParcelState($trunkrsNr, 'CANCELLED');
        }
      }

      return new WP_REST_Response(['status' => 'ok'], 200);
    }
  }
}

new TRUNKRS_WC_WebhookReceiver();
