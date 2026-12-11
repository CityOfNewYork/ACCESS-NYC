<?php

/**
 * Timber/Twig Filter Handler
 *
 * @author NYC Opportunity
 */

// use Timber;

/**
 * Add the c-checklist class to <ul> tags in a string of html content
 *
 * @param   String  $subject  The html containing any <ul> tag
 *
 * @return  String            The html with c-checklist class added
 */
function accessnyc_add_anyc_checklist($subject) {
  return preg_replace('/<ul[^>]*>/', '<ul class="c-checklist">', $subject);
}

/**
 * Add top margin to <ul> tags in a string of html content
 *
 * @param   String  $subject  The html containing any <ul> tag
 *
 * @return  String            The html with mt-3 class added
 */
function accessnyc_add_ul_margin($subject) {
  return preg_replace('/<ul[^>]*>/', '<ul class="mt-3">', $subject);
}

/**
 * Add the numeric table class to <table> tags in a string of html content
 *
 * @param   String  $subject  The html containing any <table> tag
 *
 * @return  String            The html with table-formatted class added
 */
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
