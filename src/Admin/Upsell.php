<?php
/**
 * Pro suggestions on the report screen.
 *
 * Only on the plugin's own report, never as an admin notice, and one click
 * hides them for good. Everything is filterable so the wording, the features
 * listed or the threshold can change without touching the layout.
 *
 * @package SalesByStateReportForWooCommerce
 */

namespace SBSR\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Data and endpoints for the Pro suggestions.
 */
class Upsell {

	/**
	 * Option set to 'yes' once someone hides the suggestions.
	 */
	const OPTION = 'sbsr_hide_pro_suggestions';

	/**
	 * Pro product page.
	 */
	const PRO_URL = 'https://salesbystate.com/product/sales-by-state-report-pro-for-woocommerce/';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Whether the suggestions show.
	 *
	 * @return bool
	 */
	public static function show() {
		/**
		 * Filters whether Pro suggestions show on the report screen.
		 *
		 * @since 1.1.0
		 *
		 * @param bool $show False once a shop manager hid them.
		 */
		return (bool) apply_filters( 'sbsr_show_pro_suggestions', 'yes' !== get_option( self::OPTION, 'no' ) );
	}

	/**
	 * Pro page URL, tagged with where the link was clicked.
	 *
	 * @param string $placement Where the link sits, for example 'threshold' or 'card'.
	 * @return string
	 */
	public static function url( $placement ) {
		$url = add_query_arg(
			array(
				'utm_source'   => 'sbsr-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'pro',
				'utm_content'  => sanitize_key( $placement ),
			),
			self::PRO_URL
		);

		/**
		 * Filters the Pro link for one placement.
		 *
		 * @since 1.1.0
		 *
		 * @param string $url       Link.
		 * @param string $placement Placement key.
		 */
		return (string) apply_filters( 'sbsr_pro_url', $url, $placement );
	}

	/**
	 * Everything the report needs to draw the suggestions.
	 *
	 * @return array
	 */
	public static function config() {
		$config = array(
			'show'      => self::show(),
			'canHide'   => current_user_can( 'manage_woocommerce' ),
			// The sales tax hint only makes sense for US states in US dollars.
			'currency'  => get_woocommerce_currency(),
			'threshold' => array(
				'amount' => 100000,
				'warnAt' => 0.8,
				'url'    => self::url( 'threshold' ),
			),
			'card'      => array(
				'url'      => self::url( 'card' ),
				'features' => array(
					array(
						'title' => __( 'Sales tax threshold alerts', 'sales-by-state-report-for-woocommerce' ),
						'text'  => __( 'Each US state\'s real rule (amount, order count and time window), with an email at 80% and 100%.', 'sales-by-state-report-for-woocommerce' ),
					),
					array(
						'title' => __( 'Quarters, months and IRS periods', 'sales-by-state-report-for-woocommerce' ),
						'text'  => __( 'Any date range, or a grid of quarters or months for every state.', 'sales-by-state-report-for-woocommerce' ),
					),
					array(
						'title' => __( 'Shipping or billing address', 'sales-by-state-report-for-woocommerce' ),
						'text'  => __( 'Choose which address decides the state, for the report and the alerts.', 'sales-by-state-report-for-woocommerce' ),
					),
				),
			),
		);

		/**
		 * Filters the Pro suggestions: wording, features, threshold and links.
		 *
		 * @since 1.1.0
		 *
		 * @param array $config Suggestions config passed to the report.
		 */
		return apply_filters( 'sbsr_pro_suggestions', $config );
	}

	/**
	 * Route that hides the suggestions.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'sbsr/v1',
			'/pro-suggestions',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'hide' ),
					'permission_callback' => function () {
						return current_user_can( 'manage_woocommerce' );
					},
				),
			)
		);
	}

	/**
	 * Hide the suggestions for every user of this store.
	 *
	 * @return \WP_REST_Response
	 */
	public function hide() {
		update_option( self::OPTION, 'yes', false );

		return rest_ensure_response( array( 'hidden' => true ) );
	}

	/**
	 * A "Pro version" link under the plugin description on the Plugins screen.
	 *
	 * @param array  $links Row meta links.
	 * @param string $file  Plugin file.
	 * @return array
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( SBSR_FILE ) !== $file || ! self::show() ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( self::url( 'plugins-screen' ) ),
			esc_html__( 'Pro version', 'sales-by-state-report-for-woocommerce' )
		);

		return $links;
	}
}
