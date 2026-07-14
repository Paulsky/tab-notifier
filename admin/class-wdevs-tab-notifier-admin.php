<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://wijnberg.dev
 * @since      1.0.0
 *
 * @package    Wdevs_Tab_Notifier
 * @subpackage Wdevs_Tab_Notifier/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Wdevs_Tab_Notifier
 * @subpackage Wdevs_Tab_Notifier/admin
 * @author     Wijnberg Developments <contact@wijnberg.dev>
 */
class Wdevs_Tab_Notifier_Admin {

	use Wdevs_Tab_Notifier_Helper;

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $plugin_name The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $version The current version of this plugin.
	 */
	private $version;

	/**
	 * The admin view handler for the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      Wdevs_Tab_Notifier_Admin_View $admin_view
	 * */
	private $admin_view;

	/**
	 *
	 * @since 1.2.6
	 */
	const AJAX_ACTION_FOOTER_RATED = 'wdevs_tab_notifier_footer_rated';

	/**
	 *
	 * @since 1.2.6
	 */
	const AJAX_NONCE_ACTION_FOOTER_RATED = 'wdevs-tab-notifier-footer-rated-nonce';

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version The version of this plugin.
	 *
	 * @since    1.0.0
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
		$this->admin_view  = new Wdevs_Tab_Notifier_Admin_View();
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		if ( $this->is_settings_page() ) {
			wp_enqueue_style(
				$this->plugin_name,
				plugin_dir_url( __FILE__ ) . 'css/wdevs-tab-notifier-admin.css',
				array( 'site-health' ),
				$this->version,
				'all'
			);

			wp_enqueue_style(
				'wdevs-tab-notifier-elements',
				plugin_dir_url( __FILE__ ) . 'css/wdevs-tab-notifier-elements.css',
				array(),
				$this->version,
				'all'
			);
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		if ( $this->is_settings_page() ) {
			$script_asset = require( plugin_dir_path( dirname( __FILE__ ) ) . 'build/wdevs-tab-notifier-admin.asset.php' );
			$admin_handle = $this->plugin_name . '-admin';
			wp_enqueue_script(
				$admin_handle,
				plugin_dir_url( dirname( __FILE__ ) ) . 'build/wdevs-tab-notifier-admin.js',
				array_merge( $script_asset['dependencies'], [ 'wdevs-tab-notifier-shared', 'jquery-ui-sortable' ] ),
				$script_asset['version'],
				true
			);

			$messages = $this->get_messages_for_preview();
			$options  = get_option( 'wdevs_tab_notifier_options', $this->get_default_settings() );

			wp_localize_script(
				$admin_handle,
				'wdtanoData',
				array(
					'variables' => Wdevs_Tab_Notifier_Variables::get_variables(),
					'animation' => $options['general']['animation'],
					'speed'     => $options['general']['speed'],
					'messages'  => $messages,
				)
			);
		}
	}

