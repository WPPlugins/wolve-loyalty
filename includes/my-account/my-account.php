<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Wolve_Loyalty_My_Account {

  public function __construct() {
    add_shortcode( 'wolve_loyalty_profile', [ $this, 'render_profile_shortcode' ] );
  }

  public function render_profile_shortcode( $atts ) {
    // 1) Ensure user is logged in
    if ( ! is_user_logged_in() ) {
      // Get the custom login prompt message or use default
      $default_prompt = __('Please [login_link]log in[/login_link] to view your loyalty rewards.', 'wolve-loyalty');
      $login_prompt = get_option('wolve_loyalty_login_prompt', $default_prompt);
      
      // Get the login URL - use custom URL if set, otherwise use WordPress default
      $custom_url = get_option('wolve_loyalty_login_url', '');
      $login_url = !empty($custom_url) ? $custom_url : wp_login_url();
      
      // Process the message to replace [login_link]...[/login_link] with actual link
      // First, escape the HTML to prevent XSS
      $safe_prompt = esc_html($login_prompt);
      
      // Then replace the login link placeholder with actual HTML link
      // This pattern matches [login_link]any text[/login_link]
      $linked_prompt = preg_replace(
        '/\[login_link\](.*?)\[\/login_link\]/i',
        '<a href="' . esc_url($login_url) . '">$1</a>',
        $safe_prompt
      );
      
      return '<p>' . $linked_prompt . '</p>';
    }

    // 2) Get current user's phone number
    $phone = Wolve_Loyalty_Auth::get_current_user_phone_number();
    if ( empty( $phone ) ) {
      return '<p>There is no benefits to display, or your phone number is not linked to your account.</p>';
    }

    // 3) Fetch rewards from the external API
    $api    = new Wolve_Loyalty_PlatformAPI();
    $rewards = $api->get_loyalty_rewards( $phone );

    // 4) Render structure validation
    if ( empty( $rewards ) || ( empty( $rewards['cashpoints'] ) && empty( $rewards['coupons'] ) ) ) {
        return '<p>No rewards available at this time.</p>';
    }

    $html  = '<div class="wolve-loyalty-profile">';

    /* ─────────────────────────  MEMBER CARD  ───────────────────────── */
    $current_user = wp_get_current_user();

    // Get user's first name from various sources (not email!)
    $display_name = get_user_meta($current_user->ID, 'first_name', true);

    // If not found, try WooCommerce billing first name
    if (empty($display_name)) {
        $display_name = get_user_meta($current_user->ID, 'billing_first_name', true);
    }

    // If still not found and display_name is not an email, use display_name
    if (empty($display_name) && !filter_var($current_user->display_name, FILTER_VALIDATE_EMAIL)) {
        $display_name = $current_user->display_name;
    }

    // Final fallback
    if (empty($display_name)) {
        $display_name = __( 'Member', 'wolve-loyalty' );
    }

    $html .= '<div class="wolve-benefit-box member">';   // reuse shared box class
    $html .= '  <div class="icon-area member-wave"></div>'; // small wave emoji
    $html .= '  <div class="benefit-info">';
    // Get custom greeting format or use default
    $default_greeting = __( 'Kjære %navn', 'wolve-loyalty' );
    $greeting_format = get_option('wolve_loyalty_greeting_format', $default_greeting);
    
    // Replace both %name (English) and %navn (Norwegian) with the actual display name
    $greeting = str_replace(
        ['%name', '%navn'], 
        esc_html( $display_name ), 
        $greeting_format
    );
    
    $html .= '    <h3>' . $greeting . '</h3>';
    
    // Get custom welcome message or use default
    $default_welcome = __( 'Hey! Welcome to our loyalty program. You can see all your rewards below (if any). To use any rewards, please go to the checkout page.', 'wolve-loyalty' );
    $welcome_message = get_option('wolve_loyalty_welcome_message', $default_welcome);
    
    $html .= '    <p class="member-intro">' . esc_html($welcome_message) . '</p>';
    $html .= '  </div>';
    $html .= '</div>';

    /* ---------------------------------------------------------------------
     * TIER PROGRESS (always shown on top)
     * -------------------------------------------------------------------*/
    if ( ! empty( $rewards['tier'] ) ) {
        $t                = $rewards['tier'];
        $current_points   = (float) $t['points'];               // e.g. 900
        $lower            = (float) $t['currentTierLowerbound']; // e.g. 0
        $to_next          = (float) $t['pointsUntilNextTier'];   // e.g. 600

        $progress         = $current_points - $lower;            // 900 – 0 = 900
        $interval_total   = $progress + $to_next;                // 900 + 600 = 1500

        $percent = $interval_total > 0
            ? round( ( $progress / $interval_total ) * 100, 1 ) // 60.0 %
            : 100;                                              // safety-fallback

        $html .= '<div class="wolve-tier-box">';
        $html .= '  <div class="progress-ring" data-percent="' . esc_attr( $percent ) . '">';
        $html .= '    <svg width="120" height="120">';
        $html .= '      <circle class="progress-ring__circle-bg" cx="60" cy="60" r="54" />';
        $html .= '      <circle class="progress-ring__circle" cx="60" cy="60" r="54" />';
        $html .= '    </svg>';
        $html .= '    <div class="progress-ring__text">';
        $html .= '      <div class="current-tier-title-inside-ring">' . esc_html( $t['currentTierName'] ) . '</div>';
        $html .= '      <div class="tier-points">' . esc_html( $current_points ) . 'xp</div>';
        $html .= '    </div>';
        $html .= '  </div>';
        $html .= '  <div class="tier-info">';
        $html .= '    <h3>' . esc_html( $t['title'] ) . '</h3>';
        $html .= '    <p>' . esc_html( $t['description'] ) . '</p>';
        $html .= '    <small>' . sprintf( 'Earn %sp to reach next tier: %s', esc_html( $t['pointsUntilNextTier'] ), esc_html( $t['nextTierName'] ) ) . '</small>';
        $html .= '  </div>';
        $html .= '</div>';
    }

    /* ---------------------------------------------------------------------
     * CASHPOINTS CARDS
     * -------------------------------------------------------------------*/
    $cashpoints = $rewards['cashpoints'] ?? [];
    foreach ( $cashpoints as $cp ) {
        $expired     = ( isset( $cp['status'] ) && $cp['status'] === 'EXPIRED' ) ? ' expired' : '';
        $description = $cp['description'] ?? '';

        $html .= "<div class='wolve-benefit-box cashpoints{$expired}'>";
        $html .= '  <div class="icon-area cashpoints-circle"></div>';
        $html .= '  <div class="benefit-info">';
        $html .= '    <h3>' . esc_html( $cp['title'] ?? 'Cashpoints' ) . '</h3>';
        $html .= '    <p class="amount">' . esc_html( $cp['points'] ?? 0 ) . ' p</p>';
        $formatted = $this->format_loyalty_currency(
            $cp['currency'] ?? 'EUR',
            $cp['pointsAsCurrency'] ?? 0
        );
        $html .= '    <small>≈ ' . esc_html( $formatted ) . '</small>';
        if ( $description && ! $expired ) {
            $html .= '    <small>' . esc_html( $description ) . '</small>';
        }
        $html .= '  </div>';
        $html .= '</div>';
    }

    /* ---------------------------------------------------------------------
     * COUPON CARDS
     * -------------------------------------------------------------------*/
    $coupons = $rewards['coupons'] ?? [];
    foreach ( $coupons as $c ) {
        $expired = ( isset( $c['status'] ) && $c['status'] === 'EXPIRED' ) ? ' expired' : '';
        $title   = $c['title'] ?? 'Coupon';
        $amount  = $c['amount'] ?? 0;
        $description = $c['description'] ?? '';

        $html .= "<div class='wolve-benefit-box coupon{$expired}'>";
        $html .= '  <div class="icon-area coupon-circle"></div>';
        $html .= '  <div class="benefit-info">';
        $html .= '    <h3>' . esc_html( $title ) . '</h3>';
        $html .= '    <p class="amount">' . ( ( $c['discountType'] ?? 'percentage' ) === 'percentage'
                        ? esc_html( $amount ) . '%'
                        : esc_html( $amount ) . get_woocommerce_currency_symbol() ) . '</p>';
        if ( $description ) {
            $html .= '    <small>' . esc_html( $description ) . '</small>';
        }
        if ( $expired ) {
            $html .= '    <small class="expired-label">Expired</small>';
        }
        $html .= '  </div>';
        $html .= '</div>';
    }

    $html .= '</div>';

    return $html;
  }

  /**
   * Convert loyalty "points as currency" to a display string.
   *
   * @param string     $code   ISO-4217 currency code, e.g. "EUR".
   * @param float|int  $amount Numeric amount already formatted / rounded.
   *
   * @return string e.g. "$ 9" or "9 kr" depending on currency settings.
   */
  private function format_loyalty_currency( $code, $amount ) {

      // Fallback if empty or unknown code.
      if ( empty( $code ) ) {
          return $amount . ' kr';
      }

      global $wolve_currency_map;

      // Lazy-load the map if it has not been loaded elsewhere yet.
      if ( empty( $wolve_currency_map ) || ! is_array( $wolve_currency_map ) ) {
          $map_file = dirname( __DIR__ ) . '/currency/currency-map.php';
          if ( is_readable( $map_file ) ) {
              $wolve_currency_map = require $map_file;
          } else {
              // Map missing – graceful fallback.
              return $amount . ' ' . strtoupper( $code );
          }
      }

      $code = strtoupper( trim( $code ) );

      if ( isset( $wolve_currency_map[ $code ] ) ) {
          $cfg = $wolve_currency_map[ $code ];
          if ( isset( $cfg['position'] ) && $cfg['position'] === 'prefix' ) {
              return $cfg['symbol'] . ' ' . $amount;
          }
          return $amount . ' ' . $cfg['symbol'];
      }

      // Unknown currency – show code as suffix.
      return $amount . ' ' . $code;
  }
}

// Initialize
new Wolve_Loyalty_My_Account();
