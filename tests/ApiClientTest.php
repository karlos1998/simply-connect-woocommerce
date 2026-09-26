<?php

namespace SimplyConnect\WooCommerce\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SimplyConnect\WooCommerce\Api\ApiClient;
use SimplyConnect\WooCommerce\Api\ApiException;
use SimplyConnect\WooCommerce\Api\HttpResponse;
use SimplyConnect\WooCommerce\Api\UnknownOutcomeException;

final class ApiClientTest extends TestCase {
	public function test_sends_sms_with_idempotency_key(): void {
		$transport = new FakeTransport( new HttpResponse( 202, '{"messageId":"m","dispatchId":"d","commandId":"c","status":"ACCEPTED"}', array( 'X-Correlation-Id' => 'corr' ) ) );
		$receipt = ( new ApiClient( $transport, 'https://api.example.test', 'secret' ) )->send_sms( 'endpoint', '+48123456789', 'Hello', 'stable-key' );
		self::assertSame( 'm', $receipt['messageId'] );
		self::assertSame( 'stable-key', $transport->requests[0]['headers']['Idempotency-Key'] );
		self::assertSame( 'secret', $transport->requests[0]['headers']['X-API-Key'] );
	}

	public function test_network_loss_after_post_is_unknown(): void {
		$this->expectException( UnknownOutcomeException::class );
		( new ApiClient( new FakeTransport( new RuntimeException( 'timeout' ) ), 'https://api.example.test', 'secret' ) )->send_sms( 'endpoint', '+48123456789', 'Hello', 'stable-key' );
	}

	public function test_problem_details_are_mapped(): void {
		$client = new ApiClient( new FakeTransport( new HttpResponse( 429, '{"detail":"Slow down","code":"RATE_LIMIT"}', array( 'Retry-After' => '20' ) ) ), 'https://api.example.test', 'secret' );
		try {
			$client->endpoints();
			self::fail( 'Expected exception.' );
		} catch ( ApiException $exception ) {
			self::assertSame( 'rate_limit', $exception->kind );
			self::assertSame( 20, $exception->retry_after );
		}
	}
}
