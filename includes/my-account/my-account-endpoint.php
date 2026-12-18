<?php
/**
 * WooCommerce My Account Endpoint for Wolve Loyalty
 *
 * Adds a native "Lojalitetsprogram" tab in WooCommerce My Account menu
 * that renders the loyalty profile shortcode. Can be enabled/disabled via admin settings.
 *
 * @package Wolve_Loyalty
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * Main class for the Wolve Loyalty My Account Endpoint
 */
class Wolve_Loyalty_MyAccount_Endpoint {

    /**
     * Endpoint slug (default: lojalitet)
     * @var string
     */
    private $endpoint_slug;

    /**
     * Constructor
     */
    public function __construct() {
        // Apply filter to allow developers to override the endpoint slug
        // Default: 'lojalitet' (Norwegian for loyalty)
        $this->endpoint_slug = apply_filters( 'wolve_loyalty_endpoint_slug', 'lojalitet' );

        // Check if WooCommerce is active before proceeding
        if ( ! $this->is_woocommerce_active() ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
            return;
        }

        // Core hooks
        add_action( 'init', array( $this, 'register_endpoint' ) );
        add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 999 );
        add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ), 10, 1 );
        add_action( 'woocommerce_account_' . $this->endpoint_slug . '_endpoint', array( $this, 'render_endpoint_content' ) );

        // Query var filter
        add_filter( 'query_vars', array( $this, 'add_query_var' ), 0 );
    }

    /**
     * Check if WooCommerce is active
     *
     * @return bool
     */
    private function is_woocommerce_active() {
        return class_exists( 'WooCommerce' );
    }

    /**
     * Display admin notice if WooCommerce is not active
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <?php
                esc_html_e(
                    'Wolve Loyalty My Account Endpoint requires WooCommerce to be installed and active.',
                    'wolve-loyalty'
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Register the custom endpoint
     *
     * This adds a new rewrite endpoint that will be available at /my-account/{slug}/
     * Note: Requires pretty permalinks to be enabled (standard WooCommerce requirement)
     */
    public function register_endpoint() {
        // EP_ROOT | EP_PAGES makes the endpoint work on both root and page contexts
        add_rewrite_endpoint( $this->endpoint_slug, EP_ROOT | EP_PAGES );
    }

    /**
     * Flush rewrite rules if the stored rules don't contain our endpoint.
     *
     * Replaces the manual "Settings → Permalinks → Save Changes" step. Runs late
     * on init so every plugin has registered its rules before a flush. Throttled
     * by a per-slug transient so a site that keeps losing the rule (another plugin
     * overwriting them) can't flush on every request.
     */
    public function maybe_flush_rewrite_rules() {
        // Endpoints are not used with plain permalinks, so there's nothing to fix.
        if ( ! get_option( 'permalink_structure' ) ) {
            return;
        }

        $rules = get_option( 'rewrite_rules' );
        if ( is_array( $rules ) ) {
            $needle = $this->endpoint_slug . '=';
            foreach ( $rules as $query ) {
                if ( is_string( $query ) && strpos( $query, $needle ) !== false ) {
                    return; // Endpoint already present.
                }
            }
        }

        // Keyed by slug so a renamed endpoint isn't blocked by an earlier repair.
        $throttle_key = 'wolve_loyalty_endpoint_flushed_' . md5( $this->endpoint_slug );
        if ( get_transient( $throttle_key ) ) {
            return;
        }
        set_transient( $throttle_key, 1, HOUR_IN_SECONDS );

        error_log( 'Wolve-loyalty - My Account endpoint missing from rewrite rules, flushing.' );
        flush_rewrite_rules( false );
    }

    /**
     * Add the endpoint as a query var
     *
     * @param array $vars Existing query vars
     * @return array Modified query vars
     */
    public function add_query_var( $vars ) {
        $vars[] = $this->endpoint_slug;
        return $vars;
    }

    /**
     * Add menu item to WooCommerce My Account menu
     *
     * @param array $items Existing menu items
     * @return array Modified menu items
     */
    public function add_menu_item( $items ) {
        // Get the menu label - allow developers to override via filter
        $menu_label = apply_filters(
            'wolve_loyalty_menu_label',
            get_option( 'wolve_loyalty_myaccount_tab_label', Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_myaccount_tab_label' ) )
        );

        // Create new menu item array
        $new_item = array( $this->endpoint_slug => $menu_label );

        // Allow developers to completely customize menu insertion via filter
        $items = apply_filters( 'wolve_loyalty_menu_items', $items, $new_item );

        // If the filter didn't modify items, use default insertion logic:
        // Insert after 'dashboard' if it exists, otherwise append to end
        if ( ! isset( $items[ $this->endpoint_slug ] ) ) {
            if ( isset( $items['dashboard'] ) ) {
                // Insert after dashboard
                $offset = array_search( 'dashboard', array_keys( $items ), true ) + 1;
                $items = array_merge(
                    array_slice( $items, 0, $offset, true ),
                    $new_item,
                    array_slice( $items, $offset, null, true )
                );
            } else {
                // Just append to the end
                $items = array_merge( $items, $new_item );
            }
        }

        return $items;
    }

    /**
     * Render the endpoint content
     *
     * This is called when the user visits /my-account/{slug}/
     * By default, it renders the [wolve_loyalty_profile] shortcode
     */
    public function render_endpoint_content() {
        // Allow developers to override which shortcode is rendered
        $shortcode = apply_filters(
            'wolve_loyalty_shortcode',
            'wolve_loyalty_profile'
        );

        // Render the shortcode
        // The shortcode should handle its own login checks and content display
        echo do_shortcode( '[' . esc_attr( $shortcode ) . ']' );
    }
}

