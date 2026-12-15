<?php
/**
 * Fixed checkout error texts (SR-B2B-07): no user input in any text.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Error code → translated text.
 */
final class Messages {

	/**
	 * Text of an error code.
	 *
	 * @param string $code BusinessInput::ERR_* code.
	 */
	public static function text( string $code ): string {
		switch ( $code ) {
			case BusinessInput::ERR_TAX_REQUIRED:
				return __( 'Enter the EDRPOU or RNOKPP code of the buyer.', 'dextora-ua-b2b' );
			case BusinessInput::ERR_TAX_INVALID:
				return __( 'The EDRPOU or RNOKPP code is not valid. EDRPOU has 8 digits, RNOKPP has 10 digits. Check the digits.', 'dextora-ua-b2b' );
			case BusinessInput::ERR_VAT_INVALID:
				return __( 'The VAT payer number is not valid. It has 12 digits. For a company, the first 7 digits are the same as in the EDRPOU code.', 'dextora-ua-b2b' );
			case BusinessInput::ERR_COMPANY_REQUIRED:
				return __( 'Enter the company name for the invoice.', 'dextora-ua-b2b' );
			case BusinessInput::ERR_COMPANY_LONG:
				return __( 'The company name is too long. Use at most 255 characters.', 'dextora-ua-b2b' );
			case BusinessInput::ERR_PHONE_INVALID:
				return __( 'Enter a Ukrainian phone number: +380 and 9 digits.', 'dextora-ua-b2b' );
			default:
				return __( 'Check the business details.', 'dextora-ua-b2b' );
		}
	}
}
