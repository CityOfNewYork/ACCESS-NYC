<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;


function pmxe_wp_ajax_wpae_filtering_count()
{

    if (!check_ajax_referer('wp_all_export_secure', 'security', false)) {
        exit(json_encode(array('html' => __('Security check', 'wp-all-export'))));
    }

    if (!current_user_can(PMXE_Plugin::$capabilities)) {
        exit(json_encode(array('html' => __('Security check', 'wp-all-export'))));
    }

    ob_start();

    $hasVariations = false;

    $input = new PMXE_Input();

    $post = $input->post('data', array());

    $filter_args = array(
        'filter_rules_hierarhy' => empty($post['filter_rules_hierarhy']) ? array() : $post['filter_rules_hierarhy'],
        'product_matching_mode' => empty($post['product_matching_mode']) ? 'strict' : $post['product_matching_mode'],
        'taxonomy_to_export' => empty($post['taxonomy_to_export']) ? '' : $post['taxonomy_to_export'],
        'sub_post_type_to_export' => empty($post['sub_post_type_to_export']) ? '' : $post['sub_post_type_to_export']

    );

    $input = new PMXE_Input();
    $export_id = $input->get('id', 0);
    if (empty($export_id)) {
        $export_id = (!empty(PMXE_Plugin::$session->update_previous)) ? PMXE_Plugin::$session->update_previous : 0;
    }

    $export = new PMXE_Export_Record();
    $export->getById($export_id);
    if (!$export->isEmpty()) {
        XmlExportEngine::$exportRecord = $export;
        XmlExportEngine::$exportOptions = $export->options + PMXE_Plugin::get_default_import_options();
        XmlExportEngine::$exportOptions['export_only_new_stuff'] = $post['export_only_new_stuff'];
        XmlExportEngine::$exportOptions['export_only_modified_stuff'] = $post['export_only_modified_stuff'];
        if (!empty($post['wpml_lang'])) {
            XmlExportEngine::$exportOptions['wpml_lang'] = $post['wpml_lang'];
            $export->set(array('options' => XmlExportEngine::$exportOptions))->save();
        }
    } else {
        $sessionLang = empty(PMXE_Plugin::$session->wpml_lang) ? 'all' : PMXE_Plugin::$session->wpml_lang;
        XmlExportEngine::$exportOptions['wpml_lang'] = empty($post['wpml_lang']) ? $sessionLang : $post['wpml_lang'];
    }

    $wpml_switched = false;
    if (class_exists('SitePress') && !empty(XmlExportEngine::$exportOptions['wpml_lang'])) {
        PMXE_Plugin::$session->set('wpml_lang', XmlExportEngine::$exportOptions['wpml_lang']);
        $wpml_switched = \Wpae\WordPress\WpmlLanguage::switchTo(XmlExportEngine::$exportOptions['wpml_lang']);
    }

    XmlExportEngine::$is_user_export = ('users' == $post['cpt'] or 'shop_customer' == $post['cpt']) ? true : false;
    XmlExportEngine::$is_comment_export = ('comments' == $post['cpt']) ? true : false;
    XmlExportEngine::$is_taxonomy_export = ('taxonomies' == $post['cpt']) ? true : false;
    XmlExportEngine::$post_types = array($post['cpt']);
    XmlExportEngine::$is_custom_addon_export = ('custom_wpae_gf_export_add_on' == $post['cpt']) ? true : false;

    if (XmlExportEngine::get_addons_service()->isWooCommerceAddonActive()) {
        XmlExportEngine::$exportOptions['export_variations'] = empty($post['export_variations']) ? XmlExportEngine::VARIABLE_PRODUCTS_EXPORT_PARENT_AND_VARIATION : $post['export_variations'];
    } else {
        XmlExportEngine::$exportOptions['export_variations'] = XmlExportEngine::VARIABLE_PRODUCTS_EXPORT_PARENT;
    }

    $filters = \Wpae\Pro\Filtering\FilteringFactory::getFilterEngine();
    $filters->init($filter_args);
    $filters->parse();

    PMXE_Plugin::$session->set('whereclause', $filters->get('queryWhere'));
    PMXE_Plugin::$session->set('joinclause', $filters->get('queryJoin'));
    PMXE_Plugin::$session->save_data();

    $foundRecords = 0;
    $total_records = 0;

    $cpt = array($post['cpt']);

    $is_products_export = ($post['cpt'] == 'product' and class_exists('WooCommerce'));
	$is_orders_export = ($post['cpt'] == 'shop_order' and class_exists('WooCommerce'));

    if ($post['export_type'] == 'advanced') {

	    // Remove trailing comma from the query.
	    PMXE_Plugin::$session->set('wp_query', rtrim(PMXE_Plugin::$session->get('wp_query'), ','));

        if (XmlExportEngine::$is_user_export) {
            // get total users
            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- intentional: executes saved WP_Query argument string
            $totalQuery = eval('return new WP_User_Query(array(' . PMXE_Plugin::$session->get('wp_query') . ', \'offset\' => 0, \'number\' => 10 ));');
            if (!empty($totalQuery->results)) {
                $total_records = $totalQuery->get_total();
            }

            ob_start();
            // get users depends on filters
            add_action('pre_user_query', 'wp_all_export_pre_user_query', 10, 1);
            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- intentional: executes saved WP_Query argument string
            $exportQuery = eval('return new WP_User_Query(array(' . PMXE_Plugin::$session->get('wp_query') . ', \'offset\' => 0, \'number\' => 10 ));');
            if (!empty($exportQuery->results)) {
                $foundRecords = $exportQuery->get_total();
            }
            remove_action('pre_user_query', 'wp_all_export_pre_user_query');
            ob_get_clean();
        } elseif (XmlExportEngine::$is_comment_export) {
            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- intentional: executes saved WP_Query argument string
            $exportQuery = eval('return new WP_Comment_Query(array(' . PMXE_Plugin::$session->get('wp_query') . '));');
            $total_records = $foundRecords = count($exportQuery->get_comments());
        } else {

            remove_all_actions('parse_query');
            remove_all_actions('pre_get_posts');
            remove_all_filters('posts_clauses');

            // get total custom post type records
            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- intentional: executes saved WP_Query argument string
            $totalQuery = eval('return new WP_Query(array(' . PMXE_Plugin::$session->get('wp_query') . ', \'offset\' => 0, \'posts_per_page\' => 10 ));');
            if (!empty($totalQuery->found_posts)) {
                $total_records = $totalQuery->found_posts;
            }

            wp_reset_postdata();

            ob_start();
            // get custom post type records depends on filters
            add_filter('posts_where', 'wp_all_export_posts_where', 10, 1);
            add_filter('posts_join', 'wp_all_export_posts_join', 10, 1);

            // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- intentional: executes saved WP_Query argument string
            $exportQuery = eval('return new WP_Query(array(' . PMXE_Plugin::$session->get('wp_query') . ', \'offset\' => 0, \'posts_per_page\' => 10 ));');

            // Clear LIKE, NOT LIKE, and 's' percent placeholders for request and orderby.
            global $wpdb;
            $exportQuery->request = $wpdb->remove_placeholder_escape($exportQuery->request);

            if(!empty($exportQuery->query_vars['search_orderby_title'])) {
	            foreach ( $exportQuery->query_vars['search_orderby_title'] as $key => $value ) {
		            $exportQuery->query_vars['search_orderby_title'][ $key ] = $wpdb->remove_placeholder_escape( $value );
	            }
            }

            if (!empty($exportQuery->found_posts)) {
                $foundRecords = $exportQuery->found_posts;
            }
            remove_filter('posts_join', 'wp_all_export_posts_join');
            remove_filter('posts_where', 'wp_all_export_posts_where');
            ob_get_clean();

        }
    } else {
        if ('users' == $post['cpt'] or 'shop_customer' == $post['cpt']) {
            // get total users
            $totalQuery = new WP_User_Query(array('orderby' => 'ID', 'order' => 'ASC', 'number' => 10));
            if (!empty($totalQuery->results)) {
                $total_records = $totalQuery->get_total();
            }

            ob_start();
            // get users depends on filters
            add_action('pre_user_query', 'wp_all_export_pre_user_query', 10, 1);
            $exportQuery = new WP_User_Query(array('orderby' => 'ID', 'order' => 'ASC', 'number' => 10));
            if (!empty($exportQuery->results)) {
                $foundRecords = $exportQuery->get_total();
            }
            remove_action('pre_user_query', 'wp_all_export_pre_user_query');
            ob_get_clean();
        } elseif ('comments' == $post['cpt']) {
            $exportQuery = new WP_Comment_Query(array('orderby' => 'comment_ID', 'order' => 'ASC'));
            $total_records = $foundRecords = count($exportQuery->get_comments());
        } elseif ('taxonomies' == $post['cpt']) {
            $exportQuery = new WP_Term_Query(array('taxonomy' => $post['taxonomy_to_export'], 'orderby' => 'name', 'order' => 'ASC', 'hide_empty' => false));
            $total_records = $foundRecords = count($exportQuery->get_terms());
        } else {
            if (strpos($post['cpt'], 'custom_') === 0) {

                $addon = GF_Export_Add_On::get_instance();

                $exportQuery = $addon->add_on->get_query(0, 0, $filter_args);

                PMXE_Plugin::$session->set('exportQuery', $exportQuery);

                if (is_object($exportQuery)) {
                    $foundRecords = $exportQuery->found_posts;
                } else {
                    $foundRecords = 0;
                }
            } else {
                remove_all_actions('parse_query');
                remove_all_actions('pre_get_posts');
                remove_all_filters('posts_clauses');

                if (XmlExportEngine::get_addons_service()->isWooCommerceAddonActive()) {
                    $custom_posts = ['product', 'product_variation'];
                } else {
                    $custom_posts = ['product'];
                }
                $cpt = ($is_products_export) ? $custom_posts : array($post['cpt']);

                // get total custom post type records
                $totalQuery = new WP_Query(array('post_type' => $cpt, 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));

                if (!empty($totalQuery->found_posts)) {
                    $total_records = $totalQuery->found_posts;
                }

                wp_reset_postdata();

                ob_start();
                // get custom post type records depends on filters
                add_filter('posts_where', 'wp_all_export_posts_where', 10, 1);
                add_filter('posts_where', 'wp_all_export_numbering_where', 15, 1);

                add_filter('posts_join', 'wp_all_export_posts_join', 10, 1);


                if ($is_products_export) {

                    add_filter('posts_where', 'wp_all_export_numbering_where', 15, 1);

                    if (XmlExportEngine::get_addons_service()->isWooCommerceAddonActive()) {
                        $productsQuery = new WP_Query(array('post_type' => array('product', 'product_variation'), 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));
                        $variationsQuery = new WP_Query(array('post_type' => 'product_variation', 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));

                        $foundProducts = $productsQuery->found_posts;
                        $foundVariations = $variationsQuery->found_posts;

                        $foundRecords = $foundProducts;
                        $hasVariations = !!$foundVariations;

                    } else if (XmlExportEngine::get_addons_service()->isWooCommerceProductAddonActive()) {
                        $productsQuery = new WP_Query(array('post_type' => array('product'), 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));
                        $foundProducts = $productsQuery->found_posts;


                        $foundRecords = $foundProducts;
                        $hasVariations = false;
                    }

                    remove_filter('posts_where', 'wp_all_export_numbering_where');

                } else if ($is_orders_export && PMXE_Plugin::hposEnabled()) {


	                add_filter('posts_where', 'wp_all_export_numbering_where', 15, 1);


	                if(XmlExportEngine::get_addons_service()->isWooCommerceAddonActive() || XmlExportEngine::get_addons_service()->isWooCommerceOrderAddonActive()) {
		                $ordersQuery = new \Wpae\WordPress\OrderQuery();

		                $foundRecords = count($ordersQuery->getOrders());

		                PMXE_Plugin::$session->set('exportQuery', $ordersQuery);
		                PMXE_Plugin::$session->save_data();

	                } else if (XmlExportEngine::get_addons_service()->isWooCommerceProductAddonActive()) {
		                $productsQuery = new WP_Query(array('post_type' => array('product'), 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));
		                $foundProducts = $productsQuery->found_posts;


		                $foundRecords = $foundProducts;
		                $hasVariations = false;
	                }

	                remove_filter('posts_where', 'wp_all_export_numbering_where');



                } else {
                    $exportQuery = new WP_Query(array('post_type' => $cpt, 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC', 'posts_per_page' => 10));
                    if (!empty($exportQuery->found_posts)) {
                        $foundRecords = $exportQuery->found_posts;
                    }
                }

                remove_filter('posts_where', 'wp_all_export_posts_where');
                remove_filter('posts_where', 'wp_all_export_numbering_where');

                remove_filter('posts_join', 'wp_all_export_posts_join');

                ob_end_clean();
            }

        }
    }

    \Wpae\WordPress\WpmlLanguage::restore($wpml_switched);

    if (isset($exportQuery)) {
        PMXE_Plugin::$session->set('exportQuery', $exportQuery);
        PMXE_Plugin::$session->save_data();
    }

    if ($post['is_confirm_screen']) {
        ?>

        <?php if ($foundRecords > 0) : ?>
            <h3><?php esc_html_e('Your export is ready to run.', 'wp-all-export'); ?></h3>
            <?php /* translators: 1: number of records, 2: post type name */ ?>
            <h4><?php printf(esc_html__('WP All Export will export %1$d %2$s.', 'wp-all-export'), (int) $foundRecords, esc_html(wp_all_export_get_cpt_name($cpt, $foundRecords, $post))); ?></h4>
        <?php else: ?>
            <?php if (!$export->isEmpty() and ($export->options['export_only_new_stuff'] or $export->options['export_only_modified_stuff'])): ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("All %s have already been exported.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php elseif ($total_records > 0): ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("No matching %s found for selected filter rules.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php else: ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("There aren't any %s to export.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php endif; ?>
        <?php endif; ?>

        <?php
    } elseif ($post['is_template_screen']) {
        ?>

        <?php if ($foundRecords > 0) : ?>
            <h3><span class="matches_count"><?php echo esc_html($foundRecords); ?></span>
                <strong><?php echo esc_html(wp_all_export_get_cpt_name($cpt, $foundRecords, $post)); ?></strong> will be
                exported</h3>
            <h4><?php esc_html_e("Drag & drop data to include in the export file.", "wp-all-export"); ?></h4>
        <?php else: ?>
            <?php if (!$export->isEmpty() and ($export->options['export_only_new_stuff'] or $export->options['export_only_modified_stuff'])): ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("All %s have already been exported.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php elseif ($total_records > 0): ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("No matching %s found for selected filter rules.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php else: ?>
                <h3><?php esc_html_e('Nothing to export.', 'wp-all-export'); ?></h3>
                <?php /* translators: %s: post type name */ ?>
                <h4><?php printf(esc_html__("There aren't any %s to export.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php endif; ?>
        <?php endif; ?>

        <?php
    } else {
        ?>
        <div class="founded_records">
            <?php if ($foundRecords > 0) : ?>
                <h3><span class="matches_count"><?php echo esc_html($foundRecords); ?></span>
                    <strong><?php echo esc_html(wp_all_export_get_cpt_name($cpt, $foundRecords, $post)); ?></strong>
                    will be exported</h3>
                <h4><?php esc_html_e("Continue to configure and run your export.", "wp-all-export"); ?></h4>
            <?php elseif ($total_records > 0): ?>
                <?php /* translators: %s: post type name */ ?>
                <h4 style="line-height:60px;"><?php printf(esc_html__("No matching %s found for selected filter rules.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php else: ?>
                <?php /* translators: %s: post type name */ ?>
                <h4 style="line-height:60px;"><?php printf(esc_html__("There aren't any %s to export.", "wp-all-export"), esc_html(wp_all_export_get_cpt_name($cpt, 2, $post))); ?></h4>
            <?php endif; ?>
        </div>
        <?php
    }

    exit(json_encode(array('html' => ob_get_clean(), 'found_records' => $foundRecords, 'hasVariations' => $hasVariations)));
    die;

}

function wp_all_export_numbering_where($where)
{
    global $wpdb;

    $excludeVariationsSql = " AND $wpdb->posts.ID NOT IN (SELECT o.ID FROM $wpdb->posts o
                            LEFT OUTER JOIN $wpdb->posts r ON o.post_parent = r.ID WHERE ((r.post_status = 'trash' OR r.ID IS NULL) AND o.post_type = 'product_variation'))";

    $groupSql = "GROUP BY $wpdb->posts.ID";
    if (strpos($where, $groupSql) !== false) {
        $where = str_replace($groupSql, $excludeVariationsSql . " " . $groupSql, $where);
    } else {
        $where = $where . $excludeVariationsSql;
    }

    return $where;
}