<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shared guardrail decision helpers for optimization modules.
 * Replaces per-module copy-pasted get_guardrail_decision()/is_guardrail_denied().
 */
trait PLS_Guardrail_Aware {

    protected function get_guardrail_decision( $feature, $context = array() ) {
        if ( function_exists( 'pls_guardrail_should_apply' ) ) {
            return pls_guardrail_should_apply( $feature, $context );
        }

        return array(
            'decision'    => 'allow',
            'reason'      => 'ALLOW_DEFAULT',
            'adjustments' => array(),
        );
    }

    protected function is_guardrail_denied( $decision ) {
        return isset( $decision['decision'] ) && 'deny' === $decision['decision'];
    }
}