	/**
	 * Add the plugin settings page to the WordPress admin menu.
	 *
	 * @since    1.0.0
	 */
	public function add_admin_menu() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		add_options_page(
			__( 'Tab Return Notifier Settings', 'tab-return-notifier' ),
			__( 'Tab Return Notifier', 'tab-return-notifier' ),
			'manage_options',
			'tab-return-notifier',
			array( $this, 'display_settings_page' )
		);
	}

	/**
	 * Check if current page is the plugin settings page.
	 *
	 * @return bool True if current page is the settings page, false otherwise
	 * @since    1.0.0
	 */
	public function is_settings_page() {
		return ( is_admin() && isset( $_GET['page'] ) && sanitize_key( $_GET['page'] ) === 'tab-return-notifier' );
	}

	/**
	 * Register plugin settings with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function register_settings() {
		register_setting(
			'wdevs_tab_notifier_settings',
			'wdevs_tab_notifier_options',
			array(
				'default'           => $this->get_default_settings(),
				'sanitize_callback' => array( $this, 'sanitize_settings' )
			)
		);
	}

	/**
	 * Sanitize plugin settings before saving.
	 *
	 * @param array $input Unsanitized settings input
	 *
	 * @return array Sanitized settings
	 * @since    1.0.0
	 */
	public function sanitize_settings( $input ) {
		$output = $this->get_default_settings();

		if ( ! is_array( $input ) ) {
			return $output;
		}

		if ( isset( $input['general'] ) ) {
			$animation = isset( $input['general']['animation'] ) ? sanitize_key( $input['general']['animation'] ) : 'rotating';

			$output['general']['enabled']   = ! empty( $input['general']['enabled'] );
			$output['general']['animation'] = in_array( $animation, array(
				'rotating',
				'scrolling'
			), true ) ? $animation : 'rotating';
			$output['general']['speed']     = absint( $input['general']['speed'] );
			$output['general']['messages']  = $this->sanitize_messages( $input['general']['messages'] );
			$this->register_translations_for_messages( 'general_messages', $output['general']['messages'] );
		}

		if ( isset( $input['post_types'] ) ) {
			foreach ( $this->get_public_post_types() as $post_type ) {
				if ( isset( $input['post_types'][ $post_type ] ) ) {
					$output['post_types'][ $post_type ]['enabled']  = ! empty( $input['post_types'][ $post_type ]['enabled'] );
					$output['post_types'][ $post_type ]['messages'] = $this->sanitize_messages( $input['post_types'][ $post_type ]['messages'] );
					$this->register_translations_for_messages( 'post_types_' . $post_type . '_messages', $output['post_types'][ $post_type ]['messages'] );
				}
			}
		}

		if ( isset( $input['taxonomies'] ) ) {
			foreach ( $this->get_public_taxonomies() as $taxonomy ) {
				if ( isset( $input['taxonomies'][ $taxonomy ] ) ) {
					$output['taxonomies'][ $taxonomy ]['enabled']  = ! empty( $input['taxonomies'][ $taxonomy ]['enabled'] );
					$output['taxonomies'][ $taxonomy ]['messages'] = $this->sanitize_messages( $input['taxonomies'][ $taxonomy ]['messages'] );
					$this->register_translations_for_messages( 'taxonomies_' . $taxonomy . '_messages', $output['taxonomies'][ $taxonomy ]['messages'] );
				}
			}
		}

		return $output;
	}

	/**
	 * Sanitize message array before saving.
	 *
	 * @param array|string $messages Messages to sanitize
	 *
	 * @return array Sanitized messages array
	 * @since    1.0.0
	 */
	private function sanitize_messages( $messages ) {
		if ( empty( $messages ) ) {
			return array();
		}

		if ( ! is_array( $messages ) ) {
			$messages = array( $messages );
		}

		$sanitized = array();
		foreach ( $messages as $message ) {
			$clean = sanitize_text_field( $message );
			if ( ! empty( $clean ) ) {
				$sanitized[] = $clean;
			}
		}

		return $sanitized;
	}

	/**
	 * Display the plugin settings page.
	 *
	 * @since    1.0.0
	 */
	public function display_settings_page() {
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';
		$options    = get_option( 'wdevs_tab_notifier_options', $this->get_default_settings() );
		$post_types = $this->get_public_post_types( 'objects' );
		$taxonomies = $this->get_public_taxonomies( 'objects' );

		if ( isset( $_POST['wdevs_tab_notifier_options'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'wdevs_tab_notifier_settings' ) ) {
			$raw_options = wp_unslash( $_POST['wdevs_tab_notifier_options'] );
			// Pass raw (unsanitized) data to update_option, relying on the registered sanitize_callback
			update_option( 'wdevs_tab_notifier_options', $raw_options );

			add_settings_error(
				'wdevs_tab_notifier_messages',
				'wdevs_tab_notifier_message',
				__( 'Settings saved', 'tab-return-notifier' ),
				'updated'
			);

			$options = get_option( 'wdevs_tab_notifier_options', $this->get_default_settings() );
		}

		$this->admin_view->render_settings_page( $active_tab, $options, $post_types, $taxonomies );
	}

	/**
	 * @since 1.1.0
	 */
	public function add_action_links( $actions ) {
		$links = array(
			'<a href="' . admin_url( 'admin.php?page=tab-return-notifier' ) . '">' . __( 'Settings' ) . '</a>', //Yes, just use WordPress text domain
		);

		$actions = array_merge( $actions, $links );

		return $actions;
	}

	/**
	 * Change the admin footer text on Tab Return Notifier settings pages.
	 *
	 * @param string $footer_text Footer text to be rendered.
	 *
	 * @see WC_Admin::admin_footer_text()
	 *
	 * @since 1.2.6
	 */
	public function admin_footer_text( $footer_text ) {
		if ( ! current_user_can( 'manage_options' ) || ! $this->is_settings_page() ) {
			return $footer_text;
		}

		if ( get_option( 'wdevs_tab_notifier_admin_footer_text_rated' ) ) {
			return '<span id="footer-thankyou">' . esc_html__( 'Thank you for using Tab Return Notifier.', 'tab-return-notifier' ) . '</span>';
		}

		$footer_text = sprintf(
			/* translators: 1: Tab Return Notifier 2: five stars */
			__( 'If you like %1$s please leave us a %2$s rating. A huge thanks in advance!', 'tab-return-notifier' ),
			sprintf( '<strong>%s</strong>', esc_html__( 'Tab Return Notifier', 'tab-return-notifier' ) ),
			'<a href="https://wordpress.org/support/plugin/tab-return-notifier/reviews/?rate=5#new-post" target="_blank" rel="noopener" class="wdevs-tab-notifier-rating-link" aria-label="' . esc_attr__( 'five star', 'tab-return-notifier' ) . '" data-rated="' . esc_attr__( 'Thanks :)', 'tab-return-notifier' ) . '">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
		);

		$script = "
			(function() {
				'use strict';
				var ratingLink = document.querySelector('a.wdevs-tab-notifier-rating-link');
				if (!ratingLink) {
					return;
				}

				ratingLink.addEventListener('click', function(e) {
					var formData = new FormData();
					formData.append('action', '" . esc_js( self::AJAX_ACTION_FOOTER_RATED ) . "');
					formData.append('nonce', '" . esc_js( wp_create_nonce( self::AJAX_NONCE_ACTION_FOOTER_RATED ) ) . "');

					fetch('" . esc_js( admin_url( 'admin-ajax.php' ) ) . "', {
						method: 'POST',
						body: formData,
						credentials: 'same-origin'
					});

					if (e.currentTarget.parentElement) {
						e.currentTarget.parentElement.textContent = e.currentTarget.getAttribute('data-rated');
					}
				});
			})();
		";

		$handle = 'wdevs-tab-notifier-admin-footer-rating';
		wp_register_script( $handle, '', array(), $this->version, true );
		wp_enqueue_script( $handle );
		wp_add_inline_script( $handle, $script );

		return '<span id="footer-thankyou">' . $footer_text . '</span>';
	}

	/**
	 * Remember that the admin footer rating link was clicked.
	 *
	 * @since 1.2.6
	 */
	public function wdevs_tab_notifier_footer_rated_action() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), self::AJAX_NONCE_ACTION_FOOTER_RATED ) ) {
			wp_die( -1 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		update_option( 'wdevs_tab_notifier_admin_footer_text_rated', 1 );
		wp_die();
	}

	/**
	 * Get messages for preview in admin area.
	 *
	 * @return array Array of messages for preview
	 * @since    1.0.0
	 */
	private function get_messages_for_preview() {
		$options = get_option( 'wdevs_tab_notifier_options', $this->get_default_settings() );

		$templates = $options['general']['messages'];

		return $templates;
	}

	/**
	 * Register string translations for an array of messages
	 *
	 * @since 1.0.0
	 */
	private function register_translations_for_messages( $group_name, $messages ) {
		// Check if WPML is active
		if ( ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return;
		}

		foreach ( $messages as $index => $message ) {
			$name = $group_name . '_' . $index;
			$this->register_translation( $name, $message );
		}
	}
}
