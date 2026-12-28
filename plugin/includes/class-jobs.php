<?php
/** Resumable private export tasks. @package ForminatorFilePacks */
namespace ForminatorFilePacks;
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Native local streams are required for atomic rename, flock, bounded reads and private permissions.
// phpcs:disable WordPress.WP.AlternativeFunctions
final class Jobs {
 const PART_ENTRIES = 1000;
 const PART_FILES = 500;
 const PART_BYTES = 104857600;
 const PART_TEXT = 1048576;
 const RETENTION = 86400;
 const LEGACY_VERSION = '0.4.2';
 const MANUAL_MAX = 1000000;
 const MANIFEST_LIST_LIMIT = 1000;
 private static function owner_key( $blog = null ) { return '_filepafo_export_' . (int) ( $blog ?? get_current_blog_id() ); }
 private static function path( $id ) {
  if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id ) ) { throw new \RuntimeException( esc_html__( 'Invalid export task.', 'file-packs-for-forminator' ) ); }
  $path = Package::private_root() . '/export-' . $id;
  if ( is_link( $path ) || ! is_dir( $path ) || realpath( $path ) !== $path ) { throw new \RuntimeException( esc_html__( 'The export task expired or its private files are unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
  return $path;
 }
 private static function lock( $shared = false ) {
  $path = Package::private_root() . '/exports.lock';
  if ( is_link( $path ) ) { throw new StorageException( esc_html__( 'Private storage is unavailable.', 'file-packs-for-forminator' ) ); }
  $stream = @fopen( $path, 'c+b' );
  if ( ! $stream || ! @chmod( $path, 0600 ) ) { if ( $stream ) { fclose( $stream ); } throw new StorageException( esc_html__( 'Private storage is unavailable.', 'file-packs-for-forminator' ) ); }
  if ( ! flock( $stream, ( $shared ? LOCK_SH : LOCK_EX ) | LOCK_NB ) ) { fclose( $stream ); return false; }
  return $stream;
 }
 private static function read( $path ) {
  if ( is_link( $path ) || ! is_file( $path ) || filesize( $path ) > 4194304 ) { throw new StorageException( esc_html__( 'Export progress is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
  $data = json_decode( file_get_contents( $path ), true );
  if ( ! is_array( $data ) ) { throw new StorageException( esc_html__( 'Export progress is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
  return $data;
 }
 private static function write( $path, $data ) {
  $json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR );
  if ( strlen( $json ) > 4194304 ) { throw new StorageException( esc_html__( 'Export progress data is too large.', 'file-packs-for-forminator' ) ); }
  $temp = $path . '.tmp';
  if ( is_link( $path ) || is_link( $temp ) ) { throw new StorageException( esc_html__( 'Private storage is unavailable.', 'file-packs-for-forminator' ) ); }
  $stream = @fopen( $temp, 'wb' );
  try {
   if ( ! $stream || ! chmod( $temp, 0600 ) || strlen( $json ) !== fwrite( $stream, $json ) || ! fflush( $stream ) ) { throw new StorageException( esc_html__( 'Could not save export progress.', 'file-packs-for-forminator' ) ); }
  } finally { if ( $stream ) { fclose( $stream ); } }
  if ( ! rename( $temp, $path ) ) { throw new StorageException( esc_html__( 'Could not save export progress.', 'file-packs-for-forminator' ) ); }
 }
 private static function save( $path, &$state ) { $state['updated'] = time(); self::write( $path . '/state.json', $state ); }
 private static function valid_state( $state, $id ) {
  // Exactly one prior shipped schema/version may be read for ready artifacts or
  // cancelled by its owner. It is never a valid worker checkpoint in this version.
  if ( ! isset( $state['id'], $state['schema'], $state['version'], $state['owner'], $state['blog'], $state['status'], $state['expires'] ) ||
    $state['id'] !== $id || 1 !== $state['schema'] || ! in_array( $state['version'], array( VERSION, self::LEGACY_VERSION ), true ) ||
    ! is_int( $state['owner'] ) || $state['owner'] < 1 || ! is_int( $state['blog'] ) || $state['blog'] < 1 ||
    ! is_int( $state['expires'] ) || ! in_array( $state['status'], array( 'selecting', 'discovering', 'checking', 'review', 'building', 'ready', 'error', 'cancelled', 'expired' ), true ) ) {
   throw new \RuntimeException( esc_html__( 'The plugin changed during this export. Check the selection again.', 'file-packs-for-forminator' ) );
  }
 }
 private static function owned( $id ) {
  Adapter::authorize(); $path = self::path( $id ); $state = self::read( $path . '/state.json' );
  if ( ( $state['owner'] ?? 0 ) !== get_current_user_id() || ( $state['blog'] ?? 0 ) !== get_current_blog_id() ) { throw new \RuntimeException( esc_html__( 'Access denied.', 'file-packs-for-forminator' ) ); }
  self::valid_state( $state, $id );
  return array( $path, $state );
 }
 private static function pointer_path( $id ) {
  if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id ) ) { throw new StorageException( esc_html__( 'Export progress is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
  return Package::private_root() . '/export-' . $id;
 }
 private static function schedule( $id ) {
  $next = wp_next_scheduled( 'filepafo_export_step', array( $id ) );
  if ( ! $next || $next > time() + 60 ) { wp_schedule_single_event( time() + 5, 'filepafo_export_step', array( $id ) ); }
 }
 public static function latest() {
  Adapter::authorize(); self::collect();
  // A live create/append may still hold the exclusive lock after the browser
  // lost its response. Never report "no task" during that operation.
  $lock = self::lock( true );
  if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   $id = get_user_meta( get_current_user_id(), self::owner_key(), true );
   if ( '' === $id ) { return null; }
   $path = self::pointer_path( $id );
   if ( ! file_exists( $path ) && ! is_link( $path ) ) { return null; }
   // Do not clear an owner pointer when authorization, version or storage failed.
   return self::status( $id );
  } finally { fclose( $lock ); }
 }
 /** Also recover expired orphan tasks if a process died before scheduling their cleanup. */
 public static function collect() {
  $deadline = microtime( true ) + 2; $root = Package::private_root();
  foreach ( new \DirectoryIterator( $root ) as $item ) {
   if ( microtime( true ) > $deadline ) { break; }
   if ( ! $item->isDir() || $item->isLink() || ! preg_match( '/^export-([a-f0-9]{32})$/D', $item->getFilename(), $match ) ) { continue; }
   try { $state = self::read( $item->getPathname() . '/state.json' ); if ( (int) ( $state['blog'] ?? 0 ) === get_current_blog_id() && ( $state['expires'] <= time() || 'cancelled' === $state['status'] ) ) { self::schedule( $match[1] ); } } catch ( \RuntimeException $e ) { /* Corrupt state is never guessed or exposed. */ }
  }
 }
 private static function uninstall_site() {
  // The hook is site-local, and wp_clear_scheduled_hook() without the original
  // arguments would miss task-specific events. Do not touch other hooks.
  foreach ( array( 'filepafo_export_step', 'filepafo_export_gc' ) as $hook ) {
   $result = wp_unschedule_hook( $hook, true );
   if ( false === $result || is_wp_error( $result ) ) { throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) ); }
  }
  delete_metadata( 'user', 0, self::owner_key(), '', true );
 }
 public static function uninstall() {
  $lock = self::lock(); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'An export step is running. Wait briefly before deleting the plugin.', 'file-packs-for-forminator' ) ); }
  try {
   // The root and flock belong to this WordPress installation, not one blog.
   // Global uninstall may remove all exporter-owned flat task directories.
   foreach ( new \DirectoryIterator( Package::private_root() ) as $item ) {
    if ( ! $item->isDir() || $item->isLink() || ! preg_match( '/^export-([a-f0-9]{32})$/D', $item->getFilename(), $match ) ) { continue; }
    try {
     $state = self::read( $item->getPathname() . '/state.json' );
     self::valid_state( $state, $match[1] );
     Package::recover_task( $state['id'], $state['owner'] );
     delete_user_meta( $state['owner'], self::owner_key( $state['blog'] ), $state['id'] );
    } catch ( \RuntimeException $e ) { /* A lost checkpoint may still leave our private flat directory. */ }
    foreach ( new \DirectoryIterator( $item->getPathname() ) as $file ) {
     if ( ! $file->isDot() && ( $file->isFile() || $file->isLink() ) && ! unlink( $file->getPathname() ) ) { throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) ); }
    }
    if ( ! rmdir( $item->getPathname() ) ) { throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) ); }
   }
   if ( ! is_multisite() ) { self::uninstall_site(); return; }
   // WordPress deletes a plugin globally, even if it was only site-activated.
   // Page through site IDs rather than the default first 100 sites.
   $limit = max( 1, min( 100, (int) apply_filters( 'filepafo_uninstall_site_page_size', 100 ) ) );
   $offset = 0;
   do {
    $sites = get_sites( array( 'fields' => 'ids', 'number' => $limit, 'offset' => $offset, 'orderby' => 'id', 'order' => 'ASC' ) );
    if ( ! is_array( $sites ) ) { throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) ); }
    foreach ( $sites as $site_id ) {
     switch_to_blog( (int) $site_id );
     try { self::uninstall_site(); } finally { restore_current_blog(); }
    }
    $offset += count( $sites );
   } while ( count( $sites ) === $limit );
  } finally { fclose( $lock ); }
 }
 public static function create( $form, $mode, $from = '', $to = '', $expected_count = 0 ) {
  $model = Adapter::form( $form );
  if ( ! in_array( $mode, array( 'all', 'manual' ), true ) || ! is_int( $expected_count ) ||
   ( 'manual' === $mode ? ( $expected_count < 1 || $expected_count > self::MANUAL_MAX ) : 0 !== $expected_count ) ) { throw new \RuntimeException( esc_html__( 'Invalid submission selection.', 'file-packs-for-forminator' ) ); }
  $lock = self::lock(); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   $old = get_user_meta( get_current_user_id(), self::owner_key(), true );
   if ( '' !== $old ) {
    $old_path = self::pointer_path( $old );
    if ( ! file_exists( $old_path ) && ! is_link( $old_path ) ) {
     // The exact pointer can outlive completed cleanup. Only a confirmed absent
     // directory may be forgotten; a corrupt or foreign task is never purged.
     delete_user_meta( get_current_user_id(), self::owner_key(), $old );
    } else {
     list( $old_path, $old_state ) = self::owned( $old );
     if ( $old_state['expires'] > time() && ! in_array( $old_state['status'], array( 'cancelled', 'expired' ), true ) ) {
      if ( 'ready' === $old_state['status'] ) { throw new \RuntimeException( esc_html__( 'A finished export is still available. Download it or explicitly delete it before starting another saved export.', 'file-packs-for-forminator' ) ); }
      throw new \RuntimeException( esc_html__( 'An export task already exists. Finish or cancel it before starting another.', 'file-packs-for-forminator' ) );
     }
     if ( $old_state['expires'] <= time() ) { $old_state['status'] = 'expired'; }
     self::save( $old_path, $old_state ); self::purge_step( $old_path, $old_state );
     if ( file_exists( $old_path ) || is_link( $old_path ) ) { throw new \RuntimeException( esc_html__( 'Previous export files are still being deleted. Refresh progress before starting another task.', 'file-packs-for-forminator' ) ); }
    }
   }
   // Re-check the actual scope under the same lock as predecessor handling.
   $ceiling = Adapter::scan( $form, $from, $to );
   $id = bin2hex( random_bytes( 16 ) ); $path = Package::private_root() . '/export-' . $id;
   if ( ! mkdir( $path, 0700 ) || ! chmod( $path, 0700 ) ) { throw new StorageException( esc_html__( 'Cannot prepare the package.', 'file-packs-for-forminator' ) ); }
   $state = array( 'schema' => 1, 'version' => VERSION, 'id' => $id, 'owner' => get_current_user_id(), 'locale' => determine_locale(), 'form' => (int) $form, 'mode' => $mode, 'from' => $from, 'to' => $to, 'ceiling' => $ceiling, 'cursor' => 0, 'status' => 'all' === $mode ? 'discovering' : 'selecting', 'chunks' => 0, 'total' => 0, 'checked' => 0, 'built' => 0, 'files' => 0, 'bytes' => 0, 'warnings' => 0, 'parts' => 0, 'completed_parts' => 0, 'check_chunk' => 0, 'check_offset' => 0, 'pending' => array(), 'pending_bytes' => 0, 'pending_files' => 0, 'pending_text' => 0, 'partial' => false, 'error' => '', 'created' => time(), 'updated' => time(), 'expires' => time() + self::RETENTION );
   $state['form_title'] = wp_html_excerpt( wp_strip_all_tags( (string) ( $model->settings['formName'] ?? $model->name ) ), 180, '…' );
   $state['blog'] = get_current_blog_id(); $state['warned_entries'] = 0;
   $state['expected_count'] = $expected_count;
   do { $state['batch_id'] = bin2hex( random_bytes( 16 ) ); } while ( $state['batch_id'] === $id );
   $state['batch_created_at'] = gmdate( 'c', $state['created'] );
   self::save( $path, $state ); update_user_meta( $state['owner'], self::owner_key(), $id );
   if ( get_user_meta( $state['owner'], self::owner_key(), true ) !== $id ) {
    $state['status'] = 'cancelled'; self::save( $path, $state ); self::purge_step( $path, $state );
    throw new StorageException( esc_html__( 'Could not save export progress.', 'file-packs-for-forminator' ) );
   }
   self::schedule( $id );
   wp_schedule_single_event( $state['expires'], 'filepafo_export_step', array( $id ) );
   return self::view( $state );
  } finally { fclose( $lock ); }
 }
 /** Sequence numbers make retries after a lost HTTP response idempotent. */
 public static function append( $id, $sequence, $ids ) {
  $lock = self::lock(); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   list( $path, $state ) = self::owned( $id );
   if ( VERSION !== $state['version'] || 'selecting' !== $state['status'] || $state['expires'] <= time() ||
    ! is_array( $ids ) || ! array_is_list( $ids ) || ! $ids || count( $ids ) > 100 || ! is_int( $sequence ) || $sequence > $state['chunks'] || $sequence < 0 ) { throw new \RuntimeException( esc_html__( 'Invalid submission selection.', 'file-packs-for-forminator' ) ); }
   foreach ( $ids as $entry ) { if ( ! is_int( $entry ) || $entry < 1 ) { throw new \RuntimeException( esc_html__( 'Invalid identifier.', 'file-packs-for-forminator' ) ); } }
   $ids = array_values( array_unique( $ids ) );
   $hash = hash( 'sha256', wp_json_encode( $ids ) );
   if ( $sequence < $state['chunks'] ) {
    $chunk = self::read( $path . '/ids-' . $sequence . '.json' );
    if ( ! hash_equals( $chunk['hash'], $hash ) ) { throw new \RuntimeException( esc_html__( 'The selection changed. Cancel this task and check again.', 'file-packs-for-forminator' ) ); }
    return self::view( $state );
   }
   // Bind the exact chunk before any marker can be written. If a request dies
   // mid-append, only the identical chunk may complete; a changed selection
   // must cancel and recheck rather than silently skip previously marked IDs.
   $intent = $path . '/intent-' . $sequence . '.json';
   if ( file_exists( $intent ) || is_link( $intent ) ) {
    $saved = self::read( $intent );
    if ( ! isset( $saved['hash'] ) || ! is_string( $saved['hash'] ) || ! hash_equals( $saved['hash'], $hash ) ) { throw new \RuntimeException( esc_html__( 'The selection changed. Cancel this task and check again.', 'file-packs-for-forminator' ) ); }
   }
   $unique = array();
   foreach ( $ids as $entry ) {
    $row = Adapter::entry( $state['form'], $entry );
    $date = substr( (string) $row->date_created_sql, 0, 10 );
    if ( $entry > $state['ceiling'] || ( $state['from'] && $date < $state['from'] ) || ( $state['to'] && $date > $state['to'] ) ) { throw new \RuntimeException( esc_html__( 'The selection changed. Cancel this task and check again.', 'file-packs-for-forminator' ) ); }
    $marker = $path . '/seen-' . $entry . '.json';
    if ( file_exists( $marker ) || is_link( $marker ) ) {
     $seen = self::read( $marker );
     if ( ! isset( $seen['sequence'] ) || ! is_int( $seen['sequence'] ) || $seen['sequence'] < 0 || $seen['sequence'] > $sequence ) { throw new StorageException( esc_html__( 'Export progress is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
     if ( $seen['sequence'] < $sequence ) { continue; }
     // Same-sequence marker is valid only with the frozen intent above.
     if ( ! is_file( $intent ) ) { throw new StorageException( esc_html__( 'Export progress is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
    }
    $unique[] = $entry;
   }
   // Every new committed sequence must contribute at least one previously unseen ID.
   // Exact replays of a committed sequence returned above; a no-progress new
   // sequence must not consume disk or advance the frozen checkpoint.
   if ( ! $unique || ! isset( $state['expected_count'] ) || ! is_int( $state['expected_count'] ) || $state['total'] + count( $unique ) > $state['expected_count'] ) { throw new \RuntimeException( esc_html__( 'Invalid submission selection.', 'file-packs-for-forminator' ) ); }
   self::write( $intent, array( 'hash' => $hash ) );
   foreach ( $unique as $entry ) { self::write( $path . '/seen-' . $entry . '.json', array( 'sequence' => $sequence ) ); }
   self::write( $path . '/ids-' . $sequence . '.json', array( 'ids' => $unique, 'hash' => $hash ) );
   ++$state['chunks']; $state['total'] += count( $unique ); self::save( $path, $state );
   // Committed retries read ids-N.json, not this temporary intent.
   @unlink( $intent );
   return self::view( $state );
  } finally { fclose( $lock ); }
 }
 public static function command( $id, $command, $partial = false, $confirm_id = '' ) {
  $lock = self::lock(); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   list( $path, $state ) = self::owned( $id );
   if ( 'delete' === $command ) {
    if ( 'ready' !== $state['status'] || ! is_string( $confirm_id ) || ! hash_equals( $state['id'], $confirm_id ) ) { throw new \RuntimeException( esc_html__( 'Confirm deletion of this exact finished export.', 'file-packs-for-forminator' ) ); }
    $state['status'] = 'cancelled';
   } elseif ( 'cancel' === $command ) {
    if ( 'ready' === $state['status'] ) { throw new \RuntimeException( esc_html__( 'Confirm deletion of this exact finished export.', 'file-packs-for-forminator' ) ); }
    $state['status'] = 'cancelled';
   } elseif ( $state['expires'] <= time() ) { throw new \RuntimeException( esc_html__( 'The export task expired. Check the selection again.', 'file-packs-for-forminator' ) ); }
   elseif ( VERSION !== $state['version'] ) { throw new \RuntimeException( esc_html__( 'The plugin changed during this export. Check the selection again.', 'file-packs-for-forminator' ) ); }
   elseif ( 'finish' === $command && 'selecting' === $state['status'] && $state['total'] ) {
    $intent = $path . '/intent-' . $state['chunks'] . '.json';
    if ( $state['total'] !== ( $state['expected_count'] ?? 0 ) || file_exists( $intent ) || is_link( $intent ) ) { throw new \RuntimeException( esc_html__( 'The manual selection is incomplete. Cancel this task and check the selection again.', 'file-packs-for-forminator' ) ); }
    $state['status'] = 'checking';
   }
   elseif ( 'start' === $command && 'review' === $state['status'] ) {
    if ( $state['warnings'] && ! $partial ) { throw new \RuntimeException( esc_html__( 'Review the warnings and explicitly accept an incomplete package.', 'file-packs-for-forminator' ) ); }
    $state['partial'] = $partial; $state['status'] = 'building';
   } else { throw new \RuntimeException( esc_html__( 'This export task cannot perform that action.', 'file-packs-for-forminator' ) ); }
   self::save( $path, $state ); self::schedule( $id ); return self::view( $state );
  } finally { fclose( $lock ); }
 }
 private static function part( $path, &$state ) {
  if ( ! $state['pending'] ) { return; }
  self::write( $path . '/part-' . $state['parts'] . '.json', array( 'entries' => $state['pending'], 'bytes' => $state['pending_bytes'], 'files' => $state['pending_files'], 'verified_bytes' => $state['pending_bytes'], 'verified_files' => $state['pending_files'] ) );
  ++$state['parts']; $state['pending'] = array(); $state['pending_bytes'] = 0; $state['pending_files'] = 0; $state['pending_text'] = 0;
 }
 /** One bounded pass, serialized site-wide; flock is released automatically after SIGKILL. */
 public static function run( $id ) {
  $lock = self::lock(); if ( ! $lock ) { self::schedule( $id ); return; }
  $previous = get_current_user_id(); $switched = false; $state = null;
  try {
   $path = self::path( $id ); $read = self::read( $path . '/state.json' );
   if ( ( $read['blog'] ?? 0 ) !== get_current_blog_id() ) { return; }
   self::valid_state( $read, $id ); $state = $read;
   if ( $state['expires'] <= time() ) { $state['status'] = 'expired'; }
   if ( in_array( $state['status'], array( 'cancelled', 'expired' ), true ) ) { self::purge_step( $path, $state ); return; }
   // Old ready files remain immutable. Incomplete legacy work is not resumed;
   // retain its checkpoint for an explicit owner cancellation/restart.
   if ( self::LEGACY_VERSION === $state['version'] ) { return; }
   if ( in_array( $state['status'], array( 'ready', 'review', 'error', 'selecting' ), true ) ) { return; }
   if ( 1 !== $state['schema'] || VERSION !== $state['version'] || ! get_user_by( 'id', $state['owner'] ) ) { throw new \RuntimeException( esc_html__( 'The plugin or export owner changed. Check the selection again.', 'file-packs-for-forminator' ) ); }
   wp_set_current_user( $state['owner'] ); Adapter::authorize();
   $switched = switch_to_locale( $state['locale'] );
   // Schedule recovery before work: a killed process still has another opportunity to resume.
   self::schedule( $id );
   if ( 'discovering' === $state['status'] ) {
    $ids = Adapter::scan( $state['form'], $state['from'], $state['to'], $state['cursor'], $state['ceiling'] );
    if ( $ids ) {
     self::write( $path . '/ids-' . $state['chunks'] . '.json', array( 'ids' => $ids ) );
     ++$state['chunks']; $state['total'] += count( $ids ); $state['cursor'] = max( $ids );
    } else {
     if ( ! $state['total'] ) { throw new \RuntimeException( esc_html__( 'No completed submissions match this period. Clear the period to see other submissions.', 'file-packs-for-forminator' ) ); }
     $state['status'] = 'checking';
    }
   } elseif ( 'checking' === $state['status'] ) {
    $deadline = microtime( true ) + 8; $steps = 0; $memory = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
    while ( $state['check_chunk'] < $state['chunks'] && $steps < 200 && microtime( true ) < $deadline && ( ! $steps || $memory <= 0 || memory_get_usage( true ) < $memory - 33554432 ) ) {
     $chunk = self::read( $path . '/ids-' . $state['check_chunk'] . '.json' );
     if ( $state['check_offset'] >= count( $chunk['ids'] ) ) { ++$state['check_chunk']; $state['check_offset'] = 0; continue; }
     $entry = $chunk['ids'][$state['check_offset']];
     $plan = Planner::build( $state['form'], array( $entry ) );
     // translators: %d: submission identifier.
     if ( $plan['bytes'] > self::PART_BYTES || $plan['file_count'] > self::PART_FILES || $plan['metadata_bytes'] > self::PART_TEXT ) { throw new \RuntimeException( esc_html( sprintf( __( 'Submission #%d exceeds the per-submission safety limit: 100 MiB of attachments, 500 attachments or 1 MiB of field data. Export it separately in a small selection.', 'file-packs-for-forminator' ), $entry ) ) ); }
     if ( count( $state['pending'] ) >= self::PART_ENTRIES || $state['pending_bytes'] + $plan['bytes'] > self::PART_BYTES || $state['pending_files'] + $plan['file_count'] > self::PART_FILES || $state['pending_text'] + $plan['metadata_bytes'] > self::PART_TEXT ) { self::part( $path, $state ); }
     $state['pending'][] = array( 'id' => $entry, 'fingerprint' => $plan['fingerprint'], 'warnings' => count( $plan['warnings'] ) );
     $state['pending_bytes'] += $plan['bytes']; $state['pending_files'] += $plan['file_count']; $state['pending_text'] += $plan['metadata_bytes'];
     $review = array( 'id' => $entry, 'summary' => Planner::summary( $plan['entries'][0] ), 'warnings' => $plan['warnings'], 'files' => $plan['file_count'], 'bytes' => $plan['bytes'] );
     foreach ( $review['warnings'] as &$warning ) { $warning['next_step'] = Planner::warning_help( $warning['reason'] ); } unset( $warning);
     self::write( $path . '/review-' . $state['checked'] . '.json', $review );
     if ( $review['warnings'] ) { self::write( $path . '/warning-' . $state['warned_entries'] . '.json', $review ); ++$state['warned_entries']; }
     ++$state['checked']; ++$state['check_offset']; ++$steps;
     $state['files'] += $plan['file_count']; $state['bytes'] += $plan['bytes']; $state['warnings'] += count( $plan['warnings'] );
     self::save( $path, $state );
    }
    if ( $state['check_chunk'] >= $state['chunks'] ) { self::part( $path, $state ); $state['status'] = 'review'; }
   } elseif ( 'building' === $state['status'] ) {
    $number = $state['completed_parts']; $part = self::read( $path . '/part-' . $number . '.json' );
    $plan = null;
    foreach ( $part['entries'] as $item ) {
     $fresh = Planner::build( $state['form'], array( $item['id'] ) );
     if ( ! hash_equals( $item['fingerprint'], $fresh['fingerprint'] ) ) { throw new \RuntimeException( esc_html__( 'The selected data changed. Cancel this task and check the selection again.', 'file-packs-for-forminator' ) ); }
     if ( null === $plan ) { $plan = $fresh; }
     else {
      $plan['entries'] = array_merge( $plan['entries'], $fresh['entries'] );
      $plan['warnings'] = array_merge( $plan['warnings'], $fresh['warnings'] );
      foreach ( array( 'bytes', 'file_count', 'metadata_bytes' ) as $key ) { $plan[$key] += $fresh[$key]; }
     }
    }
    unset( $fresh );
    // Package the exact bounded plans just compared; do not re-read unchecked field values.
    $disk = disk_free_space( $path );
    if ( false !== $disk && $disk < $plan['bytes'] * 3 + 33554432 ) { throw new StorageException( esc_html__( 'Not enough temporary disk space for this package.', 'file-packs-for-forminator' ) ); }
    $batch = self::batch( $state, $number + 1 );
    $package = new Package( $plan, $state['partial'], $id, $batch );
    try {
     do_action( 'filepafo_export_part_prepared', $id, $number );
     Adapter::authorize();
     $target = $path . '/archive-' . $number . '.zip';
     if ( is_link( $target ) || ! rename( $package->path(), $target ) || ! chmod( $target, 0600 ) ) { throw new StorageException( esc_html__( 'Could not save the finished archive.', 'file-packs-for-forminator' ) ); }
     $part['size'] = filesize( $target ); $part['sha256'] = hash_file( 'sha256', $target );
     if ( ! is_int( $part['size'] ) || ! is_string( $part['sha256'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $part['sha256'] ) ) { throw new StorageException( esc_html__( 'Could not save the finished archive.', 'file-packs-for-forminator' ) ); }
     $part['warnings'] = count( $package->plan['warnings'] );
     $part['files'] = $package->plan['file_count'];
     $part['bytes'] = $package->plan['bytes'];
     $state['files'] += $part['files'] - $part['verified_files'];
     $state['bytes'] += $part['bytes'] - $part['verified_bytes'];
     $state['warnings'] += $part['warnings'] - array_sum( array_column( $part['entries'], 'warnings' ) );
     $part['name'] = Package::part_name( $batch );
     self::write( $path . '/part-' . $number . '.json', $part );
     ++$state['completed_parts']; $state['built'] += count( $part['entries'] );
     if ( $state['completed_parts'] === $state['parts'] ) { $state['status'] = 'ready'; $state['expires'] = time() + self::RETENTION; }
    } finally { $package->cleanup(); }
   }
   self::save( $path, $state );
   if ( 'ready' === $state['status'] ) { wp_clear_scheduled_hook( 'filepafo_export_step', array( $id ) ); wp_schedule_single_event( $state['expires'], 'filepafo_export_step', array( $id ) ); }
  } catch ( \Throwable $e ) {
   if ( $state && isset( $path ) ) { $state['status'] = 'error'; $state['error'] = $e instanceof \RuntimeException ? $e->getMessage() : __( 'The export could not be completed. Check the environment and try again.', 'file-packs-for-forminator' ); self::save( $path, $state ); }
  } finally {
   // Evict only this process's runtime cache; never flush a shared persistent cache.
   if ( function_exists( 'wp_cache_flush_runtime' ) ) { wp_cache_flush_runtime(); }
   if ( $switched ) { restore_previous_locale(); } wp_set_current_user( $previous ); fclose( $lock );
  }
 }
 private static function batch( $state, $part_number ) {
  return array( 'batch_id' => $state['batch_id'], 'created_at' => $state['batch_created_at'], 'selection' => $state['mode'], 'from' => $state['from'], 'to' => $state['to'], 'part_number' => $part_number );
 }
 private static function view( $state ) {
  $legacy = self::LEGACY_VERSION === $state['version'];
  $view = array_intersect_key( $state, array_flip( array( 'id', 'form', 'form_title', 'mode', 'from', 'to', 'status', 'total', 'checked', 'built', 'files', 'bytes', 'warnings', 'parts', 'completed_parts', 'error', 'updated', 'expires' ) ) );
  $view['legacy'] = $legacy;
  if ( $legacy && ! in_array( $view['status'], array( 'ready', 'expired', 'cancelled' ), true ) ) { $view['status'] = 'restart_required'; }
  $view['next_sequence'] = (int) ( $state['chunks'] ?? 0 );
  $view['expected_count'] = $legacy ? null : (int) ( $state['expected_count'] ?? 0 );
  $view['batch_id'] = $legacy ? null : ( $state['batch_id'] ?? null );
  $view['batch_created_at'] = $legacy ? null : ( $state['batch_created_at'] ?? null );
  $view['manifest_available'] = ! $legacy && 'ready' === $view['status'] && $state['expires'] > time();
  return $view;
 }
 public static function status( $id ) {
  list( $path, $state ) = self::owned( $id );
  if ( $state['expires'] <= time() ) { $state['status'] = 'expired'; self::schedule( $id ); }
  return self::view( $state );
 }
 public static function tick( $id ) {
  $before = self::status( $id ); self::run( $id );
  if ( in_array( $before['status'], array( 'cancelled', 'expired' ), true ) && ! is_dir( Package::private_root() . '/export-' . $id ) ) { $before['cleanup_done'] = true; return $before; }
  return self::status( $id );
 }
 public static function review( $id, $page ) {
  list( $path, $state ) = self::owned( $id );
  if ( ! in_array( $state['status'], array( 'review', 'building', 'ready' ), true ) || $state['expires'] <= time() || ( self::LEGACY_VERSION === $state['version'] && 'ready' !== $state['status'] ) ) { throw new \RuntimeException( esc_html__( 'The export is not ready for review.', 'file-packs-for-forminator' ) ); }
  $rows = array(); $start = ( max( 1, $page ) - 1 ) * 10; $count = $state['warned_entries'] ?: $state['checked']; $prefix = $state['warned_entries'] ? '/warning-' : '/review-';
  for ( $i = $start; $i < min( $start + 10, $count ); ++$i ) { $rows[] = self::read( $path . $prefix . $i . '.json' ); }
  return array( 'rows' => $rows, 'page' => max( 1, $page ), 'pages' => max( 1, (int) ceil( $count / 10 ) ), 'warnings_only' => $state['warned_entries'] > 0 );
 }
 public static function parts( $id, $page ) {
  list( $path, $state ) = self::owned( $id );
  if ( 'ready' !== $state['status'] || $state['expires'] <= time() ) { throw new \RuntimeException( esc_html__( 'The archive is not available for download.', 'file-packs-for-forminator' ) ); }
  $rows = array(); $start = ( max( 1, $page ) - 1 ) * 10;
  for ( $i = $start; $i < min( $start + 10, $state['parts'] ); ++$i ) {
   $part = self::read( $path . '/part-' . $i . '.json' );
   $rows[] = array( 'number' => $i, 'name' => $part['name'], 'size' => $part['size'], 'sha256' => self::LEGACY_VERSION === $state['version'] ? null : ( $part['sha256'] ?? null ), 'submissions' => count( $part['entries'] ), 'files' => $part['files'], 'warnings' => $part['warnings'] );
  }
  return array( 'rows' => $rows, 'page' => max( 1, $page ), 'pages' => max( 1, (int) ceil( $state['parts'] / 10 ) ) );
 }
 public static function download( $id, $number ) {
  $lock = self::lock( true ); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   list( $path, $state ) = self::owned( $id );
   if ( 'ready' !== $state['status'] || $state['expires'] <= time() || $number < 0 || $number >= $state['parts'] ) { throw new \RuntimeException( esc_html__( 'The archive is not available for download.', 'file-packs-for-forminator' ) ); }
   $part = self::read( $path . '/part-' . $number . '.json' ); $file = $path . '/archive-' . $number . '.zip';
   if ( is_link( $file ) || ! is_file( $file ) || filesize( $file ) !== $part['size'] ) { throw new StorageException( esc_html__( 'The archive is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
   $fallback = 'file-pack-part-' . ( $number + 1 ) . '.zip';
   if ( VERSION === $state['version'] ) {
    $expected = Package::part_name( self::batch( $state, $number + 1 ) );
    if ( ( $part['name'] ?? null ) !== $expected ) { throw new StorageException( esc_html__( 'The archive is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
    $fallback = $expected;
    $digest = hash_file( 'sha256', $file );
    if ( ! isset( $part['sha256'] ) || ! is_string( $part['sha256'] ) || ! is_string( $digest ) || ! hash_equals( $part['sha256'], $digest ) ) { throw new StorageException( esc_html__( 'The archive is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
   }
   Adapter::authorize();
   if ( headers_sent() ) { throw new \RuntimeException( esc_html__( 'Another plugin interrupted the download. Please try again.', 'file-packs-for-forminator' ) ); }
   while ( ob_get_level() ) { ob_end_clean(); }
   nocache_headers(); header( 'Content-Type: application/zip' ); header( 'X-Content-Type-Options: nosniff' );
   header( 'Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode( $part['name'] ) );
   header( 'Content-Length: ' . $part['size'] ); readfile( $file );
  } finally { fclose( $lock ); }
 }
 public static function download_manifest( $id ) {
  $lock = self::lock( true ); if ( ! $lock ) { throw new \RuntimeException( esc_html__( 'Another export step is running. Try again shortly.', 'file-packs-for-forminator' ) ); }
  try {
   list( $path, $state ) = self::owned( $id );
   if ( VERSION !== $state['version'] || 'ready' !== $state['status'] || $state['expires'] <= time() || $state['parts'] < 1 || $state['completed_parts'] !== $state['parts'] ) { throw new \RuntimeException( esc_html__( 'The archive is not available for download.', 'file-packs-for-forminator' ) ); }
   $batch = self::batch( $state, 1 );
   // Validate the same metadata used by the part writer, not user input.
   Package::part_name( $batch );
   $manifest = array( 'schema_version' => 1, 'batch' => array( 'id' => $batch['batch_id'], 'created_at' => $batch['created_at'], 'selection' => $batch['selection'], 'period' => array( 'from' => $batch['from'] ?: null, 'to' => $batch['to'] ?: null ) ),
    'part_count' => $state['parts'], 'part_name_pattern' => 'file-packs-' . $batch['batch_id'] . '-part-{number, at least four digits}.zip',
    'totals' => array( 'submissions' => $state['built'], 'files' => $state['files'], 'bytes' => $state['bytes'], 'warnings' => $state['warnings'] ),
    'part_list_complete' => false, 'parts' => array() );
   // A manifest always has exact final totals and the sequence convention.
   // Keep the optional detailed list bounded; very large jobs still have
   // their complete paginated authenticated part list and per-part data.json.
   if ( $state['parts'] <= self::MANIFEST_LIST_LIMIT ) {
    $deadline = microtime( true ) + 8; $items = array(); $sum = array( 'submissions' => 0, 'files' => 0, 'bytes' => 0, 'warnings' => 0 );
    for ( $i = 0; $i < $state['parts']; ++$i ) {
     if ( microtime( true ) > $deadline ) { $items = array(); break; }
     $part = self::read( $path . '/part-' . $i . '.json' );
     $name = Package::part_name( self::batch( $state, $i + 1 ) );
     if ( ( $part['name'] ?? null ) !== $name || ! isset( $part['size'], $part['sha256'], $part['entries'], $part['files'], $part['bytes'], $part['warnings'] ) ||
      ! is_int( $part['size'] ) || $part['size'] < 1 || ! is_string( $part['sha256'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $part['sha256'] ) ||
      ! is_array( $part['entries'] ) || ! is_int( $part['files'] ) || $part['files'] < 0 || ! is_int( $part['bytes'] ) || $part['bytes'] < 0 || ! is_int( $part['warnings'] ) || $part['warnings'] < 0 ) { throw new StorageException( esc_html__( 'The archive is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
     $sum['submissions'] += count( $part['entries'] ); $sum['files'] += $part['files']; $sum['bytes'] += $part['bytes']; $sum['warnings'] += $part['warnings'];
     $items[] = array( 'number' => $i + 1, 'name' => $name, 'size' => $part['size'], 'sha256' => $part['sha256'], 'submissions' => count( $part['entries'] ), 'files' => $part['files'], 'warnings' => $part['warnings'] );
    }
    if ( count( $items ) === $state['parts'] ) {
     if ( $sum !== $manifest['totals'] ) { throw new StorageException( esc_html__( 'The archive is unavailable. Check the selection again.', 'file-packs-for-forminator' ) ); }
     $manifest['part_list_complete'] = true; $manifest['parts'] = $items;
    }
   }
   $json = wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR );
   if ( ! is_string( $json ) || strlen( $json ) > 4194304 ) { throw new StorageException( esc_html__( 'Export progress data is too large.', 'file-packs-for-forminator' ) ); }
   Adapter::authorize();
   if ( headers_sent() ) { throw new \RuntimeException( esc_html__( 'Another plugin interrupted the download. Please try again.', 'file-packs-for-forminator' ) ); }
   while ( ob_get_level() ) { ob_end_clean(); }
   nocache_headers(); header( 'Content-Type: application/json; charset=UTF-8' ); header( 'X-Content-Type-Options: nosniff' );
   header( 'Content-Disposition: attachment; filename="file-packs-' . $batch['batch_id'] . '-manifest.json"' );
   header( 'Content-Length: ' . strlen( $json ) ); echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON attachment from validated private job metadata.
  } finally { fclose( $lock ); }
 }
 private static function purge_step( $path, &$state ) {
  Package::recover_task( $state['id'], $state['owner'] );
  $count = 0;
  foreach ( new \DirectoryIterator( $path ) as $file ) {
   if ( $file->isDot() || 'state.json' === $file->getFilename() ) { continue; }
   if ( ( ! $file->isFile() && ! $file->isLink() ) || ! unlink( $file->getPathname() ) ) { throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) ); }
   if ( ++$count >= 200 ) { self::save( $path, $state ); self::schedule( $state['id'] ); return; }
  }
  if ( ! unlink( $path . '/state.json' ) || ! rmdir( $path ) ) {
   // Keep the owner pointer and checkpoint if cleanup did not finish.
   if ( is_dir( $path ) && ! is_link( $path ) && realpath( $path ) === $path ) { self::save( $path, $state ); }
   throw new StorageException( esc_html__( 'Could not clean private export files.', 'file-packs-for-forminator' ) );
  }
  delete_user_meta( $state['owner'], self::owner_key( $state['blog'] ), $state['id'] );
  wp_clear_scheduled_hook( 'filepafo_export_step', array( $state['id'] ) );
 }
}
