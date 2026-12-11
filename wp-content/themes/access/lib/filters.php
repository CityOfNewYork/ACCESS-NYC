<?php

/**
 * Timber/Twig Filter Handler
 *
 * @author NYC Opportunity
 */

// use Timber;

function accessnyc_add_anyc_checklist($subject) {
  return preg_replace('/<ul[^>]*>/', '<ul class="c-checklist">', $subject);
}

function accessnyc_add_ul_margin($subject) {
  return preg_replace('/<ul[^>]*>/', '<ul class="mt-3">', $subject);
}

function accessnyc_add_anyc_table_formatted($subject) {
  return preg_replace('/<table[^>]*>/', '<table class="table-formatted">', $subject);
}

/**
 * Filter Filter Hook
 */
add_filter('timber/twig', function($twig) {
  $twig->addFilter(new Timber\Twig_Filter('add_anyc_checklist', 'accessnyc_add_anyc_checklist'));

  $twig->addFilter(new Timber\Twig_Filter('add_ul_margin', 'accessnyc_add_ul_margin'));

  $twig->addFilter(new Timber\Twig_Filter('add_anyc_table_formatted', 'accessnyc_add_anyc_table_formatted'));

  return $twig;
});
