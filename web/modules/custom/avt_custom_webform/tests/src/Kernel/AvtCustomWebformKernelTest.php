<?php

declare(strict_types=1);

namespace Drupal\Tests\avt_custom_webform\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Kernel tests for AVT Custom Webform module.
 *
 * @group avt_custom_webform
 */
class AvtCustomWebformKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'webform',
    'avt_custom_webform',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['avt_custom_webform']);
    $this->installSchema('avt_custom_webform', [
      'avt_reference_tokens',
      'avt_reference_feedback', 
      'avt_webform_reference_config',
      'avt_reference_queue',
    ]);
  }

  /**
   * Tests that services are properly registered and accessible.
   */
  public function testServicesRegistration() {
    $container = $this->container;

    // Test token service.
    $token_service = $container->get('avt_custom_webform.token_service');
    $this->assertInstanceOf('\Drupal\avt_custom_webform\Service\TokenService', $token_service);

    // Test communication helper (replaces old email service).
    $communication_helper = $container->get('avt_custom_webform.communication_helper');
    $this->assertInstanceOf('\Drupal\avt_custom_webform\Helper\AvtCommunicationHelper', $communication_helper);

    // Test reference service.
    $reference_service = $container->get('avt_custom_webform.reference_service');
    $this->assertInstanceOf('\Drupal\avt_custom_webform\Service\ReferenceService', $reference_service);

    // Test cleanup service.
    $cleanup_service = $container->get('avt_custom_webform.cleanup_service');
    $this->assertInstanceOf('\Drupal\avt_custom_webform\Service\CleanupService', $cleanup_service);
  }

  /**
   * Tests that configuration is properly installed.
   */
  public function testConfigurationInstallation() {
    $config = $this->config('avt_custom_webform.settings');
    
    // Test that configuration exists and has expected values.
    $this->assertNotNull($config->get('token_expiry_days'));
    $this->assertNotNull($config->get('admin_email'));
    $this->assertNotNull($config->get('reminder_intervals'));
    
    // Test default values.
    $this->assertEquals(14, $config->get('token_expiry_days'));
    $this->assertEquals('admissions@iist.ac.in', $config->get('admin_email'));
  }

  /**
   * Tests that database tables are created.
   */
  public function testDatabaseTables() {
    $database = $this->container->get('database');
    $schema = $database->schema();

    $tables = [
      'avt_reference_tokens',
      'avt_reference_feedback',
      'avt_webform_reference_config', 
      'avt_reference_queue',
    ];

    foreach ($tables as $table) {
      $this->assertTrue($schema->tableExists($table), "Table $table should exist");
    }
  }

  /**
   * Tests token generation functionality.
   */
  public function testTokenGeneration() {
    $token_service = $this->container->get('avt_custom_webform.token_service');
    
    // Generate a token.
    $submission_id = 123;
    $reference_email = 'test@example.com';
    $reference_field = 'reference_1';
    
    $token = $token_service->generateToken($submission_id, $reference_email, $reference_field);
    
    // Test token properties.
    $this->assertIsString($token);
    $this->assertEquals(32, strlen($token));
    $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $token);
    
    // Test token uniqueness.
    $token2 = $token_service->generateToken($submission_id, $reference_email, $reference_field);
    $this->assertNotEquals($token, $token2);
  }

  /**
   * Tests reference service functionality.
   */
  public function testReferenceService() {
    $reference_service = $this->container->get('avt_custom_webform.reference_service');
    
    // Test that service methods exist and are callable.
    $this->assertTrue(method_exists($reference_service, 'createReferenceTokens'));
    $this->assertTrue(method_exists($reference_service, 'getSubmissionReferences'));
    $this->assertTrue(method_exists($reference_service, 'getStatistics'));
  }

  /**
   * Tests webform handler plugin is registered.
   */
  public function testWebformHandlerPlugin() {
    $plugin_manager = $this->container->get('plugin.manager.webform.handler');
    $definitions = $plugin_manager->getDefinitions();
    
    $this->assertArrayHasKey('avt_reference_verification_handler', $definitions);
    
    $definition = $definitions['avt_reference_verification_handler'];
    $this->assertEquals('AVT Reference Verification Handler', $definition['label']);
  }

  /**
   * Tests module permissions are defined.
   */
  public function testPermissions() {
    $permissions = $this->container->get('user.permissions')->getPermissions();
    
    $expected_permissions = [
      'administer avt reference verification',
      'access avt reference verification admin', 
      'provide avt reference verification',
    ];
    
    foreach ($expected_permissions as $permission) {
      $this->assertArrayHasKey($permission, $permissions);
    }
  }

}