<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;
if ( ! function_exists('wp_all_export_bound_placeholder')) {

	function wp_all_export_bound_placeholder($index) {
		return '__WPAE_BOUND_' . (int) $index . '__';
	}
}

if ( ! function_exists('wp_all_export_bind_eval_values')) {

	// Placeholders become reads of $wpae_bound[n], so values are never pasted into evaluated source,
	// except an unquoted value that is a plain literal and so cannot carry code.
	function wp_all_export_bind_eval_values($code, $values = array()) {

		$pattern = '/__WPAE_BOUND_(\d+)__/';

		if ( ! preg_match($pattern, $code)) {
			return $code;
		}

		$read = function ($index) {
			return '$wpae_bound[' . (int) $index . ']';
		};

		if ( ! function_exists('token_get_all')) {
			return preg_replace_callback($pattern, function ($m) use ($read) {
				return $read($m[1]);
			}, $code);
		}

		$tokens = token_get_all('<?php ' . $code);
		array_shift($tokens);

		$out = '';
		$in_nowdoc = false;

		foreach ($tokens as $token) {

			if ( ! is_array($token)) {
				$out .= $token;
				continue;
			}

			list($id, $text) = $token;

			if ($id === T_START_HEREDOC) {
				$in_nowdoc = strpos($text, "'") !== false;
			} elseif ($id === T_END_HEREDOC) {
				$in_nowdoc = false;
			}

			if ($id === T_STRING && preg_match('/^__WPAE_BOUND_(\d+)__$/', $text, $m)) {
				$index = (int) $m[1];
				if (array_key_exists($index, $values) && wp_all_export_is_plain_literal($values[$index])) {
					$out .= (string) $values[$index];
				} else {
					$out .= 'wp_all_export_bound_literal(' . $read($index) . ')';
				}
			} elseif ($id === T_CONSTANT_ENCAPSED_STRING && preg_match($pattern, $text)) {
				$out .= wp_all_export_split_bound_literal($text, $pattern, $read);
			} elseif ($id === T_ENCAPSED_AND_WHITESPACE && ! $in_nowdoc) {
				$out .= preg_replace_callback($pattern, function ($m) use ($read) {
					return '{' . $read($m[1]) . '}';
				}, $text);
			} else {
				$out .= $text;
			}
		}

		return $out;
	}
}

if ( ! function_exists('wp_all_export_split_bound_literal')) {

	function wp_all_export_split_bound_literal($literal, $pattern, $read) {

		$quote = $literal[0];

		if ($quote !== "'" && $quote !== '"') {
			return $literal;
		}

		$parts = preg_split($pattern, substr($literal, 1, -1), -1, PREG_SPLIT_DELIM_CAPTURE);
		$pieces = array();

		foreach ($parts as $i => $part) {
			if ($i % 2) {
				$pieces[] = $read($part);
				continue;
			}
			// A lone trailing backslash would escape the closing quote we add.
			if (strspn(strrev($part), '\\') % 2) {
				$part .= '\\';
			}
			$pieces[] = $quote . $part . $quote;
		}

		return '(' . implode(' . ', $pieces) . ')';
	}
}

if ( ! function_exists('wp_all_export_bound_literal')) {

	// An unquoted placeholder used to paste the value in as PHP source, so give it the value that literal had, without running it.
	function wp_all_export_bound_literal($value) {

		if ( ! is_string($value)) {
			return $value;
		}

		$trimmed = trim($value);

		if ($trimmed === '') {
			return null;
		}

		if (is_numeric($trimmed)) {
			return $trimmed + 0;
		}

		switch (strtolower($trimmed)) {
			case 'true':
				return true;
			case 'false':
				return false;
			case 'null':
				return null;
		}

		return $value;
	}
}

if ( ! function_exists('wp_all_export_is_plain_literal')) {

	function wp_all_export_is_plain_literal($value) {

		if ( ! is_string($value) && ! is_int($value) && ! is_float($value)) {
			return $value === null;
		}

		$trimmed = trim((string) $value);

		return $trimmed === '' || is_numeric($trimmed) || in_array(strtolower($trimmed), array('true', 'false', 'null'), true);
	}
}
