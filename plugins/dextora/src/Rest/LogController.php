<?php
/**
 * REST routes of the log viewer and the CSV export (UI.md §3 "Logs").
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Log\Logger;
use Dextora\Core\Plugin;
use Dextora\Core\Support\Errors;
use Dextora\Core\Support\Ids;
use Dextora\Core\Support\RequestId;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 * - GET    dextora/v1/logs   paginated rows, plain data (manage_options)
 * - DELETE dextora/v1/logs   clear all or one module (manage_options + nonce + confirm)
 * - admin-post.php?action=dextora_log_export   CSV stream (manage_options + nonce)
 *
 * @security-critical
 */
final class LogController {

	/**
	 * Admin-post action and nonce action of the export.
	 */
	public const EXPORT_ACTION = 'dextora_log_export';

	/**
	 * Max rows per page.
	 */
	public const MAX_PER_PAGE = 100;

	/**
	 * Date filter format: "Y-m-d" or "Y-m-d H:i:s" (UTC).
	 */
	private const DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/D';

	/**
	 * Core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Registers the routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/logs',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_rows' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
					'args'                => $this->filter_args() + array(
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => self::MAX_PER_PAGE,
							'default' => 50,
						),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'clear' ),
					'permission_callback' => static fn ( \WP_REST_Request $request ) => Permissions::write( $request, 'manage_options' ),
					'args'                => array(
						'module'  => array(
							'type'    => 'string',
							'pattern' => '^([a-z0-9-]{2,32})?$',
							'default' => '',
						),
						'confirm' => array(
							'type'     => 'boolean',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * GET rows. The viewer renders every field as text (SR-CORE-22); this route returns plain data.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function list_rows( \WP_REST_Request $request ) {
		$filter = self::filter( $request->get_params() );
		if ( $filter instanceof \WP_Error ) {
			return $filter;
		}

		$page     = $this->int_param( $request->get_param( 'page' ), 1, 1, PHP_INT_MAX );
		$per_page = $this->int_param( $request->get_param( 'per_page' ), 50, 1, self::MAX_PER_PAGE );
		$repo     = $this->plugin->log_repository();
		$rows     = array();

		foreach ( $repo->find( $filter, $page, $per_page ) as $row ) {
			$context        = is_string( $row['context'] ) && '' !== $row['context'] ? json_decode( $row['context'], true, 16 ) : null;
			$row['context'] = is_array( $context ) ? $context : null;
			$rows[]         = $row;
		}

		$total = $repo->count( $filter );

		return new \WP_REST_Response(
			array(
				'rows'     => $rows,
				'total'    => $total,
				'page'     => $page,
				'per_page' => $per_page,
				'pages'    => (int) ceil( $total / $per_page ),
			),
			200
		);
	}

	/**
	 * DELETE rows, then write a "log cleared" line (threat model 7-R).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function clear( \WP_REST_Request $request ) {
		$module  = $request->get_param( 'module' );
		$confirm = $request->get_param( 'confirm' );
		$module  = is_string( $module ) ? $module : '';

		if ( true !== $confirm || ( '' !== $module && Ids::CORE !== $module && ! Ids::is_module_id( $module ) ) ) {
			return Errors::make( 'dextora_invalid_request', __( 'The request is not valid.', 'dextora' ), 400 );
		}

		$deleted = $this->plugin->log_repository()->clear( $module );

		$this->plugin->log( Ids::CORE )->warning(
			'core.log.cleared',
			'Log cleared.',
			array(
				'module'  => '' === $module ? 'all' : $module,
				'rows'    => $deleted,
				'user_id' => get_current_user_id(),
			)
		);

		return new \WP_REST_Response( array( 'deleted' => $deleted ), 200 );
	}

	/**
	 * Admin-post handler: streams the CSV (SR-CORE-23). Ends the request.
	 */
	public function export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'dextora' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::EXPORT_ACTION );

		$raw = array();
		foreach ( array( 'module', 'level', 'code', 'from', 'to', 'order_id', 'request_id' ) as $key ) {
			if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
				$raw[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
			}
		}

		$filter = self::filter( $raw );
		if ( $filter instanceof \WP_Error ) {
			wp_die( esc_html( $filter->get_error_message() ), '', array( 'response' => 400 ) );
		}

		$this->plugin->log( Ids::CORE )->info( 'core.log.exported', 'Log exported.', array( 'user_id' => get_current_user_id() ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="dextora-log-' . gmdate( 'Ymd-His' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: private, no-store' );

		$stream = fopen( 'php://output', 'wb' );
		if ( false !== $stream ) {
			// php://output closes with the request.
			$this->plugin->csv_exporter()->write( $stream, $filter );
		}

		exit;
	}

	/**
	 * Validates the filter values (threat model 7-T, SR-CORE-20). Unknown values give 400.
	 *
	 * @param array<string, mixed> $params Raw params.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function filter( array $params ) {
		$filter = array();
		$bad    = false;

		// A filter value of the wrong type (array, number) is an error, not "no filter".
		foreach ( array( 'module', 'level', 'code', 'request_id', 'from', 'to' ) as $key ) {
			if ( isset( $params[ $key ] ) && ! is_string( $params[ $key ] ) ) {
				$bad = true;
			}
		}

		$text = static function ( string $key ) use ( $params ): string {
			return isset( $params[ $key ] ) && is_string( $params[ $key ] ) ? trim( $params[ $key ] ) : '';
		};

		$module = $text( 'module' );
		if ( '' !== $module ) {
			if ( Ids::CORE !== $module && ! Ids::is_module_id( $module ) ) {
				$bad = true;
			}
			$filter['module'] = $module;
		}

		$level = $text( 'level' );
		if ( '' !== $level ) {
			if ( ! in_array( $level, Logger::LEVELS, true ) ) {
				$bad = true;
			}
			$filter['level'] = $level;
		}

		$code = $text( 'code' );
		if ( '' !== $code ) {
			if ( 1 !== preg_match( Logger::CODE_PATTERN, $code ) ) {
				$bad = true;
			}
			$filter['code'] = $code;
		}

		$request_id = $text( 'request_id' );
		if ( '' !== $request_id ) {
			if ( ! RequestId::is_valid( $request_id ) ) {
				$bad = true;
			}
			$filter['request_id'] = $request_id;
		}

		foreach ( array( 'from', 'to' ) as $key ) {
			$date = $text( $key );
			if ( '' === $date ) {
				continue;
			}
			if ( 1 !== preg_match( self::DATE_PATTERN, $date ) ) {
				$bad = true;
				continue;
			}
			if ( 10 === strlen( $date ) ) {
				$date .= 'from' === $key ? ' 00:00:00' : ' 23:59:59';
			}
			$filter[ $key ] = $date;
		}

		$order = $params['order_id'] ?? null;
		if ( null !== $order && '' !== $order ) {
			if ( is_int( $order ) || ( is_string( $order ) && 1 === preg_match( '/^\d{1,18}$/D', $order ) ) ) {
				$filter['order_id'] = (int) $order;
			} else {
				$bad = true;
			}
		}

		if ( $bad ) {
			return Errors::make( 'dextora_invalid_filter', __( 'The filter is not valid.', 'dextora' ), 400 );
		}

		return $filter;
	}

	/**
	 * Filter args for the route schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function filter_args(): array {
		return array(
			'module'     => array( 'type' => 'string' ),
			'level'      => array(
				'type' => 'string',
				'enum' => Logger::LEVELS,
			),
			'code'       => array( 'type' => 'string' ),
			'from'       => array( 'type' => 'string' ),
			'to'         => array( 'type' => 'string' ),
			'order_id'   => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
			'request_id' => array( 'type' => 'string' ),
		);
	}

	/**
	 * Integer param with bounds.
	 *
	 * @param mixed $value    Value.
	 * @param int   $fallback Default.
	 * @param int   $min      Min.
	 * @param int   $max      Max.
	 */
	private function int_param( $value, int $fallback, int $min, int $max ): int {
		if ( is_string( $value ) && 1 === preg_match( '/^\d{1,9}$/D', $value ) ) {
			$value = (int) $value;
		}

		return is_int( $value ) ? max( $min, min( $max, $value ) ) : $fallback;
	}
}
