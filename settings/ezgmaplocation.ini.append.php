<?php /* #?ini charset="utf-8"?

[GMapSettings]
# Which map the edit form and the view template draw: auto, google or osm.
# auto: Google Maps when ApiKey is set, else OpenStreetMap (no key needed).
# google: Google Maps only (without a key: the coordinate fields and an OpenStreetMap link, no map).
# osm: OpenStreetMap always (a Leaflet map shipped with the extension, address search through
# Nominatim via this site's ezgmaplocation/geocode view), see [OSMSettings] and doc/SETTINGS.md.
Provider=auto
# Not used any more: the Google Maps JavaScript API ignores the sensor parameter
UseSensor=false
# Your Google Maps JavaScript API key. Empty: the edit form and the view template
# load no Google Maps script (Google draws no map without a key) and show the
# latitude/longitude fields and an OpenStreetMap link instead of a map. With a key, a site
# that sends a Content Security Policy has to allow Google's hosts, see doc/CSP.md.
ApiKey=
# Optional Map ID (Google Cloud console, Map Management). With one the maps use
# AdvancedMarkerElement markers and follow the light or dark scheme; empty: classic marker.
MapId=
# Optional: the API release channel (weekly, quarterly), the language (de-DE) and the region (DE)
# of the map. Empty: weekly, the visitor's browser language, no region bias.
ApiVersion=weekly
Language=
Region=

[OSMSettings]
# The map tiles (Leaflet URL template) and the credit line the tile server asks for. The default tile
# server is the OpenStreetMap Foundation's: fine for light use, see
# https://operations.osmfoundation.org/policies/tiles/ ; a busy site uses its own or a commercial one.
TileURL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
Attribution=&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors
MaxZoom=19
# The Nominatim server the address search asks (the site asks it, never the browser).
# https://operations.osmfoundation.org/policies/nominatim/ : at most one request a second,
# results cached, an identifying User-Agent. The view ezgmaplocation/geocode keeps to all three.
GeocodeURL=https://nominatim.openstreetmap.org
# Optional contact for the Nominatim operators: an e-mail address sent as the email parameter.
# Empty: none is sent.
Email=
# Optional User-Agent. Empty: "Exponential/<version> ezgmaplocation/<version>" with the
# extension's project address, no site or personal data.
UserAgent=
# Seconds a result is kept in the cache (2592000 = 30 days).
CacheTTL=2592000
# Seconds the site waits at most for Nominatim.
Timeout=8
# enabled: anonymous visitors may use the address search too. disabled (default): signed-in users only,
# so the view is no free public proxy.
AnonymousGeocode=disabled

*/?>