/**
 * Flush rewrite rules when the endpoint is enabled/disabled
 * This should be called from the admin settings save handler
 */
function wolve_loyalty_endpoint_flush_rules() {
    // Get the endpoint slug with filter applied
    $endpoint_slug = apply_filters( 'wolve_loyalty_endpoint_slug', 'lojalitet' );

    // Register the endpoint
    add_rewrite_endpoint( $endpoint_slug, EP_ROOT | EP_PAGES );

    // Flush rewrite rules to make the endpoint work
    flush_rewrite_rules();
}

// Initialize the endpoint
new Wolve_Loyalty_MyAccount_Endpoint();

/*
 * ============================================================================
 * USAGE NOTES
 * ============================================================================
 *
 * TROUBLESHOOTING
 * ---------------
 * - If endpoint returns 404: rules are flushed automatically (at most once an hour)
 *   when the endpoint is missing; Settings → Permalinks → Save Changes also works
 * - If menu item doesn't appear: Check that WooCommerce is active
 * - If shortcode doesn't render: Ensure the [wolve_loyalty_profile] shortcode exists
 *
 * CUSTOMIZATION VIA FILTERS
 * -------------------------
 *
 * 1. Override the endpoint slug:
 *    add_filter( 'wolve_loyalty_endpoint_slug', function() {
 *        return 'my-loyalty'; // Changes URL to /my-account/my-loyalty/
 *    });
 *
 * 2. Override the menu label:
 *    add_filter( 'wolve_loyalty_menu_label', function() {
 *        return __( 'My Rewards', 'your-text-domain' );
 *    });
 *
 * 3. Override the shortcode that's rendered:
 *    add_filter( 'wolve_loyalty_shortcode', function() {
 *        return 'your_custom_shortcode'; // Renders [your_custom_shortcode]
 *    });
 *
 * 4. Customize menu item insertion/order:
 *    add_filter( 'wolve_loyalty_menu_items', function( $items, $new_item ) {
 *        // Example: Insert at the very beginning
 *        return array_merge( $new_item, $items );
 *    }, 10, 2 );
 *
 * ============================================================================
 */
