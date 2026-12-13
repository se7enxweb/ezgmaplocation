{if is_unset( $width )}
    {def $width=500}
{/if}
{if is_unset( $height )}
    {def $height=280}
{/if}

{* Make sure to normalize floats from db  *}
{* PHP 8.3 version or PHP 8.5 version *}
{* def $latitude  = $attribute.content.latitude|explode(',')|implode('.')
     $longitude = $attribute.content.longitude|explode(',')|implode('.') *}
{* concat() forces value to string so explode/implode works on both float and string values (PHP 8 compat) *}
{def $latitude  = concat( $attribute.content.latitude, '' )|explode(',')|implode('.')
     $longitude = concat( $attribute.content.longitude, '' )|explode(',')|implode('.')}
{* The provider: osm (Leaflet, shipped with the extension, no key) or google (only with an ApiKey; without one the
   coordinates and an OpenStreetMap link, no map). See doc/SETTINGS.md. *}
{set-block variable=$gml_provider}{include uri='design:ezgmaplocation/provider.tpl'}{/set-block}
{set $gml_provider = $gml_provider|trim}
{def $gml_map = or( $gml_provider|eq( 'osm' ), ezini( 'GMapSettings', 'ApiKey', 'ezgmaplocation.ini' )|trim|ne( '' ) )}
{run-once}
{* expui (Exp.$ is jQuery 4) runs the map: no inline script. The Google Maps API is added by the script itself, and only
   with an API key; Leaflet is shipped with the extension. *}
{if $gml_provider|eq( 'osm' )}
{ezcss_require( array( 'leaflet/leaflet.css', 'ezgmaplocation.css' ) )}
{ezscript_require( array( 'exp::core', 'leaflet/leaflet.js', 'ezgmaplocation_map.js' ) )}
{else}
{ezscript_require( array( 'exp::core', 'ezgmaplocation_map.js' ) )}
{/if}
{/run-once}

{if $attribute.has_content}
<div class="block">
<label>{'Latitude'|i18n('extension/ezgmaplocation/datatype')}:</label> {$latitude}
<label>{'Longitude'|i18n('extension/ezgmaplocation/datatype')}:</label> {$longitude}
  {if $attribute.content.address}
    <label>{'Address'|i18n('extension/ezgmaplocation/datatype')}:</label> {$attribute.content.address|wash}
  {/if}
  <a class="ezgml-osm" href="https://www.openstreetmap.org/?mlat={$latitude|urlencode}&amp;mlon={$longitude|urlencode}#map=15/{$latitude|urlencode}/{$longitude|urlencode}" target="_blank" rel="noopener noreferrer">{'Open in OpenStreetMap'|i18n('extension/ezgmaplocation/datatype')|wash}</a>
</div>

{* the map is hidden until the script draws it: without JavaScript the coordinates and the OpenStreetMap link remain *}
{if $gml_map}
<div id="ezgml-map-{$attribute.id}" class="ezgml-map ezgml-map-view" data-exp-gmaplocation="view" hidden="hidden" role="region" aria-label="{'Map'|i18n('extension/ezgmaplocation/datatype')|wash}"{include uri='design:ezgmaplocation/map_attributes.tpl' provider=$gml_provider} data-ezgml-width="{$width|int}" data-ezgml-height="{$height|int}" data-ezgml-lat="{first_set( $latitude, '0.0' )|wash}" data-ezgml-lng="{first_set( $longitude, '0.0' )|wash}"></div>
{/if}
{/if}
{undef $gml_map $gml_provider}
