<?php
/**
 * Order lock double.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Support;

use Dextora\WayForPay\Support\OrderLock;

class FakeLock extends OrderLock {

	/**
	 * Lock is free.
	 *
	 * @var bool
	 */
	public bool $free = true;

	/**
	 * Acquire count.
	 *
	 * @var int
	 */
	public int $taken = 0;

	/**
	 * Release count.
	 *
	 * @var int
	 */
	public int $released = 0;

	public function __construct() {
		parent::__construct( new \wpdb( '', '', '', '' ) );
	}

	public function acquire( int $order_id, int $wait_ms = 2000 ): bool {
		unset( $order_id, $wait_ms );
		if ( ! $this->free ) {
			return false;
		}
		++$this->taken;
		return true;
	}

	public function release( int $order_id ): void {
		unset( $order_id );
		++$this->released;
	}
}
