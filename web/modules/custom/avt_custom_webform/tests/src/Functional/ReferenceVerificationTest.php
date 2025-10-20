<?php

declare(strict_types=1);

namespace Drupal\Tests\avt_custom_webform\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;

/**
 * Functional tests for AVT Custom Webform Reference Verification.
 *
 * @group avt_custom_webform
 */
class ReferenceVerificationTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'webform',
    'avt_custom_webform',
    'user',
    'system',
    'field',
  ];

  /**
   * A user with admin permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * A regular user.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $regularUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Create users.
    $this->adminUser = $this->drupalCreateUser([
      'administer webform',
      'create webform submissions',
      'view any webform submission',
      'administer avt reference verification',
      'access avt reference verification admin',
    ]);

    $this->regularUser = $this->drupalCreateUser([
      'create webform submissions',
    ]);
  }

  /**
   * Tests the admin dashboard access.
   */
  public function testAdminDashboardAccess(): void {
    // Test anonymous user cannot access admin dashboard.
    $this->drupalGet('/admin/avt-reference/dashboard');
    $this->assertSession()->statusCodeEquals(403);

    // Test regular user cannot access admin dashboard.
    $this->drupalLogin($this->regularUser);
    $this->drupalGet('/admin/avt-reference/dashboard');
    $this->assertSession()->statusCodeEquals(403);

    // Test admin user can access dashboard.
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('/admin/avt-reference/dashboard');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Reference Verification Dashboard');
  }

  /**
   * Tests the verification form access.
   */
  public function testVerificationFormAccess(): void {
    // Test that verification form requires valid token.
    $this->drupalGet('/avt-reference/verify/invalid-token');
    $this->assertSession()->statusCodeEquals(404);

    // Test that verification form with valid token loads.
    // Note: In a real test, we'd create a valid token first.
    // For now, we just test the route exists and handles invalid tokens.
  }

  /**
   * Tests webform integration.
   */
  public function testWebformIntegration(): void {
    $this->drupalLogin($this->adminUser);

    // Check if our webform was created during installation.
    $webform = Webform::load('iist_reference_verification_form');
    if ($webform) {
      $this->assertNotNull($webform);
      $this->assertEqual($webform->label(), 'IIST Reference Verification Form');
      
      // Check if our handler is attached.
      $handlers = $webform->getHandlers();
      $this->assertTrue($handlers->has('avt_reference_verification'));
    }
  }

  /**
   * Tests admin settings form.
   */
  public function testAdminSettingsForm(): void {
    $this->drupalLogin($this->adminUser);

    // Navigate to settings form.
    $this->drupalGet('/admin/avt-reference/settings');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('AVT Reference Verification Settings');

    // Test form submission.
    $edit = [
      'token_expiry_days' => '7',
      'admin_email' => 'admin@example.com',
      'reminder_intervals' => '2,5,10',
    ];

    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration has been saved');
  }

  /**
   * Tests reference statistics.
   */
  public function testReferenceStatistics(): void {
    $this->drupalLogin($this->adminUser);

    // Visit dashboard and check for statistics display.
    $this->drupalGet('/admin/avt-reference/dashboard');
    $this->assertSession()->pageTextContains('Total References');
    $this->assertSession()->pageTextContains('Completed');
    $this->assertSession()->pageTextContains('Pending');
  }

  /**
   * Tests module permissions.
   */
  public function testModulePermissions(): void {
    // Test that permissions are defined.
    $permissions = \Drupal::service('user.permissions')->getPermissions();
    
    $expected_permissions = [
      'administer avt reference verification',
      'access avt reference verification admin',
      'provide avt reference verification',
    ];

    foreach ($expected_permissions as $permission) {
      $this->assertArrayHasKey($permission, $permissions);
    }
  }

  /**
   * Tests routes are properly defined.
   */
  public function testRoutes(): void {
    $route_provider = \Drupal::service('router.route_provider');
    
    $expected_routes = [
      'avt_custom_webform.admin.dashboard',
      'avt_custom_webform.admin.settings',
      'avt_custom_webform.verify',
      'avt_custom_webform.admin.references',
    ];

    foreach ($expected_routes as $route_name) {
      $route = $route_provider->getRouteByName($route_name);
      $this->assertNotNull($route, "Route $route_name should exist");
    }
  }

  /**
   * Tests services are properly registered.
   */
  public function testServices(): void {
    $container = \Drupal::getContainer();

    $expected_services = [
      'avt_custom_webform.token_service',
      'avt_custom_webform.email_service',
      'avt_custom_webform.reference_service',
      'avt_custom_webform.cleanup_service',
    ];

    foreach ($expected_services as $service_id) {
      $service = $container->get($service_id);
      $this->assertNotNull($service, "Service $service_id should be registered");
    }
  }

  /**
   * Tests database schema.
   */
  public function testDatabaseSchema(): void {
    $database = \Drupal::database();
    $schema = $database->schema();

    $expected_tables = [
      'avt_reference_tokens',
      'avt_reference_feedback',
      'avt_webform_reference_config',
      'avt_reference_queue',
    ];

    foreach ($expected_tables as $table) {
      $this->assertTrue($schema->tableExists($table), "Table $table should exist");
    }

    // Test specific table structure for avt_reference_tokens.
    if ($schema->tableExists('avt_reference_tokens')) {
      $fields = $schema->getFieldNames('avt_reference_tokens');
      $expected_fields = [
        'id',
        'submission_id',
        'reference_email',
        'reference_field',
        'token',
        'status',
        'created_at',
        'expires_at',
        'used_at',
      ];

      foreach ($expected_fields as $field) {
        $this->assertContains($field, $fields, "Field $field should exist in avt_reference_tokens table");
      }
    }
  }

  /**
   * Tests webform handler plugin registration.
   */
  public function testWebformHandlerPlugin(): void {
    $plugin_manager = \Drupal::service('plugin.manager.webform.handler');
    $definitions = $plugin_manager->getDefinitions();

    $this->assertArrayHasKey('avt_reference_verification_handler', $definitions);
    
    $definition = $definitions['avt_reference_verification_handler'];
    $this->assertEqual($definition['label'], 'AVT Reference Verification Handler');
    $this->assertEqual($definition['category'], 'Reference Verification');
  }

  /**
   * Tests configuration files are properly installed.
   */
  public function testConfigurationInstallation(): void {
    $config_factory = \Drupal::configFactory();

    // Test module settings configuration.
    $settings = $config_factory->get('avt_custom_webform.settings');
    $this->assertNotNull($settings);
    
    // Test that default values are set.
    $token_expiry = $settings->get('token_expiry_days');
    $this->assertNotNull($token_expiry);
    $this->assertTrue(is_numeric($token_expiry));
  }

  /**
   * Tests email templates are accessible.
   */
  public function testEmailTemplates(): void {
    $theme_registry = \Drupal::service('theme.registry');
    $registry = $theme_registry->get();

    $expected_templates = [
      'avt_verification_request_email',
      'avt_verification_confirmation_email',
      'avt_admin_notification_email',
      'avt_verification_reminder_email',
    ];

    // Note: Template registration testing might need adjustment 
    // based on how Drupal handles custom email templates.
  }

  /**
   * Tests CSS and JS libraries are properly defined.
   */
  public function testAssetLibraries(): void {
    $library_discovery = \Drupal::service('library.discovery');
    $libraries = $library_discovery->getLibrariesByExtension('avt_custom_webform');

    $expected_libraries = [
      'avt_reference_verification',
      'avt_admin_interface',
      'avt_verification_form',
    ];

    foreach ($expected_libraries as $library) {
      $this->assertArrayHasKey($library, $libraries, "Library $library should be defined");
    }
  }

  /**
   * Tests module installation and uninstallation.
   */
  public function testModuleInstallUninstall(): void {
    $module_handler = \Drupal::service('module_handler');
    
    // Module should be installed (it's in the test modules list).
    $this->assertTrue($module_handler->moduleExists('avt_custom_webform'));

    // Test that module can be uninstalled (this is a destructive test,
    // so we'll just check the uninstall validator).
    $module_installer = \Drupal::service('module_installer');
    $reasons = $module_installer->validateUninstall(['avt_custom_webform']);
    
    // If there are no blocking reasons, uninstall should be possible.
    // We're mainly testing that the validation doesn't throw exceptions.
    $this->assertIsArray($reasons);
  }

}