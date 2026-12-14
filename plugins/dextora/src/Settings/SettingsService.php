<?php
/**
 * Settings read and save with section capability and audit (MODULE-API.md §6, §6.1).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

use Dextora\Core\Log\Logger;
use Dextora\Core\Security\Crypto;
use Dextora\Core\Security\SecretStore;
use Dextora\Core\Support\Errors;
use Dextora\Core\Support\Ids;
use Dextora\Core\Support\RequestId;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the read payload and saves a settings change as a whole or not at all.
 *
 * The capability of the owner screen is checked by the REST route; this class checks
 * the capability of each changed section (SR-CORE-45) and writes the log lines (SR-CORE-06).
 *
 * @security-critical
 */
final class SettingsService {

	/**
	 * Field types whose audit line carries the last 4 characters (MODULE-API.md §6.1).
	 */
	private const LAST4_TYPES = array( 'iban', 'secret' );

	/**
	 * Sanitiser.
	 *
	 * @var FieldSanitizer
	 */
	private FieldSanitizer $sanitizer;

	/**
	 * Returns the secrets store of an owner id.
	 *
	 * @var callable(string): SecretStore
	 */
	private $secrets;

	/**
	 * Core logger.
	 *
	 * @var Logger
	 */
	private Logger $log;

	/**
	 * Constructor.
	 *
	 * @param FieldSanitizer                $sanitizer Sanitiser.
	 * @param callable(string): SecretStore $secrets   Secrets store factory.
	 * @param Logger                        $log       Core logger.
	 */
	public function __construct( FieldSanitizer $sanitizer, callable $secrets, Logger $log ) {
		$this->sanitizer = $sanitizer;
		$this->secrets   = $secrets;
		$this->log       = $log;
	}

	/**
	 * Read payload for the UI: schema, values, secret status, locked sections. No secret values.
	 *
	 * @param Owner $owner Settings owner.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function read( Owner $owner ) {
		$schema = $owner->schema();
		if ( null === $schema ) {
			return $this->schema_error( $owner );
		}

		$store    = $this->store( $owner );
		$values   = ( new Settings( $owner ) )->all();
		$sections = array();
		$secrets  = array();

		foreach ( $schema->sections() as $section ) {
			$fields = array();
			foreach ( $section['fields'] as $field ) {
				$fields[] = array(
					'id'         => $field['id'],
					'type'       => $field['secret'] ? 'secret' : $field['type'],
					'label'      => $field['label'],
					'help'       => $field['help'],
					'default'    => $field['secret'] ? null : $field['default'],
					'required'   => $field['required'],
					'options'    => $field['options'],
					'pattern'    => $field['pattern'],
					'max_length' => $field['max_length'],
					'min'        => $field['min'],
					'max'        => $field['max'],
					'https_only' => $field['https_only'],
					'show_if'    => $field['show_if'],
				);
				if ( $field['secret'] ) {
					$secrets[ $field['id'] ] = $store->status( $field['id'] );
				}
			}

			$sections[] = array(
				'id'     => $section['id'],
				'title'  => $section['title'],
				'audit'  => $section['audit'],
				'locked' => ! current_user_can( $section['capability'] ),
				'fields' => $fields,
			);
		}

		return array(
			'module'   => $owner->id(),
			'name'     => $owner->name(),
			'sections' => $sections,
			'values'   => $values,
			'secrets'  => $secrets,
		);
	}

	/**
	 * Saves a change. Unknown keys, one bad field or one locked changed section fail the whole save.
	 *
	 * @param Owner                $owner Settings owner.
	 * @param array<string, mixed> $input Field id → raw value. Missing fields keep their values.
	 * @return array<string, mixed>|\WP_Error Read payload after the save, or an error.
	 */
	public function save( Owner $owner, array $input ) {
		$schema = $owner->schema();
		if ( null === $schema ) {
			return $this->schema_error( $owner );
		}

		$settings = new Settings( $owner );
		$store    = $this->store( $owner );
		$old      = $settings->all();
		$new      = $old;
		$errors   = array();
		$secret   = array();

		// 1. Unknown keys and typed sanitising.
		foreach ( $input as $key => $raw ) {
			$key   = (string) $key;
			$field = Ids::is_key( $key ) ? $schema->field( $key ) : null;

			if ( null === $field ) {
				$errors[ $key ] = 'unknown_field';
				continue;
			}

			if ( $field['secret'] ) {
				$value = $this->sanitizer->sanitize( array( 'type' => 'secret' ) + $field, $raw );
				if ( $value instanceof \WP_Error ) {
					$errors[ $key ] = $this->reason( $value );
				} elseif ( is_string( $value ) && '' !== $value ) {
					// An empty submit keeps the stored value (MODULE-API.md §7).
					if ( $store->is_locked( $key ) ) {
						$errors[ $key ] = 'locked_by_config';
					} else {
						$secret[ $key ] = $value;
					}
				}
				continue;
			}

			$value = $this->sanitizer->sanitize( $field, $raw );
			if ( $value instanceof \WP_Error ) {
				$errors[ $key ] = $this->reason( $value );
				continue;
			}
			$new[ $key ] = $value;
		}

		if ( array() !== $errors ) {
			return $this->invalid( $errors );
		}

		// 2. Changed fields per section and the section capability (SR-CORE-45).
		$changed = array();
		foreach ( $new as $key => $value ) {
			if ( ! array_key_exists( $key, $old ) || $old[ $key ] !== $value ) {
				$changed[] = $key;
			}
		}
		$changed_all = array_merge( $changed, array_keys( $secret ) );

		$locked = $this->locked_sections( $schema, $changed_all );
		if ( array() !== $locked ) {
			$this->log->warning(
				'core.settings.denied',
				'Settings change refused: section capability missing.',
				array(
					'module'   => $owner->id(),
					'sections' => $locked,
					'user_id'  => get_current_user_id(),
				)
			);
			return Errors::make(
				'dextora_section_forbidden',
				__( 'Only an administrator can change this section.', 'dextora' ),
				403,
				array( 'sections' => $locked )
			);
		}

		if ( array() === $changed_all ) {
			return $this->read( $owner );
		}

		// 3. Required fields, then the module checks.
		foreach ( $schema->sections() as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( ! $field['required'] || ! $this->is_shown( $field, $new ) ) {
					continue;
				}
				$empty = $field['secret']
					? ( ! isset( $secret[ $field['id'] ] ) && ! $store->has( $field['id'] ) )
					: FieldSanitizer::is_empty( $new[ $field['id'] ] ?? null );
				if ( $empty ) {
					$errors[ $field['id'] ] = 'required';
				}
			}
		}

