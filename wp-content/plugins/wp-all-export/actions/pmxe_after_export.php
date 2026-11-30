<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;


function pmxe_prepend($string, $orig_filename) {
	$context = stream_context_create();
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
	$orig_file = fopen($orig_filename, 'r', 1, $context);

	$temp_filename = tempnam(sys_get_temp_dir(), 'php_prepend_');
	file_put_contents($temp_filename, $string);
	file_put_contents($temp_filename, $orig_file, FILE_APPEND);

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
	fclose($orig_file);
	wp_delete_file($orig_filename);
	// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- export plugin manipulates its own temp files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
	rename($temp_filename, $orig_filename);
}

function pmxe_after_export_csv_delimiter($export) {
	$delimiter = empty($export->options['delimiter']) ? ',' : $export->options['delimiter'];

	return '\t' === $delimiter ? "\t" : $delimiter;
}

/**
 * Returns the raw bytes of the next CSV record, so rewrites copy records exactly as the writer produced them.
 */
function pmxe_after_export_next_csv_record($handle, $delimiter) {
	$start = ftell($handle);
	if (false === fgetcsv($handle, 0, $delimiter, '"', \Wpae\Csv\CsvWriter::escapeFor())) {
		return false;
	}
	$end = ftell($handle);
	fseek($handle, $start);
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
	return fread($handle, $end - $start);
}

