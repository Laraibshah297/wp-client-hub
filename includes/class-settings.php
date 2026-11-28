<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Settings {
	const OPTION = 'wpc_hub_settings';

	public static function defaults() {
		return array(
			'dashboard_page' => 0,
			'modules' => array( 'welcome' => 1, 'overview' => 1, 'quick_links' => 1, 'guides' => 1, 'support' => 1, 'activity' => 1 ),
			'welcome_title' => __( 'Welcome to your website', 'wp-client-hub' ),
			'welcome_message' => __( 'Use the shortcuts below to manage your website.', 'wp-client-hub' ),
			'site_label' => '',
			'dashboard_title' => __( 'Client Hub', 'wp-client-hub' ),
			'agency_name' => '',
			'logo_id' => 0,
			'accent' => '#3157d5',
			'support_email' => get_option( 'admin_email' ),
			'support_url' => '',
			'whatsapp_url' => '',
			'quick_links' => array(),
			'guides' => array(),
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$options = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		$defaults = self::defaults();
		$stored_modules = is_array( $options['modules'] ) ? $options['modules'] : array();
		$options['modules'] = array();
		foreach ( $defaults['modules'] as $key => $unused ) { $options['modules'][ $key ] = ! empty( $stored_modules[ $key ] ) ? 1 : 0; }
		foreach ( array( 'dashboard_title', 'agency_name', 'site_label', 'welcome_title' ) as $key ) {
			$options[ $key ] = sanitize_text_field( self::scalar( $options[ $key ] ) );
		}
		$options['welcome_message'] = wp_kses_post( self::scalar( $options['welcome_message'] ) );
		$options['accent'] = sanitize_hex_color( self::scalar( $options['accent'] ) ) ?: $defaults['accent'];
		$options['logo_id'] = absint( self::scalar( $options['logo_id'] ) );
		$options['dashboard_page'] = self::valid_page_id( $options['dashboard_page'] );
		$options['support_email'] = sanitize_email( self::scalar( $options['support_email'] ) );
		$options['support_url'] = esc_url_raw( self::scalar( $options['support_url'] ) );
		$options['whatsapp_url'] = esc_url_raw( self::scalar( $options['whatsapp_url'] ) );
		$options['quick_links'] = self::sanitize_rows( $options['quick_links'], 'link' );
		$options['guides'] = self::sanitize_rows( $options['guides'], 'guide' );
		return $options;
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$out = self::get();
		if ( array_key_exists( 'dashboard_page', $input ) ) { $out['dashboard_page'] = self::valid_page_id( $input['dashboard_page'] ); }
		if ( array_key_exists( 'dashboard_title', $input ) ) { $out['dashboard_title'] = sanitize_text_field( self::scalar( $input['dashboard_title'] ) ); }
		if ( array_key_exists( 'agency_name', $input ) ) { $out['agency_name'] = sanitize_text_field( self::scalar( $input['agency_name'] ) ); }
		if ( array_key_exists( 'site_label', $input ) ) { $out['site_label'] = sanitize_text_field( self::scalar( $input['site_label'] ) ); }
		if ( array_key_exists( 'welcome_title', $input ) ) { $out['welcome_title'] = sanitize_text_field( self::scalar( $input['welcome_title'] ) ); }
		if ( array_key_exists( 'welcome_message', $input ) ) { $out['welcome_message'] = wp_kses_post( self::scalar( $input['welcome_message'] ) ); }
		if ( array_key_exists( 'accent', $input ) ) {
			$accent = sanitize_hex_color( self::scalar( $input['accent'] ) );
			$out['accent'] = $accent ? $accent : $defaults['accent'];
		}
		if ( array_key_exists( 'logo_id', $input ) ) { $out['logo_id'] = absint( self::scalar( $input['logo_id'] ) ); }
		if ( array_key_exists( 'support_email', $input ) ) { $out['support_email'] = sanitize_email( self::scalar( $input['support_email'] ) ); }
		if ( array_key_exists( 'support_url', $input ) ) { $out['support_url'] = esc_url_raw( self::scalar( $input['support_url'] ) ); }
		if ( array_key_exists( 'whatsapp_url', $input ) ) { $out['whatsapp_url'] = esc_url_raw( self::scalar( $input['whatsapp_url'] ) ); }
		if ( array_key_exists( 'modules', $input ) ) {
			$submitted_modules = is_array( $input['modules'] ) ? $input['modules'] : array();
			$out['modules'] = array();
			foreach ( array_keys( $defaults['modules'] ) as $key ) { $out['modules'][ $key ] = isset( $submitted_modules[ $key ] ) ? 1 : 0; }
		}
		if ( array_key_exists( 'quick_links', $input ) ) { $out['quick_links'] = self::sanitize_rows( $input['quick_links'], 'link' ); }
		if ( array_key_exists( 'guides', $input ) ) { $out['guides'] = self::sanitize_rows( $input['guides'], 'guide' ); }
		return $out;
	}

	private static function sanitize_rows( $rows, $type ) {
		if ( ! is_array( $rows ) ) { return array(); }
		$clean = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$title = sanitize_text_field( self::scalar( $row['title'] ?? '' ) );
			if ( '' === $title ) { continue; }
			$item = array( 'title' => $title, 'description' => sanitize_text_field( self::scalar( $row['description'] ?? '' ) ), 'active' => isset( $row['active'] ) ? 1 : 0 );
			if ( 'link' === $type ) {
				$destinations = array( 'custom', 'pages', 'blog', 'new_post', 'products', 'orders', 'website' );
				$destination = self::scalar( $row['destination'] ?? 'custom' );
				$item['destination'] = in_array( $destination, $destinations, true ) ? $destination : 'custom';
				$item['url'] = esc_url_raw( self::scalar( $row['url'] ?? '' ) );
				$item['target'] = '_blank' === self::scalar( $row['target'] ?? '' ) ? '_blank' : '_self';
				$item['icon'] = sanitize_text_field( self::scalar( $row['icon'] ?? '↗' ) );
			} else {
				$item['url'] = esc_url_raw( self::scalar( $row['url'] ?? '' ) );
				$item['content'] = wp_kses_post( self::scalar( $row['content'] ?? '' ) );
			}
			$clean[] = $item;
		}
		return $clean;
	}

	private static function scalar( $value ) { return is_scalar( $value ) ? (string) $value : ''; }
	private static function valid_page_id( $value ) {
		$page_id = absint( self::scalar( $value ) );
		return $page_id && 'page' === get_post_type( $page_id ) ? $page_id : 0;
	}
}
