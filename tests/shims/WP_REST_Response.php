<?php
/**
 * Minimal WP_REST_Response and WP_REST_Server constants for unit tests.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

if ( ! class_exists( 'WP_REST_Response' ) ) {
	/**
	 * Test double of WP_REST_Response.
	 */
	class WP_REST_Response {

		/**
		 * Data.
		 *
		 * @var mixed
		 */
		public $data;

		/**
		 * Status.
		 *
		 * @var int
		 */
		public $status;

		/**
		 * Headers.
		 *
		 * @var array<string, string>
		 */
		public $headers;

		/**
		 * Constructor.
		 *
		 * @param mixed                 $data    Data.
		 * @param int                   $status  Status.
		 * @param array<string, string> $headers Headers.
		 */
		public function __construct( $data = null, $status = 200, $headers = array() ) {
			$this->data    = $data;
			$this->status  = $status;
			$this->headers = $headers;
		}

		/**
		 * Data.
		 *
		 * @return mixed
		 */
		public function get_data() {
			return $this->data;
		}

		/**
		 * Status.
		 */
		public function get_status(): int {
			return $this->status;
		}

		/**
		 * Headers.
		 *
		 * @return array<string, string>
		 */
		public function get_headers(): array {
			return $this->headers;
		}

		/**
		 * Sets a header.
		 *
		 * @param string $key   Name.
		 * @param string $value Value.
		 */
		public function header( $key, $value ): void {
			$this->headers[ $key ] = $value;
		}
	}
}

if ( ! class_exists( 'WP_REST_Server' ) ) {
	/**
	 * Constants of WP_REST_Server.
	 */
	class WP_REST_Server {
		const READABLE  = 'GET';
		const CREATABLE = 'POST';
		const EDITABLE  = 'POST, PUT, PATCH';
		const DELETABLE = 'DELETE';
		const ALLMETHODS = 'GET, POST, PUT, PATCH, DELETE';
	}
}
