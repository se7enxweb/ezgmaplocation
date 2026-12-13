<?php
/**
 * File containing the ezgmlNominatim class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezgmaplocation
 */

/**
 * The address search of the OpenStreetMap provider: asks a Nominatim server for the point of an
 * address (search) and the address of a point (reverse), on behalf of the browser.
 *
 * It keeps to the Nominatim usage policy (https://operations.osmfoundation.org/policies/nominatim/):
 * one request a second at most (a lock file serializes the requests of this server), every answer
 * cached ([OSMSettings] CacheTTL, 30 days by default) and an identifying User-Agent that names the
 * software, never a person. The language of the answer follows the siteaccess locale.
 */
class ezgmlNominatim
{
    /** The longest address accepted. */
    const MAX_QUERY_LENGTH = 255;

    /**
     * The provider the templates use: 'google' or 'osm'. [GMapSettings] Provider=auto (or anything
     * unknown) is google with an ApiKey and osm without one.
     *
     * @return string
     */
    public static function provider()
    {
        $ini = eZINI::instance( 'ezgmaplocation.ini' );
        $provider = $ini->hasVariable( 'GMapSettings', 'Provider' ) ? trim( $ini->variable( 'GMapSettings', 'Provider' ) ) : 'auto';
        if ( $provider === 'google' || $provider === 'osm' )
        {
            return $provider;
        }
        $key = $ini->hasVariable( 'GMapSettings', 'ApiKey' ) ? trim( $ini->variable( 'GMapSettings', 'ApiKey' ) ) : '';
        return $key !== '' ? 'google' : 'osm';
    }

    /**
     * The point of an address. When the address as typed finds nothing, simpler forms are tried in turn: without
     * the unit (Apt, Suite, Unit, #), as a structured search (street, city, state, country), street and city, and
     * last postal code, city and state. A hit from a simpler form is marked approximate.
     *
     * @param string $query
     * @return array|null array( 'found' => bool, 'lat' => float, 'lng' => float, 'address' => string,
     *                    'approximate' => bool, 'match' => string ), null when Nominatim could not be asked
     */
    public static function search( $query )
    {
        $query = trim( preg_replace( '/\s+/u', ' ', (string)$query ) );
        if ( $query === '' || mb_strlen( $query, 'UTF-8' ) > self::MAX_QUERY_LENGTH )
        {
            return array( 'found' => false );
        }
        $failed = false;
        foreach ( self::searchAttempts( $query ) as $i => $params )
        {
            $data = self::request( '/search', $params + array( 'format' => 'jsonv2', 'limit' => 1, 'addressdetails' => 1 ) );
            if ( !is_array( $data ) )
            {
                $failed = true;
                continue;
            }
            if ( isset( $data[0]['lat'], $data[0]['lon'] ) )
            {
                $name = isset( $data[0]['display_name'] ) ? (string)$data[0]['display_name'] : $query;
                return array(
                    'found' => true,
                    'lat' => (float)$data[0]['lat'],
                    'lng' => (float)$data[0]['lon'],
                    'address' => $name,
                    'approximate' => $i > 0,
                    'match' => self::shortName( $data[0], $name ),
                );
            }
        }
        return $failed ? null : array( 'found' => false );
    }

    /**
     * The searches tried for one address, the address as typed first, each one only once.
     *
     * @param string $query
     * @return array[] Nominatim parameters (q=... or street/city/state/postalcode/country)
     */
    public static function searchAttempts( $query )
    {
        $attempts = array( array( 'q' => $query ) );
        $p = self::parseAddress( $query );
        $add = function ( array $params ) use ( &$attempts )
        {
            $params = array_filter( $params, 'strlen' );
            if ( $params && !in_array( $params, $attempts, true ) )
            {
                $attempts[] = $params;
            }
        };
        $add( array( 'q' => $p['clean'] ) );
        if ( $p['street'] !== '' && ( $p['city'] !== '' || $p['postalcode'] !== '' ) )
        {
            $add( array( 'street' => $p['street'], 'city' => $p['city'], 'state' => $p['state'],
                         'postalcode' => $p['postalcode'], 'country' => $p['country'] ) );
        }
        if ( $p['street'] !== '' && $p['city'] !== '' )
        {
            $add( array( 'q' => $p['street'] . ', ' . $p['city'] ) );
        }
        if ( $p['city'] !== '' || $p['postalcode'] !== '' )
        {
            $add( array( 'city' => $p['city'], 'state' => $p['state'], 'postalcode' => $p['postalcode'], 'country' => $p['country'] ) );
        }
        return $attempts;
    }

