<?php

declare(strict_types=1);

namespace Drupal\Tests\avt_custom_webform\Unit;

use Drupal\avt_custom_webform\Service\TokenService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Tests\UnitTestCase;

/**
 * Unit tests for TokenService.
 *
 * @coversDefaultClass \Drupal\avt_custom_webform\Service\TokenService
 * @group avt_custom_webform
 */
class TokenServiceTest extends UnitTestCase {

  /**
   * The token service under test.
   *
   * @var \Drupal\avt_custom_webform\Service\TokenService
   */
  protected TokenService $tokenService;

  /**
   * Mock database connection.
   */
  protected $database;

  /**
   * Mock config factory.
   */
  protected $configFactory;

  /**
   * Mock logger factory.
   */
  protected $loggerFactory;

  /**
   * Mock logger channel.
   */
  protected $logger;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->database = $this->createMock(Connection::class);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->loggerFactory = $this->createMock(LoggerChannelFactoryInterface::class);
    $this->logger = $this->createMock(LoggerChannelInterface::class);

    $this->loggerFactory->method('get')
      ->with('avt_custom_webform')
      ->willReturn($this->logger);

    // Mock config.
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')
      ->willReturnMap([
        ['token_expiry_days', 14],
        ['token_length', 32],
      ]);

    $this->configFactory->method('get')
      ->with('avt_custom_webform.settings')
      ->willReturn($config);

