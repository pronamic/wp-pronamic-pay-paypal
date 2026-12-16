<?php
/**
 * Client test
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-3.0-or-later
 * @package   Pronamic\WordPress\Pay\Gateways\PayPal
 */

namespace Pronamic\WordPress\Pay\Gateways\PayPal;

/**
 * Client test
 *
 * @author  Remco Tolsma
 * @version 1.0.0
 * @since   1.0.0
 */
class ClientTest extends \WP_UnitTestCase {
	/**
	 * Client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Setup.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->client = new Client(
			new Config(
				'https://www.sandbox.paypal.com/cgi-bin/webscr',
				'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr',
				'info@pronamic.nl',
				'token'
			)
		);
	}

	/**
	 * Test parsing a `SUCCESS` PDT response.
	 */
	public function test_parse_pdt_response_success() {
		$body = "SUCCESS\n" .
			"mc_gross=19.95\n" .
			"custom=123\n" .
			"payment_status=Completed\n" .
			"txn_id=5X123456AB1234567\n" .
			"item_name1=Test+item+%26+more\n" .
			"\n";

		$data = $this->client->parse_pdt_response( $body );

		$this->assertSame(
			[
				'mc_gross'       => '19.95',
				'custom'         => '123',
				'payment_status' => 'Completed',
				'txn_id'         => '5X123456AB1234567',
				'item_name1'     => 'Test item & more',
			],
			$data
		);
	}

	/**
	 * Test parsing a `FAIL` PDT response.
	 */
	public function test_parse_pdt_response_fail() {
		$this->expectException( \Throwable::class );
		$this->expectExceptionMessage( 'FAIL Error: 4002' );

		$this->client->parse_pdt_response( "FAIL\nError: 4002\n" );
	}
}