		foreach ( array_merge( $changed, array_keys( $secret ) ) as $key ) {
			$field = $schema->field( $key );
			if ( null === $field || null === $field['validate'] ) {
				continue;
			}
			try {
				$result = call_user_func( $field['validate'], $secret[ $key ] ?? $new[ $key ] ?? null, $new );
			} catch ( \Throwable $e ) {
				$result = new \WP_Error( 'dextora_invalid_field', '', array( 'reason' => 'validate' ) );
			}
			if ( true !== $result ) {
				$errors[ $key ] = $result instanceof \WP_Error ? $this->reason( $result ) : 'validate';
			}
		}

		if ( array() !== $errors ) {
			return $this->invalid( $errors );
		}

		if ( array() !== $secret && ! Crypto::available() ) {
			return Errors::make( 'dextora_secrets_unavailable', __( 'Secrets cannot be stored: the PHP extension sodium is missing.', 'dextora' ), 500 );
		}

		// 4. Filter for module code (MODULE-API.md §6). Only known keys survive it.
		$new = self::known_keys( apply_filters( 'dextora_' . Ids::underscore( $owner->id() ) . '_settings_before_save', $new, $old ), $old, $new );

		// 5. Audit data needs the old last 4 characters before the write.
		$old_last4 = array();
		foreach ( array_keys( $secret ) as $key ) {
			$old_last4[ $key ] = $store->last4( $key );
		}

		// 6. Write.
		foreach ( $secret as $key => $value ) {
			if ( ! $store->set( $key, $value ) ) {
				$this->log->error( 'core.secret.write_failed', 'Secret write failed.', array( 'module' => $owner->id() ) );
				return Errors::server();
			}
		}
		$settings->write( array_intersect_key( $new, $old ) );

		// 7. Log lines and audit (SR-CORE-06, SR-CORE-45).
		$user_id = get_current_user_id();
		if ( array() !== $changed ) {
			$this->log->info(
				'core.settings.changed',
				'Settings changed.',
				array(
					'module'  => $owner->id(),
					'fields'  => $changed,
					'user_id' => $user_id,
				)
			);
		}
		foreach ( array_keys( $secret ) as $key ) {
			$this->secret_changed( $owner, $key, 'set' );
		}

		$this->audit( $owner, $schema, $changed_all, $old, $new, $old_last4, $store );

		do_action( 'dextora_settings_saved', $owner->id(), $new, $old, $changed_all );

