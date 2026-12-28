<?php
/** Read-only integration with Forminator. @package ForminatorFilePacks */
namespace ForminatorFilePacks;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Adapter {
 public static function available() {
  return class_exists( '\Forminator_API' ) && class_exists( '\Forminator_Database_Tables' ) && function_exists( 'forminator_get_permission' );
 }
 public static function capability() {
  return self::available() ? forminator_get_permission( 'forminator-entries' ) : 'manage_options';
 }
 public static function authorize() {
  if ( ! self::available() ) { throw new \RuntimeException( esc_html__( 'Activate Forminator to use File Packs.', 'file-packs-for-forminator' ) ); }
  if ( ! is_user_logged_in() || ! current_user_can( self::capability() ) ) { throw new \RuntimeException( esc_html__( 'You do not have permission to export submissions.', 'file-packs-for-forminator' ) ); }
 }
 public static function form( $id ) {
  self::authorize();
  $model = \Forminator_API::get_form( $id );
  if ( is_wp_error( $model ) || ! $model instanceof \Forminator_Form_Model || (int) $model->id !== (int) $id ) { throw new \RuntimeException( esc_html__( 'The selected form is unavailable.', 'file-packs-for-forminator' ) ); }
  return $model;
 }
 public static function forms( $search = '' ) {
  self::authorize();
  $query = new \WP_Query( array( 'post_type' => 'forminator_forms', 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => 100, 's' => $search, 'orderby' => 'title', 'order' => 'ASC' ) );
  return array( 'forms' => array_map( static fn( $p ) => array( 'id' => $p->ID, 'title' => (string) ( get_post_meta( $p->ID, 'forminator_form_meta', true )['settings']['formName'] ?? $p->post_title ) ), $query->posts ), 'truncated' => $query->found_posts > 100 );
 }
 private const FILTER_LIMIT = 500;
 private const FILTER_SECONDS = 8;
 private const REFERENCE_LIMIT = 500;
 /** Dates are site-local. Half-open interval avoids Forminator's 23:59:00 end-date truncation. */
 public static function entries( $form_id, $page, $from = '', $to = '', $search = '', $attachments = 'all' ) {
  $form = self::form( $form_id );
  if ( ! is_string( $search ) || strlen( $search ) > 400 || ! preg_match( '/^.{0,100}$/usD', $search ) || preg_match( '/[\x00-\x1f\x7f]/', $search ) ||
   ! in_array( $attachments, array( 'all', 'with', 'without' ), true ) ) { throw new \RuntimeException( esc_html__( 'Enter a valid submission search and attachment filter.', 'file-packs-for-forminator' ) ); }
  $search = trim( $search );
  $id_search = null;
  if ( preg_match( '/^#?([0-9]+)$/D', $search, $match ) ) {
   $digits = ltrim( $match[1], '0' ); $max = (string) PHP_INT_MAX;
   if ( '' === $digits || strlen( $digits ) > strlen( $max ) || ( strlen( $digits ) === strlen( $max ) && strcmp( $digits, $max ) > 0 ) ) { throw new \RuntimeException( esc_html__( 'Enter a valid submission ID.', 'file-packs-for-forminator' ) ); }
   $id_search = (int) $digits;
  }
  global $wpdb;
  $table = \Forminator_Database_Tables::get_table_name( \Forminator_Database_Tables::FORM_ENTRY );
  $where = 'form_id = %d AND entry_type = %s AND is_spam = 0 AND status = %s';
  $args = array( $form_id, 'custom-forms', 'active' );
  foreach ( array( $from, $to ) as $date ) {
   if ( '' !== $date && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $date ) || ! \DateTimeImmutable::createFromFormat( '!Y-m-d', $date ) || \DateTimeImmutable::createFromFormat( '!Y-m-d', $date )->format( 'Y-m-d' ) !== $date ) ) { throw new \RuntimeException( esc_html__( 'Enter valid dates.', 'file-packs-for-forminator' ) ); }
  }
  if ( $from && $to && $from > $to ) { throw new \RuntimeException( esc_html__( 'The start date must precede the end date.', 'file-packs-for-forminator' ) ); }
  if ( $from ) { $where .= ' AND date_created >= %s'; $args[] = $from . ' 00:00:00'; }
  if ( $to ) { $where .= ' AND date_created < %s'; $args[] = ( new \DateTimeImmutable( $to ) )->modify( '+1 day' )->format( 'Y-m-d' ) . ' 00:00:00'; }
  $where_sql = $wpdb->prepare( $where, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed placeholder fragments; values bound above.
  $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only request-specific query with bound identifier and WHERE values.
  if ( null === $count || $wpdb->last_error ) { self::list_failed(); }
  $period_total = (int) $count;
  $page = max( 1, (int) $page );
  $deadline = microtime( true ) + self::FILTER_SECONDS;
  $filtered = '' !== $search || 'all' !== $attachments;
  if ( $filtered ) {
   if ( null !== $id_search ) {
    $ids = $wpdb->get_col( $wpdb->prepare( "SELECT entry_id FROM %i WHERE {$where_sql} AND entry_id = %d LIMIT 2", $table, $id_search ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Exact form/period-scoped ID, all values bound.
    if ( count( $ids ) > 1 || $wpdb->last_error ) { self::list_failed(); }
   } else {
    if ( $period_total > self::FILTER_LIMIT ) { self::filter_limit(); }
    $ids = $wpdb->get_col( $wpdb->prepare( "SELECT entry_id FROM %i WHERE {$where_sql} ORDER BY date_created DESC, entry_id DESC LIMIT %d", $table, self::FILTER_LIMIT + 1 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bound whole scoped candidate set, not a page-only sample.
    if ( $wpdb->last_error ) { self::list_failed(); }
    if ( count( $ids ) > self::FILTER_LIMIT ) { self::filter_limit(); }
   }
   $matches = array();
   foreach ( $ids as $id ) {
    $row = self::entry_row( $form, $form_id, $id, $deadline );
    if ( null === $id_search && '' !== $search && 1 !== preg_match( '~' . preg_quote( $search, '~' ) . '~iu', $row['summary'] ) ) { continue; }
    if ( ( 'with' === $attachments && 0 === $row['attachment_count'] ) || ( 'without' === $attachments && $row['attachment_count'] > 0 ) ) { continue; }
    $matches[] = $row;
   }
   $count = count( $matches ); $page = min( $page, max( 1, (int) ceil( $count / 25 ) ) );
   $rows = array_slice( $matches, ( $page - 1 ) * 25, 25 );
  } else {
   $count = $period_total; $page = min( $page, max( 1, (int) ceil( $count / 25 ) ) );
   $ids = $wpdb->get_col( $wpdb->prepare( "SELECT entry_id FROM %i WHERE {$where_sql} ORDER BY date_created DESC, entry_id DESC LIMIT %d OFFSET %d", $table, 25, ( $page - 1 ) * 25 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bound form/period pagination.
   if ( $wpdb->last_error ) { self::list_failed(); }
   $rows = array();
   foreach ( $ids as $id ) { $rows[] = self::entry_row( $form, $form_id, $id, $deadline ); }
  }
  return array( 'entries' => $rows, 'total' => $count, 'period_total' => $period_total, 'page' => $page, 'pages' => max( 1, (int) ceil( $count / 25 ) ), 'timezone' => wp_timezone_string() );
 }
 private static function list_failed() { throw new \RuntimeException( esc_html__( 'Could not read the selected submissions. Refresh the list and try again.', 'file-packs-for-forminator' ) ); }
 private static function filter_limit() { throw new \RuntimeException( esc_html__( 'Too many submissions to check safely. Narrow the date period or search by an exact submission ID (for example #123).', 'file-packs-for-forminator' ) ); }
 private static function check_list_budget( $deadline ) {
  $memory = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
  if ( microtime( true ) > $deadline || ( $memory > 0 && memory_get_usage( true ) >= $memory - 16777216 ) ) { self::filter_limit(); }
 }
 /** List counters describe persisted references, not a promise the later archive can copy every byte. */
 private static function entry_row( $form, $form_id, $id, $deadline ) {
  self::check_list_budget( $deadline );
  $entry = self::entry( $form_id, $id ); $summary = array(); $references = 0; $available = 0;
  foreach ( $entry->meta_data as $key => $meta ) {
   self::check_list_budget( $deadline );
   if ( str_starts_with( $key, '_' ) || str_starts_with( $key, 'forminator_addon_' ) ) { continue; }
   $field = $form->get_field( $key, true ); $value = $meta['value'];
   $upload = 'upload' === ( $field['type'] ?? '' );
   if ( $upload || ( is_array( $value ) && isset( $value['file'] ) ) ) {
    if ( empty( $value ) ) { continue; }
    if ( ! is_array( $value ) || ! isset( $value['file'] ) || ! is_array( $value['file'] ) ) {
     ++$references;
    } else {
     $file = $value['file'];
     $paths = $file['file_path'] ?? null; $urls = $file['file_url'] ?? null; $media = $file['attachment_id'] ?? null;
     // Forminator persists parallel scalar or array values, including repeated upload field keys.
     $paths = is_array( $paths ) ? array_values( $paths ) : array( $paths );
     $urls = is_array( $urls ) ? array_values( $urls ) : array( $urls );
     $media = is_array( $media ) ? array_values( $media ) : array( $media );
     $slots = max( count( $paths ), count( $urls ), count( $media ) );
     if ( $slots > self::REFERENCE_LIMIT ) { self::reference_limit(); }
     $before = $references;
     for ( $i = 0; $i < $slots; ++$i ) {
      self::check_list_budget( $deadline );
      $path = $paths[$i] ?? null; $url = $urls[$i] ?? null; $attachment_id = $media[$i] ?? null;
      $has_reference = ! in_array( $path, array( null, '', false, array() ), true ) || ! in_array( $url, array( null, '', false, array() ), true ) || ! empty( $attachment_id );
      if ( ! $has_reference ) { continue; }
      if ( ++$references > self::REFERENCE_LIMIT ) { self::reference_limit(); }
      // Removed fields and malformed parallel values remain unavailable, not exportable.
      if ( ! $upload || ! is_string( $path ) || ( null !== $url && ! is_string( $url ) ) ||
       ( null !== $attachment_id && ! is_scalar( $attachment_id ) ) ) { continue; }
      try { self::resolve_file( $form_id, $path, $url ?? '', absint( $attachment_id ) ); ++$available; } catch ( \RuntimeException $ignored ) { /* Do not expose a path or URL in the result. */ }
     }
     // An unsupported nonempty upload record is still one unavailable reference.
     if ( $before === $references && ! empty( $file ) && ! array_key_exists( 'file_path', $file ) && ! array_key_exists( 'file_url', $file ) && ! array_key_exists( 'attachment_id', $file ) ) { ++$references; }
    }
    if ( $references > self::REFERENCE_LIMIT ) { self::reference_limit(); }
    continue;
   }
   if ( count( $summary ) < 2 && is_scalar( $value ) && '' !== (string) $value ) { $summary[] = wp_html_excerpt( wp_strip_all_tags( (string) $value ), 180, '…' ); }
  }
  return array( 'id' => (int) $id, 'date' => $entry->date_created_sql, 'display_date' => mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry->date_created_sql ),
   'summary' => wp_html_excerpt( implode( ' · ', $summary ), 180, '…' ), 'attachment_count' => $references, 'attachment_available' => $available, 'attachment_unavailable' => $references - $available );
 }
 private static function reference_limit() { throw new \RuntimeException( esc_html__( 'Too many attachment references in a submission to check safely.', 'file-packs-for-forminator' ) ); }
 public static function entry( $form_id, $entry_id ) {
  self::authorize(); $entry = \Forminator_API::get_entry( $form_id, $entry_id );
  // Upstream get_entry does not enforce form ownership.
  if ( is_wp_error( $entry ) || (int) $entry->entry_id !== (int) $entry_id || (int) $entry->form_id !== (int) $form_id || 'custom-forms' !== $entry->entry_type || $entry->is_spam || 'active' !== $entry->status ) { throw new \RuntimeException( esc_html__( 'A selected submission is unavailable or does not belong to this form. Refresh the list.', 'file-packs-for-forminator' ) ); }
  return $entry;
 }
 /** Read-only keyset scan. New entries above the captured ceiling are excluded. */
 public static function scan( $form_id, $from, $to, $after = 0, $ceiling = null ) {
  self::form( $form_id );
  foreach ( array( $from, $to ) as $date ) {
   $parsed = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
   if ( '' !== $date && ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) ) { throw new \RuntimeException( esc_html__( 'Enter valid dates.', 'file-packs-for-forminator' ) ); }
  }
  if ( $from && $to && $from > $to ) { throw new \RuntimeException( esc_html__( 'The start date must precede the end date.', 'file-packs-for-forminator' ) ); }
  global $wpdb;
  $table = \Forminator_Database_Tables::get_table_name( \Forminator_Database_Tables::FORM_ENTRY );
  $where = 'form_id = %d AND entry_type = %s AND is_spam = 0 AND status = %s';
  $args = array( $form_id, 'custom-forms', 'active' );
  if ( $from ) { $where .= ' AND date_created >= %s'; $args[] = $from . ' 00:00:00'; }
  if ( $to ) { $where .= ' AND date_created < %s'; $args[] = ( new \DateTimeImmutable( $to ) )->modify( '+1 day' )->format( 'Y-m-d' ) . ' 00:00:00'; }
  $where_sql = $wpdb->prepare( $where, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed placeholder fragments; all values bound above.
  if ( null === $ceiling ) {
   return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(entry_id) FROM %i WHERE {$where_sql}", $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Read-only Forminator identifier and separately prepared fixed WHERE.
  }
  return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT entry_id FROM %i WHERE {$where_sql} AND entry_id > %d AND entry_id <= %d ORDER BY entry_id ASC LIMIT 1000", $table, $after, $ceiling ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Bounded read-only keyset query, identifier and cursor bound.
 }
 /** Persisted metadata in known upload fields only; no fetching or path guessing. */
 public static function resolve_file( $form_id, $path, $url, $attachment_id ) {
  if ( ! is_string( $path ) || '' === $path || str_contains( $path, "\0" ) || preg_match( '#^[a-z][a-z0-9+.-]*://#i', $path ) ) { throw new \RuntimeException( esc_html__( 'Unsupported or remote file reference.', 'file-packs-for-forminator' ) ); }
  $uploads = wp_upload_dir();
  if ( $url && wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( $uploads['baseurl'], PHP_URL_HOST ) ) { throw new \RuntimeException( esc_html__( 'Remote storage is not supported in this version.', 'file-packs-for-forminator' ) ); }
  $real = realpath( $path ); $root = realpath( $uploads['basedir'] );
  if ( ! $real || ! $root || ! self::within( $real, $root ) || ! is_file( $real ) || ! is_readable( $real ) ) { throw new \RuntimeException( esc_html__( 'File is missing, unreadable, or outside allowed storage.', 'file-packs-for-forminator' ) ); }
  $managed = function_exists( 'forminator_get_upload_path' ) ? realpath( forminator_get_upload_path( $form_id, 'uploads' ) ) : false;
  $media = $attachment_id > 0 ? get_attached_file( $attachment_id, true ) : false;
  if ( ! ( $managed && self::within( $real, $managed ) ) && ! ( $media && realpath( $media ) === $real && 'attachment' === get_post_type( $attachment_id ) ) ) { throw new \RuntimeException( esc_html__( 'File cannot be verified as an attachment of this submission.', 'file-packs-for-forminator' ) ); }
  $ext = strtolower( pathinfo( $real, PATHINFO_EXTENSION ) ); $type = wp_check_filetype( basename( $real ) );
  if ( ! $type['type'] || in_array( $ext, array( 'php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'mjs', 'exe', 'sh', 'bat', 'cmd', 'ps1' ), true ) ) { throw new \RuntimeException( esc_html__( 'This file type is not supported for safe export.', 'file-packs-for-forminator' ) ); }
  return $real;
 }
 public static function within( $path, $root ) { return str_starts_with( wp_normalize_path( $path ), trailingslashit( wp_normalize_path( $root ) ) ); }
}
