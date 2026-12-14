<?php
/**
 * Site Health integration (ARCHITECTURE.md §11, [S12] site_status_tests).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Diagnostics;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the DEXTORA checks as "direct" Site Health tests. No secrets, no paths.
 */
final class SiteHealth {

	/**
	 * Core checks that go to Site Health.
	 */
	public const CORE_TESTS = array( 'hpos', 'checkout_type', 'action_scheduler', 'https', 'php_extensions', 'encryption_key', 'secrets_readable' );

	/**
	 * Site Health status per check status.
	 */
	private const STATUS_MAP = array(
		Check::PASS => 'good',
		Check::WARN => 'recommended',
		Check::FAIL => 'critical',
	);

	/**
	 * Diagnostics.
	 *
	 * @var Diagnostics
	 */
	private Diagnostics $diagnostics;

	/**
	 * Constructor.
	 *
	 * @param Diagnostics $diagnostics Diagnostics.
	 */
	public function __construct( Diagnostics $diagnostics ) {
		$this->diagnostics = $diagnostics;
	}

	/**
	 * Filter "site_status_tests": adds the direct tests.
	 *
	 * @param array<mixed> $tests Site Health tests.
	 * @return array<mixed>
	 */
	public function add_tests( array $tests ): array {
		if ( ! isset( $tests['direct'] ) || ! is_array( $tests['direct'] ) ) {
			$tests['direct'] = array();
		}

		foreach ( $this->diagnostics->checks() as $check ) {
			$core   = in_array( $check->id(), self::CORE_TESTS, true );
			$module = false !== strpos( $check->id(), '.' );

			if ( $check->is_remote() || ( ! $core && ! $module ) ) {
				continue;
			}

			$key = 'dextora_' . str_replace( array( '.', '-' ), '_', $check->id() );

			$tests['direct'][ $key ] = array(
				'label' => $check->label(),
				'test'  => static function () use ( $check, $key ): array {
					return self::result( $check->run(), $key );
				},
			);
		}

		return $tests;
	}

	/**
	 * Maps a check result to the Site Health result format.
	 *
	 * @param array{id: string, label: string, status: string, text: string, fix_url: string, remote: bool} $result Check result.
	 * @param string                                                                                        $key    Test id.
	 * @return array<string, mixed>
	 */
	public static function result( array $result, string $key ): array {
		$actions = '';
		if ( '' !== $result['fix_url'] ) {
			$actions = sprintf(
				'<p><a href="%1$s">%2$s</a></p>',
				esc_url( $result['fix_url'] ),
				esc_html__( 'Fix this', 'dextora' )
			);
		}

		return array(
			'label'       => esc_html( $result['label'] ),
			'status'      => self::STATUS_MAP[ $result['status'] ] ?? 'critical',
			'badge'       => array(
				'label' => 'DEXTORA',
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html( $result['text'] ) . '</p>',
			'actions'     => $actions,
			'test'        => $key,
		);
	}
}
