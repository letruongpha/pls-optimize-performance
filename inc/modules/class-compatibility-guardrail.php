<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PLS_Compatibility_Guardrail {

    public static function should_apply( $feature, $context_overrides = array() ) {
        $feature = sanitize_key( $feature );
        $context = PLS_Request_Context::collect( $context_overrides );
        $options = get_option( 'pls_opt_settings', array() );

        $decision = PLS_Guardrail_Rules::evaluate( $feature, $context, $options );

        if ( ! is_array( $decision ) ) {
            $decision = array();
        }

        $decision = wp_parse_args(
            $decision,
            array(
                'decision'    => 'allow',
                'reason'      => 'ALLOW_DEFAULT',
                'adjustments' => array(),
            )
        );

        if ( ! in_array( $decision['decision'], array( 'allow', 'allow_with_adjustment', 'deny' ), true ) ) {
            $decision['decision'] = 'allow';
        }

        if ( ! is_array( $decision['adjustments'] ) ) {
            $decision['adjustments'] = array();
        }

        $decision = apply_filters( 'pls_guardrail_decision', $decision, $feature, $context, $options );

        if ( ! is_array( $decision ) ) {
            $decision = array(
                'decision'    => 'allow',
                'reason'      => 'ALLOW_DEFAULT',
                'adjustments' => array(),
            );
        }

        $decision = wp_parse_args(
            $decision,
            array(
                'decision'    => 'allow',
                'reason'      => 'ALLOW_DEFAULT',
                'adjustments' => array(),
            )
        );

        if ( ! is_array( $decision['adjustments'] ) ) {
            $decision['adjustments'] = array();
        }

        PLS_Guardrail_Debug::log( $feature, $decision['decision'], $decision['reason'], $context, $decision['adjustments'], $options );

        return $decision;
    }
}

if ( ! function_exists( 'pls_guardrail_should_apply' ) ) {
    function pls_guardrail_should_apply( $feature, $context_overrides = array() ) {
        return PLS_Compatibility_Guardrail::should_apply( $feature, $context_overrides );
    }
}
