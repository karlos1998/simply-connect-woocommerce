<?php

namespace SimplyConnect\WooCommerce\Tests;

use PHPUnit\Framework\TestCase;
use SimplyConnect\WooCommerce\Domain\TemplateRenderer;

final class TemplateRendererTest extends TestCase {
	public function test_renders_only_allowlisted_plain_text_values(): void {
		$result = ( new TemplateRenderer() )->render(
			'Hello {customer_first_name}, order {order_number}; {unknown}',
			array( 'customer_first_name' => '<b>Jan</b>', 'order_number' => "12\n34", 'unknown' => 'secret' )
		);
		self::assertSame( 'Hello Jan, order 12 34; {unknown}', $result );
	}
}