    $this->tokenService = new TokenService(
      $this->database,
      $this->configFactory,
      $this->loggerFactory
    );
  }

  /**
   * Tests token generation.
   *
   * @covers ::generateToken
   */
  public function testGenerateToken(): void {
    $submission_id = 123;
    $reference_email = 'test@example.com';
    $reference_field = 'reference_1';

    // Mock database insert.
    $insert = $this->createMock(\Drupal\Core\Database\Query\Insert::class);
    $insert->method('fields')->willReturnSelf();
    $insert->method('execute')->willReturn(1);

    $this->database->method('insert')
      ->with('avt_reference_tokens')
      ->willReturn($insert);

    $token = $this->tokenService->generateToken($submission_id, $reference_email, $reference_field);

    $this->assertIsString($token);
    $this->assertEquals(32, strlen($token));
    $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $token);
  }

  /**
   * Tests token validation with valid token.
   *
   * @covers ::validateToken
   */
  public function testValidateTokenValid(): void {
    $token = 'valid_token_123456789012345678901';

    // Mock database select.
    $select = $this->createMock(\Drupal\Core\Database\Query\Select::class);
    $select->method('fields')->willReturnSelf();
    $select->method('condition')->willReturnSelf();
    $select->method('range')->willReturnSelf();
    
    $result = $this->createMock(\Drupal\Core\Database\StatementInterface::class);
    $result->method('fetchAssoc')->willReturn([
      'id' => 1,
      'submission_id' => 123,
      'reference_email' => 'test@example.com',
      'reference_field' => 'reference_1',
      'status' => 'pending',
      'expires_at' => time() + 86400, // 24 hours from now
    ]);

    $select->method('execute')->willReturn($result);
    $this->database->method('select')
      ->with('avt_reference_tokens')
      ->willReturn($select);

    $tokenData = $this->tokenService->validateToken($token);

    $this->assertIsArray($tokenData);
    $this->assertEquals(123, $tokenData['submission_id']);
    $this->assertEquals('test@example.com', $tokenData['reference_email']);
  }

  /**
   * Tests token validation with expired token.
   *
   * @covers ::validateToken
   */
  public function testValidateTokenExpired(): void {
    $token = 'expired_token_123456789012345678901';

    // Mock database select.
    $select = $this->createMock(\Drupal\Core\Database\Query\Select::class);
    $select->method('fields')->willReturnSelf();
    $select->method('condition')->willReturnSelf();
    $select->method('range')->willReturnSelf();
    
    $result = $this->createMock(\Drupal\Core\Database\StatementInterface::class);
    $result->method('fetchAssoc')->willReturn([
      'id' => 1,
      'submission_id' => 123,
      'reference_email' => 'test@example.com',
      'reference_field' => 'reference_1',
      'status' => 'pending',
      'expires_at' => time() - 86400, // 24 hours ago (expired)
    ]);

    $select->method('execute')->willReturn($result);
    $this->database->method('select')
      ->with('avt_reference_tokens')
      ->willReturn($select);

    $tokenData = $this->tokenService->validateToken($token);

    $this->assertFalse($tokenData);
  }

  /**
   * Tests token validation with non-existent token.
   *
   * @covers ::validateToken
   */
  public function testValidateTokenNotFound(): void {
    $token = 'nonexistent_token_12345678901234567890';

    // Mock database select.
    $select = $this->createMock(\Drupal\Core\Database\Query\Select::class);
    $select->method('fields')->willReturnSelf();
    $select->method('condition')->willReturnSelf();
    $select->method('range')->willReturnSelf();
    
    $result = $this->createMock(\Drupal\Core\Database\StatementInterface::class);
    $result->method('fetchAssoc')->willReturn(FALSE);

    $select->method('execute')->willReturn($result);
    $this->database->method('select')
      ->with('avt_reference_tokens')
      ->willReturn($select);

    $tokenData = $this->tokenService->validateToken($token);

    $this->assertFalse($tokenData);
  }

  /**
   * Tests marking token as used.
   *
   * @covers ::markTokenAsUsed
   */
  public function testMarkTokenAsUsed(): void {
    $token = 'valid_token_123456789012345678901';

    // Mock database update.
    $update = $this->createMock(\Drupal\Core\Database\Query\Update::class);
    $update->method('fields')->willReturnSelf();
    $update->method('condition')->willReturnSelf();
    $update->method('execute')->willReturn(1);

    $this->database->method('update')
      ->with('avt_reference_tokens')
      ->willReturn($update);

    $result = $this->tokenService->markTokenAsUsed($token);

    $this->assertTrue($result);
  }

  /**
   * Tests getting tokens by submission ID.
   *
   * @covers ::getTokensBySubmissionId
   */
  public function testGetTokensBySubmissionId(): void {
    $submission_id = 123;

    // Mock database select.
    $select = $this->createMock(\Drupal\Core\Database\Query\Select::class);
    $select->method('fields')->willReturnSelf();
    $select->method('condition')->willReturnSelf();
    $select->method('orderBy')->willReturnSelf();
    
    $result = $this->createMock(\Drupal\Core\Database\StatementInterface::class);
    $result->method('fetchAll')->willReturn([
      (object) [
        'id' => 1,
        'token' => 'token1',
        'reference_email' => 'ref1@example.com',
        'status' => 'pending',
      ],
      (object) [
        'id' => 2,
        'token' => 'token2',
        'reference_email' => 'ref2@example.com',
        'status' => 'completed',
      ],
    ]);

    $select->method('execute')->willReturn($result);
    $this->database->method('select')
      ->with('avt_reference_tokens')
      ->willReturn($select);

    $tokens = $this->tokenService->getTokensBySubmissionId($submission_id);

    $this->assertIsArray($tokens);
    $this->assertCount(2, $tokens);
    $this->assertEquals('token1', $tokens[0]->token);
    $this->assertEquals('ref1@example.com', $tokens[0]->reference_email);
  }

  /**
   * Tests getting expired tokens.
   *
   * @covers ::getExpiredTokens
   */
  public function testGetExpiredTokens(): void {
    // Mock database select.
    $select = $this->createMock(\Drupal\Core\Database\Query\Select::class);
    $select->method('fields')->willReturnSelf();
    $select->method('condition')->willReturnSelf();
    $select->method('orderBy')->willReturnSelf();
    
    $result = $this->createMock(\Drupal\Core\Database\StatementInterface::class);
    $result->method('fetchAll')->willReturn([
      (object) [
        'id' => 1,
        'token' => 'expired_token1',
        'reference_email' => 'ref1@example.com',
        'status' => 'pending',
        'expires_at' => time() - 86400,
      ],
    ]);

    $select->method('execute')->willReturn($result);
    $this->database->method('select')
      ->with('avt_reference_tokens')
      ->willReturn($select);

    $expiredTokens = $this->tokenService->getExpiredTokens();

    $this->assertIsArray($expiredTokens);
    $this->assertCount(1, $expiredTokens);
    $this->assertEquals('expired_token1', $expiredTokens[0]->token);
  }

  /**
   * Tests cleanup of expired tokens.
   *
   * @covers ::cleanupExpiredTokens
   */
  public function testCleanupExpiredTokens(): void {
    // Mock database delete.
    $delete = $this->createMock(\Drupal\Core\Database\Query\Delete::class);
    $delete->method('condition')->willReturnSelf();
    $delete->method('execute')->willReturn(5); // 5 tokens deleted

    $this->database->method('delete')
      ->with('avt_reference_tokens')
      ->willReturn($delete);

    $deletedCount = $this->tokenService->cleanupExpiredTokens();

    $this->assertEquals(5, $deletedCount);
  }

  /**
   * Tests token uniqueness.
   *
   * @covers ::generateToken
   */
  public function testTokenUniqueness(): void {
    $submission_id = 123;
    $reference_email = 'test@example.com';
    $reference_field = 'reference_1';

    // Mock database insert.
    $insert = $this->createMock(\Drupal\Core\Database\Query\Insert::class);
    $insert->method('fields')->willReturnSelf();
    $insert->method('execute')->willReturn(1);

    $this->database->method('insert')
      ->with('avt_reference_tokens')
      ->willReturn($insert);

    // Generate multiple tokens and ensure they're unique.
    $tokens = [];
    for ($i = 0; $i < 10; $i++) {
      $token = $this->tokenService->generateToken($submission_id, $reference_email, $reference_field);
      $this->assertNotContains($token, $tokens, 'Generated token should be unique');
      $tokens[] = $token;
    }
  }

  /**
   * Tests token format validation.
   *
   * @covers ::generateToken
   */
  public function testTokenFormat(): void {
    $submission_id = 123;
    $reference_email = 'test@example.com';
    $reference_field = 'reference_1';

    // Mock database insert.
    $insert = $this->createMock(\Drupal\Core\Database\Query\Insert::class);
    $insert->method('fields')->willReturnSelf();
    $insert->method('execute')->willReturn(1);

    $this->database->method('insert')
      ->with('avt_reference_tokens')
      ->willReturn($insert);

    $token = $this->tokenService->generateToken($submission_id, $reference_email, $reference_field);

    // Test token format.
    $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{32}$/', $token);
    $this->assertDoesNotMatchRegularExpression('/[^a-zA-Z0-9]/', $token);
  }

}