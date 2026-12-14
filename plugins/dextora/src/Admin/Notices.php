<?php
/**
 * Admin notice "Update DEXTORA to use this module" (MODULE-API.md §5).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Admin;

use Dextora\Core\ModuleRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Shows one notice, only on DEXTORA screens and the Plugins screen (guideline 11).
 */
final class Notices {

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * Constructor.
	 *
	 * @param ModuleRegistry $modules Module registry.
	 */
	public function __construct( ModuleRegistry $modules ) {
		$this->modules = $modules;
	}

	/**
	 * Tells whether the current screen may show DEXTORA notices.
	 *
	 * @param string $screen_id Screen id.
	 */
	public static function allowed_screen( string $screen_id ): bool {
		return in_array( $screen_id, array( 'plugins', 'plugins-network' ), true )
			|| 0 === strpos( $screen_id, 'toplevel_page_dextora' )
			|| 0 === strpos( $screen_id, 'dextora_page_' );
	}

	/**
	 * Module names that need a newer core.
	 *
	 * @return array<int, string>
	 */
	public function outdated_modules(): array {
		$names = array();

		foreach ( array_keys( $this->modules->all() ) as $id ) {
			if ( ModuleRegistry::STATUS_NEEDS_CORE_UPDATE === $this->modules->status( $id ) ) {
				$names[] = $this->modules->name( $id );
			}
		}

		return $names;
	}

	/**
	 * Prints the notice when it applies.
	 */
	public function render(): void {
		if ( ! current_user_can( 'activate_plugins' ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( null === $screen || ! self::allowed_screen( (string) $screen->id ) ) {
			return;
		}

		$names = $this->outdated_modules();
		if ( array() === $names ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: comma-separated module names. */
					__( 'Update DEXTORA to use these modules: %s.', 'dextora' ),
					implode( ', ', $names )
				)
			)
		);
	}
}
