<?php
/**
 * Protected storage for generated files (backups and analytics exports).
 *
 * Files are written to a directory inside uploads/ whose name carries a random
 * suffix, blocked from direct web access (.htaccess, web.config, index.php) and
 * only served through an authenticated admin-ajax handler.
 *
 * @package Dotes_FAQ_Generator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Dotes_FAQ_Private_Files
 */
class Dotes_FAQ_Private_Files {

	/**
	 * Option holding the random directory suffix.
	 */
	const OPTION_KEY = 'dotes_faq_private_dir_key';

	/**
	 * AJAX action used for downloads.
	 */
	const DOWNLOAD_ACTION = 'dotes_faq_download_file';

	/**
	 * Files older than this are purged on every write.
	 */
	const MAX_AGE = DAY_IN_SECONDS;

	/**
	 * Register hooks.
	 */
	public static function register() {
		add_action( 'wp_ajax_' . self::DOWNLOAD_ACTION, array( __CLASS__, 'ajax_download' ) );
	}

	/**
	 * Absolute path of the protected directory (created on demand).
	 *
	 * @return string|false Path with trailing slash, or false on failure.
	 */
	public static function get_dir() {
		$key = get_option( self::OPTION_KEY );
		if ( ! is_string( $key ) || ! preg_match( '/^[a-z0-9]{24}$/', $key ) ) {
			$key = strtolower( wp_generate_password( 24, false, false ) );
			update_option( self::OPTION_KEY, $key, false );
		}

		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return false;
		}

		$dir = trailingslashit( $uploads['basedir'] ) . 'dotes-faq-private-' . $key . '/';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		self::protect_dir( $dir );

		return $dir;
	}

	/**
	 * Write protection files into the directory.
	 *
	 * @param string $dir Directory path with trailing slash.
	 */
	private static function protect_dir( $dir ) {
		$fs = self::filesystem();
		if ( ! $fs ) {
			return;
		}
		$files = array(
			'index.php'  => "<?php\n// Silence is golden.\n",
			'.htaccess'  => "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
		);
		foreach ( $files as $name => $content ) {
			if ( ! $fs->exists( $dir . $name ) ) {
				$fs->put_contents( $dir . $name, $content, 0644 );
			}
		}
	}

	/**
	 * Store a file and return its public descriptor.
	 *
	 * @param string $prefix    File name prefix, e.g. "dotes-faq-backup".
	 * @param string $extension File extension (json|csv).
	 * @param string $content   File content.
	 * @return array|WP_Error { filename, url, size } on success.
	 */
	public static function store( $prefix, $extension, $content ) {
		$extension = in_array( $extension, array( 'json', 'csv' ), true ) ? $extension : 'json';
		$dir       = self::get_dir();
		$fs        = self::filesystem();
		if ( ! $dir || ! $fs ) {
			return new WP_Error( 'dotes_faq_storage', __( 'Could not create the protected storage directory.', 'dotes-faq-generator' ) );
		}

		self::purge_old_files( $dir );

		$filename = sanitize_file_name( $prefix . '-' . gmdate( 'Y-m-d-H-i-s' ) . '-' . strtolower( wp_generate_password( 12, false, false ) ) . '.' . $extension );
		if ( ! $fs->put_contents( $dir . $filename, $content, 0640 ) ) {
			return new WP_Error( 'dotes_faq_storage', __( 'Could not write the file.', 'dotes-faq-generator' ) );
		}

		return array(
			'filename' => $filename,
			'url'      => self::download_url( $filename ),
			'size'     => size_format( strlen( $content ) ),
		);
	}

	/**
	 * Authenticated download URL for a stored file.
	 *
	 * @param string $filename Stored file name.
	 * @return string
	 */
	public static function download_url( $filename ) {
		return add_query_arg(
			array(
				'action'   => self::DOWNLOAD_ACTION,
				'file'     => rawurlencode( $filename ),
				'_wpnonce' => wp_create_nonce( self::DOWNLOAD_ACTION ),
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	/**
	 * AJAX: stream a stored file to an administrator and delete it afterwards.
	 */
	public static function ajax_download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to download this file.', 'dotes-faq-generator' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::DOWNLOAD_ACTION );

		$filename = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		$dir      = self::get_dir();
		if ( '' === $filename || ! $dir || ! preg_match( '/^[a-z0-9._-]+\.(json|csv)$/i', $filename ) ) {
			wp_die( esc_html__( 'Invalid file.', 'dotes-faq-generator' ), '', array( 'response' => 400 ) );
		}

		$path = realpath( $dir . $filename );
		$base = realpath( $dir );
		if ( ! $path || ! $base || 0 !== strpos( $path, $base . DIRECTORY_SEPARATOR ) || ! is_file( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'dotes-faq-generator' ), '', array( 'response' => 404 ) );
		}

		$fs      = self::filesystem();
		$content = $fs ? $fs->get_contents( $path ) : false;
		if ( false === $content ) {
			wp_die( esc_html__( 'File not found.', 'dotes-faq-generator' ), '', array( 'response' => 404 ) );
		}
		wp_delete_file( $path );

		$type = ( 'csv' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) ? 'text/csv' : 'application/json';
		nocache_headers();
		header( 'Content-Type: ' . $type . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw file download.
		exit;
	}

	/**
	 * Remove stored files older than MAX_AGE.
	 *
	 * @param string $dir Directory with trailing slash.
	 */
	private static function purge_old_files( $dir ) {
		$files = glob( $dir . '*.{json,csv}', GLOB_BRACE );
		if ( ! $files ) {
			return;
		}
		foreach ( $files as $file ) {
			if ( filemtime( $file ) < time() - self::MAX_AGE ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Remove the directory and every stored file (used on uninstall).
	 */
	public static function delete_all() {
		$key = get_option( self::OPTION_KEY );
		$fs  = self::filesystem();
		if ( is_string( $key ) && '' !== $key && $fs ) {
			$uploads = wp_upload_dir( null, false );
			$dir     = trailingslashit( $uploads['basedir'] ) . 'dotes-faq-private-' . sanitize_file_name( $key );
			if ( is_dir( $dir ) ) {
				$fs->rmdir( $dir, true );
			}
		}
		delete_option( self::OPTION_KEY );
	}

	/**
	 * Direct filesystem instance (private files never need FTP credentials).
	 *
	 * @return WP_Filesystem_Direct|false
	 */
	private static function filesystem() {
		static $fs = null;
		if ( null === $fs ) {
			if ( ! class_exists( 'WP_Filesystem_Direct' ) ) {
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			}
			$fs = new WP_Filesystem_Direct( null );
		}
		return $fs;
	}
}
