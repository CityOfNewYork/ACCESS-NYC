<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;


final Class XmlCsvExport
{
	public static $main_xml_tag = '';

	public static $node_xml_tag = '';

	/** @var  \Wpae\Csv\CsvWriter */
	private static $csvWriter;

	public static function export()
	{
		switch ( XmlExportEngine::$exportOptions['export_to'] )
		{
			case 'xml':						
				self::export_xml();
				break;

			case XmlExportEngine::EXPORT_TYPE_CSV:
				self::export_csv();								
				break;
			default:
				# code...
				break;
		}
	}

	public static function export_csv( $preview = false, $is_cron = false, $file_path = false, $exported_by_cron = 0 )
	{
		
		if ( XmlExportEngine::$exportOptions['delimiter'] == '\t' ) XmlExportEngine::$exportOptions['delimiter'] = "\t";

		ob_start();

		$stream = fopen("php://output", 'w');
		
		$headers 	= array();
		$woo 		= array();
		$woo_order  = array();
		$acfs 		= array();
		$articles 	= array();

		// [ Exporting requested data ]

		if ( XmlExportEngine::$is_user_export )  { // exporting WordPress users

			foreach ( XmlExportEngine::$exportQuery->results as $user ) {
                $articles[] = XmlExportUser::prepare_data($user, XmlExportEngine::$exportOptions ,false, $acfs, XmlExportEngine::$implode, $preview);
                $articles = apply_filters('wp_all_export_csv_rows', $articles, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);
                if (!$preview) do_action('pmxe_exported_post', $user->ID, XmlExportEngine::$exportRecord);
            }
		}
		elseif ( XmlExportEngine::$is_comment_export ) {  // exporting comments
			wp_all_export_refuse_pro_export();
		}
        elseif (XmlExportEngine::$is_custom_addon_export) {

            foreach (XmlExportEngine::$exportQuery->results as $record) {

                $articles[] = XmlExportCustomRecord::prepare_data($record, XmlExportEngine::$exportOptions, false, XmlExportEngine::$implode, $preview);
                $articles = apply_filters('wp_all_export_csv_rows', $articles, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);
                if (!$preview) do_action('pmxe_exported_post', $record->id, XmlExportEngine::$exportRecord);
            }
        }
		else  { // exporting custom post types

			$exportOptions = XmlExportEngine::$exportOptions;

			if($exportOptions['export_type'] != 'advanced' && in_array('shop_order', $exportOptions['cpt']) && PMXE_Plugin::hposEnabled()) {


				$exported = 0;
				if(is_object(XmlExportEngine::$exportRecord)) {
					$exported = XmlExportEngine::$exportRecord->exported;
				}

				$orders = XmlExportEngine::$exportQuery->getOrders($exported, $exportOptions['records_per_iteration']);

				foreach ($orders as $record) {

					if(!isset($record->ID)) {
						$recordId = $record->id;
					} else {
						$recordId = $record->ID;
					}
					$articles[] = XmlExportCpt::prepare_data($record, $exportOptions, false, $acfs, $woo, $woo_order, XmlExportEngine::$implode, $preview);
					$articles = apply_filters('wp_all_export_csv_rows', $articles, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);
					if (!$preview) do_action('pmxe_exported_post', $recordId, XmlExportEngine::$exportRecord);
				}

			} else {
				while ( XmlExportEngine::$exportQuery->have_posts() ) {
					XmlExportEngine::$exportQuery->the_post();
					$record     = get_post( get_the_ID() );
					$articles[] = XmlExportCpt::prepare_data( $record, XmlExportEngine::$exportOptions, false, $acfs, $woo, $woo_order, XmlExportEngine::$implode, $preview );
					$articles   = apply_filters( 'wp_all_export_csv_rows', $articles, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID );
					if ( ! $preview ) {
						do_action( 'pmxe_exported_post', $record->ID, XmlExportEngine::$exportRecord );
					}
				}
			}

			wp_reset_postdata();
        }
		// [ \Exporting requested data ]		

		// [ Prepare CSV headers ]
		if (XmlExportEngine::$exportOptions['ids']):

			foreach (XmlExportEngine::$exportOptions['ids'] as $ID => $value)
			{
				if ( empty(XmlExportEngine::$exportOptions['cc_name'][$ID]) or empty(XmlExportEngine::$exportOptions['cc_type'][$ID]) or ! is_numeric($ID) ) continue;

				self::prepare_csv_headers( $headers, $ID, $acfs );
			}

		endif;

		$headers = apply_filters( 'wp_all_export_csv_headers', $headers, XmlExportEngine::$exportID );

		if ($is_cron) {
			if ( ! $exported_by_cron ) {
				self::getCsvWriter()->writeCsv($stream, array_map(array('XmlCsvExport', '_get_valid_header_name'), $headers), XmlExportEngine::$exportOptions['delimiter']);
				apply_filters('wp_all_export_after_csv_line', $stream, XmlExportEngine::$exportID);
			}
			else {
				self::merge_headers( $file_path, $headers );
			}
		}
		else
		{
			if ($preview or empty(PMXE_Plugin::$session->file)) {
				self::getCsvWriter()->writeCsv($stream, array_map(array('XmlCsvExport', '_get_valid_header_name'), $headers), XmlExportEngine::$exportOptions['delimiter']);
				apply_filters('wp_all_export_after_csv_line', $stream, XmlExportEngine::$exportID);
			}
			else {
				self::merge_headers( PMXE_Plugin::$session->file, $headers );
			}
		}

		// [ \Prepare CSV headers ]				
        if (!empty($articles)) {
            foreach ($articles as $article) { if (empty($article)) continue;
                $line = array();
                foreach ($headers as $header) {
                    $line[$header] = (isset($article[$header])) ? $article[$header] : '';
                }
				self::getCsvWriter()->writeCsv($stream, $line, XmlExportEngine::$exportOptions['delimiter']);
                apply_filters('wp_all_export_after_csv_line', $stream, XmlExportEngine::$exportID);
            }
        }

		if ($preview) return ob_get_clean();

		return self::save_csv_to_file( $file_path, $is_cron, $exported_by_cron );

	}
	
	public static function export_xml( $preview = false, $is_cron = false, $file_path = false, $exported_by_cron = 0 )
	{
		if ( ! empty(XmlExportEngine::$exportOptions['xml_template_type']) && in_array(XmlExportEngine::$exportOptions['xml_template_type'], array('custom', 'XmlGoogleMerchants')) ) {
			wp_all_export_refuse_pro_export();
		}

		if ( XmlExportEngine::$exportOptions['delimiter'] == '\t' ) XmlExportEngine::$exportOptions['delimiter'] = "\t";

		require_once PMXE_ROOT_DIR . '/classes/XMLWriter.php';
		
		$woo 		= array();
		$woo_order  = array();
		$acfs 		= array();

		self::$main_xml_tag = apply_filters('wp_all_export_main_xml_tag', XmlExportEngine::$exportOptions['main_xml_tag'], XmlExportEngine::$exportID);
		self::$node_xml_tag = apply_filters('wp_all_export_record_xml_tag', XmlExportEngine::$exportOptions['record_xml_tag'], XmlExportEngine::$exportID);

		$xmlWriter = new PMXE_XMLWriter();

		$xmlWriter->openMemory();
		$xmlWriter->setIndent(true);
		$xmlWriter->setIndentString("\t");
		$xmlWriter->startDocument('1.0', XmlExportEngine::$exportOptions['encoding']);
		$xmlWriter->startElement(self::$main_xml_tag);								
		// add additional data after XML root element
		self::xml_header( $xmlWriter, $is_cron, $exported_by_cron );

		// [ Exporting requested data ]

		if ( XmlExportEngine::$is_user_export ) // exporting WordPress users
		{
			foreach ( XmlExportEngine::$exportQuery->results as $user ) :

				$is_export_record = apply_filters('wp_all_export_xml_rows', true, $user, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);		

				if ( ! $is_export_record ) continue;
				
				// add additional information before each node
				self::before_xml_node( $xmlWriter, $user->ID);				

				$xmlWriter->startElement(self::$node_xml_tag);

				XmlExportUser::prepare_data( $user, XmlExportEngine::$exportOptions, $xmlWriter, $acfs, XmlExportEngine::$implode, $preview );

				$xmlWriter->closeElement(); // end post

				// add additional information after each node			
				self::after_xml_node( $xmlWriter, $user->ID);													

				if ( ! $preview) do_action('pmxe_exported_post', $user->ID, XmlExportEngine::$exportRecord );

			endforeach;
			
		}
		else if ( XmlExportEngine::$exportOptions['export_type'] != 'advanced' && XmlExportEngine::$is_woo_order_export && PMXE_Plugin::hposEnabled() ) {
			add_filter( 'posts_where', 'wp_all_export_numbering_where', 15, 1 );


			$exported = 0;
			if ( is_object( XmlExportEngine::$exportRecord ) ) {
				$exported = XmlExportEngine::$exportRecord->exported;
			}
			$orders = XmlExportEngine::$exportQuery->getOrders( $exported, XmlExportEngine::$exportOptions['records_per_iteration'] );

			foreach ( $orders as $record ) {

				if ( ! isset( $record->ID ) ) {
					$recordId = $record->id;
				} else {
					$recordId = $record->ID;
				}

				// add additional information before each node
				self::before_xml_node( $xmlWriter, $record->id );
				$xmlWriter->startElement( self::$node_xml_tag );

				XmlExportCpt::prepare_data( $record, XmlExportEngine::$exportOptions, $xmlWriter, $acfs, $woo, $woo_order, XmlExportEngine::$implode, $preview );

				$xmlWriter->closeElement(); // end post

				// add additional information after each node
				self::after_xml_node( $xmlWriter, $record->id );

				if ( ! $preview ) {
					do_action( 'pmxe_exported_post', $recordId, XmlExportEngine::$exportRecord );
				}
			}
		} elseif (XmlExportEngine::$is_custom_addon_export) {

            foreach (XmlExportEngine::$exportQuery->results as $record) {

                $is_export_record = apply_filters('wp_all_export_xml_rows', true, $record, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);

                if (!$is_export_record) continue;

                // add additional information before each node
                self::before_xml_node($xmlWriter, $record->id);
                $xmlWriter->startElement(self::$node_xml_tag);

                XmlExportCustomRecord::prepare_data($record, XmlExportEngine::$exportOptions, $xmlWriter, XmlExportEngine::$implode, $preview);

                $xmlWriter->closeElement(); // end post

                // add additional information after each node
                self::after_xml_node($xmlWriter, $record->id);

                if (!$preview) {
                    do_action('pmxe_exported_post', $record->id, XmlExportEngine::$exportRecord);
                }
            }
        }
		elseif ( XmlExportEngine::$is_comment_export ) // exporting comments
		{
			wp_all_export_refuse_pro_export();
		}
		else {// exporting custom post types
			while ( XmlExportEngine::$exportQuery->have_posts() ) {
                XmlExportEngine::$exportQuery->the_post();
                $record = get_post(get_the_ID());

                $is_export_record = apply_filters('wp_all_export_xml_rows', true, $record, XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);

                if (!$is_export_record) continue;

                // add additional information before each node
                self::before_xml_node($xmlWriter, $record->ID);
                $xmlWriter->startElement(self::$node_xml_tag);
                XmlExportCpt::prepare_data($record, XmlExportEngine::$exportOptions, $xmlWriter, $acfs, $woo, $woo_order, XmlExportEngine::$implode, $preview);
                $xmlWriter->closeElement(); // end post

                // add additional information after each node
                self::after_xml_node($xmlWriter, $record->ID);

                if (!$preview) do_action('pmxe_exported_post', $record->ID, XmlExportEngine::$exportRecord);
            }
			wp_reset_postdata();		
		}
		// [ \Exporting requested data ]

		$xmlWriter->closeElement(); // close root XML element		

		if ($preview) {
			return $xmlWriter->wpae_flush();
		}

		return self::save_xml_to_file( $xmlWriter, $file_path, $is_cron, $exported_by_cron );
			
	}

	// [ XML Export Helpers ]
	private static function xml_header($xmlWriter, $is_cron, $exported_by_cron)
	{		
		if ($is_cron) {
			if ( ! $exported_by_cron ) {

				$additional_data = apply_filters('wp_all_export_additional_data', array(), XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);

				if ( ! empty($additional_data)) {
					foreach ($additional_data as $key => $value) {
                        self::addElement($xmlWriter, $key, $value);
					}
				}
			}					
		}
		else
		{

			if ( empty(PMXE_Plugin::$session->file) ){

				$additional_data = apply_filters('wp_all_export_additional_data', array(), XmlExportEngine::$exportOptions, XmlExportEngine::$exportID);

				if ( ! empty($additional_data)) {
					foreach ($additional_data as $key => $value) {
                        self::addElement($xmlWriter, $key, $value);
					}
				}
			}
		}
	}

	private static function before_xml_node( $xmlWriter, $pid )
	{
		$add_before_node = apply_filters('wp_all_export_add_before_node', array(), XmlExportEngine::$exportOptions, XmlExportEngine::$exportID, $pid);

		if ( ! empty($add_before_node)) {
			foreach ($add_before_node as $key => $value) {
                self::addElement($xmlWriter, $key, $value);
			}
		}
	}

	private static function after_xml_node( $xmlWriter, $pid )
	{
		$add_after_node = apply_filters('wp_all_export_add_after_node', array(), XmlExportEngine::$exportOptions, XmlExportEngine::$exportID, $pid);

		if ( ! empty($add_after_node)) {
			foreach ($add_after_node as $key => $value) {
                self::addElement($xmlWriter, $key, $value);
			}
		}
	}

	private static function save_xml_to_file( $xmlWriter, $file_path, $is_cron, $exported_by_cron )
	{
		if ($is_cron)
		{
			$xml_header = apply_filters('wp_all_export_xml_header', '<?xml version="1.0" encoding="UTF-8"?>', XmlExportEngine::$exportID);

			$xml = str_replace('<?xml version="1.0" encoding="UTF-8"?>', $xml_header, $xmlWriter->wpae_flush());

			if ( ! $exported_by_cron ) {
				$xml = substr($xml, 0, (strlen(self::$main_xml_tag) + 4) * (-1));

				// The BOM will help some programs like Microsoft Excel read your export file if it includes non-English characters.
				if (XmlExportEngine::$exportOptions['include_bom']) {
					file_put_contents($file_path, chr(0xEF).chr(0xBB).chr(0xBF).$xml);
				}
				else {
					file_put_contents($file_path, $xml);
				}			
			}
			else {
				$xml = substr(substr($xml, 41 + strlen(self::$main_xml_tag)), 0, (strlen(self::$main_xml_tag) + 4) * (-1));
				file_put_contents($file_path, $xml, FILE_APPEND);
			}
			
			return $file_path;	
			
		}
		else {

			if ( empty(PMXE_Plugin::$session->file) ){

				// generate export file name
				$export_file = wp_all_export_generate_export_file( XmlExportEngine::$exportID );			

				$xml_header = apply_filters('wp_all_export_xml_header', '<?xml version="1.0" encoding="UTF-8"?>', XmlExportEngine::$exportID);

				$xml = str_replace('<?xml version="1.0" encoding="UTF-8"?>', $xml_header, $xmlWriter->wpae_flush());

				$xml = substr($xml, 0, (strlen(self::$main_xml_tag) + 4) * (-1));
				
				// The BOM will help some programs like Microsoft Excel read your export file if it includes non-English characters.
				if (XmlExportEngine::$exportOptions['include_bom']) {
					file_put_contents($export_file, chr(0xEF).chr(0xBB).chr(0xBF).$xml);
				}
				else {
					file_put_contents($export_file, $xml);
				}						

				PMXE_Plugin::$session->set('file', $export_file);
				PMXE_Plugin::$session->save_data();

			}	
			else {
				$xml = substr(substr($xmlWriter->wpae_flush(), 41 + strlen(self::$main_xml_tag)), 0, (strlen(self::$main_xml_tag) + 4) * (-1));
				
				file_put_contents(PMXE_Plugin::$session->file, $xml, FILE_APPEND);
			}

			return true;

		}
	}
	// [ \XML Export Helpers ]

	// [ CSV Export Helpers ]
	public static function prepare_csv_headers( & $headers, $ID, &$acfs )
	{									
		$element_name = ( ! empty(XmlExportEngine::$exportOptions['cc_name'][$ID]) ) ? XmlExportEngine::$exportOptions['cc_name'][$ID] : 'untitled_' . $ID;
        $element_name = apply_filters('wp_all_export_field_name', wp_all_export_parse_field_name($element_name, wp_all_export_field_name_data_names(XmlExportEngine::$exportOptions, $ID)), XmlExportEngine::$exportID);

		if ( strpos(XmlExportEngine::$exportOptions['cc_label'][$ID], "item_data__") !== false ) {
			XmlExportEngine::$woo_order_export->get_element_header( $headers, XmlExportEngine::$exportOptions, $ID );
			return;
		}	
		
		switch (XmlExportEngine::$exportOptions['cc_type'][$ID]) 
		{					
			case 'woo':
			    if(XmlExportEngine::$woo_export) {
                    XmlExportEngine::$woo_export->get_element_header($headers, XmlExportEngine::$exportOptions, $ID);
                }
				break;

			case 'woo_order':
			    if(XmlExportEngine::$woo_order_export) {
                    XmlExportEngine::$woo_order_export->get_element_header($headers, XmlExportEngine::$exportOptions, $ID);
                }
				break;

			case 'acf':
				if ( ! empty($acfs) ) {
					$single_acf_field = array_shift($acfs);								

					if ( is_array($single_acf_field)) {
						foreach ($single_acf_field as $acf_header) {
							if ( ! in_array($acf_header, $headers)) $headers[] = $acf_header;
						}
					}
					else {
						if ( ! in_array($single_acf_field, $headers)) $headers[] = $single_acf_field;
					}
				}
				break;
			
			default:

			    // For ID columns make first element in lowercase for Excel export
				if ($element_name == 'ID' && ! $ID && isset(XmlExportEngine::$exportOptions['export_to_sheet']) && XmlExportEngine::$exportOptions['export_to_sheet'] != 'csv'){
                    $element_name = 'id';
                }

				if ( ! in_array($element_name, $headers)) {
					$headers[] = $element_name;
				}
				else {
					$is_added = false;
					$i = 0;
					do {
						$new_element_name = $element_name . '_' . md5($i);

						if ( ! in_array($new_element_name, $headers) ) {
							$headers[] = $new_element_name;
							$is_added = true;
						}

						$i++;
					}
					while ( ! $is_added );						
				}

//				if ( XmlExportEngine::$exportOptions['cc_label'][$ID] == 'product_type' and ! in_array('parent_id', $headers)) {
//					$headers[] = 'parent_id';
//				}

				break;
		}

		$field_type = XmlExportEngine::$exportOptions['cc_type'][$ID];
		$addons = XmlExportEngine::get_addons();

		if (in_array($field_type, $addons)) {
			$ccOptions = XmlExportEngine::$exportOptions['cc_options'][$ID];
			$fieldOptions = maybe_unserialize($ccOptions);

			$headers = apply_filters(
				"pmxe_{$field_type}_addon_get_headers",
				$headers,
				$fieldOptions,
				XmlExportEngine::$exportOptions,
				$ID,
				$element_name
			);
		}
	}

	public static function _get_valid_header_name( $element_name )
	{		
		$element_name_parts = explode("_", $element_name);				
				
		$elementIndex = array_pop($element_name_parts);
		
		if (wp_all_export_isValidMd5($elementIndex)) {
			$element_name_in_file = str_replace("_" . $elementIndex, "", $element_name);
		}										
		else {
			$element_name_in_file = $element_name;
		}

		$element_name_in_file = XmlExportEngine::sanitizeFieldName($element_name_in_file);
		
		return $element_name_in_file;
	}


		// Add missing ACF headers
	public static function merge_headers( $file, &$headers )
	{				

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
		$in  = fopen($file, 'r');			

		$clear_old_headers = fgetcsv($in, 0, XmlExportEngine::$exportOptions['delimiter'], '"', \Wpae\Csv\CsvWriter::escapeFor());		

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
		fclose($in);		

		$old_headers = array();
		$sanitized_headers = array();
        $urldecoded_sanitized_headers = array();

        foreach($headers as $header) {
            $sanitizedHeaderValue = str_replace("'", "", str_replace('"', "", str_replace(chr(0xEF) . chr(0xBB) . chr(0xBF), "", $header)));
            $sanitized_headers[] = $sanitizedHeaderValue;
            $urldecoded_sanitized_headers[] = urldecode($sanitizedHeaderValue);

        }
		foreach ($clear_old_headers as $i => $header) {
			$header = str_replace("'", "", str_replace('"', "", str_replace(chr(0xEF).chr(0xBB).chr(0xBF), "", $header)));

			if ( ! in_array($header, $old_headers)) {
				$old_headers[] = $header;
			}
			else {
				$is_added = false;
				$i = 0;
				do {
					$new_element_name = $header . '_' . md5($i);

					if ( ! in_array($new_element_name, $old_headers) ) {
						$old_headers[] = str_replace("'", "", str_replace('"', "", str_replace(chr(0xEF).chr(0xBB).chr(0xBF), "", $new_element_name)));
						$is_added = true;
					}

					$i++;
				}
				while ( ! $is_added );						
			}
		}

		$is_update_headers = false;

		foreach ($sanitized_headers as $header) {
			if ( ! in_array(XmlExportEngine::sanitizeFieldName($header), $old_headers)) {
				$is_update_headers = true;
				break;
			}
		}

		foreach ($old_headers as $old_header) {
			if ( ! in_array(XmlExportEngine::sanitizeFieldName($old_header), $urldecoded_sanitized_headers)) {
				$is_update_headers = true;
				break;
			}
		}

		if ($is_update_headers) {
            $tmp_headers = $headers;
            $headers = $old_headers;
            foreach ($tmp_headers as $theader){
                if (!in_array(XmlExportEngine::sanitizeFieldName($theader), $headers)) $headers[] = $theader;
            }
			$tmp_file = str_replace(basename($file), 'iteration_' . basename($file), $file);
			copy($file, $tmp_file);
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
			$in  = fopen($tmp_file, 'r');
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
			$out = fopen($file, 'w');
			$headers = apply_filters('wp_all_export_csv_headers', $headers, XmlExportEngine::$exportID);

			if ( XmlExportEngine::$exportOptions['include_bom'] ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
                fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));
				self::getCsvWriter()->writeCsv($out, array_map(array('XmlCsvExport', '_get_valid_header_name'), $headers), XmlExportEngine::$exportOptions['delimiter']);
			}
			else {
				self::getCsvWriter()->writeCsv($out, array_map(array('XmlCsvExport', '_get_valid_header_name'), $headers), XmlExportEngine::$exportOptions['delimiter']);
			}						

			apply_filters('wp_all_export_after_csv_line', $out, XmlExportEngine::$exportID);

			$exclude_old_headers = fgetcsv($in, 0, XmlExportEngine::$exportOptions['delimiter'], '"', \Wpae\Csv\CsvWriter::escapeFor());

			if (is_resource($in)) {
				while ( ! feof($in) ) {
				    $data = fgetcsv($in, 0, XmlExportEngine::$exportOptions['delimiter'], '"', \Wpae\Csv\CsvWriter::escapeFor());
					if ( empty($data) ) continue;

					// Handle CSV parsing issues by ensuring proper column count
					$data_values = array_values($data);
					$data_count = count($data_values);
					$headers_count = count($old_headers);

					if ($data_count < $headers_count) {
						// Add empty values for missing columns
						$difference = $headers_count - $data_count;
						for ($i = 0; $i < $difference; $i++) {
							$data_values[] = "";
						}
					} elseif ($data_count > $headers_count) {
						// Handle case where CSV parsing created too many columns due to unescaped delimiters
						// Try to reconstruct the original data by joining excess columns
						$excess_count = $data_count - $headers_count;
						if ($excess_count > 0) {
							// Take the expected number of columns minus 1, then join the rest
							$fixed_data = array_slice($data_values, 0, $headers_count - 1);
							$remaining_data = array_slice($data_values, $headers_count - 1);
							$fixed_data[] = implode(XmlExportEngine::$exportOptions['delimiter'], $remaining_data);
							$data_values = $fixed_data;
						}
					}

				    $data_assoc = array_combine($old_headers, $data_values);

				    $line = array();
					foreach ($headers as $header) {
						$value = ( isset($data_assoc[$header]) ) ? $data_assoc[$header] : '';
						// Only sanitize when reconstructing from corrupted CSV data
						$line[$header] = self::sanitizeCorruptedCsvData($value);
					}
					self::getCsvWriter()->writeCsv($out, $line, XmlExportEngine::$exportOptions['delimiter']);
					apply_filters('wp_all_export_after_csv_line', $out, XmlExportEngine::$exportID);
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
				fclose($in);
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
			fclose($out);
			wp_delete_file($tmp_file);
		}								
	}

	private static function save_csv_to_file( $file_path, $is_cron, $exported_by_cron )
	{
		if ($is_cron) {
			if ( ! $exported_by_cron ) {
				// The BOM will help some programs like Microsoft Excel read your export file if it includes non-English characters.					
				if (XmlExportEngine::$exportOptions['include_bom']) {
					file_put_contents($file_path, chr(0xEF).chr(0xBB).chr(0xBF).ob_get_clean());
				}
				else {
					file_put_contents($file_path, ob_get_clean());
				}			
			}
			else {
				file_put_contents($file_path, ob_get_clean(), FILE_APPEND);
			}

			return $file_path;

		}
		else
		{						
			if ( empty(PMXE_Plugin::$session->file) ){		

				// generate export file name
				$export_file = wp_all_export_generate_export_file( XmlExportEngine::$exportID );			

				// The BOM will help some programs like Microsoft Excel read your export file if it includes non-English characters.					
				if (XmlExportEngine::$exportOptions['include_bom']) {
					file_put_contents($export_file, chr(0xEF).chr(0xBB).chr(0xBF).ob_get_clean());
				}
				else {
					file_put_contents($export_file, ob_get_clean());
				}

				PMXE_Plugin::$session->set('file', $export_file);
				PMXE_Plugin::$session->save_data();

			}	
			else {
				file_put_contents(PMXE_Plugin::$session->file, ob_get_clean(), FILE_APPEND);
			}

			return true;
		}
	}
    // [ \CSV Export Helpers ]

    public static function auto_generate_export_fields($post, $errors = false)
    {
        $errors or $errors = new WP_Error();

        remove_all_filters("wp_all_export_init_fields", 10);
        remove_all_filters("wp_all_export_default_fields", 10);
        remove_all_filters("wp_all_export_other_fields", 10);
        remove_all_filters("wp_all_export_available_sections", 10);
        remove_all_filters("wp_all_export_available_data", 10);

        $engine = new XmlExportEngine($post, $errors);
        $engine->init_additional_data();

        $auto_generate = array(
            'ids' => array(),
            'cc_label' => array(),
            'cc_php' => array(),
            'cc_code' => array(),
            'cc_sql' => array(),
            'cc_type' => array(),
            'cc_options' => array(),
            'cc_value' => array(),
            'cc_name' => array()
        );

        $available_data = $engine->init_available_data();

        $available_sections = apply_filters("wp_all_export_available_sections", $engine->get('available_sections'));

        foreach ($available_sections as $slug => $section) {
            if (!empty($section['content']) and !empty($available_data[$section['content']])) {
                foreach ($available_data[$section['content']] as $field) {
                    if(is_string($post['cpt'])) {
                        $post['cpt'] = [$post['cpt']];
                    }
                    if (is_array($field) and (isset($field['auto']) or (!in_array('product', $post['cpt']) || !\class_exists('WooCommerce')))) {
                        $auto_generate['ids'][] = 1;
                        $auto_generate['cc_label'][] = is_array($field) ? $field['label'] : $field;
                        $auto_generate['cc_php'][] = 0;
                        $auto_generate['cc_code'][] = '';
                        $auto_generate['cc_sql'][] = '';
                        $auto_generate['cc_settings'][] = '';
                        $auto_generate['cc_type'][] = is_array($field) ? $field['type'] : $slug;
                        $auto_generate['cc_options'][] = '';
                        $auto_generate['cc_value'][] = is_array($field) ? $field['label'] : $field;
                        $auto_generate['cc_name'][] = is_array($field) ? $field['name'] : $field;
                    }
                }
            }
            if (!empty($section['additional'])) {
                foreach ($section['additional'] as $sub_slug => $sub_section) {
                    foreach ($sub_section['meta'] as $field) {
                        $field_options = (in_array($sub_slug, array('images', 'attachments'))) ? esc_attr('{"is_export_featured":true,"is_export_attached":true,"image_separator":"|"}') : '0';
                        $field_name = '';
                        switch ($sub_slug) {
                            case 'images':
                                $field_name = 'Image ' . $field['name'];
                                break;
                            case 'attachments':
                                $field_name = 'Attachment ' . $field['name'];
                                break;
                            default:
                                $field_name = is_array($field) ? $field['name'] : $field;
                                break;
                        }

                        if (is_array($field) and isset($field['auto'])) {
                            $auto_generate['ids'][] = 1;
                            $auto_generate['cc_label'][] = is_array($field) ? $field['label'] : $field;
                            $auto_generate['cc_php'][] = 0;
                            $auto_generate['cc_code'][] = '';
                            $auto_generate['cc_sql'][] = '';
                            $auto_generate['cc_settings'][] = '';
                            $auto_generate['cc_type'][] = is_array($field) ? $field['type'] : $sub_slug;
                            $auto_generate['cc_options'][] = $field_options;
                            $auto_generate['cc_value'][] = is_array($field) ? $field['label'] : $field;
                            $auto_generate['cc_name'][] = $field_name;
                        }
                    }
                }
            }
        }

        if (
            (
                XmlExportEngine::get_addons_service()->isWooCommerceAddonActive() ||
            XmlExportEngine::get_addons_service()->isWooCommerceOrderAddonActive()
            )
            && XmlExportEngine::$woo_order_export && XmlExportWooCommerceOrder::$is_active) {

            foreach (XmlExportWooCommerceOrder::$order_sections as $slug => $section) {
                if (!empty($section['meta'])) {
                    foreach ($section['meta'] as $cur_meta_key => $field) {
                        $auto_generate['ids'][] = 1;
                        $auto_generate['cc_label'][] = is_array($field) ? $field['label'] : $cur_meta_key;
                        $auto_generate['cc_php'][] = 0;
                        $auto_generate['cc_code'][] = '';
                        $auto_generate['cc_sql'][] = '';
                        $auto_generate['cc_settings'][] = '';
                        $auto_generate['cc_type'][] = is_array($field) ? $field['type'] : 'woo_order';
                        $auto_generate['cc_options'][] = is_array($field) ? $field['options'] : $slug;
                        $auto_generate['cc_value'][] = is_array($field) ? $field['label'] : $cur_meta_key;
                        $auto_generate['cc_name'][] = is_array($field) ? $field['name'] : $field;
                    }
                }
            }
        }

        if (XmlExportEngine::get_addons_service()->isAcfAddonActive() && !XmlExportEngine::$is_comment_export) XmlExportEngine::$acf_export->auto_generate_export_fields($auto_generate);

        if(XmlExportEngine::$is_custom_addon_export) {

            $auto_generate = [];

            $addon = GF_Export_Add_On::get_instance();
            $addon->run();
            $available_data = $addon->add_on->init_available_data([]);

            foreach($available_data as $section) {
                foreach($section as $field) {
                    if($field['auto']) {
                        $auto_generate['ids'][] = 1;
                        $auto_generate['cc_label'][] = $field['label'];
                        $auto_generate['cc_php'][] = 0;
                        $auto_generate['cc_code'][] = '';
                        $auto_generate['cc_sql'][] = '';
                        $auto_generate['cc_settings'][] = '';
                        $auto_generate['cc_type'][] = $field['type'];
                        $auto_generate['cc_value'][] = $field['label'];
                        $auto_generate['cc_name'][] = $field['name'];
                    }
                }
            }

        }

        return $auto_generate;
    }


    /**
     * @param $xmlWriter
     * @param $key
     * @param $value
     */
    private static function addElement($xmlWriter, $key, $value)
    {
        $xmlWriter->startElement(preg_replace('/[^a-z0-9_-]/i', '', $key));
        $xmlWriter->writeData($value, preg_replace('/[^a-z0-9_-]/i', '', $key));
        $xmlWriter->closeElement();
    }

	/**
	 * @return \Wpae\Csv\CsvWriter
	 */
	public static function getCsvWriter()
	{
		if(is_null(self::$csvWriter)) {

			$csvStrategy = apply_filters('wp_all_export_csv_strategy', \Wpae\Csv\CsvWriter::CSV_STRATEGY_DEFAULT);
			$useRcfCompliantLineEndings = apply_filters('wp_all_export_use_csv_compliant_line_endings', false);

			if($useRcfCompliantLineEndings) {
				\Wpae\Csv\CsvRfcUtils::setDefaultWriteEol(\Wpae\Csv\CsvRfcUtils::EOL_WRITE_RFC);
			}

			self::$csvWriter = new \Wpae\Csv\CsvWriter($csvStrategy);
		}

		return self::$csvWriter;
	}

	private static function isNotProductExport($cpt) {

		if(is_array($cpt)) {
			return !in_array('product', $cpt);
		} else {
			return 'product' !== $cpt;
		}
	}

	/**
	 * Sanitize corrupted CSV data during merge operations only
	 * This is specifically for handling data that was already corrupted in existing CSV files
	 *
	 * @param mixed $value The value to sanitize
	 * @return mixed The sanitized value
	 */
	private static function sanitizeCorruptedCsvData($value) {
		// Only process strings
		if (!is_string($value)) {
			return $value;
		}

		// Don't modify empty values
		if (empty($value)) {
			return $value;
		}

		// Allow filtering to disable or customize sanitization
		$sanitize = apply_filters('wp_all_export_sanitize_csv_data', true, $value);
		if (!$sanitize) {
			return $value;
		}

		// Skip sanitization for serialized data or JSON to avoid breaking structured data
		if (is_serialized($value) || self::isJson($value)) {
			return $value;
		}

		// Skip sanitization for ACF field data patterns to avoid breaking addon compatibility
		if (self::looksLikeAcfData($value)) {
			return $value;
		}

		// Only apply minimal sanitization to fix the specific issues that caused array_combine() errors:
		// 1. Normalize line endings that break CSV row parsing
		// 2. Don't modify the content otherwise - let the CSV writer handle proper escaping

		// Convert Windows/Mac line endings to Unix, but preserve the newlines
		$value = str_replace(["\r\n", "\r"], "\n", $value);

		// Allow custom sanitization
		return apply_filters('wp_all_export_csv_sanitized_value', $value);
	}

	/**
	 * Check if a string is valid JSON
	 *
	 * @param string $string
	 * @return bool
	 */
	private static function isJson($string) {
		if (!is_string($string)) {
			return false;
		}
		json_decode($string);
		return (json_last_error() == JSON_ERROR_NONE);
	}

	/**
	 * Check if a string looks like ACF field data that shouldn't be sanitized
	 *
	 * @param string $value
	 * @return bool
	 */
	private static function looksLikeAcfData($value) {
		if (!is_string($value) || strlen($value) < 10) {
			return false;
		}

		// Check for common ACF field patterns
		$acf_patterns = [
			'field_',           // ACF field keys
			'acf-field',        // ACF field references
			'a:',               // Serialized array start
			's:',               // Serialized string start
			'O:',               // Serialized object start
		];

		foreach ($acf_patterns as $pattern) {
			if (strpos($value, $pattern) === 0) {
				return true;
			}
		}

		return false;
	}
}
