<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezgmaplocation
 */

$Module = array( 'name' => 'ezgmaplocation' );

// The address search of the OpenStreetMap map. No policy function: site.ini [RoleSettings]
// PolicyOmitList[]=ezgmaplocation/geocode, the view checks the user itself.
$ViewList = array();
$ViewList['geocode'] = array(
    'script' => 'geocode.php',
    'params' => array(),
);

$FunctionList = array();
