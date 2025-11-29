<?php

namespace Drupal\avt_conference\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

/**
 * Defines the Payment Gateway Config entity.
 *
 * @ConfigEntityType(
 *   id = "payment_gateway_config",
 *   label = @Translation("Payment Gateway Configuration"),
 *   handlers = {
 *     "list_builder" = "Drupal\avt_conference\Entity\PaymentGatewayConfigListBuilder",
 *     "form" = {
 *       "add" = "Drupal\avt_conference\Form\PaymentGatewayConfigForm",
 *       "edit" = "Drupal\avt_conference\Form\PaymentGatewayConfigForm",
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm"
 *     },
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider",
 *     },
 *   },
 *   config_prefix = "payment_gateway_config",
 *   admin_permission = "administer site configuration",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid"
 *   },
 *   links = {
 *     "canonical" = "/admin/conference/payment-gateway/{payment_gateway_config}",
 *     "add-form" = "/admin/conference/payment-gateway/add",
 *     "edit-form" = "/admin/conference/payment-gateway/{payment_gateway_config}/edit",
 *     "delete-form" = "/admin/conference/payment-gateway/{payment_gateway_config}/delete",
 *     "collection" = "/admin/conference/payment-gateways"
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "gateway_type",
 *     "api_key",
 *     "api_secret",
 *     "webhook_secret",
 *     "test_mode",
 *     "currency",
 *     "status"
 *   }
 * )
 */
class PaymentGatewayConfig extends ConfigEntityBase {

  /**
   * The Payment Gateway Config ID.
   *
   * @var string
   */
  protected $id;

  /**
   * The Payment Gateway Config label.
   *
   * @var string
   */
  protected $label;

  /**
   * Gateway type (razorpay, paypal, stripe).
   *
   * @var string
   */
  protected $gateway_type;

  /**
   * API Key.
   *
   * @var string
   */
  protected $api_key;

  /**
   * API Secret.
   *
   * @var string
   */
  protected $api_secret;

  /**
   * Webhook Secret.
   *
   * @var string
   */
  protected $webhook_secret;

  /**
   * Test mode flag.
   *
   * @var bool
   */
  protected $test_mode = TRUE;

  /**
   * Currency code (INR, USD, EUR).
   *
   * @var string
   */
  protected $currency = 'INR';

  /**
   * Status flag.
   *
   * @var bool
   */
  protected $status = TRUE;

  /**
   * Gets the gateway type.
   *
   * @return string
   *   The gateway type.
   */
  public function getGatewayType() {
    return $this->gateway_type;
  }

  /**
   * Gets the API key.
   *
   * @return string
   *   The API key.
   */
  public function getApiKey() {
    return $this->api_key;
  }

  /**
   * Gets the API secret.
   *
   * @return string
   *   The API secret.
   */
  public function getApiSecret() {
    return $this->api_secret;
  }

  /**
   * Gets the webhook secret.
   *
   * @return string
   *   The webhook secret.
   */
  public function getWebhookSecret() {
    return $this->webhook_secret;
  }

  /**
   * Checks if test mode is enabled.
   *
   * @return bool
   *   TRUE if test mode is enabled.
   */
  public function isTestMode() {
    return (bool) $this->test_mode;
  }

  /**
   * Gets the currency code.
   *
   * @return string
   *   The currency code.
   */
  public function getCurrency() {
    return $this->currency;
  }

  /**
   * Checks if the gateway is enabled.
   *
   * @return bool
   *   TRUE if enabled.
   */
  public function isEnabled() {
    return (bool) $this->status;
  }

}
