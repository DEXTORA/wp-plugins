<?php
/**
 * Tests of the support helpers: JSON with depth limit (SR-CORE-32), ids, request id, errors.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Support;

use Dextora\Core\Support\Errors;
use Dextora\Core\Support\Ids;
use Dextora\Core\Support\Json;
use Dextora\Core\Support\RequestId;

/**
 * @covers \Dextora\Core\Support\Json
 * @covers \Dextora\Core\Support\Ids
 * @covers \Dextora\Core\Support\RequestId
 * @covers \Dextora\Core\Support\Errors
 */
final class SupportHelpersTest extends TestCase {

	public function test_json_decodes_arrays_only_with_depth_limit(): void {
		self::assertSame( array( 'a' => 1 ), Json::decode_array( '{"a":1}' ) );
		self::assertNull( Json::decode_array( '' ) );
		self::assertNull( Json::decode_array( '"text"' ) );
		self::assertNull( Json::decode_array( '{bad' ) );
		self::assertNull( Json::decode_array( 'O:8:"stdClass":0:{}' ), 'Serialized PHP is never read.' );
		self::assertNull( Json::decode_array( str_repeat( '[', 20 ) . str_repeat( ']', 20 ) ) );
		self::assertNull( Json::decode_array( '[1]', 0 ) );
		self::assertSame( '{"a":"<b>"}', Json::encode( array( 'a' => '<b>' ) ) );
	}

	public function test_ids(): void {
		self::assertTrue( Ids::is_module_id( 'ua-b2b' ) );
		self::assertFalse( Ids::is_module_id( "ua-b2b\n" ) );
		self::assertFalse( Ids::is_key( 'Secret' ) );
		self::assertSame( 'dextora_ua_b2b_settings', Ids::settings_option( 'ua-b2b' ) );
		self::assertSame( 'dextora_ua_b2b_secrets', Ids::secrets_option( 'ua-b2b' ) );
		self::assertSame( 'DEXTORA_UA_B2B_API_TOKEN', Ids::secret_constant( 'ua-b2b', 'api_token' ) );
	}

	public function test_request_id_is_stable_per_request(): void {
		$id = RequestId::get();

		self::assertTrue( RequestId::is_valid( $id ) );
		self::assertSame( $id, RequestId::get() );
		RequestId::reset();
		self::assertNotSame( $id, RequestId::get() );
		self::assertFalse( RequestId::is_valid( 'ABC' ) );
	}

	public function test_errors_carry_status_and_request_id(): void {
		$error = Errors::make( 'x', 'Message', 418, array( 'k' => 'v' ) );

		self::assertSame( 418, $error->get_error_data()['status'] );
		self::assertSame( RequestId::get(), $error->get_error_data()['request_id'] );
		self::assertSame( 401, Errors::forbidden( 401 )->get_error_data()['status'] );
		self::assertSame( 'dextora_invalid_nonce', Errors::bad_nonce()->get_error_code() );
		self::assertSame( 404, Errors::not_found()->get_error_data()['status'] );
		self::assertSame( 500, Errors::server()->get_error_data()['status'] );
	}
}
