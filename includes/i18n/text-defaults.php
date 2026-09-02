<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Centralized locale-aware default text for all customer-facing fields.
 *
 * Used by:
 * - Activation hook to populate defaults on fresh install
 * - get_option() fallbacks across the plugin
 * - Admin "Reset to language defaults" feature
 */
class Wolve_Loyalty_Text_Defaults {

    /**
     * Supported locales with display names.
     */
    public static function get_supported_locales() {
        return array(
            'nb_NO' => 'Norwegian',
            'sv_SE' => 'Swedish',
            'da_DK' => 'Danish',
            'fi'    => 'Finnish',
            'en_US' => 'English (US)',
            'en_GB' => 'English (UK)',
            'nl_NL' => 'Dutch',
            'fr_FR' => 'French',
            'de_DE' => 'German',
            'es_ES' => 'Spanish',
            'it_IT' => 'Italian',
            'pt_PT' => 'Portuguese',
        );
    }

    /**
     * Map a WordPress locale to the closest supported locale.
     */
    private static function resolve_locale( $locale ) {
        $map = array(
            // Scandinavian
            'nb_NO' => 'nb_NO',
            'nn_NO' => 'nb_NO',
            'no'    => 'nb_NO',
            'sv_SE' => 'sv_SE',
            'da_DK' => 'da_DK',
            'fi'    => 'fi',

            // English
            'en_US' => 'en_US',
            'en_GB' => 'en_GB',
            'en_AU' => 'en_GB',
            'en_CA' => 'en_US',
            'en_NZ' => 'en_GB',
            'en_ZA' => 'en_GB',

            // Dutch
            'nl_NL' => 'nl_NL',
            'nl_BE' => 'nl_NL',

            // French
            'fr_FR' => 'fr_FR',
            'fr_BE' => 'fr_FR',
            'fr_LU' => 'fr_FR',
            'fr_CH' => 'fr_FR',
            'fr_CA' => 'fr_FR',

            // German
            'de_DE' => 'de_DE',
            'de_AT' => 'de_DE',
            'de_CH' => 'de_DE',
            'de_LU' => 'de_DE',
            'lb_LU' => 'de_DE',

            // Spanish
            'es_ES' => 'es_ES',
            'es_MX' => 'es_ES',
            'es_AR' => 'es_ES',
            'es_CO' => 'es_ES',
            'es_CL' => 'es_ES',

            // Italian
            'it_IT' => 'it_IT',
            'it_CH' => 'it_IT',

            // Portuguese
            'pt_PT' => 'pt_PT',
            'pt_BR' => 'pt_PT',
        );

        if ( isset( $map[ $locale ] ) ) {
            return $map[ $locale ];
        }

        // Check language prefix (e.g. "en" from "en_ZA")
        $prefix = substr( $locale, 0, 2 );
        foreach ( $map as $key => $value ) {
            if ( substr( $key, 0, 2 ) === $prefix ) {
                return $value;
            }
        }

        return 'en_US'; // fallback
    }

    /**
     * Get all defaults for a specific locale.
     *
     * @param string|null $locale WordPress locale. Null = auto-detect.
     * @return array Option key => default value.
     */
    public static function get_defaults( $locale = null ) {
        if ( $locale === null ) {
            $locale = get_locale();
        }

        $resolved = self::resolve_locale( $locale );
        $all      = self::get_all_defaults();

        return isset( $all[ $resolved ] ) ? $all[ $resolved ] : $all['en_US'];
    }

    /**
     * Get a single default value.
     *
     * @param string      $option_key WordPress option key.
     * @param string|null $locale     WordPress locale. Null = auto-detect.
     * @return string Default value, or empty string if not found.
     */
    public static function get_default( $option_key, $locale = null ) {
        $defaults = self::get_defaults( $locale );
        return isset( $defaults[ $option_key ] ) ? $defaults[ $option_key ] : '';
    }

