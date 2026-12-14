<?php
/**
 * Settings schema normaliser (MODULE-API.md §6, §6.1).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Checks a schema from a module and fills the defaults.
 *
 * @phpstan-type Field array{id: string, type: string, label: string, help: string, default: mixed, required: bool, options: array<string, string>, pattern: string, max_length: int, min: int|null, max: int|null, https_only: bool, country: string, show_if: array{field: string, value: mixed}|null, validate: callable|null, secret: bool}
 * @phpstan-type Section array{id: string, title: string, capability: string, audit: bool, fields: list<Field>}
 */
final class Schema {

	/**
	 * Field types of core API 1.0.
	 */
	public const TYPES = array(
		'text',
		'textarea',
		'email',
		'url',
		'number',
		'money',
		'toggle',
		'select',
		'radio',
		'multiselect',
		'secret',
		'iban',
		'edrpou',
		'media',
		'order_status',
		'readonly',
	);

	/**
	 * Allowed section id format.
	 */
	public const SECTION_PATTERN = '/^[a-z0-9_\-]{1,64}$/D';

	/**
	 * Normalised sections.
	 *
	 * @var list<Section>
	 */
	private array $sections;

	/**
	 * Constructor.
	 *
	 * @param array<int, Section> $sections Normalised sections.
	 * @phpstan-param list<Section> $sections
	 */
	private function __construct( array $sections ) {
		$this->sections = $sections;
	}

	/**
	 * Builds a schema from the raw array of a module.
	 *
	 * @param array<mixed>       $raw            Raw schema with the key "sections".
	 * @param string             $default_cap    Module capability: the default of each section.
	 * @param array<int, string> $secret_keys    Field ids that the manifest lists in "secrets".
	 * @throws \InvalidArgumentException When the schema is not valid.
	 */
	public static function from_array( array $raw, string $default_cap, array $secret_keys = array() ): self {
		if ( ! isset( $raw['sections'] ) || ! is_array( $raw['sections'] ) ) {
			throw new \InvalidArgumentException( 'schema.sections' );
		}

		$sections  = array();
		$field_ids = array();
		$sec_ids   = array();

		foreach ( $raw['sections'] as $raw_section ) {
			if ( ! is_array( $raw_section ) ) {
				throw new \InvalidArgumentException( 'schema.section' );
			}

			$id = self::text( $raw_section, 'id' );
			if ( 1 !== preg_match( self::SECTION_PATTERN, $id ) || isset( $sec_ids[ $id ] ) ) {
				throw new \InvalidArgumentException( 'schema.section.id' );
			}
			$sec_ids[ $id ] = true;

			$capability = self::text( $raw_section, 'capability' );
			if ( '' === $capability ) {
				$capability = $default_cap;
			}
			if ( 1 !== preg_match( '/^[a-z_]{1,64}$/D', $capability ) ) {
				throw new \InvalidArgumentException( 'schema.section.capability' );
			}

			$fields = array();
			$list   = isset( $raw_section['fields'] ) && is_array( $raw_section['fields'] ) ? $raw_section['fields'] : array();

			foreach ( $list as $raw_field ) {
				if ( ! is_array( $raw_field ) ) {
					throw new \InvalidArgumentException( 'schema.field' );
				}
				$field = self::normalise_field( $raw_field, $secret_keys );
				if ( isset( $field_ids[ $field['id'] ] ) ) {
					throw new \InvalidArgumentException( 'schema.field.duplicate' );
				}
				$field_ids[ $field['id'] ] = true;
				$fields[]                  = $field;
			}

			$sections[] = array(
				'id'         => $id,
				'title'      => self::text( $raw_section, 'title' ),
				'capability' => $capability,
				'audit'      => isset( $raw_section['audit'] ) && true === $raw_section['audit'],
				'fields'     => $fields,
			);
		}

		return new self( $sections );
	}

	/**
	 * Sections.
	 *
	 * @return list<Section>
	 */
	public function sections(): array {
		return $this->sections;
	}

	/**
	 * One field by id.
	 *
	 * @param string $id Field id.
	 * @return Field|null
	 */
	public function field( string $id ): ?array {
		foreach ( $this->sections as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( $field['id'] === $id ) {
					return $field;
				}
			}
		}