function pmxe_pmxe_after_export($export_id, $export)
{
	if ( ! empty(PMXE_Plugin::$session) and PMXE_Plugin::$session->has_session() )
	{
		PMXE_Plugin::$session->set('file', '');
		PMXE_Plugin::$session->save_data();
	}

	if ( ! $export->isEmpty())
    {

        $export->set(
            array(
                'registered_on' => current_time( 'mysql', 1 ),
            )
        )->save();

		$splitSize = $export->options['split_large_exports_count'];

		$exportOptions = $export->options;
		// remove previously genereted chunks
		if ( ! empty($exportOptions['split_files_list']) and ! $export->options['creata_a_new_export_file'] )
		{
			foreach ($exportOptions['split_files_list'] as $file) {
				wp_delete_file($file);
			}
		}

		$is_secure_import = PMXE_Plugin::getInstance()->getOption('secure');

		if ( ! $is_secure_import)
		{
			$filepath = get_attached_file($export->attch_id);
		}
		else
		{
			$filepath = wp_all_export_get_absolute_path($export->options['filepath']);
		}

		//TODO: Look into what is happening with this variable and what it is used for
		$is_export_csv_headers = apply_filters('wp_all_export_is_csv_headers_enabled', true, $export->id);

        if ( isset($export->options['include_header_row']) ) {
            $is_export_csv_headers = $export->options['include_header_row'];
        }

		$removeHeaders = false;
		$headerRowRemoved = false;
		$delimiter = pmxe_after_export_csv_delimiter($export);

		$removeHeaders = apply_filters('wp_all_export_remove_csv_headers', $removeHeaders, $export->id);

        // Remove headers row from CSV file
        if ( (empty($is_export_csv_headers) && @file_exists($filepath) && $export->options['export_to'] == 'csv' && $export->options['export_to_sheet'] == 'csv') || $removeHeaders){

            $tmp_file = str_replace(basename($filepath), 'iteration_' . basename($filepath), $filepath);
            copy($filepath, $tmp_file);
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
            $in  = fopen($tmp_file, 'r');
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
            $out = fopen($filepath, 'w');

            if (is_resource($in)) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
                if (fread($in, 3) !== chr(0xEF).chr(0xBB).chr(0xBF)) {
                    rewind($in);
                }
                // The header record may span lines, so let the CSV parser find where it ends and copy the rest untouched.
                fgetcsv($in, 0, $delimiter, '"', \Wpae\Csv\CsvWriter::escapeFor());
                if ( ! empty($export->options['include_bom']) && ftell($in) < filesize($tmp_file)) {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
                    fwrite($out, chr(0xEF).chr(0xBB).chr(0xBF));
                }
                stream_copy_to_stream($in, $out);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
                fclose($in);
                $headerRowRemoved = true;
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
            fclose($out);
            wp_delete_file($tmp_file);
        }

		$preCsvHeaders = false;
		$preCsvHeaders = apply_filters('wp_all_export_pre_csv_headers', $preCsvHeaders, $export->id);

		if($preCsvHeaders) {
			pmxe_prepend($preCsvHeaders."\n", $filepath);
		}

		// Split large exports into chunks
		if ( $export->options['split_large_exports'] and $splitSize < $export->exported )
		{

			$exportOptions['split_files_list'] = array();

			if ( @file_exists($filepath) )
			{

				switch ($export->options['export_to'])
				{
					case 'xml':

                        $main_xml_tag = apply_filters('wp_all_export_main_xml_tag', $export->options['main_xml_tag'], $export->id);
                        $record_xml_tag = apply_filters('wp_all_export_record_xml_tag', $export->options['record_xml_tag'], $export->id);
                        $xml_header = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>" . "\n" . "<".$main_xml_tag.">";
                        $xml_footer = "</".$main_xml_tag.">";


						$records_count = 0;
						$chunk_records_count = 0;
						$fileCount = 1;

						$feed = $xml_header;

						$file = new PMXE_Chunk($filepath, array('element' => $record_xml_tag, 'encoding' => 'UTF-8'));
						// loop through the file until all lines are read
						while ($xml = $file->read()) {

							if ( ! empty($xml) )
							{
								$records_count++;
								$chunk_records_count++;
								$feed .= $xml;
							}

							if ( $chunk_records_count == $splitSize or $records_count == $export->exported ){
								$feed .= "\n".$xml_footer;
								$outputFile = str_replace(basename($filepath), str_replace('.xml', '', basename($filepath)) . '-' . $fileCount++ . '.xml', $filepath);
								file_put_contents($outputFile, $feed);
								if ( ! in_array($outputFile, $exportOptions['split_files_list']))
									$exportOptions['split_files_list'][] = $outputFile;
								$chunk_records_count = 0;
								$feed = $xml_header;
							}
						}
					


						break;
					case 'csv':
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						$in = fopen($filepath, 'r');

						$rowCount  = 0;
						$fileCount = 1;
						$headers = $headerRowRemoved ? false : pmxe_after_export_next_csv_record($in, $delimiter);
						while (!feof($in)) {
						    $data = pmxe_after_export_next_csv_record($in, $delimiter);
						    if (false === $data) continue;
						    if (($rowCount % $splitSize) == 0) {
						        if ($rowCount > 0) {
						            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						            fclose($out);
						        }
						        $outputFile = str_replace(basename($filepath), str_replace('.csv', '', basename($filepath)) . '-' . $fileCount++ . '.csv', $filepath);
						        if ( ! in_array($outputFile, $exportOptions['split_files_list']))
						        	$exportOptions['split_files_list'][] = $outputFile;

						        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						        $out = fopen($outputFile, 'w');
						    }
						    if ($headers && ($rowCount % $splitSize) == 0) {
						        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						        fwrite($out, $headers);
						    }
						    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						    fwrite($out, $data);
						    $rowCount++;
						}
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						fclose($in);
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- export plugin reads/writes its own files in uploads dir, WP_Filesystem not viable for streamed CSV/XML output
						fclose($out);

						break;

					default:

						break;
				}

				$export->set(array('options' => $exportOptions))->save();
			}
		}

		// make a temporary copy of current file
		if ( empty($export->parent_id) and @file_exists($filepath) and @copy($filepath, str_replace(basename($filepath), '', $filepath) . 'current-' . basename($filepath)))
		{
			$exportOptions = $export->options;
			$exportOptions['current_filepath'] = str_replace(basename($filepath), '', $filepath) . 'current-' . basename($filepath);
			$export->set(array('options' => $exportOptions))->save();
		}

		$generateBundle = apply_filters('wp_all_export_generate_bundle', true);

		if($generateBundle) {

			// genereta export bundle
			$export->generate_bundle();

			if ( ! empty($export->parent_id) )
			{
				$parent_export = new PMXE_Export_Record();
				$parent_export->getById($export->parent_id);
				if ( ! $parent_export->isEmpty() )
				{
					$parent_export->generate_bundle(true);
				}
			}
		}

		// clean session
		if ( ! empty(PMXE_Plugin::$session) and PMXE_Plugin::$session->has_session() )
		{
			PMXE_Plugin::$session->clean_session( $export->id );
		}
	}
}