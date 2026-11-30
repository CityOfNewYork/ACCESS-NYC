<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
namespace Wpae\WordPress;


class OrderQuery
{
	private $post_id = false;

	public $query = ['post_type' => 'shop_order'];

	public function getOrders($offset = 0, $limit = 0, $post_id = false)
	{
		global $wpdb;

		$query = $this->getQuery($offset, $limit, $post_id);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $query built in getQuery() from $wpdb->prefix table name and saved export-template SQL fragments; user-supplied post_id cast to (int) before concatenation; admin-saved where/join clauses require manage_options capability
		return $wpdb->get_results($query);
	}

	public function getQuery($offset = 0, $limit = 0, $post_id = false) {

		if($post_id){
			$this->post_id = $post_id;
		}else if($this->post_id){
			$post_id = $this->post_id;
		}

		// default order_by
		$order_by = ' Order By id ASC ';

		$post_id_where = '';

		// Handle exports where a single post_id is provided.
		if($post_id){
			$post_id_where = ' AND id = ' . (int) $post_id . ' ';
		}

		// Order by - allow override
		$order_by = apply_filters('wp_all_export_order_by', $order_by);

		global $wpdb;

		$defaultQuery = "SELECT * FROM {$wpdb->prefix}wc_orders ";

		if(!\PMXE_Plugin::$session) {
			$customWhere = \XmlExportEngine::$exportOptions['whereclause'];
			$customJoins = \XmlExportEngine::$exportOptions['joinclause'];
		} else {
			$customWhere = \PMXE_Plugin::$session->get('whereclause');
			$customJoins = \PMXE_Plugin::$session->get('joinclause');
		}
		if (is_countable($customJoins) && count($customJoins)) {
			foreach($customJoins as $join) {
				$defaultQuery = $defaultQuery . $join;
			}
		}

		$defaultQuery .= " WHERE status != 'auto-draft' AND type = 'shop_order' ";

		$defaultQuery = $defaultQuery . $customWhere . $post_id_where;

		// Add order by
		$defaultQuery = $defaultQuery . $order_by;

		// Don't set a limit when we are filtering by a single ID anyway.
		if (!$post_id && isset($offset) && isset($limit) && $limit) {
			$limit_query = " LIMIT $offset, $limit ";
			$defaultQuery = $defaultQuery . $limit_query;
		}

		return $defaultQuery;

	}
}