    /**
     * Get the full signup defaults array (includes non-text fields like show_fields).
     *
     * @param string|null $locale WordPress locale. Null = auto-detect.
     * @return array
     */
    public static function get_signup_defaults( $locale = null ) {
        $defaults = self::get_defaults( $locale );

        return array(
            'show_fields'             => 'country_code,phone_number,email,first_name,last_name',
            'required_fields'         => 'country_code,phone_number',
            'button_text'             => $defaults['signup_button_text'],
            'success_message'         => $defaults['signup_success_message'],
            'already_member_message'  => $defaults['signup_already_member_message'],
            'form_title'              => $defaults['signup_form_title'],
            'form_description'        => '',
            'marketing_consent_notice'=> $defaults['signup_marketing_consent_notice'],
            'hide_form_shadow'        => '',
        );
    }

    /**
     * All locale defaults. Keys prefixed with "signup_" are sub-keys
     * of the wolve_loyalty_signup_defaults array option.
     */
    private static function get_all_defaults() {
        return array(

            // ── Norwegian (Bokmål) ──────────────────────────────
            'nb_NO' => array(
                // Signup Form
                'signup_form_title'              => 'Bli med i vår kundeklubb',
                'signup_button_text'             => 'Bli medlem',
                'signup_success_message'         => 'Takk for at du ble medlem i vår kundeklubb!',
                'signup_already_member_message'  => 'Du er allerede medlem av vår kundeklubb!',
                'signup_marketing_consent_notice'=> 'Ved å bli medlem aksepterer du våre markedsføringsbetingelser, og vil motta tilbud på e-post og SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hei! Velkommen til vårt lojalitetsprogram. Du kan se alle dine belønninger nedenfor. For å bruke belønningene, gå til kassen.',
                'wolve_loyalty_greeting_format'        => 'Kjære %navn',
                'wolve_loyalty_login_prompt'            => 'Vennligst [login_link]logg inn[/login_link] for å se dine lojalitetsbelønninger.',
                'wolve_loyalty_coupons_title'           => 'Dine kuponger',
                'wolve_loyalty_optout_label'            => 'Avmelding',
                'wolve_loyalty_checkout_prompt'         => 'Gå til kassen for å bruke dine fordeler',
                'wolve_loyalty_tier_points_label'       => 'Poeng',
                'wolve_loyalty_tier_next_label'         => 'Neste nivå',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} poeng igjen',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Dine fordeler',
                'wolve_loyalty_no_rewards_text'             => 'Ikke bruk mine belønninger',
                'wolve_loyalty_no_available_rewards_text'   => 'Ingen fordeler tilgjengelig',
                'wolve_loyalty_coupon_denied_text'          => 'Denne kupongen er knyttet til ditt medlemskap og er ikke tilgjengelig for øyeblikket.',
                'wolve_loyalty_points_text'                 => 'Tjen {points} poeng med dette kjøpet',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Registrer deg nå',
                'wolve_loyalty_info_cta_title'   => 'Eksklusive tilbud kun for %s-medlemmer',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Lojalitetsprogram',
            ),

            // ── Swedish ─────────────────────────────────────────
            'sv_SE' => array(
                // Signup Form
                'signup_form_title'              => 'Gå med i vår kundklubb',
                'signup_button_text'             => 'Bli medlem',
                'signup_success_message'         => 'Tack för att du blev medlem i vår kundklubb!',
                'signup_already_member_message'  => 'Du är redan medlem i vår kundklubb!',
                'signup_marketing_consent_notice'=> 'Genom att bli medlem accepterar du våra marknadsföringsvillkor och kommer att ta emot erbjudanden via e-post och SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hej! Välkommen till vårt lojalitetsprogram. Du kan se alla dina belöningar nedan. Gå till kassan för att använda dina belöningar.',
                'wolve_loyalty_greeting_format'        => 'Kära %name',
                'wolve_loyalty_login_prompt'            => 'Vänligen [login_link]logga in[/login_link] för att se dina lojalitetsbelöningar.',
                'wolve_loyalty_coupons_title'           => 'Dina kuponger',
                'wolve_loyalty_optout_label'            => 'Avregistrera',
                'wolve_loyalty_checkout_prompt'         => 'Gå till kassan för att använda dina förmåner',
                'wolve_loyalty_tier_points_label'       => 'Poäng',
                'wolve_loyalty_tier_next_label'         => 'Nästa nivå',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} poäng kvar',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Dina förmåner',
                'wolve_loyalty_no_rewards_text'             => 'Använd inte mina belöningar',
                'wolve_loyalty_no_available_rewards_text'   => 'Inga tillgängliga belöningar just nu.',
                'wolve_loyalty_coupon_denied_text'          => 'Den här kupongen är kopplad till ditt medlemskap och är inte tillgänglig just nu.',
                'wolve_loyalty_points_text'                 => 'Tjäna {points} poäng med detta köp',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Registrera dig nu',
                'wolve_loyalty_info_cta_title'   => 'Exklusiva erbjudanden bara för %s-medlemmar',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Lojalitetsprogram',
            ),