    /**
     * Splits a free-form address: clean (without the unit, state codes upper case, single commas), street (house
     * number and street), city, state, postalcode and country. Parts it cannot tell are empty.
     *
     * @param string $query
     * @return array
     */
    public static function parseAddress( $query )
    {
        $states = 'AL|AK|AZ|AR|CA|CO|CT|DE|DC|FL|GA|HI|ID|IL|IN|IA|KS|KY|LA|ME|MD|MA|MI|MN|MS|MO|MT|NE|NV|NH|NJ|NM|NY|NC|ND|OH|OK|OR|PA|RI|SC|SD|TN|TX|UT|VT|VA|WA|WV|WI|WY|PR';
        // the unit: "Apt 905", "Apartment 5B", "Unit 3", "Suite 200", "Ste. 4", "# 12", "No. 7"
        $s = preg_replace( '/(?:,\s*)?(?:\b(?:apt|apartment|unit|suite|ste|no|fl|floor|rm|room|bldg|building)\b\.?|#)\s*#?\s*[0-9a-z][0-9a-z\-]*\b/iu', '', $query );
        $s = preg_replace( '/\s*,\s*/u', ', ', trim( preg_replace( '/\s+/u', ' ', $s ) ) );
        $s = trim( preg_replace( '/(,\s*)+/u', ', ', $s ), ' ,' );
        $s = preg_replace_callback( '/\b(' . $states . ')\b/iu', function ( $m ) { return strtoupper( $m[1] ); }, $s );

        $out = array( 'clean' => $s, 'street' => '', 'city' => '', 'state' => '', 'postalcode' => '', 'country' => '' );
        $rest = $s;
        if ( preg_match( '/[,\s]+(USA|U\.S\.A\.|US|United States(?: of America)?)\s*$/iu', $rest, $m ) )
        {
            $out['country'] = 'USA';
            $rest = substr( $rest, 0, -strlen( $m[0] ) );
        }
        if ( preg_match( '/[,\s]+(\d{5})(?:-\d{4})?\s*$/u', $rest, $m ) )
        {
            $out['postalcode'] = $m[1];
            $rest = substr( $rest, 0, -strlen( $m[0] ) );
        }
        if ( preg_match( '/[,\s]+(' . $states . ')\s*$/u', $rest, $m ) )
        {
            $out['state'] = $m[1];
            $out['country'] = $out['country'] !== '' ? $out['country'] : 'USA';
            $rest = substr( $rest, 0, -strlen( $m[0] ) );
        }
        if ( $out['postalcode'] === '' && preg_match( '/[,\s]+(\d{5})(?:-\d{4})?\s*$/u', $rest, $m ) )
        {
            $out['postalcode'] = $m[1];
            $rest = substr( $rest, 0, -strlen( $m[0] ) );
        }
        $rest = trim( $rest, ' ,' );
        $parts = array_values( array_filter( array_map( 'trim', explode( ',', $rest ) ), 'strlen' ) );
        if ( count( $parts ) >= 2 )
        {
            $out['street'] = $parts[0];
            $out['city'] = $parts[count( $parts ) - 1];
        }
        else if ( count( $parts ) === 1 )
        {
            // "15154 65th Ave S Seattle": the street ends with its type word (and a direction), the city follows
            $types = 'ave|avenue|st|street|rd|road|blvd|boulevard|dr|drive|ln|lane|way|ct|court|pl|place|pkwy|parkway|hwy|highway|ter|terrace|cir|circle|loop|trl|trail|sq|square';
            if ( preg_match( '/^(\d[\w\-]*\s+.*?\b(?:' . $types . ')\b\.?(?:\s+(?:N|S|E|W|NE|NW|SE|SW)\b\.?)?)\s+(.+)$/iu', $parts[0], $m ) )
            {
                $out['street'] = trim( $m[1] );
                $out['city'] = trim( $m[2] );
            }
            else if ( preg_match( '/^\d/u', $parts[0] ) )
            {
                $out['street'] = $parts[0];
            }
            else
            {
                $out['city'] = $parts[0];
            }
        }
        return $out;
    }

