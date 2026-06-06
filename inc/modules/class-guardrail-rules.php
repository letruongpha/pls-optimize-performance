<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Guardrail_Rules {

    public static function canonical_features() {
        return array(
            'delay_js',
            'speculation_prefetch',
            'lcp_learning_write',
            'page_cache_serve',
            'page_cache_store',
            'asset_unload',
            'media_output_transform',
        );
    }

    public static function normalize_context( $context ) {
        if ( ! is_array( $context ) ) {
            $context = array();
        }

        $defaults = array(
            'request_type'   => 'frontend',
            'is_logged_in'   => false,
            'has_admin_bar'  => false,
            'is_preview'     => false,
            'is_customizer'  => false,
            'is_feed'        => false,
            'is_search'      => false,
            'template_type'  => 'other',
            'active_theme'   => '',
            'script_handles' => array(),
        );

        $context = wp_parse_args( $context, $defaults );

        $allowed_request_types = array( 'frontend', 'admin', 'ajax', 'rest', 'cron' );
        if ( ! in_array( $context['request_type'], $allowed_request_types, true ) ) {
            $context['request_type'] = 'frontend';
        }

        $context['is_logged_in']  = ! empty( $context['is_logged_in'] );
        $context['has_admin_bar'] = ! empty( $context['has_admin_bar'] );
        $context['is_preview']    = ! empty( $context['is_preview'] );
        $context['is_customizer'] = ! empty( $context['is_customizer'] );
        $context['is_feed']       = ! empty( $context['is_feed'] );
        $context['is_search']     = ! empty( $context['is_search'] );

        $allowed_templates = array( 'home', 'single', 'archive', 'search', '404', 'other' );
        if ( ! in_array( $context['template_type'], $allowed_templates, true ) ) {
            $context['template_type'] = 'other';
        }

        $context['active_theme'] = sanitize_key( $context['active_theme'] );

        if ( ! is_array( $context['script_handles'] ) ) {
            $context['script_handles'] = array();
        }

        $context['script_handles'] = array_values(
            array_filter(
                array_map( 'sanitize_key', $context['script_handles'] )
            )
        );

        return $context;
    }

    public static function evaluate( $feature, $context, $options ) {
        $feature = sanitize_key( $feature );
        $context = self::normalize_context( $context );
        $options = is_array( $options ) ? $options : array();

        if ( ! in_array( $feature, self::canonical_features(), true ) ) {
            return array(
                'decision'    => 'allow',
                'reason'      => 'ALLOW_DEFAULT',
                'adjustments' => array(),
            );
        }

        $hard_safety = self::evaluate_hard_safety_rule( $feature, $context );
        if ( $hard_safety ) {
            return $hard_safety;
        }

        $compatibility = self::evaluate_compatibility_rule( $feature, $context, $options );
        $feature_level = self::evaluate_feature_profile_rule( $feature, $context, $options );
        $user_override = self::evaluate_user_override_rule( $feature, $options );

        $advanced_compat_override = ! empty( $options['advanced_compat_override'] );

        if ( $user_override ) {
            if ( $compatibility && ! $advanced_compat_override ) {
                return $compatibility;
            }
            return $user_override;
        }

        if ( $compatibility ) {
            return $compatibility;
        }

        if ( $feature_level ) {
            return $feature_level;
        }

        return array(
            'decision'    => 'allow',
            'reason'      => 'ALLOW_DEFAULT',
            'adjustments' => array(),
        );
    }

    private static function evaluate_hard_safety_rule( $feature, $context ) {
        if ( in_array( $feature, array( 'page_cache_serve', 'page_cache_store' ), true ) ) {
            if ( 'frontend' !== $context['request_type'] ) {
                return array(
                    'decision'    => 'deny',
                    'reason'      => 'SAFETY_ADMIN_CONTEXT',
                    'adjustments' => array(),
                );
            }

            if ( $context['is_logged_in'] || $context['is_preview'] || $context['is_customizer'] || $context['is_feed'] || $context['is_search'] ) {
                return array(
                    'decision'    => 'deny',
                    'reason'      => 'SAFETY_UNKNOWN_CONTEXT',
                    'adjustments' => array(),
                );
            }

            if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== strtoupper( $_SERVER['REQUEST_METHOD'] ) ) {
                return array(
                    'decision'    => 'deny',
                    'reason'      => 'SAFETY_UNKNOWN_CONTEXT',
                    'adjustments' => array(),
                );
            }
        }

        if ( 'delay_js' === $feature && ( 'frontend' !== $context['request_type'] || $context['is_preview'] || $context['is_customizer'] ) ) {
            return array(
                'decision'    => 'deny',
                'reason'      => 'SAFETY_PREVIEW_CONTEXT',
                'adjustments' => array(),
            );
        }

        if ( 'speculation_prefetch' === $feature && ( 'frontend' !== $context['request_type'] || $context['is_logged_in'] || $context['is_preview'] || $context['is_customizer'] || $context['is_search'] || $context['is_feed'] ) ) {
            return array(
                'decision'    => 'deny',
                'reason'      => 'SAFETY_PREVIEW_CONTEXT',
                'adjustments' => array(),
            );
        }

        if ( 'lcp_learning_write' === $feature && ( $context['is_preview'] || $context['is_customizer'] || $context['is_feed'] ) ) {
            return array(
                'decision'    => 'deny',
                'reason'      => 'SAFETY_PREVIEW_CONTEXT',
                'adjustments' => array(),
            );
        }

        if ( 'media_output_transform' === $feature && ( 'frontend' !== $context['request_type'] || $context['is_preview'] || $context['is_customizer'] ) ) {
            return array(
                'decision'    => 'allow_with_adjustment',
                'reason'      => 'SAFETY_PREVIEW_CONTEXT',
                'adjustments' => array(
                    'skip_output_transform' => true,
                ),
            );
        }

        if ( 'asset_unload' === $feature && ( $context['is_preview'] || $context['is_customizer'] ) ) {
            return array(
                'decision'    => 'allow_with_adjustment',
                'reason'      => 'SAFETY_PREVIEW_CONTEXT',
                'adjustments' => array(
                    'exempt_handles' => array( 'contact-form-7', 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wp-block-library', 'wc-block-style' ),
                ),
            );
        }

        return null;
    }

    private static function evaluate_compatibility_rule( $feature, $context, $options ) {
        $known_theme_adjustments = array(
            'flatsome'        => array( 'flatsome-theme', 'flatsome-live-search', 'flatsome' ),
            'astra'           => array( 'astra-theme-js', 'astra-theme-css' ),
            'hello-elementor' => array( 'elementor-frontend', 'elementor-pro-frontend' ),
            'kadence'         => array( 'kadence-navigation', 'kadence-sticky' ),
            'generatepress'   => array( 'generate-navigation', 'generatepress' ),
            'twentytwentyfour'=> array( 'wp-block-library', 'global-styles' ),
            'twentytwentythree'=> array( 'wp-block-library', 'global-styles' ),
        );

        if ( 'delay_js' === $feature ) {
            $base_exemptions = array( 'jquery', 'jquery-core', 'jquery-migrate', 'wc-cart-fragments', 'wc-add-to-cart', 'elementor-frontend' );
            $theme = $context['active_theme'];

            if ( isset( $known_theme_adjustments[ $theme ] ) ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'COMPAT_THEME_RULE',
                    'adjustments' => array(
                        'delay_mode'     => 'interaction_with_exemptions',
                        'exempt_handles' => array_values( array_unique( array_merge( $base_exemptions, $known_theme_adjustments[ $theme ] ) ) ),
                    ),
                );
            }

            if ( self::has_any_handle_match( $context['script_handles'], array( 'elementor', 'woocommerce', 'wc-' ) ) ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'COMPAT_HANDLE_EXEMPTION',
                    'adjustments' => array(
                        'delay_mode'     => 'interaction_with_exemptions',
                        'exempt_handles' => array_merge( $base_exemptions, array( 'woocommerce', 'wc-', 'elementor' ) ),
                    ),
                );
            }
        }

        if ( 'asset_unload' === $feature && self::has_any_handle_match( $context['script_handles'], array( 'woocommerce', 'wc-' ) ) ) {
            return array(
                'decision'    => 'allow_with_adjustment',
                'reason'      => 'COMPAT_HANDLE_EXEMPTION',
                'adjustments' => array(
                    'exempt_handles' => array( 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-block-style' ),
                ),
            );
        }

        return null;
    }

    private static function evaluate_feature_profile_rule( $feature, $context, $options ) {
        $profile = isset( $options['compatibility_profile'] ) ? sanitize_key( $options['compatibility_profile'] ) : 'balanced';
        if ( ! in_array( $profile, array( 'safe', 'balanced', 'aggressive' ), true ) ) {
            $profile = 'balanced';
        }

        if ( 'safe' === $profile ) {
            if ( 'speculation_prefetch' === $feature ) {
                return array(
                    'decision'    => 'deny',
                    'reason'      => 'PROFILE_SAFE_CONSERVATIVE',
                    'adjustments' => array(),
                );
            }

            if ( 'delay_js' === $feature ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'PROFILE_SAFE_CONSERVATIVE',
                    'adjustments' => array(
                        'delay_mode'     => 'interaction_with_exemptions',
                        'exempt_handles' => array( 'jquery', 'jquery-core', 'jquery-migrate', 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'elementor' ),
                    ),
                );
            }

            if ( 'media_output_transform' === $feature ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'PROFILE_SAFE_CONSERVATIVE',
                    'adjustments' => array(
                        'skip_output_transform' => true,
                    ),
                );
            }
        }

        if ( 'balanced' === $profile ) {
            if ( 'speculation_prefetch' === $feature ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'PROFILE_BALANCED_DEFAULT',
                    'adjustments' => array(
                        'prefetch_mode' => 'conservative',
                    ),
                );
            }

            if ( 'delay_js' === $feature ) {
                return array(
                    'decision'    => 'allow_with_adjustment',
                    'reason'      => 'PROFILE_BALANCED_DEFAULT',
                    'adjustments' => array(
                        'delay_mode'     => 'interaction_with_exemptions',
                        'exempt_handles' => array( 'jquery', 'jquery-core', 'jquery-migrate', 'wc-cart-fragments', 'wc-add-to-cart' ),
                    ),
                );
            }
        }

        return null;
    }

    private static function evaluate_user_override_rule( $feature, $options ) {
        $raw = isset( $options['guardrail_feature_overrides'] ) ? $options['guardrail_feature_overrides'] : '';
        if ( empty( $raw ) || ! is_string( $raw ) ) {
            return null;
        }

        $lines = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
        if ( empty( $lines ) ) {
            return null;
        }

        foreach ( $lines as $line ) {
            if ( '' === $line || '#' === substr( $line, 0, 1 ) ) {
                continue;
            }

            if ( false === strpos( $line, '=' ) ) {
                continue;
            }

            list( $line_feature, $line_decision ) = array_map( 'trim', explode( '=', $line, 2 ) );
            $line_feature  = sanitize_key( $line_feature );
            $line_decision = sanitize_key( $line_decision );

            if ( $line_feature !== $feature ) {
                continue;
            }

            $decision = 'allow';
            if ( in_array( $line_decision, array( 'deny', 'block' ), true ) ) {
                $decision = 'deny';
            } elseif ( in_array( $line_decision, array( 'adjust', 'allow_with_adjustment' ), true ) ) {
                $decision = 'allow_with_adjustment';
            }

            return array(
                'decision'    => $decision,
                'reason'      => 'USER_OVERRIDE',
                'adjustments' => 'allow_with_adjustment' === $decision ? self::default_adjustments_for_feature( $feature ) : array(),
            );
        }

        return null;
    }

    private static function default_adjustments_for_feature( $feature ) {
        if ( 'delay_js' === $feature ) {
            return array(
                'delay_mode'     => 'interaction_with_exemptions',
                'exempt_handles' => array( 'jquery', 'jquery-core', 'jquery-migrate' ),
            );
        }

        if ( 'speculation_prefetch' === $feature ) {
            return array(
                'prefetch_mode' => 'conservative',
            );
        }

        if ( 'asset_unload' === $feature ) {
            return array(
                'exempt_handles' => array( 'wp-block-library', 'woocommerce', 'wc-cart-fragments' ),
            );
        }

        if ( 'media_output_transform' === $feature ) {
            return array(
                'skip_output_transform' => true,
            );
        }

        return array();
    }

    private static function has_any_handle_match( $handles, $needles ) {
        if ( ! is_array( $handles ) || ! is_array( $needles ) ) {
            return false;
        }

        foreach ( $handles as $handle ) {
            foreach ( $needles as $needle ) {
                if ( false !== strpos( $handle, sanitize_key( $needle ) ) ) {
                    return true;
                }
            }
        }

        return false;
    }
}
