<?php
/**
 * Onboarding wizard state (UI.md §3 "Onboarding wizard").
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Onboarding;

use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the wizard status, step and the country chosen in the wizard (option dextora_onboarding).
 */
final class Onboarding {

	/**
	 * Option name (autoload off).
	 */
	public const OPTION = 'dextora_onboarding';

	/**
	 * Allowed status values.
	 */
	public const STATUSES = array( 'pending', 'in_progress', 'completed', 'skipped' );

	/**
	 * Allowed step values in order.
	 */
	public const STEPS = array( 'welcome', 'shop', 'modules', 'setup', 'telemetry', 'finish' );

	/**
	 * Keys that update() accepts.
	 */
	public const INPUT_KEYS = array( 'status', 'step', 'country' );

	/**
	 * Returns the normalised state.
	 *
	 * @return array{status: string, step: string, country: string, updated_at: int}
	 */
	public function state(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		$status  = isset( $raw['status'] ) && is_string( $raw['status'] ) && in_array( $raw['status'], self::STATUSES, true ) ? $raw['status'] : 'pending';
		$step    = isset( $raw['step'] ) && is_string( $raw['step'] ) && in_array( $raw['step'], self::STEPS, true ) ? $raw['step'] : 'welcome';
		$country = isset( $raw['country'] ) && is_string( $raw['country'] ) && self::is_country( $raw['country'] ) ? $raw['country'] : '';
		$updated = isset( $raw['updated_at'] ) && is_int( $raw['updated_at'] ) ? $raw['updated_at'] : 0;

		return array(
			'status'     => $status,
			'step'       => $step,
			'country'    => $country,
			'updated_at' => $updated,
		);
	}

	/**
	 * Updates the state. Unknown keys or bad values fail the whole update; nothing is stored.
	 *
	 * @param array<mixed> $input Keys: status, step, country.
	 * @return array{status: string, step: string, country: string, updated_at: int}|\WP_Error
	 */
	public function update( array $input ) {
		$state  = $this->state();
		$errors = array();

		foreach ( $input as $key => $value ) {
			$key = (string) $key;

			if ( ! in_array( $key, self::INPUT_KEYS, true ) ) {
				$errors[ $key ] = 'unknown_field';
				continue;
			}

			if ( ! is_string( $value ) ) {
				$errors[ $key ] = 'type';
				continue;
			}

			if ( 'status' === $key && ! in_array( $value, self::STATUSES, true ) ) {
				$errors[ $key ] = 'option';
				continue;
			}

			if ( 'step' === $key && ! in_array( $value, self::STEPS, true ) ) {
				$errors[ $key ] = 'option';
				continue;
			}

			if ( 'country' === $key ) {
				$value = strtolower( $value );
				if ( '' !== $value && ! self::is_country( $value ) ) {
					$errors[ $key ] = 'country';
					continue;
				}
			}

			$state[ $key ] = $value;
		}

		if ( array() !== $errors ) {
			return Errors::make(
				'dextora_invalid_onboarding',
				__( 'Some values are not valid. Nothing was saved.', 'dextora' ),
				400,
				array( 'fields' => $errors )
			);
		}

		$state['updated_at'] = time();
		update_option( self::OPTION, $state, false );

		return $state;
	}

	/**
	 * Country chosen in the wizard: lower-case ISO 3166-1 alpha-2, or ''.
	 */
	public function country(): string {
		return $this->state()['country'];
	}

	/**
	 * Marks the wizard as pending on the first activation only.
	 */
	public function mark_pending(): void {
		add_option(
			self::OPTION,
			array(
				'status'     => 'pending',
				'step'       => 'welcome',
				'country'    => '',
				'updated_at' => time(),
			),
			'',
			false
		);
	}

	/**
	 * Checks a lower-case country code.
	 *
	 * @param string $code Code.
	 */
	private static function is_country( string $code ): bool {
		return 1 === preg_match( '/^[a-z]{2}$/', $code );
	}
}