    /**
     * A short name of a hit: house number and road, the town, the state ("15154 65th Ave S, Tukwila, Washington").
     *
     * @param array $hit
     * @param string $fallback
     * @return string
     */
    protected static function shortName( array $hit, $fallback )
    {
        $a = isset( $hit['address'] ) && is_array( $hit['address'] ) ? $hit['address'] : array();
        $pick = function ( array $keys ) use ( $a )
        {
            foreach ( $keys as $k )
                if ( isset( $a[$k] ) && $a[$k] !== '' )
                    return (string)$a[$k];
            return '';
        };
        $road = trim( $pick( array( 'house_number' ) ) . ' ' . $pick( array( 'road', 'pedestrian', 'neighbourhood', 'suburb' ) ) );
        $parts = array_filter( array( $road, $pick( array( 'city', 'town', 'village', 'hamlet', 'municipality', 'county' ) ),
                                      $pick( array( 'state', 'region' ) ) ), 'strlen' );
        return $parts ? implode( ', ', $parts ) : $fallback;
    }

    /**
     * The address of a point.
     *
     * @param float $lat
     * @param float $lng
     * @return array|null array( 'found' => bool, 'address' => string ), null on failure
     */
    public static function reverse( $lat, $lng )
    {
        if ( !is_numeric( $lat ) || !is_numeric( $lng ) || abs( (float)$lat ) > 90 || abs( (float)$lng ) > 180 )
        {
            return array( 'found' => false );
        }
        // about one meter: the same spot asked twice hits the cache
        $params = array( 'lat' => sprintf( '%.5F', (float)$lat ), 'lon' => sprintf( '%.5F', (float)$lng ), 'format' => 'jsonv2', 'zoom' => 18 );
        $data = self::request( '/reverse', $params );
        if ( !is_array( $data ) )
        {
            return null;
        }
        if ( !isset( $data['display_name'] ) )
        {
            return array( 'found' => false );
        }
        return array( 'found' => true, 'address' => (string)$data['display_name'] );
    }

    /**
     * The language of the answers: the HTTP locale of the siteaccess (en-GB), then its language (en).
     *
     * @return string
     */
    public static function acceptLanguage()
    {
        $code = '';
        if ( class_exists( 'eZLocale' ) )
        {
            $code = (string)eZLocale::instance()->httpLocaleCode();
        }
        if ( $code === '' )
        {
            return 'en';
        }
        $parts = explode( '-', $code );
        return $parts[0] !== $code ? $code . ',' . $parts[0] . ';q=0.9' : $code;
    }

    /**
     * The User-Agent: [OSMSettings] UserAgent, or the software and its versions.
     *
     * @return string
     */
    public static function userAgent()
    {
        $ini = eZINI::instance( 'ezgmaplocation.ini' );
        $agent = $ini->hasVariable( 'OSMSettings', 'UserAgent' ) ? trim( $ini->variable( 'OSMSettings', 'UserAgent' ) ) : '';
        if ( $agent !== '' )
        {
            return $agent;
        }
        $kernel = class_exists( 'eZPublishSDK' ) ? eZPublishSDK::version() : '';
        $info = class_exists( 'ezgmaplocationInfo' ) ? ezgmaplocationInfo::info() : array();
        $own = isset( $info['Version'] ) ? $info['Version'] : '';
        return 'Exponential' . ( $kernel !== '' ? '/' . $kernel : '' ) . ' ezgmaplocation' . ( $own !== '' ? '/' . $own : '' )
            . ' (+https://github.com/se7enxweb/ezgmaplocation)';
    }