            // ── Danish ──────────────────────────────────────────
            'da_DK' => array(
                // Signup Form
                'signup_form_title'              => 'Bliv medlem af vores kundeklub',
                'signup_button_text'             => 'Bliv medlem',
                'signup_success_message'         => 'Tak fordi du blev medlem af vores kundeklub!',
                'signup_already_member_message'  => 'Du er allerede medlem af vores kundeklub!',
                'signup_marketing_consent_notice'=> 'Ved at blive medlem accepterer du vores markedsføringsvilkår og vil modtage tilbud på e-mail og SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hej! Velkommen til vores loyalitetsprogram. Du kan se alle dine belønninger nedenfor. Gå til kassen for at bruge dine belønninger.',
                'wolve_loyalty_greeting_format'        => 'Kære %name',
                'wolve_loyalty_login_prompt'            => 'Venligst [login_link]log ind[/login_link] for at se dine loyalitetsbelønninger.',
                'wolve_loyalty_coupons_title'           => 'Dine kuponer',
                'wolve_loyalty_optout_label'            => 'Afmeld',
                'wolve_loyalty_checkout_prompt'         => 'Gå til kassen for at bruge dine fordele',
                'wolve_loyalty_tier_points_label'       => 'Point',
                'wolve_loyalty_tier_next_label'         => 'Næste niveau',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} point tilbage',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Dine fordele',
                'wolve_loyalty_no_rewards_text'             => 'Brug ikke mine belønninger',
                'wolve_loyalty_no_available_rewards_text'   => 'Ingen tilgængelige belønninger i øjeblikket.',
                'wolve_loyalty_coupon_denied_text'          => 'Denne kupon er knyttet til dit medlemskab og er ikke tilgængelig i øjeblikket.',
                'wolve_loyalty_points_text'                 => 'Optjen {points} point med dette køb',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Tilmeld dig nu',
                'wolve_loyalty_info_cta_title'   => 'Eksklusive tilbud kun for %s-medlemmer',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Loyalitetsprogram',
            ),

            // ── Finnish ─────────────────────────────────────────
            'fi' => array(
                // Signup Form
                'signup_form_title'              => 'Liity asiakasklubiimme',
                'signup_button_text'             => 'Liity jäseneksi',
                'signup_success_message'         => 'Kiitos liittymisestäsi asiakasklubiimme!',
                'signup_already_member_message'  => 'Olet jo asiakasklubin jäsen!',
                'signup_marketing_consent_notice'=> 'Liittymällä hyväksyt markkinointiehtomme ja vastaanotat tarjouksia sähköpostitse ja tekstiviestillä',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hei! Tervetuloa kanta-asiakasohjelmanamme. Näet kaikki palkkiosi alla. Siirry kassalle käyttääksesi palkkioitasi.',
                'wolve_loyalty_greeting_format'        => 'Hyvä %name',
                'wolve_loyalty_login_prompt'            => '[login_link]Kirjaudu sisään[/login_link] nähdäksesi kanta-asiakaspalkkiosi.',
                'wolve_loyalty_coupons_title'           => 'Kuponkisi',
                'wolve_loyalty_optout_label'            => 'Poistu',
                'wolve_loyalty_checkout_prompt'         => 'Siirry kassalle käyttääksesi etujasi',
                'wolve_loyalty_tier_points_label'       => 'Pisteet',
                'wolve_loyalty_tier_next_label'         => 'Seuraava taso',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} pistettä jäljellä',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Etusi',
                'wolve_loyalty_no_rewards_text'             => 'Älä käytä palkkioitani',
                'wolve_loyalty_no_available_rewards_text'   => 'Ei saatavilla olevia palkkioita tällä hetkellä.',
                'wolve_loyalty_coupon_denied_text'          => 'Tämä kuponki on sidottu jäsenyyteesi eikä ole tällä hetkellä käytettävissä.',
                'wolve_loyalty_points_text'                 => 'Ansaitse {points} pistettä tällä ostoksella',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Rekisteröidy nyt',
                'wolve_loyalty_info_cta_title'   => 'Eksklusiiviset tarjoukset vain %s-jäsenille',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Kanta-asiakasohjelma',
            ),

            // ── English (US) ────────────────────────────────────
            'en_US' => array(
                // Signup Form
                'signup_form_title'              => 'Join our loyalty club',
                'signup_button_text'             => 'Become a member',
                'signup_success_message'         => 'Thank you for joining our loyalty club!',
                'signup_already_member_message'  => 'You are already a member of our loyalty club!',
                'signup_marketing_consent_notice'=> 'By joining, you accept our marketing terms and will receive offers by email and SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hey! Welcome to our loyalty program. You can see all your rewards below (if any). To use any rewards, please go to the checkout page.',
                'wolve_loyalty_greeting_format'        => 'Dear %name',
                'wolve_loyalty_login_prompt'            => 'Please [login_link]log in[/login_link] to view your loyalty rewards.',
                'wolve_loyalty_coupons_title'           => 'Your coupons',
                'wolve_loyalty_optout_label'            => 'Opt out',
                'wolve_loyalty_checkout_prompt'         => 'Go to checkout to use your benefits',
                'wolve_loyalty_tier_points_label'       => 'Points',
                'wolve_loyalty_tier_next_label'         => 'Next tier',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} points left',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Your benefits',
                'wolve_loyalty_no_rewards_text'             => 'Do not use my rewards',
                'wolve_loyalty_no_available_rewards_text'   => 'No available rewards at this time.',
                'wolve_loyalty_coupon_denied_text'          => 'This coupon is linked to your membership and is not currently available.',
                'wolve_loyalty_points_text'                 => 'Earn {points} points with this purchase',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Register now',
                'wolve_loyalty_info_cta_title'   => 'Exclusive offers only for %s members',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Loyalty Program',
            ),

            // ── English (UK) ────────────────────────────────────
            'en_GB' => array(
                // Signup Form
                'signup_form_title'              => 'Join our loyalty club',
                'signup_button_text'             => 'Become a member',
                'signup_success_message'         => 'Thank you for joining our loyalty club!',
                'signup_already_member_message'  => 'You are already a member of our loyalty club!',
                'signup_marketing_consent_notice'=> 'By joining, you accept our marketing terms and will receive offers by email and SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Welcome to our loyalty programme. You can see all your rewards below. To use any rewards, please go to the checkout page.',
                'wolve_loyalty_greeting_format'        => 'Dear %name',
                'wolve_loyalty_login_prompt'            => 'Please [login_link]log in[/login_link] to view your loyalty rewards.',
                'wolve_loyalty_coupons_title'           => 'Your coupons',
                'wolve_loyalty_optout_label'            => 'Opt out',
                'wolve_loyalty_checkout_prompt'         => 'Go to checkout to use your benefits',
                'wolve_loyalty_tier_points_label'       => 'Points',
                'wolve_loyalty_tier_next_label'         => 'Next tier',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} points remaining',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Your benefits',
                'wolve_loyalty_no_rewards_text'             => 'Do not use my rewards',
                'wolve_loyalty_no_available_rewards_text'   => 'No available rewards at this time.',
                'wolve_loyalty_coupon_denied_text'          => 'This coupon is linked to your membership and is not currently available.',
                'wolve_loyalty_points_text'                 => 'Earn {points} points with this purchase',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Register now',
                'wolve_loyalty_info_cta_title'   => 'Exclusive offers only for %s members',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Loyalty Programme',
            ),

            // ── Dutch ───────────────────────────────────────────
            'nl_NL' => array(
                // Signup Form
                'signup_form_title'              => 'Word lid van onze klantenclub',
                'signup_button_text'             => 'Word lid',
                'signup_success_message'         => 'Bedankt dat je lid bent geworden van onze klantenclub!',
                'signup_already_member_message'  => 'Je bent al lid van onze klantenclub!',
                'signup_marketing_consent_notice'=> 'Door lid te worden accepteer je onze marketingvoorwaarden en ontvang je aanbiedingen per e-mail en sms',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Hoi! Welkom bij ons loyaliteitsprogramma. Hieronder vind je al je beloningen. Ga naar de kassa om je beloningen te gebruiken.',
                'wolve_loyalty_greeting_format'        => 'Beste %name',
                'wolve_loyalty_login_prompt'            => '[login_link]Log in[/login_link] om je loyaliteitsbeloningen te bekijken.',
                'wolve_loyalty_coupons_title'           => 'Jouw kortingsbonnen',
                'wolve_loyalty_optout_label'            => 'Afmelden',
                'wolve_loyalty_checkout_prompt'         => 'Ga naar de kassa om je voordelen te gebruiken',
                'wolve_loyalty_tier_points_label'       => 'Punten',
                'wolve_loyalty_tier_next_label'         => 'Volgend niveau',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} punten over',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Jouw voordelen',
                'wolve_loyalty_no_rewards_text'             => 'Gebruik mijn beloningen niet',
                'wolve_loyalty_no_available_rewards_text'   => 'Er zijn momenteel geen beloningen beschikbaar.',
                'wolve_loyalty_coupon_denied_text'          => 'Deze kortingsbon is gekoppeld aan je lidmaatschap en is momenteel niet beschikbaar.',
                'wolve_loyalty_points_text'                 => 'Verdien {points} punten met deze aankoop',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Registreer nu',
                'wolve_loyalty_info_cta_title'   => 'Exclusieve aanbiedingen alleen voor %s-leden',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Loyaliteitsprogramma',
            ),

            // ── French ──────────────────────────────────────────
            'fr_FR' => array(
                // Signup Form
                'signup_form_title'              => 'Rejoignez notre club de fidélité',
                'signup_button_text'             => 'Devenir membre',
                'signup_success_message'         => 'Merci d\'avoir rejoint notre club de fidélité !',
                'signup_already_member_message'  => 'Vous êtes déjà membre de notre club de fidélité !',
                'signup_marketing_consent_notice'=> 'En devenant membre, vous acceptez nos conditions marketing et recevrez des offres par e-mail et SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Bienvenue dans notre programme de fidélité. Vous pouvez voir toutes vos récompenses ci-dessous. Rendez-vous à la caisse pour utiliser vos récompenses.',
                'wolve_loyalty_greeting_format'        => 'Cher(e) %name',
                'wolve_loyalty_login_prompt'            => 'Veuillez [login_link]vous connecter[/login_link] pour voir vos récompenses de fidélité.',
                'wolve_loyalty_coupons_title'           => 'Vos coupons',
                'wolve_loyalty_optout_label'            => 'Se désinscrire',
                'wolve_loyalty_checkout_prompt'         => 'Rendez-vous à la caisse pour utiliser vos avantages',
                'wolve_loyalty_tier_points_label'       => 'Points',
                'wolve_loyalty_tier_next_label'         => 'Niveau suivant',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} points restants',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Vos avantages',
                'wolve_loyalty_no_rewards_text'             => 'Ne pas utiliser mes récompenses',
                'wolve_loyalty_no_available_rewards_text'   => 'Aucune récompense disponible pour le moment.',
                'wolve_loyalty_coupon_denied_text'          => 'Ce coupon est lié à votre adhésion et n\'est pas disponible actuellement.',
                'wolve_loyalty_points_text'                 => 'Gagnez {points} points avec cet achat',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Inscrivez-vous maintenant',
                'wolve_loyalty_info_cta_title'   => 'Offres exclusives réservées aux membres %s',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Programme de fidélité',
            ),

            // ── German ──────────────────────────────────────────
            'de_DE' => array(
                // Signup Form
                'signup_form_title'              => 'Werden Sie Mitglied in unserem Kundenclub',
                'signup_button_text'             => 'Mitglied werden',
                'signup_success_message'         => 'Vielen Dank, dass Sie Mitglied in unserem Kundenclub geworden sind!',
                'signup_already_member_message'  => 'Sie sind bereits Mitglied in unserem Kundenclub!',
                'signup_marketing_consent_notice'=> 'Mit Ihrer Mitgliedschaft akzeptieren Sie unsere Marketingbedingungen und erhalten Angebote per E-Mail und SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Willkommen in unserem Treueprogramm. Hier sehen Sie alle Ihre Prämien. Gehen Sie zur Kasse, um Ihre Prämien einzulösen.',
                'wolve_loyalty_greeting_format'        => 'Liebe(r) %name',
                'wolve_loyalty_login_prompt'            => 'Bitte [login_link]melden Sie sich an[/login_link], um Ihre Treueprämien zu sehen.',
                'wolve_loyalty_coupons_title'           => 'Ihre Gutscheine',
                'wolve_loyalty_optout_label'            => 'Abmelden',
                'wolve_loyalty_checkout_prompt'         => 'Gehen Sie zur Kasse, um Ihre Vorteile zu nutzen',
                'wolve_loyalty_tier_points_label'       => 'Punkte',
                'wolve_loyalty_tier_next_label'         => 'Nächste Stufe',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} Punkte übrig',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Ihre Vorteile',
                'wolve_loyalty_no_rewards_text'             => 'Meine Prämien nicht verwenden',
                'wolve_loyalty_no_available_rewards_text'   => 'Derzeit keine Prämien verfügbar.',
                'wolve_loyalty_coupon_denied_text'          => 'Dieser Gutschein ist mit Ihrer Mitgliedschaft verknüpft und derzeit nicht verfügbar.',
                'wolve_loyalty_points_text'                 => 'Sammeln Sie {points} Punkte mit diesem Einkauf',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Jetzt registrieren',
                'wolve_loyalty_info_cta_title'   => 'Exklusive Angebote nur für %s-Mitglieder',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Treueprogramm',
            ),

            // ── Spanish ─────────────────────────────────────────
            'es_ES' => array(
                // Signup Form
                'signup_form_title'              => 'Únete a nuestro club de fidelidad',
                'signup_button_text'             => 'Hacerse miembro',
                'signup_success_message'         => '¡Gracias por unirte a nuestro club de fidelidad!',
                'signup_already_member_message'  => '¡Ya eres miembro de nuestro club de fidelidad!',
                'signup_marketing_consent_notice'=> 'Al unirte, aceptas nuestros términos de marketing y recibirás ofertas por correo electrónico y SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => '¡Bienvenido a nuestro programa de fidelidad! Puedes ver todas tus recompensas a continuación. Ve a la caja para usar tus recompensas.',
                'wolve_loyalty_greeting_format'        => 'Estimado/a %name',
                'wolve_loyalty_login_prompt'            => 'Por favor, [login_link]inicia sesión[/login_link] para ver tus recompensas de fidelidad.',
                'wolve_loyalty_coupons_title'           => 'Tus cupones',
                'wolve_loyalty_optout_label'            => 'Darse de baja',
                'wolve_loyalty_checkout_prompt'         => 'Ve a la caja para usar tus beneficios',
                'wolve_loyalty_tier_points_label'       => 'Puntos',
                'wolve_loyalty_tier_next_label'         => 'Siguiente nivel',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} puntos restantes',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Tus beneficios',
                'wolve_loyalty_no_rewards_text'             => 'No usar mis recompensas',
                'wolve_loyalty_no_available_rewards_text'   => 'No hay recompensas disponibles en este momento.',
                'wolve_loyalty_coupon_denied_text'          => 'Este cupón está vinculado a tu membresía y no está disponible actualmente.',
                'wolve_loyalty_points_text'                 => 'Gana {points} puntos con esta compra',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Regístrate ahora',
                'wolve_loyalty_info_cta_title'   => 'Ofertas exclusivas solo para miembros %s',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Programa de fidelidad',
            ),

            // ── Italian ─────────────────────────────────────────
            'it_IT' => array(
                // Signup Form
                'signup_form_title'              => 'Unisciti al nostro club fedeltà',
                'signup_button_text'             => 'Diventa membro',
                'signup_success_message'         => 'Grazie per esserti iscritto al nostro club fedeltà!',
                'signup_already_member_message'  => 'Sei già membro del nostro club fedeltà!',
                'signup_marketing_consent_notice'=> 'Iscrivendoti, accetti i nostri termini di marketing e riceverai offerte via e-mail e SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Benvenuto nel nostro programma fedeltà. Puoi vedere tutti i tuoi premi qui sotto. Vai alla cassa per utilizzare i tuoi premi.',
                'wolve_loyalty_greeting_format'        => 'Caro/a %name',
                'wolve_loyalty_login_prompt'            => 'Per favore [login_link]accedi[/login_link] per vedere i tuoi premi fedeltà.',
                'wolve_loyalty_coupons_title'           => 'I tuoi coupon',
                'wolve_loyalty_optout_label'            => 'Cancellati',
                'wolve_loyalty_checkout_prompt'         => 'Vai alla cassa per utilizzare i tuoi vantaggi',
                'wolve_loyalty_tier_points_label'       => 'Punti',
                'wolve_loyalty_tier_next_label'         => 'Livello successivo',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} punti rimanenti',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'I tuoi vantaggi',
                'wolve_loyalty_no_rewards_text'             => 'Non usare i miei premi',
                'wolve_loyalty_no_available_rewards_text'   => 'Nessun premio disponibile al momento.',
                'wolve_loyalty_coupon_denied_text'          => 'Questo coupon è collegato alla tua iscrizione e al momento non è disponibile.',
                'wolve_loyalty_points_text'                 => 'Guadagna {points} punti con questo acquisto',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Registrati ora',
                'wolve_loyalty_info_cta_title'   => 'Offerte esclusive solo per i membri %s',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Programma fedeltà',
            ),

            // ── Portuguese ──────────────────────────────────────
            'pt_PT' => array(
                // Signup Form
                'signup_form_title'              => 'Junte-se ao nosso clube de fidelidade',
                'signup_button_text'             => 'Tornar-se membro',
                'signup_success_message'         => 'Obrigado por se juntar ao nosso clube de fidelidade!',
                'signup_already_member_message'  => 'Já é membro do nosso clube de fidelidade!',
                'signup_marketing_consent_notice'=> 'Ao aderir, aceita os nossos termos de marketing e receberá ofertas por e-mail e SMS',

                // My Page
                'wolve_loyalty_welcome_message'       => 'Bem-vindo ao nosso programa de fidelidade. Pode ver todas as suas recompensas abaixo. Vá à caixa para utilizar as suas recompensas.',
                'wolve_loyalty_greeting_format'        => 'Caro/a %name',
                'wolve_loyalty_login_prompt'            => 'Por favor [login_link]inicie sessão[/login_link] para ver as suas recompensas de fidelidade.',
                'wolve_loyalty_coupons_title'           => 'Os seus cupões',
                'wolve_loyalty_optout_label'            => 'Cancelar inscrição',
                'wolve_loyalty_checkout_prompt'         => 'Vá à caixa para utilizar os seus benefícios',
                'wolve_loyalty_tier_points_label'       => 'Pontos',
                'wolve_loyalty_tier_next_label'         => 'Próximo nível',
                'wolve_loyalty_tier_points_remaining'   => '{points_remaining} pontos restantes',

                // Benefits
                'wolve_loyalty_benefits_heading'            => 'Os seus benefícios',
                'wolve_loyalty_no_rewards_text'             => 'Não usar as minhas recompensas',
                'wolve_loyalty_no_available_rewards_text'   => 'Sem recompensas disponíveis de momento.',
                'wolve_loyalty_coupon_denied_text'          => 'Este cupão está associado à sua adesão e não está disponível de momento.',
                'wolve_loyalty_points_text'                 => 'Ganhe {points} pontos com esta compra',
                'wolve_loyalty_tier_points_format'          => '{current} / {total}',

                // Info Page
                'wolve_loyalty_info_button_text' => 'Registe-se agora',
                'wolve_loyalty_info_cta_title'   => 'Ofertas exclusivas apenas para membros %s',

                // My Account Tab
                'wolve_loyalty_myaccount_tab_label' => 'Programa de fidelidade',
            ),
        );
    }
}
