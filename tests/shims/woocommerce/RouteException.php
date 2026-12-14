<?php
/**
 * Store API exception double (same constructor as WooCommerce).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Automattic\WooCommerce\StoreApi\Exceptions;

/**
 * RouteException double.
 */
class RouteException extends \Exception {

	/**
	 * Error code.
	 *
	 * @var string
	 */
	public $error_code;

	/**
	 * Constructor.
	 *
	 * @param string $error_code      Code.
	 * @param string $message         Message.
	 * @param int    $http_status_code Status.
	 * @param array  $additional_data Data.
	 */
	public function __construct( $error_code, $message, $http_status_code = 500, $additional_data = array() ) {
		$this->error_code = $error_code;
		unset( $additional_data );
		parent::__construct( $message, $http_status_code );
	}

	/**
	 * Error code.
	 */
	public function getErrorCode() {
		return $this->error_code;
	}
}
