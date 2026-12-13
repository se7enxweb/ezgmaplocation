<?php
/**
 * ezgmaplocation/geocode: the address search of the OpenStreetMap map, as JSON.
 *
 *   ?q=<address>             -> {"found":true,"lat":47.6,"lng":-122.3,"address":"..."}
 *   ?lat=<lat>&lng=<lng>     -> {"found":true,"address":"..."}
 *
 * Asks Nominatim through ezgmlNominatim (cached, one request a second). Signed-in users only, unless
 * ezgmaplocation.ini [OSMSettings] AnonymousGeocode=enabled; only with the osm provider.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezgmaplocation
 */

$http = eZHTTPTool::instance();
$ini = eZINI::instance( 'ezgmaplocation.ini' );

$status = 200;
if ( ezgmlNominatim::provider() !== 'osm' )
{
    $status = 404;
    $result = array( 'error' => 'not-available' );
}
else if ( !eZUser::currentUser()->isRegistered()
          && !( $ini->hasVariable( 'OSMSettings', 'AnonymousGeocode' ) && $ini->variable( 'OSMSettings', 'AnonymousGeocode' ) === 'enabled' ) )
{
    $status = 403;
    $result = array( 'error' => 'sign-in' );
}
else if ( $http->hasGetVariable( 'q' ) )
{
    $result = ezgmlNominatim::search( (string)$http->getVariable( 'q' ) );
}
else if ( $http->hasGetVariable( 'lat' ) && $http->hasGetVariable( 'lng' ) )
{
    $result = ezgmlNominatim::reverse( $http->getVariable( 'lat' ), $http->getVariable( 'lng' ) );
}
else
{
    $status = 400;
    $result = array( 'error' => 'q or lat and lng' );
}
if ( $result === null )
{
    $status = 502;
    $result = array( 'error' => 'unavailable' );
}

http_response_code( $status );
header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: private, no-store' );
header( 'X-Content-Type-Options: nosniff' );
echo json_encode( $result );
eZExecution::cleanExit();
