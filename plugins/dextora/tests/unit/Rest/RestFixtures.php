<?php
/**
 * Shared fixtures of the REST controller tests: route capture and a core plugin instance.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;

/**
 * Captures register_rest_route() calls and builds a Plugin with a fake database.
 */
trait RestFixtures {

	/**
	 * Registered routes: route → list of endpoint arrays.
	 *
	 * @var array<string, array<int, array<string, mixed>>>
	 */
	protected array $routes = array();

	/**
	 * Valid nonce in the tests.
	 *
	 * @var string
	 */
	protected string $nonce = 'valid-nonce';

	/**
	 * Sets up the route capture and the nonce check.
	 */
	protected function stub_rest(): void {
		$this->routes = array();

		Functions\when( 'register_rest_route' )->alias(
			function ( $route_namespace, $route, $args ) {
				$this->routes[ $route_namespace . $route ] = $args;
				return true;
			}
		);
		Functions\when( 'wp_verify_nonce' )->alias(
			function ( $nonce, $action ) {
				return ( 'wp_rest' === $action && $nonce === $this->nonce ) ? 1 : false;
			}
		);
	}

	/**
	 * The core reads the database object from the global $wpdb. The unit bootstrap
	 * (tests/shims/wpdb.php) sets it to the test double.
	 */
	protected function require_wpdb(): void {
		self::assertInstanceOf( \wpdb::class, $GLOBALS['wpdb'] ?? null, 'tests/shims/wpdb.php must set the global $wpdb.' );
	}

	/**
	 * A core plugin instance (not the singleton).
	 */
	protected function plugin(): Plugin {
		return new Plugin( '/plugins/dextora/dextora.php', '1.0.0', '1.0', new ModuleRegistry( '1.0', '1.0.0' ) );
	}

	/**
	 * Finds an endpoint by route and method.
	 *
	 * @param string $route  Full route.
	 * @param string $method HTTP method.
	 * @return array<string, mixed>
	 */
	protected function endpoint( string $route, string $method ): array {
		foreach ( $this->routes[ $route ] ?? array() as $endpoint ) {
			if ( $method === $endpoint['methods'] ) {
				return $endpoint;
			}
		}

		self::fail( "No endpoint $method $route." );
	}

	/**
	 * Runs the permission callback of an endpoint.
	 *
	 * @param string           $route   Full route.
	 * @param string           $method  HTTP method.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	protected function permit( string $route, string $method, \WP_REST_Request $request ) {
		$endpoint = $this->endpoint( $route, $method );

		return call_user_func( $endpoint['permission_callback'], $request );
	}

	/**
	 * A request with or without a valid nonce.
	 *
	 * @param string               $method Method.
	 * @param string               $route  Route.
	 * @param array<string, mixed> $json   JSON body.
	 * @param string|null          $nonce  Nonce header value, or null for none.
	 */
	protected function request( string $method, string $route, array $json = array(), ?string $nonce = null ): \WP_REST_Request {
		$request = new \WP_REST_Request( $method, $route );
		if ( array() !== $json ) {
			$request->set_body( (string) wp_json_encode( $json ) );
		}
		if ( null !== $nonce ) {
			$request->set_header( 'X-WP-Nonce', $nonce );
		}

		return $request;
	}
}
