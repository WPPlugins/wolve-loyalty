<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Wolve_Loyalty_Info_Page {

    public function __construct() {
        add_shortcode( 'wolve_loyalty_info', [ $this, 'render_info_shortcode' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function enqueue_assets() {
        // Only enqueue on pages with the shortcode
        global $post;
        if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'wolve_loyalty_info' ) ) {
            wp_enqueue_style(
                'wolve-loyalty-info-style',
                plugin_dir_url( __FILE__ ) . 'info-page.css',
                [],
                '1.1.0'  // Production version
            );
            wp_enqueue_script(
                'wolve-loyalty-info-script',
                plugin_dir_url( __FILE__ ) . 'info-page.js',
                ['jquery'],
                '1.1.0',  // Production version
                true
            );
        }
    }

    public function render_info_shortcode( $atts ) {
        // Parse shortcode attributes
        $atts = shortcode_atts( [
            'style' => 'default',
            'show_description' => 'true',
            'cache_hours' => 1
        ], $atts );

        // Cache key for transient
        $cache_key = 'wolve_loyalty_programs_' . md5( serialize( $atts ) );

        // Check cache first
        $cached = get_transient( $cache_key );
        if ( $cached !== false && $atts['cache_hours'] > 0 ) {
            return $cached;
        }

        // Fetch from API
        $api = new Wolve_Loyalty_PlatformAPI();
        $response = $api->get_loyalty_programs();

        // Check if we have valid data
        if ( empty( $response ) || empty( $response['data'] ) ) {
            return '<p class="wolve-loyalty-error">' . __( 'No loyalty programs available at this time.', 'wolve-loyalty' ) . '</p>';
        }

        // Build the HTML
        $html = $this->build_loyalty_page( $response, $atts );

        // Cache the result
        if ( $atts['cache_hours'] > 0 ) {
            set_transient( $cache_key, $html, $atts['cache_hours'] * HOUR_IN_SECONDS );
        }

        return $html;
    }

    private function build_loyalty_page( $response, $atts ) {
        // Get custom colors from admin settings
        $title_color = get_option('wolve_info_title_color', '#1a1a1a');
        $tier_bg = get_option('wolve_info_tier_bg', '#1a1a1a');
        $tier_text = get_option('wolve_info_tier_text', '#ffffff');
        $table_bg = get_option('wolve_info_table_bg', '#ffffff');
        $table_text = get_option('wolve_info_table_text', '#1a1a1a');
        $checkmark_color = get_option('wolve_info_checkmark', '#1a1a1a');
        $cta_bg = get_option('wolve_info_cta_bg', '#1a1a1a');
        $cta_text = get_option('wolve_info_cta_text', '#ffffff');
        $accent_color = get_option('wolve_info_accent_color', '#3de2c0');

        // Add inline styles for custom colors
        $html = '<style>
            .wolve-loyalty-info .loyalty-title { color: ' . esc_attr($title_color) . ' !important; }
            .wolve-tier-card {
                background: ' . esc_attr($tier_bg) . ' !important;
                background: linear-gradient(135deg, ' . esc_attr($tier_bg) . ' 0%, ' . $this->adjust_brightness($tier_bg, 20) . ' 100%) !important;
            }
            .wolve-tier-card .tier-level,
            .wolve-tier-card .tier-name,
            .wolve-tier-card .tier-range { color: ' . esc_attr($tier_text) . ' !important; }
            .wolve-benefits-table { background: ' . esc_attr($table_bg) . ' !important; }
            .wolve-benefits-table th,
            .wolve-benefits-table td { color: ' . esc_attr($table_text) . ' !important; }
            .wolve-benefits-table .checkmark { color: ' . esc_attr($checkmark_color) . ' !important; }
            .wolve-cta-button {
                background: ' . esc_attr($cta_bg) . ' !important;
                color: ' . esc_attr($cta_text) . ' !important;
            }
            .wolve-cta-button:hover {
                background: ' . $this->adjust_brightness($cta_bg, 20) . ' !important;
                color: ' . esc_attr($cta_text) . ' !important;
            }

            /* Accent color customizations */
            .rate-number { color: ' . esc_attr($accent_color) . ' !important; }
            .bonus-rate { color: ' . esc_attr($accent_color) . ' !important; }
            .first-purchase-bonus { background: ' . $this->hex_to_rgba($accent_color, 0.2) . ' !important; }
            .wolve-benefits-table tr.highlight-row {
                background: linear-gradient(90deg, ' . $this->hex_to_rgba($accent_color, 0.1) . ' 0%, ' . $this->hex_to_rgba($accent_color, 0.05) . ' 100%) !important;
            }
            .wolve-benefits-table .highlight-text {
                color: ' . $this->adjust_brightness($accent_color, -20) . ' !important;
            }
            .benefit-icon { background: ' . esc_attr($accent_color) . ' !important; }
        </style>';

        $html .= '<div class="wolve-loyalty-info">';

        // Find tiered program and other programs
        $tiered_program = null;
        $cashpoints_program = null;
        $birthday_program = null;

        foreach ( $response['data'] as $program ) {
            if ( $program['type'] === 'tiered' ) {
                $tiered_program = $program;
            } elseif ( $program['type'] === 'cashpoints' ) {
                $cashpoints_program = $program;
            } elseif ( $program['type'] === 'birthday' ) {
                $birthday_program = $program;
            }
        }

        // Check what type of program we have
        if ( $tiered_program ) {
            // Build tiered program display
            $html .= $this->build_header( $tiered_program );

            // Description section (if enabled)
            if ( $atts['show_description'] === 'true' && ! empty( $tiered_program['description'] ) ) {
                $html .= '<div class="wolve-loyalty-description">';
                $html .= '<p>' . esc_html( $tiered_program['description'] ) . '</p>';
                $html .= '</div>';
            }

            // Tier cards
            if ( ! empty( $tiered_program['tiers'] ) ) {
                $html .= $this->build_tier_cards( $tiered_program['tiers'] );
            }

            // Benefits comparison table
            if ( ! empty( $tiered_program['tiers'] ) ) {
                $html .= $this->build_benefits_table( $tiered_program['tiers'] );
            }

            // CTA section
            $html .= $this->build_cta_section( $tiered_program['title'] );

        } elseif ( $cashpoints_program || $birthday_program ) {
            // Build cashpoints-only program display (with birthday program if available)
            $html .= $this->build_cashpoints_page( $cashpoints_program, $atts, $birthday_program );

        } else {
            // No programs available
            return '<p class="wolve-loyalty-error">' . __( 'No loyalty program available.', 'wolve-loyalty' ) . '</p>';
        }

        $html .= '</div>';

        return $html;
    }

    private function build_header( $program ) {
        $html = '<div class="wolve-loyalty-header">';
        $html .= '  <h2 class="loyalty-title">' . esc_html( $program['title'] ) . '</h2>';
        // Removed the "Loyalty Program" subtitle as requested
        $html .= '</div>';
        return $html;
    }

    private function build_tier_cards( $tiers ) {
        $html = '<div class="wolve-tier-cards">';

        foreach ( $tiers as $index => $tier ) {
            $tier_num = $index + 1;
            $next_tier = isset( $tiers[$index + 1] ) ? $tiers[$index + 1] : null;

            // Calculate upper bound
            $lower_bound = $tier['lowerBound'];
            $upper_bound_value = $next_tier ? ( $next_tier['lowerBound'] - 1 ) : null;

            // Format numbers with Norwegian formatting (space as thousands separator)
            $lower_display = number_format( $lower_bound, 0, ',', ' ' );
            $upper_display = $upper_bound_value ? number_format( $upper_bound_value, 0, ',', ' ' ) : null;

            $html .= '<div class="wolve-tier-card tier-' . $tier_num . '">';
            $html .= '  <div class="tier-level">' . sprintf( __( 'Nivå %d', 'wolve-loyalty' ), $tier_num ) . '</div>';
            $html .= '  <h3 class="tier-name">' . esc_html( $tier['name'] ) . '</h3>';
            $html .= '  <div class="tier-range">';

            if ( $upper_display ) {
                $html .= $lower_display . ' kr - ' . $upper_display . ' kr';
            } else {
                $html .= $lower_display . '+ kr';
            }

            $html .= ' ' . __( 'brukt', 'wolve-loyalty' );
            $html .= '  </div>';
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    private function build_benefits_table( $tiers ) {
        // Build dynamic benefits based on actual tier data
        $benefits = [];

        // 1. Cashpoints rate - always show this as it's core to the program
        $cashpoint_values = [];
        foreach ( $tiers as $tier ) {
            $rate = isset($tier['cashpoints']) ? $tier['cashpoints'] : 0;
            $cashpoint_values[] = $rate . '%';
        }
        $benefits['cashpoints_rate'] = [
            'label' => __( 'Bonus', 'wolve-loyalty' ),
            'type' => 'text',
            'values' => $cashpoint_values
        ];

        // 2. Points multiplier based on cashpoint differences
        $multiplier_values = [];
        $base_rate = isset($tiers[0]['cashpoints']) ? $tiers[0]['cashpoints'] : 1;
        foreach ( $tiers as $tier ) {
            $rate = isset($tier['cashpoints']) ? $tier['cashpoints'] : $base_rate;
            if ($base_rate > 0) {
                $multiplier = round($rate / $base_rate, 2);
                $multiplier_values[] = $multiplier . 'x';
            } else {
                $multiplier_values[] = '1x';
            }
        }
        $benefits['points_multiplier'] = [
            'label' => __( 'Boost', 'wolve-loyalty' ),
            'type' => 'text',
            'values' => $multiplier_values
        ];

        // 3. Tier-based benefits (progressive unlocking)
        $tier_count = count($tiers);

        // Early bird bonus (first tier only)
        $early_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $early_values[] = ($i === 0);
        }
        $benefits['welcome_bonus'] = [
            'label' => __( 'Velkomstbonus', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $early_values
        ];

        // Member benefits (all tiers)
        $member_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $member_values[] = true;
        }
        $benefits['member_offers'] = [
            'label' => __( 'Eksklusive medlemstilbud', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $member_values
        ];

        // Priority service (tier 2+)
        $priority_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $priority_values[] = ($i >= 1);
        }
        $benefits['priority_service'] = [
            'label' => __( 'Prioritert kundeservice', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $priority_values
        ];

        // Birthday rewards (tier 2+)
        $birthday_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $birthday_values[] = ($i >= 1);
        }
        $benefits['birthday_reward'] = [
            'label' => __( 'Bursdagsbonus', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $birthday_values
        ];

        // VIP benefits (highest tier only)
        $vip_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $vip_values[] = ($i === $tier_count - 1);
        }
        $benefits['vip_access'] = [
            'label' => __( 'VIP-tilgang til nye produkter', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $vip_values
        ];

        // Free shipping (highest tier only)
        $shipping_values = [];
        for ($i = 0; $i < $tier_count; $i++) {
            $shipping_values[] = ($i === $tier_count - 1);
        }
        $benefits['free_shipping'] = [
            'label' => __( 'Gratis frakt på alle ordre', 'wolve-loyalty' ),
            'type' => 'check',
            'values' => $shipping_values
        ];

        $html = '<div class="wolve-benefits-wrapper">';
        $html .= '<table class="wolve-benefits-table">';

        // Header row
        $html .= '<thead>';
        $html .= '<tr>';
        $html .= '<th class="benefit-header">' . __( 'FORDELER', 'wolve-loyalty' ) . '</th>';

        foreach ( $tiers as $tier ) {
            $html .= '<th class="tier-header">' . esc_html( $tier['name'] ) . '</th>';
        }

        $html .= '</tr>';
        $html .= '</thead>';

        // Body rows
        $html .= '<tbody>';

        foreach ( $benefits as $key => $benefit ) {
            $html .= '<tr>';
            $html .= '<td class="benefit-label">' . esc_html( $benefit['label'] ) . '</td>';

            // Add values for each tier
            foreach ( $tiers as $index => $tier ) {
                $html .= '<td class="benefit-value">';

                if ( $benefit['type'] === 'check' ) {
                    // Show checkmark or empty based on benefit values
                    if ( isset( $benefit['values'][$index] ) && $benefit['values'][$index] ) {
                        $html .= '<span class="checkmark">&#10003;</span>';  // ✓ character
                    }
                } elseif ( $benefit['type'] === 'text' || $benefit['type'] === 'multiplier' ) {
                    // Show text value (percentage, multiplier, etc)
                    if ( isset( $benefit['values'][$index] ) ) {
                        $html .= '<span class="benefit-text">' . esc_html( $benefit['values'][$index] ) . '</span>';
                    }
                }

                $html .= '</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Build benefits table for cashpoints-only program
     */
    private function build_cashpoints_benefits_table( $cashpoints_program, $birthday_program = null ) {
        $html = '<div class="wolve-benefits-wrapper">';
        $html .= '<table class="wolve-benefits-table">';

        // Header row
        $html .= '<thead>';
        $html .= '<tr>';
        $html .= '<th class="benefit-header">' . __( 'MEDLEMSFORDELER', 'wolve-loyalty' ) . '</th>';
        $html .= '<th class="tier-header">' . __( 'MEDLEMMER', 'wolve-loyalty' ) . '</th>';
        $html .= '</tr>';
        $html .= '</thead>';

        // Body rows
        $html .= '<tbody>';

        // Benefits list
        $benefits = [];

        // Cashpoints rate
        if ( $cashpoints_program ) {
            $rate = isset($cashpoints_program['cashPoints']) ? $cashpoints_program['cashPoints'] : 3;
            $benefits[] = [
                'label' => __( 'Bonus', 'wolve-loyalty' ),
                'type' => 'text',
                'value' => $rate . '%'
            ];

            // First purchase bonus
            if ( isset($cashpoints_program['firstPurchaseCashpointRate']) && $cashpoints_program['firstPurchaseCashpointRate'] > $rate ) {
                $benefits[] = [
                    'label' => __( 'Velkomstbonus (første kjøp)', 'wolve-loyalty' ),
                    'type' => 'text',
                    'value' => $cashpoints_program['firstPurchaseCashpointRate'] . '%',
                    'highlight' => true  // Special highlight for this benefit
                ];
            }
        }

        // Standard member benefits
        $benefits[] = [
            'label' => __( 'Eksklusive medlemstilbud', 'wolve-loyalty' ),
            'type' => 'check',
            'value' => true
        ];

        $benefits[] = [
            'label' => __( 'Bruk poeng som betaling', 'wolve-loyalty' ),
            'type' => 'check',
            'value' => true
        ];

        $benefits[] = [
            'label' => __( 'Automatisk opptjening på alle kjøp', 'wolve-loyalty' ),
            'type' => 'check',
            'value' => true
        ];

        // Personal offers instead of birthday details
        if ( $birthday_program ) {
            $benefits[] = [
                'label' => __( 'Personlige tilbud og overraskelser', 'wolve-loyalty' ),
                'type' => 'check',
                'value' => true
            ];
        }

        $benefits[] = [
            'label' => __( 'Poengene forfaller aldri', 'wolve-loyalty' ),
            'type' => 'check',
            'value' => true
        ];

        $benefits[] = [
            'label' => __( 'Spor poengsaldo i Min Konto', 'wolve-loyalty' ),
            'type' => 'check',
            'value' => true
        ];

        // Render benefits
        foreach ( $benefits as $benefit ) {
            $row_class = isset($benefit['highlight']) && $benefit['highlight'] ? ' class="highlight-row"' : '';
            $html .= '<tr' . $row_class . '>';
            $html .= '<td class="benefit-label">' . esc_html( $benefit['label'] ) . '</td>';
            $html .= '<td class="benefit-value">';

            if ( $benefit['type'] === 'check' && $benefit['value'] ) {
                $html .= '<span class="checkmark">&#10003;</span>';
            } elseif ( $benefit['type'] === 'text' ) {
                $value_class = isset($benefit['highlight']) && $benefit['highlight'] ? ' class="benefit-text highlight-text"' : ' class="benefit-text"';
                $html .= '<span' . $value_class . '>' . esc_html( $benefit['value'] ) . '</span>';
            }

            $html .= '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Helper function to adjust color brightness
     */
    private function adjust_brightness($hex, $percent) {
        // Remove # if present
        $hex = str_replace('#', '', $hex);

        // Convert to RGB
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Adjust brightness
        $r = min(255, max(0, $r + ($r * $percent / 100)));
        $g = min(255, max(0, $g + ($g * $percent / 100)));
        $b = min(255, max(0, $b + ($b * $percent / 100)));

        // Convert back to hex
        return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Helper function to convert hex to rgba
     */
    private function hex_to_rgba($hex, $alpha) {
        // Remove # if present
        $hex = str_replace('#', '', $hex);

        // Convert to RGB
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Return rgba string
        return "rgba($r, $g, $b, $alpha)";
    }

    private function build_cta_section( $program_title ) {
        $html = '<div class="wolve-loyalty-cta">';
        $html .= '  <h3 class="cta-title">';

        // Get custom CTA title text from options
        $cta_title_format = get_option( 'wolve_loyalty_info_cta_title', Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_info_cta_title' ) );
        $html .= sprintf(
            esc_html( $cta_title_format ),
            esc_html( $program_title )
        );
        $html .= '  </h3>';

        // Get registration URL from options or use default
        $registration_url = get_option( 'wolve_loyalty_registration_url', '#' );

        // Get custom button text from options
        $button_text = get_option( 'wolve_loyalty_info_button_text', Wolve_Loyalty_Text_Defaults::get_default( 'wolve_loyalty_info_button_text' ) );

        $html .= '  <a href="' . esc_url( $registration_url ) . '" class="wolve-cta-button">';
        $html .= esc_html( $button_text );
        $html .= '  </a>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Build cashpoints-only program page
     */
    private function build_cashpoints_page( $cashpoints_program, $atts, $birthday_program = null ) {
        $html = '';

        // Use cashpoints program for header, or birthday if no cashpoints
        $main_program = $cashpoints_program ?: $birthday_program;

        // Header
        $html .= $this->build_header( $main_program );

        // Description from cashpoints program if available
        if ( $cashpoints_program && $atts['show_description'] === 'true' && ! empty( $cashpoints_program['description'] ) ) {
            $html .= '<div class="wolve-loyalty-description">';
            $html .= '<p>' . esc_html( $cashpoints_program['description'] ) . '</p>';
            $html .= '</div>';
        }

        // Cashpoints hero card
        if ( $cashpoints_program ) {
            $html .= '<div class="wolve-cashpoints-hero">';
            $html .= '  <div class="cashpoints-card">';
            $html .= '    <h3 class="cashpoints-title">' . __( 'Tjen poeng på hvert kjøp', 'wolve-loyalty' ) . '</h3>';

            $cashpoints_rate = isset($cashpoints_program['cashPoints']) ? $cashpoints_program['cashPoints'] : 3;
            $html .= '    <div class="cashpoints-rate">';
            $html .= '      <span class="rate-number">' . esc_html($cashpoints_rate) . '%</span>';
            $html .= '      <span class="rate-label">' . __( 'i bonuspoeng', 'wolve-loyalty' ) . '</span>';
            $html .= '    </div>';

            // First purchase bonus if available
            if ( isset($cashpoints_program['firstPurchaseCashpointRate']) && $cashpoints_program['firstPurchaseCashpointRate'] > $cashpoints_rate ) {
                $html .= '    <div class="first-purchase-bonus">';
                $html .= '      <span class="bonus-tag">' . __( 'Første kjøp:', 'wolve-loyalty' ) . '</span>';
                $html .= '      <span class="bonus-rate">' . esc_html($cashpoints_program['firstPurchaseCashpointRate']) . '% ' . __( 'bonus!', 'wolve-loyalty' ) . '</span>';
                $html .= '    </div>';
            }

            // Points per currency info
            if ( isset($cashpoints_program['pointsPerCurrency']) ) {
                $html .= '    <div class="points-info">';
                $html .= sprintf(
                    __( '%d poeng = %d krone', 'wolve-loyalty' ),
                    $cashpoints_program['pointsPerCurrency'],
                    $cashpoints_program['pointsPerCurrency']
                );
                $html .= '    </div>';
            }

            $html .= '  </div>';
            $html .= '</div>';
        }

        // Benefits table matching tiered version layout
        $html .= $this->build_cashpoints_benefits_table( $cashpoints_program, $birthday_program );

        // CTA section - use cashpoints program title, or main program title
        $cta_title = $cashpoints_program ? $cashpoints_program['title'] : $main_program['title'];
        $html .= $this->build_cta_section( $cta_title );

        return $html;
    }
}

// Initialize the class
new Wolve_Loyalty_Info_Page();