    /**
     * One request to Nominatim, from the cache when it is there.
     *
     * @param string $path
     * @param array $params
     * @return array|null the decoded answer, null when Nominatim could not be asked
     */
    protected static function request( $path, array $params )
    {
        $ini = eZINI::instance( 'ezgmaplocation.ini' );
        $setting = function ( $name, $default ) use ( $ini )
        {
            return $ini->hasVariable( 'OSMSettings', $name ) ? trim( $ini->variable( 'OSMSettings', $name ) ) : $default;
        };
        $base = rtrim( $setting( 'GeocodeURL', 'https://nominatim.openstreetmap.org' ), '/' );
        $email = $setting( 'Email', '' );
        if ( $email !== '' )
        {
            $params['email'] = $email;
        }
        $ttl = (int)$setting( 'CacheTTL', 2592000 );
        $timeout = max( 1, (int)$setting( 'Timeout', 8 ) );
        $language = self::acceptLanguage();
        $url = $base . $path . '?' . http_build_query( $params, '', '&' );

        $key = md5( $url . '|' . $language );
        $cacheFile = eZSys::cacheDirectory() . '/ezgmaplocation/nominatim/' . substr( $key, 0, 2 ) . '/' . $key . '.json';
        $cache = eZClusterFileHandler::instance( $cacheFile );
        if ( $ttl > 0 && $cache->fileExists( $cacheFile ) && $cache->mtime() > time() - $ttl )
        {
            $data = json_decode( (string)$cache->fetchContents(), true );
            if ( is_array( $data ) )
            {
                return $data;
            }
        }

        $body = self::throttled( function () use ( $url, $language, $timeout )
        {
            return ezgmlNominatim::fetch( $url, $language, $timeout );
        } );
        if ( $body === null )
        {
            return null;
        }
        $data = json_decode( $body, true );
        // a point without an address is an answer too ({"error":"Unable to geocode"}), and is cached
        if ( !is_array( $data ) )
        {
            eZDebug::writeWarning( 'Nominatim gave no usable answer for ' . $path, __METHOD__ );
            return null;
        }
        if ( $ttl > 0 )
        {
            $cache->storeContents( json_encode( $data ), 'ezgmaplocation', 'json', true );
        }
        return $data;
    }

    /**
     * Runs $request at least one second after the previous request of this server ended (a lock
     * file in the cache directory serializes them, across processes).
     *
     * @param callable $request
     * @return mixed what $request returns
     */
    protected static function throttled( $request )
    {
        $dir = eZSys::cacheDirectory() . '/ezgmaplocation';
        if ( !is_dir( $dir ) )
        {
            eZDir::mkdir( $dir, false, true );
        }
        $handle = @fopen( $dir . '/nominatim.lock', 'c+' );
        if ( !$handle )
        {
            eZDebug::writeError( 'Cannot open the Nominatim lock file in ' . $dir, __METHOD__ );
            return null;
        }
        flock( $handle, LOCK_EX );
        $last = (float)stream_get_contents( $handle );
        $wait = $last + 1.0 - microtime( true );
        if ( $wait > 0 )
        {
            usleep( (int)min( 1000000, $wait * 1000000 ) );
        }
        $result = call_user_func( $request );
        ftruncate( $handle, 0 );
        rewind( $handle );
        fwrite( $handle, sprintf( '%.6F', microtime( true ) ) );
        fflush( $handle );
        flock( $handle, LOCK_UN );
        fclose( $handle );
        return $result;
    }

    /**
     * The body of a GET request, null on any failure.
     *
     * @param string $url
     * @param string $language
     * @param int $timeout
     * @return string|null
     */
    public static function fetch( $url, $language, $timeout )
    {
        $headers = array( 'Accept: application/json', 'Accept-Language: ' . $language );
        $agent = self::userAgent();
        if ( function_exists( 'curl_init' ) )
        {
            $ch = curl_init( $url );
            curl_setopt_array( $ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_USERAGENT => $agent,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            ) );
            $body = curl_exec( $ch );
            $status = (int)curl_getinfo( $ch, CURLINFO_HTTP_CODE );
            $error = curl_error( $ch );
            if ( PHP_VERSION_ID < 80000 )
            {
                curl_close( $ch );
            }
            if ( $body === false || $status !== 200 )
            {
                eZDebug::writeWarning( "Nominatim request failed (HTTP $status) $error", __METHOD__ );
                return null;
            }
            return (string)$body;
        }
        $context = stream_context_create( array( 'http' => array(
            'method' => 'GET',
            'header' => implode( "\r\n", $headers ),
            'user_agent' => $agent,
            'timeout' => $timeout,
            'follow_location' => 0,
            'ignore_errors' => false,
        ) ) );
        $body = @file_get_contents( $url, false, $context );
        if ( $body === false )
        {
            eZDebug::writeWarning( 'Nominatim request failed', __METHOD__ );
            return null;
        }
        return (string)$body;
    }
}
