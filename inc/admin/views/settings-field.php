<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$id = $args['id'];
$desc = $args['desc'];
$type = $args['type'];
$value = isset( $options[ $id ] ) ? $options[ $id ] : '';
?>
<div class="pls-field-row">
    <div class="pls-field-info">
        <label class="pls-field-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $args['title'] ); ?></label>
        <?php if ( $desc ) : ?>
            <p class="pls-field-desc"><?php echo esc_html( $desc ); ?></p>
        <?php endif; ?>
    </div>
    <div class="pls-field-control">
        <?php if ( $type === 'text' ) : ?>
            <input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo $option_name . '[' . $id . ']'; ?>" value="<?php echo esc_attr( $value ); ?>" class="pls-input-text" placeholder="<?php echo esc_attr__( 'https://cdn.example.com', 'pls-optimize' ); ?>">
        <?php elseif ( $type === 'number' ) : ?>
            <?php
            $min = '';
            $max = '';
            if ( 'guardrail_log_sample_rate' === $id ) {
                $min = '0';
                $max = '100';
            } elseif ( 'guardrail_log_retention' === $id ) {
                $min = '20';
                $max = '1000';
            }
            ?>
            <input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo $option_name . '[' . $id . ']'; ?>" value="<?php echo esc_attr( $value ); ?>" class="pls-input-text" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="1">
        <?php elseif ( $type === 'select' ) : ?>
            <select id="<?php echo esc_attr( $id ); ?>" name="<?php echo $option_name . '[' . $id . ']'; ?>" class="pls-input-text">
                <?php if ( 'compatibility_profile' === $id ) : ?>
                    <option value="safe" <?php selected( $value, 'safe' ); ?>><?php esc_html_e( 'Safe', 'pls-optimize' ); ?></option>
                    <option value="balanced" <?php selected( $value, 'balanced' ); ?>><?php esc_html_e( 'Balanced', 'pls-optimize' ); ?></option>
                    <option value="aggressive" <?php selected( $value, 'aggressive' ); ?>><?php esc_html_e( 'Aggressive', 'pls-optimize' ); ?></option>
                <?php endif; ?>
            </select>
        <?php elseif ( $type === 'textarea' ) : ?>
            <textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo $option_name . '[' . $id . ']'; ?>" class="pls-input-textarea" rows="5"><?php echo esc_textarea( $value ); ?></textarea>
        <?php else :
            $checked = $value ? $value : '0';
            ?>
            <label class="pls-switch">
                <input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo $option_name . '[' . $id . ']'; ?>" value="1" <?php checked( $checked, '1' ); ?>>
                <span class="pls-slider"></span>
            </label>
        <?php endif; ?>
    </div>
</div>
