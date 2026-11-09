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
      $login_prompt = get_option('wolve_loyalty_login_prompt', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_login_prompt'));
      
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

    // 4) Render structure validation. A member with nothing to redeem yet
    // (no cashpoints program, no active coupon) still gets the member card.
    if ( ! Wolve_Loyalty_PlatformAPI::has_rewards( $rewards ) && ! Wolve_Loyalty_PlatformAPI::is_member_response( $rewards ) ) {
        return '<p>' . esc_html__('Bli med i kundeklubben for å få fordeler.', 'wolve-loyalty') . '</p>';
    }

    // Get tile colors from benefits tab for member card
    $tile_bg_color = get_option('wolve_loyalty_tile_bg_color', '#ffffff');
    $tile_border_color = get_option('wolve_loyalty_tile_border_color', '#e2e8f0');
    $tile_text_color = get_option('wolve_loyalty_tile_text_color', '#2d3748');
    $tile_text_secondary_color = get_option('wolve_loyalty_tile_text_secondary_color', '#718096');
    $progress_color = get_option('wolve_loyalty_tier_progress_color', '#3de2c0');
    $progress_bg_color = get_option('wolve_loyalty_tier_progress_bg_color', '#e0e0e0');
    $coupon_accent_color = get_option('wolve_loyalty_coupon_accent_color', '#3de2c0');

    // Get stampcard color settings
    $stamp_filled_color = get_option('wolve_loyalty_stamp_filled_color', '#5bcfde');
    $stamp_empty_color = get_option('wolve_loyalty_stamp_empty_color', '#e0e0e0');
    $stamp_empty_border_color = get_option('wolve_loyalty_stamp_empty_border_color', '#cccccc');

    // Calculate coupon accent background (15% opacity version for badge background)
    $coupon_accent_bg = $coupon_accent_color;
    if ( preg_match( '/^#([A-Fa-f0-9]{6})$/', $coupon_accent_color, $matches ) ) {
        $hex = $matches[1];
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        $coupon_accent_bg = "rgba({$r}, {$g}, {$b}, 0.15)";
    }

    $html  = '<div class="wolve-loyalty-profile" style="--card-bg: ' . esc_attr($tile_bg_color) . '; --card-border: ' . esc_attr($tile_border_color) . '; --card-text: ' . esc_attr($tile_text_color) . '; --card-text-secondary: ' . esc_attr($tile_text_secondary_color) . '; --progress-fill: ' . esc_attr($progress_color) . '; --progress-bg: ' . esc_attr($progress_bg_color) . '; --coupon-accent: ' . esc_attr($coupon_accent_color) . '; --coupon-accent-bg: ' . esc_attr($coupon_accent_bg) . '; --stamp-filled: ' . esc_attr($stamp_filled_color) . '; --stamp-empty: ' . esc_attr($stamp_empty_color) . '; --stamp-empty-border: ' . esc_attr($stamp_empty_border_color) . ';">';

    /* ─────────────────────────  MEMBER CARD  ───────────────────────── */
    $current_user = wp_get_current_user();
    $display_name = $current_user->display_name;

    // If display_name looks like a generated username (user_123...), use first_name or fallback
    if ( empty( $display_name ) || preg_match( '/^user_\d+$/', $display_name ) ) {
        $display_name = $current_user->first_name;
    }
    if ( empty( $display_name ) ) {
        $display_name = __( 'Medlem', 'wolve-loyalty' );
    }

    // Get points label from settings
    $points_label = get_option('wolve_loyalty_tier_points_label', '');
    if ( empty( $points_label ) ) {
        $points_label = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_tier_points_label' );
    }

    $html .= '<div class="wolve-member-card">';

    // Get opt-out label from settings or use default
    $optout_label = get_option('wolve_loyalty_optout_label', '');
    if ( empty( $optout_label ) ) {
        $optout_label = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_optout_label' );
    }

    // 3-dot menu in top-right corner
    $html .= '<div class="wolve-member-menu">';
    $html .= '  <button class="wolve-member-menu-trigger" aria-label="' . esc_attr__( 'Menu', 'wolve-loyalty' ) . '">';
    $html .= '    <span class="wolve-menu-dot"></span>';
    $html .= '    <span class="wolve-menu-dot"></span>';
    $html .= '    <span class="wolve-menu-dot"></span>';
    $html .= '  </button>';
    $html .= '  <div class="wolve-member-menu-dropdown">';
    $html .= '    <a href="https://consents.wolve.ai/" target="_blank" rel="noopener noreferrer" class="wolve-menu-item">' . esc_html( $optout_label ) . '</a>';
    $html .= '  </div>';
    $html .= '</div>';

    // Member name as title
    $html .= '<div class="wolve-member-name">' . esc_html( $display_name ) . '</div>';

    // Calculate total cashpoints
    $total_cashpoints = 0;
    $cashpoints = $rewards['cashpoints'] ?? [];
    foreach ( $cashpoints as $cp ) {
        if ( ! isset( $cp['status'] ) || $cp['status'] !== 'EXPIRED' ) {
            $total_cashpoints += isset( $cp['points'] ) ? intval( $cp['points'] ) : 0;
        }
    }

    // Points line. Cashpoints (spendable balance) and tier points (progress
    // toward the next tier) are different things and are never mixed:
    // - member has cashpoints entries: show the balance, as before;
    // - no cashpoints (e.g. a tier-only program) but tier progress: show the
    //   progress as "current / total", the same format as the checkout box,
    //   instead of a misleading balance of 0.
    if ( empty( $cashpoints ) && isset( $rewards['tier']['points'] ) ) {
        $tier_current = intval( $rewards['tier']['points'] );
        $tier_left    = isset( $rewards['tier']['pointsUntilNextTier'] ) ? intval( $rewards['tier']['pointsUntilNextTier'] ) : 0;
        if ( $tier_left > 0 ) {
            $points_format = get_option( 'wolve_loyalty_tier_points_format', '' );
            if ( empty( $points_format ) ) {
                $points_format = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_tier_points_format' );
            }
            $points_value = str_replace(
                array( '{current}', '{total}' ),
                array( number_format( $tier_current ), number_format( $tier_current + $tier_left ) ),
                $points_format
            );
        } else {
            $points_value = number_format( $tier_current ); // top tier: nothing left to reach
        }
        $html .= '<div class="wolve-member-points">' . esc_html( $points_label ) . ': ' . esc_html( $points_value ) . '</div>';
    } else {
        $html .= '<div class="wolve-member-points">' . esc_html( $points_label ) . ': ' . esc_html( number_format( $total_cashpoints ) ) . '</div>';
    }

    // Check if we have tier data for progress bar
    if ( ! empty( $rewards['tier'] ) ) {
        $tier = $rewards['tier'];
        $current_points = isset( $tier['points'] ) ? intval( $tier['points'] ) : 0;
        $points_to_next = isset( $tier['pointsUntilNextTier'] ) ? intval( $tier['pointsUntilNextTier'] ) : 0;
        $points_total = $current_points + $points_to_next;
        $progress_percentage = $points_total > 0 ? ( $current_points / $points_total ) * 100 : 0;

        // Ensure minimum visible width if there's any progress
        if ( $progress_percentage > 0 && $progress_percentage < 2 ) {
            $progress_percentage = 2;
        }

        $next_tier_name = isset( $tier['nextTierName'] ) ? $tier['nextTierName'] : '';

        // Next tier. Only when there is one: at the top tier the API sends
        // "Highest tier reached" with 0 points left. Below the lowest tier
        // currentTierName is null but the lowest tier is still the next one.
        if ( $points_to_next > 0 && ! empty( $next_tier_name ) ) {
            $next_tier_label = get_option('wolve_loyalty_tier_next_label', '');
            if ( empty( $next_tier_label ) ) {
                $next_tier_label = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_tier_next_label' );
            }
            $html .= '<div class="wolve-member-next-tier">' . esc_html( $next_tier_label ) . ': ' . esc_html( $next_tier_name ) . '</div>';
        }

        // Points remaining
        if ( $points_to_next > 0 && ! empty( $next_tier_name ) ) {
            $points_remaining_format = get_option('wolve_loyalty_tier_points_remaining', Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_remaining'));
            if ( empty( $points_remaining_format ) ) {
                $points_remaining_format = Wolve_Loyalty_Text_Defaults::get_default('wolve_loyalty_tier_points_remaining');
            }
            $formatted_remaining = str_replace( '{points_remaining}', number_format( $points_to_next ), $points_remaining_format );
            $html .= '<div class="wolve-member-remaining">' . esc_html( $formatted_remaining ) . '</div>';
        }

        // Progress bar
        if ( $points_to_next > 0 ) {
            $html .= '<div class="wolve-member-progress-container">';
            $html .= '  <div class="wolve-member-progress-bar">';
            $html .= '    <div class="wolve-member-progress-fill" style="width: ' . esc_attr( $progress_percentage ) . '%;"></div>';
            $html .= '  </div>';
            $html .= '</div>';
        }
    }

    // Checkout prompt message
    $checkout_prompt = get_option('wolve_loyalty_checkout_prompt', '');
    if ( empty( $checkout_prompt ) ) {
        $checkout_prompt = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_checkout_prompt' );
    }
    $html .= '<div class="wolve-member-checkout-prompt">' . esc_html( $checkout_prompt ) . '</div>';

    $html .= '</div>';

    /* ---------------------------------------------------------------------
     * STAMPCARD SECTION - Show member's stampcards if available
     * -------------------------------------------------------------------*/
    $stampcards = $rewards['stampCards'] ?? [];
    if ( ! empty( $stampcards ) ) {
        $stampcard_count = count( $stampcards );

        $html .= '<div class="wolve-stampcard-section">';
        $html .= '  <div class="wolve-stampcard-header">' . esc_html__( 'Stempelkort', 'wolve-loyalty' ) . ' (' . $stampcard_count . ')</div>';

        foreach ( $stampcards as $stampcard ) {
            $stamps_earned = isset( $stampcard['purchasedAmount'] ) ? intval( $stampcard['purchasedAmount'] ) : 0;
            $stamps_required = isset( $stampcard['purchasesRequired'] ) ? intval( $stampcard['purchasesRequired'] ) : 0;
            $available_rewards = isset( $stampcard['availableRewards'] ) ? intval( $stampcard['availableRewards'] ) : 0;
            $title = $stampcard['title'] ?? __( 'Stempelkort', 'wolve-loyalty' );
            $description = $stampcard['description'] ?? '';

            $html .= '<div class="wolve-stampcard-card">';
            $html .= '  <div class="wolve-stampcard-title">' . esc_html( $title ) . '</div>';
            $html .= '  <div class="wolve-stampcard-stamps-row">';

            // Render stamp circles
            for ( $i = 0; $i < $stamps_required; $i++ ) {
                $filled_class = $i < $stamps_earned ? ' filled' : '';
                $html .= '    <div class="wolve-stampcard-stamp' . $filled_class . '"></div>';
            }

            $html .= '    <span class="wolve-stampcard-progress">' . esc_html( $stamps_earned . '/' . $stamps_required ) . '</span>';
            $html .= '  </div>';

            if ( ! empty( $description ) ) {
                $html .= '  <div class="wolve-stampcard-description">' . esc_html( $description ) . '</div>';
            }

            $html .= '</div>';
        }

        $html .= '</div>';
    }

    /* ---------------------------------------------------------------------
     * COUPONS SECTION - Show first 3 by default, rest behind "Show all"
     * -------------------------------------------------------------------*/
    $coupons = $rewards['coupons'] ?? [];
    if ( ! empty( $coupons ) ) {
        // Get coupons section title from settings or use default
        $coupons_title = get_option('wolve_loyalty_coupons_title', '');
        if ( empty( $coupons_title ) ) {
            $coupons_title = Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_coupons_title' );
        }

        $coupon_count = count( $coupons );
        $visible_count = 3; // Number of coupons to show by default

        $html .= '<div class="wolve-coupons-section">';
        $html .= '  <div class="wolve-coupons-header">';
        $html .= '    <span class="wolve-coupons-label">' . esc_html( $coupons_title ) . ' (' . $coupon_count . ')</span>';
        $html .= '  </div>';
        $html .= '  <div class="wolve-coupons-list">';

        // Helper to render a single coupon
        $render_coupon = function( $c ) {
            $is_expired = ( isset( $c['status'] ) && $c['status'] === 'EXPIRED' );
            $expired_class = $is_expired ? ' expired' : '';
            $title   = $c['title'] ?? 'Coupon';
            $amount  = $c['amount'] ?? 0;
            $description = $c['description'] ?? '';
            $discount_display = ( $c['discountType'] ?? 'percentage' ) === 'percentage'
                ? esc_html( $amount ) . '%'
                : esc_html( $amount ) . get_woocommerce_currency_symbol();

            $output = "<div class='wolve-coupon-item{$expired_class}'>";
            $output .= '  <div class="wolve-coupon-header">';
            $output .= '    <span class="wolve-coupon-title">' . esc_html( $title ) . '</span>';
            $output .= '    <span class="wolve-coupon-amount">' . $discount_display . '</span>';
            if ( $is_expired ) {
                $output .= '    <span class="wolve-coupon-status expired">' . esc_html__( 'Expired', 'wolve-loyalty' ) . '</span>';
            }
            $output .= '  </div>';
            if ( $description ) {
                $output .= '  <p class="wolve-coupon-description">' . esc_html( $description ) . '</p>';
            }
            $output .= '</div>';
            return $output;
        };

        // Render first 3 coupons (always visible)
        $visible_coupons = array_slice( $coupons, 0, $visible_count );
        foreach ( $visible_coupons as $c ) {
            $html .= $render_coupon( $c );
        }

        // If there are more than 3 coupons, show the rest in an expandable section
        if ( $coupon_count > $visible_count ) {
            $hidden_coupons = array_slice( $coupons, $visible_count );
            $remaining_count = count( $hidden_coupons );

            $html .= '<details class="wolve-coupons-more">';
            $html .= '  <summary class="wolve-coupons-show-all">';
            $html .= '    <span>' . sprintf( esc_html__( 'Vis alle (%d til)', 'wolve-loyalty' ), $remaining_count ) . '</span>';
            $html .= '    <span class="wolve-coupons-chevron"></span>';
            $html .= '  </summary>';
            $html .= '  <div class="wolve-coupons-hidden">';

            foreach ( $hidden_coupons as $c ) {
                $html .= $render_coupon( $c );
            }

            $html .= '  </div>';
            $html .= '</details>';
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
