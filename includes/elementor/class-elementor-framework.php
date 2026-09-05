<?php
/**
 * MysteryThemes Toolkit Elementor Framework
 *
 * Provides the extensible foundation and hooks for future Elementor widgets.
 * No Elementor widgets are bundled in this phase.
 *
 * @package MysteryThemes_Toolkit
 * @since 1.1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MysteryThemes_Toolkit_Elementor_Framework' ) ) {

	/**
	 * Class MysteryThemes_Toolkit_Elementor_Framework
	 */
	class MysteryThemes_Toolkit_Elementor_Framework {

		/**
		 * Instance of this class.
		 *
		 * @var MysteryThemes_Toolkit_Elementor_Framework
		 */
		private static $instance = null;

		/**
		 * Registered Elementor widgets registry.
		 *
		 * @var array
		 */
		private $registered_widgets = array();

		/**
		 * Get instance of this class.
		 *
		 * @since 1.1.0
		 * @return MysteryThemes_Toolkit_Elementor_Framework
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor.
		 *
		 * @since 1.1.0
		 */
		public function __construct() {
			add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		}

		/**
		 * Initialize Elementor hooks if Elementor is installed and active.
		 *
		 * @since 1.1.0
		 * @return void
		 */
		public function init() {
			if ( ! did_action( 'elementor/loaded' ) ) {
				return;
			}

			add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
			add_action( 'elementor/elements/categories_registered', array( $this, 'register_widget_categories' ) );

			do_action( 'mysterythemes_toolkit_elementor_loaded', $this );
		}

		/**
		 * Register Elementor widget categories.
		 *
		 * @since 1.1.0
		 * @param \Elementor\Elements_Manager $elements_manager Elements manager instance.
		 * @return void
		 */
		public function register_widget_categories( $elements_manager ) {
			if ( ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
				return;
			}

			$elements_manager->add_category(
				'mysterythemes-toolkit',
				array(
					'title' => __( 'MysteryThemes Toolkit', 'mysterythemes-toolkit' ),
					'icon'  => 'fa fa-plug',
				)
			);
		}

		/**
		 * Register Elementor widgets via extension hook.
		 *
		 * @since 1.1.0
		 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
		 * @return void
		 */
		public function register_widgets( $widgets_manager ) {
			do_action( 'mysterythemes_toolkit_elementor_register_widgets', $widgets_manager, $this );
		}

		/**
		 * Public API to register an Elementor widget class.
		 *
		 * @since 1.1.0
		 * @param string $widget_class Class name of the Elementor widget.
		 * @return bool
		 */
		public function register_widget( $widget_class ) {
			if ( class_exists( $widget_class ) ) {
				$this->registered_widgets[] = $widget_class;
				return true;
			}
			return false;
		}

		/**
		 * Public API to register a collection of Elementor widgets for a theme.
		 *
		 * @since 1.1.0
		 * @param string $theme_slug Theme identifier slug.
		 * @param array  $widgets    Array of widget class names.
		 * @return array
		 */
		public function register_theme_widgets( $theme_slug, $widgets = array() ) {
			$registered = array();
			foreach ( $widgets as $widget_class ) {
				if ( $this->register_widget( $widget_class ) ) {
					$registered[] = $widget_class;
				}
			}
			return $registered;
		}

		/**
		 * Get registered widgets.
		 *
		 * @since 1.1.0
		 * @return array
		 */
		public function get_registered_widgets() {
			return $this->registered_widgets;
		}
	}
}
