<?php
/**
 * PayPal client
 *
 * @author Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license GPL-3.0-or-later
 * @package Pronamic\WordPress\Pay\Gateways\PayPal
 */

namespace Pronamic\WordPress\Pay\Gateways\PayPal;

use Pronamic\WordPress\Http\Facades\Http;

/**
 * PayPal client
 *
 * @author Remco Tolsma
 * @version 1.0.0
 * @since 1.0.0
 */
class Client {
	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Constructs and initializes an PayPal client object.
	 *
	 * @param Config $config PayPal config.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Get Payment Data Transfer (PDT) transaction details.
	 *
	 * @link https://developer.paypal.com/api/nvp-soap/payment-data-transfer/
	 * @param string $tx Transaction ID.
	 * @return array<string, string>
	 * @throws \Exception Throws exception when PayPal does not return a `SUCCESS` response.
	 */
	public function get_pdt_transaction( $tx ) {
		$response = Http::post(
			$this->config->get_webscr_url(),
			[
				'body' => [
					'cmd' => '_notify-synch',
					'tx'  => $tx,
					'at'  => $this->config->get_pdt_token(),
				],
			]
		);

		return $this->parse_pdt_response( $response->body() );
	}

	/**
	 * Parse Payment Data Transfer (PDT) response.
	 *
	 * The first line of the response is `SUCCESS` or `FAIL`. A `SUCCESS`
	 * response is followed by the transaction details, one per line, in the
	 * URL-encoded `key=value` format.
	 *
	 * @link https://developer.paypal.com/api/nvp-soap/payment-data-transfer/
	 * @param string $body Response body.
	 * @return array<string, string>
	 * @throws \Exception Throws exception when the response is not a `SUCCESS` response.
	 */
	public function parse_pdt_response( $body ) {
		$lines = \preg_split( '/\r\n|\r|\n/', \trim( $body ) );

		if ( false === $lines ) {
			$lines = [];
		}

		$lines = \array_map( 'trim', $lines );

		$status = \array_shift( $lines );

		if ( 'SUCCESS' !== $status ) {
			throw new \Exception(
				\sprintf(
					'PayPal Payment Data Transfer (PDT) request failed: %s',
					\implode( ' ', \array_filter( \array_merge( [ $status ], $lines ) ) )
				)
			);
		}

		$data = [];

		foreach ( $lines as $line ) {
			if ( '' === $line || false === \strpos( $line, '=' ) ) {
				continue;
			}

			[ $key, $value ] = \explode( '=', $line, 2 );

			$data[ \urldecode( $key ) ] = \urldecode( $value );
		}

		return $data;
	}
}
