<?php
/**
 * Privacy: IP anonymisation, privacy policy text, personal data exporter/eraser for votes.
 *
 * @package Dotes_FAQ_Generator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Dotes_FAQ_Privacy
 */
class Dotes_FAQ_Privacy {

	/**
	 * Setting key that controls IP handling: "anonymize" (default) or "off".
	 */
	const SETTING = 'ip_collection';

	/**
	 * Rows processed per exporter/eraser page.
	 */
	const PER_PAGE = 200;

	/**
	 * Register hooks.
	 */
	public static function register() {
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Current IP mode.
	 *
	 * @return string "anonymize" or "off".
	 */
	public static function ip_mode() {
		$settings = get_option( 'dotes_faq_generator_settings', array() );
		$mode     = is_array( $settings ) && isset( $settings[ self::SETTING ] ) ? $settings[ self::SETTING ] : 'anonymize';
		return 'off' === $mode ? 'off' : 'anonymize';
	}

	/**
	 * Visitor IP ready to be stored ('' when collection is off).
	 *
	 * @return string
	 */
	public static function get_ip() {
		$ip = '';
		if ( 'off' !== self::ip_mode() ) {
			$raw = self::client_ip();
			if ( '' !== $raw ) {
				$ip = self::anonymize_ip( $raw );
			}
		}

		/**
		 * Filters the IP address stored by the plugin (already anonymised).
		 *
		 * @param string $ip   Stored IP ('' when collection is disabled).
		 * @param string $mode Current mode: anonymize|off.
		 */
		return (string) apply_filters( 'dotes_faq_store_ip', $ip, self::ip_mode() );
	}

	/**
	 * Full IP address of the visitor, before anonymisation (never stored as is).
	 *
	 * Uses REMOTE_ADDR. Sites behind a proxy or CDN (Cloudflare, load balancer)
	 * see the proxy address there and can return the real visitor IP with the
	 * dotes_faq_client_ip filter, e.g. from a header that only the proxy sets.
	 *
	 * @return string Valid IP address, or '' when unknown.
	 */
	public static function client_ip() {
		$raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filters the visitor IP address used for duplicate votes and rate limits
		 * (it is anonymised before it is stored).
		 *
		 * @param string $raw REMOTE_ADDR of the request.
		 */
		$ip = trim( (string) apply_filters( 'dotes_faq_client_ip', $raw ) );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}

	/**
	 * Zero the last IPv4 octet / the last 80 bits of an IPv6 address.
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function anonymize_ip( $ip ) {
		if ( '' === $ip ) {
			return '';
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) && false === strpos( $ip, '.' ) ) {
			$packed = inet_pton( $ip );
			if ( false !== $packed && 16 === strlen( $packed ) ) {
				// Keep the first 48 bits, zero the last 80 bits.
				return inet_ntop( substr( $packed, 0, 6 ) . str_repeat( "\0", 10 ) );
			}
		}
		// IPv4 (and IPv4-mapped IPv6): last octet set to zero.
		return wp_privacy_anonymize_ip( $ip );
	}

	/**
	 * Request data stored with events by extensions (the Pro add-on analytics).
	 *
	 * @param string $page_url Optional page URL sent by the browser.
	 * @return array { ip_address, user_agent, referrer_url, page_url }
	 */
	public static function request_context( $page_url = '' ) {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$referrer   = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		if ( '' === $page_url && isset( $_SERVER['REQUEST_URI'] ) ) {
			$page_url = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		}
		return array(
			'ip_address'   => self::get_ip(),
			'user_agent'   => substr( $user_agent, 0, 255 ),
			'referrer_url' => self::strip_query( $referrer ),
			'page_url'     => self::strip_query( esc_url_raw( $page_url ) ),
		);
	}

	/**
	 * Remove query string and fragment (may contain personal data).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function strip_query( $url ) {
		$url = (string) $url;
		$pos = strcspn( $url, '?#' );
		return substr( $url, 0, $pos );
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content  = '<p>' . esc_html__( 'When a visitor votes on a FAQ ("Was this answer helpful?"), Dotes FAQ Generator stores the vote in the site database: the FAQ ID, the vote, the date, the logged-in user ID (if any) and the visitor IP address.', 'dotes-faq-generator' ) . '</p>';
		$content .= '<p>' . esc_html__( 'By default the visitor IP address is anonymised before it is stored (the last octet of IPv4 addresses and the last 80 bits of IPv6 addresses are set to zero). Site administrators can disable IP collection entirely in the plugin settings.', 'dotes-faq-generator' ) . '</p>';
		$content .= '<p>' . esc_html__( 'This data is used only to prevent duplicate votes and to count them. It is not sent to any third party. Registered users can request an export or erasure of their data through the WordPress privacy tools.', 'dotes-faq-generator' ) . '</p>';

		wp_add_privacy_policy_content( 'Dotes FAQ Generator', wp_kses_post( $content ) );
	}

	/**
	 * Register the personal data exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['dotes-faq-generator'] = array(
			'exporter_friendly_name' => __( 'Dotes FAQ Generator', 'dotes-faq-generator' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register the personal data eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['dotes-faq-generator'] = array(
			'eraser_friendly_name' => __( 'Dotes FAQ Generator', 'dotes-faq-generator' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Export the votes of a registered user.
	 *
	 * @param string $email_address Email.
	 * @param int    $page          Page (1-based).
	 * @return array
	 */
	public static function export_personal_data( $email_address, $page = 1 ) {
		global $wpdb;

		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$page   = max( 1, (int) $page );
		$offset = ( $page - 1 ) * self::PER_PAGE;
		$items  = array();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom plugin tables, privacy request.
		$votes = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, faq_id, vote_type, ip_address, created_at FROM %i WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d',
				$wpdb->prefix . 'dotes_faq_helpful',
				$user->ID,
				self::PER_PAGE,
				$offset
			)
		);
		// phpcs:enable

