<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;

function wp_all_export_refuse_pro_export() {
	// The request ends here, so return WPML to the language the request started in.
	if ( class_exists( 'SitePress' ) ) {
		do_action( 'wpml_switch_language', null );
	}

	if ( ! headers_sent() ) {
		header( 'X-WPAE-Refused: 1' );
	}

	die(wp_kses(\__('WP All Export Pro is required to run this export. If you already own it, you can download it here: <a href="http://www.wpallimport.com/portal/downloads" target="_blank">http://www.wpallimport.com/portal/downloads</a>', 'wp-all-export'), array('a' => array('href' => true, 'target' => true))));
}
