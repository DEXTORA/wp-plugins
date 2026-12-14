<?php
/**
 * Tests of the onboarding state.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Onboarding;

use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Onboarding\Onboarding
 */
final class OnboardingTest extends TestCase {

	public function test_default_state_is_pending_welcome(): void {
		$state = ( new Onboarding() )->state();

		self::assertSame( 'pending', $state['status'] );
		self::assertSame( 'welcome', $state['step'] );
		self::assertSame( '', $state['country'] );
		self::assertSame( 0, $state['updated_at'] );
	}

	public function test_update_stores_valid_values_with_autoload_off(): void {
		$onboarding = new Onboarding();

		$state = $onboarding->update(
			array(
				'status'  => 'in_progress',
				'step'    => 'modules',
				'country' => 'UA',
			)
		);

		self::assertIsArray( $state );
		self::assertSame( 'in_progress', $state['status'] );
		self::assertSame( 'modules', $state['step'] );
		self::assertSame( 'ua', $onboarding->country() );
		self::assertGreaterThan( 0, $state['updated_at'] );
		self::assertFalse( $this->autoload[ Onboarding::OPTION ] );
	}

	/**
	 * @dataProvider invalid_inputs
	 *
	 * @param array<mixed> $input  Input.
	 * @param string       $field  Field with the error.
	 * @param string       $reason Reason code.
	 */
	public function test_invalid_input_returns_400_and_stores_nothing( array $input, string $field, string $reason ): void {
		$result = ( new Onboarding() )->update( $input );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_invalid_onboarding', $result->get_error_code() );
		$data = $result->get_error_data();
		self::assertSame( 400, $data['status'] );
		self::assertSame( $reason, $data['fields'][ $field ] );
		self::assertArrayNotHasKey( Onboarding::OPTION, $this->options );
	}

	/**
	 * @return array<string, array{array<mixed>, string, string}>
	 */
	public function invalid_inputs(): array {
		return array(
			'unknown key'     => array( array( 'role' => 'administrator' ), 'role', 'unknown_field' ),
			'bad status'      => array( array( 'status' => 'done' ), 'status', 'option' ),
			'bad step'        => array( array( 'step' => '../finish' ), 'step', 'option' ),
			'country 3 chars' => array( array( 'country' => 'ukr' ), 'country', 'country' ),
			'country xss'     => array( array( 'country' => '<b>' ), 'country', 'country' ),
			'array value'     => array( array( 'status' => array( 'completed' ) ), 'status', 'type' ),
			'bool value'      => array( array( 'step' => true ), 'step', 'type' ),
			'mixed good bad'  => array(
				array(
					'status' => 'completed',
					'extra'  => 1,
				),
				'extra',
				'unknown_field',
			),
		);
	}

	public function test_mark_pending_sets_state_once(): void {
		$onboarding = new Onboarding();
		$onboarding->mark_pending();
		self::assertSame( 'pending', $onboarding->state()['status'] );

		$onboarding->update( array( 'status' => 'completed' ) );
		$onboarding->mark_pending();

		self::assertSame( 'completed', $onboarding->state()['status'], 'A second activation keeps the state.' );
		self::assertFalse( $this->autoload[ Onboarding::OPTION ] );
	}

	public function test_corrupt_option_falls_back_to_defaults(): void {
		$this->options[ Onboarding::OPTION ] = array(
			'status'  => 'hacked',
			'step'    => 42,
			'country' => 'javascript:',
		);

		$state = ( new Onboarding() )->state();

		self::assertSame( 'pending', $state['status'] );
		self::assertSame( 'welcome', $state['step'] );
		self::assertSame( '', $state['country'] );
	}

	public function test_empty_country_clears_it(): void {
		$onboarding = new Onboarding();
		$onboarding->update( array( 'country' => 'pl' ) );
		$onboarding->update( array( 'country' => '' ) );

		self::assertSame( '', $onboarding->country() );
	}
}