		foreach ( (array) $votes as $vote ) {
			$items[] = array(
				'group_id'    => 'dotes-faq-votes',
				'group_label' => __( 'FAQ votes', 'dotes-faq-generator' ),
				'item_id'     => 'dotes-faq-vote-' . $vote->id,
				'data'        => array(
					array( 'name' => __( 'FAQ ID', 'dotes-faq-generator' ), 'value' => $vote->faq_id ),
					array( 'name' => __( 'Vote', 'dotes-faq-generator' ), 'value' => $vote->vote_type ),
					array( 'name' => __( 'IP address', 'dotes-faq-generator' ), 'value' => $vote->ip_address ),
					array( 'name' => __( 'Date', 'dotes-faq-generator' ), 'value' => $vote->created_at ),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => count( (array) $votes ) < self::PER_PAGE,
		);
	}

	/**
	 * Erase personal data linked to a registered user.
	 *
	 * Votes are deleted (aggregate counters are kept).
	 *
	 * @param string $email_address Email.
	 * @param int    $page          Page (unused, everything is processed at once).
	 * @return array
	 */
	public static function erase_personal_data( $email_address, $page = 1 ) {
		global $wpdb;

		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- custom plugin tables, privacy request.
		$deleted = $wpdb->query(
			$wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', $wpdb->prefix . 'dotes_faq_helpful', $user->ID )
		);
		// phpcs:enable

		return array(
			'items_removed'  => (bool) $deleted,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Anonymise IP addresses already stored by older versions.
	 */
	public static function anonymize_stored_ips() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-off upgrade routine on plugin tables.
		$suppress = $wpdb->suppress_errors( true );
		foreach ( array( 'dotes_faq_analytics', 'dotes_faq_helpful' ) as $suffix ) { // 1.1 also stored events.
			$table = $wpdb->prefix . $suffix;
			$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, ip_address FROM %i WHERE ip_address <> ''", $table ) );
			foreach ( (array) $rows as $row ) {
				$anon = self::anonymize_ip( $row->ip_address );
				if ( $anon === $row->ip_address ) {
					continue;
				}
				$ok = $wpdb->update( $table, array( 'ip_address' => $anon ), array( 'id' => $row->id ), array( '%s' ), array( '%d' ) );
				if ( false === $ok ) {
					// Unique key collision on votes table: drop the duplicate row.
					$wpdb->delete( $table, array( 'id' => $row->id ), array( '%d' ) );
				}
			}
		}
		$wpdb->suppress_errors( $suppress );
		// phpcs:enable
	}
}
