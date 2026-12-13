<?php
/**
 * The OpenStreetMap provider, read as files (no kernel, no database, no browser):
 *
 *   php extension/ezgmaplocation/tests/ezgmaplocation_osm_provider_test.php
 *
 *  OSM-01 - the INI declares [GMapSettings] Provider=auto and [OSMSettings] TileURL, Attribution, GeocodeURL, Email,
 *           UserAgent, CacheTTL (30 days), AnonymousGeocode=disabled; Email and UserAgent are empty
 *  OSM-02 - Leaflet is shipped with the extension (script, stylesheet, marker images) with its BSD-2-Clause license
 *  OSM-03 - the edit and view templates choose the provider through ezgmaplocation/provider.tpl and load Leaflet
 *           from the extension (ezscript_require/ezcss_require), never from a CDN
 *  OSM-04 - the script draws the Leaflet map and asks only this site's geocode view (data-ezgml-geocode-url), never
 *           Nominatim directly; Enter in the address field does not send the form
 *  OSM-05 - the geocode view needs no policy (PolicyOmitList) and refuses anonymous users unless enabled; the module
 *           is registered
 *  OSM-06 - ezgmlNominatim caches the answers, waits one second between requests, sends Accept-Language and a
 *           User-Agent that names the software only
 *  OSM-07 - an address that finds nothing is tried again without its unit (Apt, Suite, #), as a structured search,
 *           as street and city, and as postal code, city and state
 *
 * Prints PASS/FAIL per check and a summary; the exit code is 1 on a failure.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

$failures = 0;
function osmCheck( $ok, $message )
{
    global $failures;
    echo ( $ok ? 'PASS' : 'FAIL' ), ": $message\n";
    if ( !$ok )
        $failures++;
}
function osmRead( $root, $path )
{
    return (string)@file_get_contents( $root . '/' . $path );
}

$root = dirname( __DIR__ );

$ini = osmRead( $root, 'settings/ezgmaplocation.ini.append.php' );
$ok = preg_match( '/^Provider=auto$/m', $ini ) && preg_match( '/^\[OSMSettings\]$/m', $ini )
    && preg_match( '#^TileURL=https://tile\.openstreetmap\.org/\{z\}/\{x\}/\{y\}\.png$#m', $ini )
    && preg_match( '/^Attribution=.*OpenStreetMap/m', $ini ) && preg_match( '#^GeocodeURL=https://nominatim\.openstreetmap\.org$#m', $ini )
    && preg_match( '/^Email=$/m', $ini ) && preg_match( '/^UserAgent=$/m', $ini )
    && preg_match( '/^CacheTTL=2592000$/m', $ini ) && preg_match( '/^AnonymousGeocode=disabled$/m', $ini );
osmCheck( $ok, 'OSM-01 Provider=auto and the [OSMSettings] defaults, no contact data by default' );

$ok = true;
foreach ( array( 'design/standard/javascript/leaflet/leaflet.js', 'design/standard/javascript/leaflet/LICENSE',
                 'design/standard/stylesheets/leaflet/leaflet.css', 'design/standard/stylesheets/leaflet/LICENSE',
                 'design/standard/stylesheets/leaflet/images/marker-icon.png', 'design/standard/stylesheets/leaflet/images/marker-icon-2x.png',
                 'design/standard/stylesheets/leaflet/images/marker-shadow.png' ) as $file )
    $ok = $ok && is_file( $root . '/' . $file );
$ok = $ok && strpos( osmRead( $root, 'design/standard/javascript/leaflet/LICENSE' ), 'BSD 2-Clause' ) !== false
          && strpos( osmRead( $root, 'design/standard/javascript/leaflet/leaflet.js' ), 'Leaflet 1.9.4' ) !== false;
osmCheck( $ok, 'OSM-02 Leaflet 1.9.4 is in the extension with its license and marker images' );

$bad = array();
foreach ( array( 'edit', 'view' ) as $kind )
{
    $s = osmRead( $root, "design/standard/templates/content/datatype/$kind/ezgmaplocation.tpl" );
    if ( strpos( $s, "{include uri='design:ezgmaplocation/provider.tpl'}" ) === false
         || strpos( $s, "ezscript_require( array( 'exp::core', 'leaflet/leaflet.js', 'ezgmaplocation_map.js' ) )" ) === false
         || strpos( $s, "ezcss_require( array( 'leaflet/leaflet.css', 'ezgmaplocation.css' ) )" ) === false
         || strpos( $s, "design:ezgmaplocation/map_attributes.tpl" ) === false
         || preg_match( '#unpkg|cdnjs|jsdelivr|leafletjs\.com#i', $s ) )
        $bad[] = $kind;
}
$attrs = osmRead( $root, 'design/standard/templates/ezgmaplocation/map_attributes.tpl' );
if ( strpos( $attrs, "'ezgmaplocation/geocode'|ezurl" ) === false || strpos( $attrs, 'data-ezgml-tile-url' ) === false )
    $bad[] = 'map_attributes';
osmCheck( !$bad, 'OSM-03 the templates choose the provider and load Leaflet from the extension' . ( $bad ? ': ' . implode( ', ', $bad ) : '' ) );

$js = osmRead( $root, 'design/standard/javascript/ezgmaplocation_map.js' );
osmCheck( strpos( $js, 'L.map(' ) !== false && strpos( $js, 'L.tileLayer(' ) !== false && strpos( $js, "draggable: draggable" ) !== false
          && strpos( $js, 'opt.geocodeUrl' ) !== false && strpos( $js, "'dragend'" ) !== false && strpos( $js, "e.key === 'Enter'" ) !== false
          && stripos( $js, 'nominatim.openstreetmap.org' ) === false,
          'OSM-04 Leaflet map, draggable marker, search and reverse search through this site only, Enter searches' );

$site = osmRead( $root, 'settings/site.ini.append.php' );
$module = osmRead( $root, 'settings/module.ini.append.php' );
$view = osmRead( $root, 'modules/ezgmaplocation/geocode.php' );
osmCheck( strpos( $site, 'PolicyOmitList[]=ezgmaplocation/geocode' ) !== false && strpos( $module, 'ModuleList[]=ezgmaplocation' ) !== false
          && strpos( $view, 'isRegistered()' ) !== false && strpos( $view, "'AnonymousGeocode'" ) !== false
          && strpos( $view, "ezgmlNominatim::provider() !== 'osm'" ) !== false,
          'OSM-05 the geocode view needs no policy, refuses anonymous users by default and only serves the osm provider' );

$class = osmRead( $root, 'classes/ezgmlnominatim.php' );
osmCheck( strpos( $class, 'eZClusterFileHandler::instance' ) !== false && strpos( $class, 'flock( $handle, LOCK_EX )' ) !== false
          && strpos( $class, '$last + 1.0' ) !== false && strpos( $class, "'Accept-Language: '" ) !== false
          && strpos( $class, "'Exponential'" ) !== false && strpos( $class, 'eZSys::hostname' ) === false
          && strpos( $class, 'siteURL' ) === false,
          'OSM-06 cached, one request a second, Accept-Language, a User-Agent that names the software only' );

// the parser only, no kernel: the class file has no top-level code
require_once $root . '/classes/ezgmlnominatim.php';
$p = ezgmlNominatim::parseAddress( '1200 12th Ave S Apt 905 Seattle, Wa USA' );
$a = ezgmlNominatim::searchAttempts( '1200 12th Ave S Apt 905 Seattle, Wa USA' );
$q = ezgmlNominatim::parseAddress( '500 Main Street, Suite 200, Springfield, IL 62701' );
$r = ezgmlNominatim::parseAddress( '42 Elm Rd #3B, Portland, OR' );
osmCheck( $p['street'] === '1200 12th Ave S' && $p['city'] === 'Seattle' && $p['state'] === 'WA' && $p['country'] === 'USA'
          && $p['clean'] === '1200 12th Ave S Seattle, WA USA'
          && count( $a ) === 5 && $a[0] === array( 'q' => '1200 12th Ave S Apt 905 Seattle, Wa USA' )
          && isset( $a[2]['street'] ) && $a[4] === array( 'city' => 'Seattle', 'state' => 'WA', 'country' => 'USA' )
          && $q['street'] === '500 Main Street' && $q['city'] === 'Springfield' && $q['state'] === 'IL' && $q['postalcode'] === '62701'
          && $r['street'] === '42 Elm Rd' && $r['city'] === 'Portland' && $r['state'] === 'OR',
          'OSM-07 the fallbacks: without the unit, structured, street and city, city and state' );

echo $failures ? "FAIL: $failures\n" : "PASS: all\n";
exit( $failures ? 1 : 0 );
