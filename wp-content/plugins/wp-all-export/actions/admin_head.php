<?php

defined( 'ABSPATH' ) || exit;

function pmxe_admin_head(){

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request inspection for current screen detection
    if(!isset($_GET['page'])) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request inspection for current screen detection
    if(strpos( sanitize_text_field( wp_unslash( $_GET['page'] ) ), 'pmxe-') === false) {
        return;
    }

	$input = new PMXE_Input();
	$export_id = $input->get('id', false);
	$export_action = $input->get('action', false);	
	// Both values are emitted into JavaScript string literals and both come
	// from the request, where either can be an array.
	//
	// The id is gated on the handler's own predicate and emitted verbatim
	// rather than cast, because it is sent back as the id of the next request:
	// it has to name the same session PMXE_Handler resolved for this one, and
	// casting breaks that agreement. The action is checked before esc_js(),
	// which casts internally.
	if ( PMXE_Handler::is_usable_import_id( $export_id ) ) {
		?>
		<script type="text/javascript">
			var export_id = '<?php echo esc_js( (string) $export_id ); ?>';
		</script>
		<?php
	}

	$wp_all_export_ajax_nonce = wp_create_nonce("wp_all_export_secure");

	?>
		<script type="text/javascript" id="googleMerchantsInit">
			if(typeof GoogleMerchants != 'undefined') {
				GoogleMerchants.constant('NONCE', '<?php echo esc_js($wp_all_export_ajax_nonce); ?>');
			}
			var ajaxurl = '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';
			var export_action = '<?php echo esc_js( is_scalar( $export_action ) ? (string) $export_action : '' ); ?>';
			var wp_all_export_security = '<?php echo esc_js($wp_all_export_ajax_nonce); ?>';
		</script>
	<?php
}