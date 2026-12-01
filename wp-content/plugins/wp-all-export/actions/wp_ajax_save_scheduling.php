<?php

// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- legitimate plugin prefixes (pmxe/PMXE/wpae/Wpae/wp_all_export/wpallexport/XmlExport/CdataStrategy/VariableProductTitle/Soflyy/GF_Export); Plugin Check does not honor phpcs.xml prefix declaration
defined( 'ABSPATH' ) || exit;


use Wpae\Scheduling\Interval\ScheduleTime;
use Wpae\Scheduling\Scheduling;

/**
 * @throws Exception
 */
function pmxe_wp_ajax_save_scheduling()
{

    if (!check_ajax_referer('wp_all_export_secure', 'security', false)) {
        exit(esc_html__('Security check', 'wp-all-export'));
    }

    if (!current_user_can(PMXE_Plugin::$capabilities)) {
        exit(esc_html__('Security check', 'wp-all-export'));
    }

    $elementId = isset( $_POST['element_id'] ) ? absint( $_POST['element_id'] ) : 0;

    $post = $_POST;

    if (isset($post['scheduling_times']) && is_array($post['scheduling_times'])) {
        foreach($post['scheduling_times'] as $schedulingTime) {
            if(!preg_match('/^(0?[1-9]|1[012])(:[0-5]\d)[APap][mM]$/', $schedulingTime) && $schedulingTime != '') {
                if (!empty($post['scheduling_enable'])) {
                    header('HTTP/1.1 400 Bad request', true, 400);
                    die('Invalid times provided');
                }
                // The time inputs are hidden while scheduling is off, so a disabled schedule keeps the times it already has.
                unset($post['scheduling_times']);
                break;
            }
        }
    }

    $export = new PMXE_Export_Record();
    $export->getById($elementId);

    $result = array('success' => true);

    try{
        $scheduling = Scheduling::create();
        $scheduling->handleScheduling($elementId, $post);
    } catch (\Wpae\Scheduling\Exception\SchedulingHttpException $e) {
        if ($post['scheduling_enable'] == 1) {
            header('HTTP/1.1 503 Service unavailable', true, 503);
            echo json_encode(array(
                'success' => false,
                /* translators: %s: why the request to the service failed */
                'message' => sprintf(__('The schedule was not saved because there was a problem contacting Automatic Scheduling: %s', 'wp-all-export'), $e->getMessage()),
            ));

            die;
        }

        // Exports that are not on Automatic Scheduling must keep saving and running while the service is unavailable.
        if (isset($export->options['scheduling_enable']) && $export->options['scheduling_enable'] == 1) {
            /* translators: %s: why the request to the service failed */
            $result['warning'] = sprintf(__('Your changes were saved, but there was a problem contacting Automatic Scheduling, so the existing schedule may keep running: %s', 'wp-all-export'), $e->getMessage());
        }
    }

    $export->set(array('options' => array_merge($export->options, $post)));
    $export->save();

    echo json_encode($result);
    die;
}