		return $this->read( $owner );
	}

	/**
	 * Removes a stored secret ("Remove" button, MODULE-API.md §7).
	 *
	 * @param Owner  $owner Settings owner.
	 * @param string $key   Secret key.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function remove_secret( Owner $owner, string $key ) {
		$schema = $owner->schema();
		if ( null === $schema ) {
			return $this->schema_error( $owner );
		}

		$field = $schema->field( $key );
		if ( null === $field || ! $field['secret'] ) {
			return $this->invalid( array( $key => 'unknown_field' ) );
		}

		$locked = $this->locked_sections( $schema, array( $key ) );
		if ( array() !== $locked ) {
			return Errors::make( 'dextora_section_forbidden', __( 'Only an administrator can change this section.', 'dextora' ), 403, array( 'sections' => $locked ) );
		}

		$store     = $this->store( $owner );
		$old_last4 = array( $key => $store->last4( $key ) );

		if ( $store->remove( $key ) ) {
			$this->secret_changed( $owner, $key, 'remove' );
			$old = ( new Settings( $owner ) )->all();
			$this->audit( $owner, $schema, array( $key ), $old, $old, $old_last4, $store );
		}

		return $this->read( $owner );
	}

	/**
	 * Ids of sections with a changed field that the current user may not change.
	 *
	 * @param Schema             $schema  Schema.
	 * @param array<int, string> $changed Changed field ids.
	 * @return array<int, string>
	 */
	private function locked_sections( Schema $schema, array $changed ): array {
		$locked = array();

		foreach ( $changed as $key ) {
			$section = $schema->section_of( $key );
			if ( null !== $section && ! current_user_can( $section['capability'] ) ) {
				$locked[ $section['id'] ] = $section['id'];
			}
		}

		return array_values( $locked );
	}

	/**
	 * Writes the audit line and sends the audit e-mail per audited section (MODULE-API.md §6.1).
	 *
	 * @param Owner                 $owner     Owner.
	 * @param Schema                $schema    Schema.
	 * @param array<int, string>    $changed   Changed field ids (secrets included).
	 * @param array<string, mixed>  $old_values Old values.
	 * @param array<string, mixed>  $new_values New values.
	 * @param array<string, string> $old_last4 Old last 4 characters of changed secrets.
	 * @param SecretStore           $store     Secrets store.
	 */
	private function audit( Owner $owner, Schema $schema, array $changed, array $old_values, array $new_values, array $old_last4, SecretStore $store ): void {
		foreach ( $schema->sections() as $section ) {
			if ( ! $section['audit'] ) {
				continue;
			}

			$fields  = array();
			$changes = array();
			foreach ( $section['fields'] as $field ) {
				if ( ! in_array( $field['id'], $changed, true ) ) {
					continue;
				}
				$fields[] = $field['id'];
				$type     = $field['secret'] ? 'secret' : $field['type'];
				if ( in_array( $type, self::LAST4_TYPES, true ) ) {
					$changes[] = array(
						'field' => $field['id'],
						'old'   => $field['secret'] ? ( $old_last4[ $field['id'] ] ?? '' ) : $this->last4( $old_values[ $field['id'] ] ?? '' ),
						'new'   => $field['secret'] ? $store->last4( $field['id'] ) : $this->last4( $new_values[ $field['id'] ] ?? '' ),
					);
				}
			}

			if ( array() === $fields ) {
				continue;
			}

			$user_id = get_current_user_id();
			$this->log->warning(
				'core.settings.audit',
				'Audited settings section changed.',
				array(
					'module'  => $owner->id(),
					'section' => $section['id'],
					'user_id' => $user_id,
					'fields'  => $fields,
					'last4'   => $changes,
				)
			);

			$this->mail( $owner, $section['title'], $section['id'], $user_id, $fields, $changes );
		}
	}

	/**
	 * Sends the audit e-mail to the site admin address. No full values.
	 *
	 * @param Owner                                                      $owner      Owner.
	 * @param string                                                     $title      Section title.
	 * @param string                                                     $section_id Section id.
	 * @param int                                                        $user_id    User id.
	 * @param array<int, string>                                         $fields     Changed field ids.
	 * @param array<int, array{field: string, old: string, new: string}> $changes    Last 4 characters.
	 */
	private function mail( Owner $owner, string $title, string $section_id, int $user_id, array $fields, array $changes ): void {
		$to = get_option( 'admin_email' );
		if ( ! is_string( $to ) || ! is_email( $to ) ) {
			return;
		}

		$name  = $this->one_line( $owner->name() );
		$title = $this->one_line( '' === $title ? $section_id : $title );

		/* translators: 1: module name, 2: settings section title. */
		$subject = sprintf( __( 'DEXTORA: %1$s — %2$s changed', 'dextora' ), $name, $title );

		$path  = 'core' === $owner->id() ? 'settings' : 'modules/' . $owner->id();
		$lines = array(
			/* translators: %s: module name. */
			sprintf( __( 'Module: %s', 'dextora' ), $name ),
			/* translators: %s: section title. */
			sprintf( __( 'Section: %s', 'dextora' ), $title ),
			/* translators: %d: user id. */
			sprintf( __( 'User id: %d', 'dextora' ), $user_id ),
			/* translators: %s: date and time in UTC. */
			sprintf( __( 'Time (UTC): %s', 'dextora' ), gmdate( 'Y-m-d H:i:s' ) ),
			/* translators: %s: comma-separated field ids. */
			sprintf( __( 'Changed fields: %s', 'dextora' ), implode( ', ', $fields ) ),
		);
		foreach ( $changes as $change ) {
			/* translators: 1: field id, 2: last 4 characters of the old value, 3: last 4 characters of the new value. */
			$lines[] = sprintf( __( '%1$s: …%2$s → …%3$s', 'dextora' ), $change['field'], $change['old'], $change['new'] );
		}
		/* translators: %s: request id. */
		$lines[] = sprintf( __( 'Request id: %s', 'dextora' ), RequestId::get() );
		$lines[] = admin_url( 'admin.php?page=dextora#/' . $path );

		wp_mail( $to, (string) $subject, implode( "\n", $lines ) );
	}

	/**
	 * Log line for a secret change. Never the value or its last 4 characters (SR-CORE-06).
	 *
	 * @param Owner  $owner  Owner.
	 * @param string $key    Secret key.
	 * @param string $action "set" or "remove".
	 */
	private function secret_changed( Owner $owner, string $key, string $action ): void {
		$this->log->info(
			'core.secret.changed',
			'Secret changed.',
			array(
				'module'  => $owner->id(),
				'field'   => $key,
				'action'  => $action,
				'user_id' => get_current_user_id(),
			)
		);
	}

	/**
	 * Tells whether a field is shown (its "show_if" condition holds).
	 *
	 * @param array<string, mixed> $field  Field.
	 * @param array<string, mixed> $values Values.
	 */
	private function is_shown( array $field, array $values ): bool {
		$cond = $field['show_if'] ?? null;

		if ( ! is_array( $cond ) || ! isset( $cond['field'] ) || ! is_string( $cond['field'] ) ) {
			return true;
		}

		return ( $values[ $cond['field'] ] ?? null ) === ( $cond['value'] ?? null );
	}

	/**
	 * Keeps the filtered values of known keys only; a non-array filter result changes nothing.
	 *
	 * @param mixed                $filtered Filter result.
	 * @param array<string, mixed> $old      Stored values (the known keys).
	 * @param array<string, mixed> $values   Values before the filter.
	 * @return array<string, mixed>
	 */
	private static function known_keys( $filtered, array $old, array $values ): array {
		if ( ! is_array( $filtered ) ) {
			return $values;
		}

		return array_intersect_key( $filtered, $old ) + $values;
	}

	/**
	 * Last 4 characters of a scalar value.
	 *
	 * @param mixed $value Value.
	 */
	private function last4( $value ): string {
		return is_scalar( $value ) ? (string) substr( (string) $value, -4 ) : '';
	}

	/**
	 * Text without line breaks (e-mail subject).
	 *
	 * @param string $text Text.
	 */
	private function one_line( string $text ): string {
		return trim( (string) preg_replace( '/[\r\n\t]+/', ' ', wp_strip_all_tags( $text ) ) );
	}

	/**
	 * Reason code of a field error.
	 *
	 * @param \WP_Error $error Error.
	 */
	private function reason( \WP_Error $error ): string {
		$data = $error->get_error_data();

		return is_array( $data ) && isset( $data['reason'] ) && is_string( $data['reason'] ) ? $data['reason'] : 'invalid';
	}

	/**
	 * 400 with the field errors.
	 *
	 * @param array<string, string> $errors Field id → reason.
	 */
	private function invalid( array $errors ): \WP_Error {
		return Errors::make(
			'dextora_invalid_settings',
			__( 'Some values are not valid. Nothing was saved.', 'dextora' ),
			400,
			array( 'fields' => $errors )
		);
	}

	/**
	 * Error for an owner without a valid schema.
	 *
	 * @param Owner $owner Owner.
	 */
	private function schema_error( Owner $owner ): \WP_Error {
		$this->log->error(
			'core.settings.schema_invalid',
			'Settings schema is not valid.',
			array(
				'module' => $owner->id(),
				'reason' => $owner->schema_error(),
			)
		);

		return Errors::make( 'dextora_schema_invalid', __( 'This module has no valid settings.', 'dextora' ), 500 );
	}

	/**
	 * Secrets store of an owner.
	 *
	 * @param Owner $owner Owner.
	 */
	private function store( Owner $owner ): SecretStore {
		return ( $this->secrets )( $owner->id() );
	}
}
