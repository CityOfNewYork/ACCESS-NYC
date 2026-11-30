<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
class PMXE_Handler extends PMXE_Session 
{
	/** cookie name */
	private $_cookie;

	/** session due to expire timestamp */
	private $_session_expiring;

	/** session expiration timestamp */
	private $_session_expiration;

	/** Bool based on whether a cookie exists **/
	private $_has_cookie = false;

	/**
	 * Constructor for the session class.
	 *
	 * @access public
	 * @return void
	 */
	public function __construct() 
	{
		
		$this->set_session_expiration();

		$this->_import_id = $this->generate_import_id();		

		$this->_data = $this->get_session_data();		    	

    }      

    /**
     * Return true if the current user has an active session, i.e. a cookie to retrieve values
     * @return boolean
     */
    public function has_session()
    {
    	return ( $this->_cookie !== null && isset( $_COOKIE[ $this->_cookie ] ) ) || $this->_has_cookie || is_user_logged_in();
    }

    /**
     * set_session_expiration function.
     *
     * @access public
     * @return void
     */
    public function set_session_expiration() 
    {
	    $this->_session_expiring    = time() + intval( apply_filters( 'wpallexport_session_expiring', 60 * 60 * 47 ) ); // 47 Hours
		$this->_session_expiration  = time() + intval( apply_filters( 'wpallexport_session_expiration', 60 * 60 * 48 ) ); // 48 Hours
    }
	
	/**
	 * Whether a value can stand in for an export id.
	 *
	 * PMXE_Input::applyFilters() recurses into arrays and returns them as
	 * arrays, so whatever the request sent reaches an id intact — WooCommerce's
	 * order list submits id[] when HPOS is on — and every caller below builds
	 * an option name by concatenation.
	 *
	 * @param mixed $import_id
	 *
	 * @return bool
	 */
	public static function is_usable_import_id( $import_id )
	{
		return 'new' === $import_id
			|| ( is_scalar( $import_id ) && ctype_digit( (string) $import_id ) );
	}

	public function generate_import_id()
	{
		$input = new PMXE_Input();
		$import_id = $input->get('id', 'new');

		if ( ! self::is_usable_import_id( $import_id ) ) {
			$import_id = 'new';
		}

		return $import_id;
	}

	/**
	 * get_session_data function.
	 *
	 * @access public
	 * @return array
	 */
	public function get_session_data() 
	{					
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session lookup on options table; cache bypass intentional to read fresh per-import session state
		$session = $wpdb->get_row( $wpdb->prepare("SELECT option_name, option_value FROM $wpdb->options WHERE option_name = %s", '_wpallexport_session_' . $this->_import_id . '_'), ARRAY_A );

		return empty($session) ? array() : maybe_unserialize($session['option_value']);
	}

	/**
	 * get_session_data function.
	 *
	 * @access public
	 * @return array
	 */
	public function get_clear_session_data() 
	{
		$this->_data = $this->get_session_data();			
		$clear_data = array();
		foreach ($this->_data as $key => $value) {
			$ckey = sanitize_key( $key );
			$clear_data[ $ckey ] = maybe_unserialize( $value );			
		}

		return $clear_data;
	}

    /**
     * save_data function.
     *
     * @access public
     * @return void
     */
    public function save_data() 
    {
    	// Dirty if something changed - prevents saving nothing new
    	if ( $this->_dirty && $this->has_session() ) 
    	{
			$session_option        = '_wpallexport_session_' . $this->_import_id . '_';
			$session_expiry_option = '_wpallexport_session_expires_' . $this->_import_id . '_';			

			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session lookup on options table; cache bypass intentional to read fresh per-import session state
			$session = $wpdb->get_row( $wpdb->prepare("SELECT option_name, option_value FROM $wpdb->options WHERE option_name = %s", $session_option), ARRAY_A );

	    	if ( empty($session) )
	    	{
	    		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session write on options table with autoload=no; bypasses options API to avoid object-cache pollution for short-lived per-import keys
	    		$wpdb->query($wpdb->prepare("INSERT INTO `$wpdb->options` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'no')", $session_option, serialize($this->_data)));
	    		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session write on options table with autoload=no; bypasses options API to avoid object-cache pollution for short-lived per-import keys
	    		$wpdb->query($wpdb->prepare("INSERT INTO `$wpdb->options` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'no')", $session_expiry_option, $this->_session_expiration));
	    		// add_option( $session_option, $this->_data, '', 'no' );
		    	// add_option( $session_expiry_option, $this->_session_expiration, '', 'no' );
	    	} else {
		    	// update_option( $session_option, $this->_data );
		    	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session update on options table; bypasses options API to avoid object-cache pollution for short-lived per-import keys
		    	$wpdb->query($wpdb->prepare("UPDATE `$wpdb->options` SET `option_value` = %s WHERE `option_name` = %s", serialize($this->_data), $session_option));
	    	}	    						
	    }	    
    }    

    public function clean_session( $import_id = 'new' )
    {
		global $wpdb;

    	// Bail rather than fall back to 'new' the way generate_import_id()
    	// does. That default is a read there and a DELETE here: an id this
    	// method cannot use names no session, and treating it as 'new' would
    	// destroy the wizard session of whoever made the request. Callers pass
    	// the id straight from the request.
    	if ( ! self::is_usable_import_id( $import_id ) ) {
    		return;
    	}

    	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session cleanup on options table; bypasses options API to avoid stale autoload cache for short-lived per-import keys
    	$wpdb->query( $wpdb->prepare("DELETE FROM $wpdb->options WHERE option_name = %s", '_wpallexport_session_' . $import_id . '_') );
    	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- export-session cleanup on options table; bypasses options API to avoid stale autoload cache for short-lived per-import keys
    	$wpdb->query( $wpdb->prepare("DELETE FROM $wpdb->options WHERE option_name = %s", '_wpallexport_session_expires_' . $import_id . '_') );
    }
}