		return null;
	}

	/**
	 * Section of a field.
	 *
	 * @param string $field_id Field id.
	 * @return Section|null
	 */
	public function section_of( string $field_id ): ?array {
		foreach ( $this->sections as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( $field['id'] === $field_id ) {
					return $section;
				}
			}
		}

		return null;
	}

	/**
	 * Default values of the non-secret fields.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		$out = array();

		foreach ( $this->sections as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( ! $field['secret'] && 'readonly' !== $field['type'] ) {
					$out[ $field['id'] ] = $field['default'];
				}
			}
		}

		return $out;
	}

	/**
	 * Normalises one field.
	 *
	 * @param array<mixed>       $raw         Raw field.
	 * @param array<int, string> $secret_keys Field ids listed as secrets in the manifest.
	 * @return Field
	 * @throws \InvalidArgumentException When the field is not valid.
	 */
	private static function normalise_field( array $raw, array $secret_keys ): array {
		$id   = self::text( $raw, 'id' );
		$type = self::text( $raw, 'type' );

		if ( ! Ids::is_key( $id ) ) {
			throw new \InvalidArgumentException( 'schema.field.id' );
		}
		if ( ! in_array( $type, self::TYPES, true ) ) {
			throw new \InvalidArgumentException( 'schema.field.type' );
		}

		$options = array();
		if ( isset( $raw['options'] ) && is_array( $raw['options'] ) ) {
			foreach ( $raw['options'] as $value => $label ) {
				if ( is_scalar( $label ) ) {
					$options[ (string) $value ] = (string) $label;
				}
			}
		}
		if ( in_array( $type, array( 'select', 'radio', 'multiselect' ), true ) && array() === $options ) {
			throw new \InvalidArgumentException( 'schema.field.options' );
		}

		$pattern = self::text( $raw, 'pattern' );
		$show_if = null;
		if ( isset( $raw['show_if'] ) && is_array( $raw['show_if'] ) && isset( $raw['show_if']['field'] ) && is_string( $raw['show_if']['field'] ) ) {
			$show_if = array(
				'field' => $raw['show_if']['field'],
				'value' => $raw['show_if']['value'] ?? true,
			);
		}

		$validate = isset( $raw['validate'] ) && is_callable( $raw['validate'] ) ? $raw['validate'] : null;

		return array(
			'id'         => $id,
			'type'       => $type,
			'label'      => self::text( $raw, 'label' ),
			'help'       => self::text( $raw, 'help' ),
			'default'    => $raw['default'] ?? self::type_default( $type ),
			'required'   => isset( $raw['required'] ) && true === $raw['required'],
			'options'    => $options,
			'pattern'    => $pattern,
			'max_length' => isset( $raw['max_length'] ) && is_int( $raw['max_length'] ) && $raw['max_length'] > 0 ? $raw['max_length'] : ( 'textarea' === $type ? 10000 : 1000 ),
			'min'        => isset( $raw['min'] ) && is_int( $raw['min'] ) ? $raw['min'] : null,
			'max'        => isset( $raw['max'] ) && is_int( $raw['max'] ) ? $raw['max'] : null,
			'https_only' => isset( $raw['https_only'] ) && true === $raw['https_only'],
			'country'    => strtoupper( self::text( $raw, 'country' ) ),
			'show_if'    => $show_if,
			'validate'   => $validate,
			'secret'     => 'secret' === $type || in_array( $id, $secret_keys, true ),
		);
	}

	/**
	 * Builds a regex from a field pattern (MODULE-API.md §6 "pattern", no delimiters).
	 *
	 * @param string $pattern Pattern.
	 * @return non-empty-string
	 */
	public static function regex( string $pattern ): string {
		return '~' . str_replace( '~', '\~', $pattern ) . '~uD';
	}

	/**
	 * Default value per type when the schema gives none.
	 *
	 * @param string $type Field type.
	 * @return mixed
	 */
	private static function type_default( string $type ) {
		switch ( $type ) {
			case 'toggle':
				return false;
			case 'number':
			case 'money':
			case 'media':
				return null;
			case 'multiselect':
				return array();
			default:
				return '';
		}
	}

	/**
	 * Reads a string key.
	 *
	 * @param array<mixed> $data Data.
	 * @param string       $key  Key.
	 */
	private static function text( array $data, string $key ): string {
		return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
	}
}
