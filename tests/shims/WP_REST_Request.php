<?php
/**
 * Minimal WP_REST_Request for unit tests.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

if ( class_exists( 'WP_REST_Request' ) ) {
	return;
}

/**
 * Test double of WP_REST_Request.
 */
class WP_REST_Request implements ArrayAccess {

	/**
	 * Method.
	 *
	 * @var string
	 */
	protected $method;

	/**
	 * Route.
	 *
	 * @var string
	 */
	protected $route;

	/**
	 * Params (URL, query and body merged).
	 *
	 * @var array<string, mixed>
	 */
	protected $params = array();

	/**
	 * JSON body params.
	 *
	 * @var array<string, mixed>|null
	 */
	protected $json = null;

	/**
	 * Headers (lower case keys).
	 *
	 * @var array<string, string>
	 */
	protected $headers = array();

	/**
	 * Constructor.
	 *
	 * @param string $method Method.
	 * @param string $route  Route.
	 */
	public function __construct( $method = '', $route = '' ) {
		$this->method = $method;
		$this->route  = $route;
	}

	/**
	 * Method.
	 */
	public function get_method(): string {
		return $this->method;
	}

	/**
	 * Route.
	 */
	public function get_route(): string {
		return $this->route;
	}

	/**
	 * Header value.
	 *
	 * @param string $key Name.
	 */
	public function get_header( $key ): ?string {
		$key = strtolower( str_replace( '-', '_', $key ) );
		return $this->headers[ $key ] ?? null;
	}

	/**
	 * Sets a header.
	 *
	 * @param string $key   Name.
	 * @param string $value Value.
	 */
	public function set_header( $key, $value ): void {
		$this->headers[ strtolower( str_replace( '-', '_', $key ) ) ] = $value;
	}

	/**
	 * Param.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function get_param( $key ) {
		if ( is_array( $this->json ) && array_key_exists( $key, $this->json ) ) {
			return $this->json[ $key ];
		}
		return $this->params[ $key ] ?? null;
	}

	/**
	 * Sets a param.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 */
	public function set_param( $key, $value ): void {
		$this->params[ $key ] = $value;
	}

	/**
	 * All params.
	 *
	 * @return array<string, mixed>
	 */
	public function get_params(): array {
		return array_merge( $this->params, is_array( $this->json ) ? $this->json : array() );
	}

	/**
	 * URL params (same store in this double).
	 *
	 * @return array<string, mixed>
	 */
	public function get_url_params(): array {
		return $this->params;
	}

	/**
	 * Query params (same store in this double).
	 *
	 * @return array<string, mixed>
	 */
	public function get_query_params(): array {
		return $this->params;
	}

	/**
	 * JSON body.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_json_params() {
		return $this->json;
	}

	/**
	 * Sets the JSON body.
	 *
	 * @param array<string, mixed>|null $json Body.
	 */
	public function set_json_params( $json ): void {
		$this->json = $json;
	}

	/**
	 * Sets the body (JSON text).
	 *
	 * @param string $body Body.
	 */
	public function set_body( $body ): void {
		$data       = json_decode( (string) $body, true );
		$this->json = is_array( $data ) ? $data : null;
	}

	/**
	 * ArrayAccess.
	 *
	 * @param mixed $offset Offset.
	 */
	#[\ReturnTypeWillChange]
	public function offsetExists( $offset ) {
		return null !== $this->get_param( (string) $offset );
	}

	/**
	 * ArrayAccess.
	 *
	 * @param mixed $offset Offset.
	 * @return mixed
	 */
	#[\ReturnTypeWillChange]
	public function offsetGet( $offset ) {
		return $this->get_param( (string) $offset );
	}

	/**
	 * ArrayAccess.
	 *
	 * @param mixed $offset Offset.
	 * @param mixed $value  Value.
	 */
	#[\ReturnTypeWillChange]
	public function offsetSet( $offset, $value ) {
		$this->set_param( (string) $offset, $value );
	}

	/**
	 * ArrayAccess.
	 *
	 * @param mixed $offset Offset.
	 */
	#[\ReturnTypeWillChange]
	public function offsetUnset( $offset ) {
		unset( $this->params[ (string) $offset ] );
	}
}
