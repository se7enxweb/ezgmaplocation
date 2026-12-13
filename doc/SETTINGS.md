Settings
========

`extension/ezgmaplocation/settings/ezgmaplocation.ini.append.php`, group `[GMapSettings]`. Put your
own values in `settings/override/ezgmaplocation.ini.append.php` or a siteaccess, never in the
extension. After a change clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini`); a
long-running server such as Velocity also needs a restart to see it.

| Setting | Default | Meaning |
|---------|---------|---------|
| `Provider` | `auto` | The map: `google`, `osm` (OpenStreetMap) or `auto` (Google with an `ApiKey`, OpenStreetMap without one). |
| `ApiKey` | empty | Google Maps JavaScript API key. Empty: nothing is loaded from Google, no map is drawn, the coordinate fields and an OpenStreetMap link remain. |
| `MapId` | empty | Map ID from the Google Cloud console. Set: vector maps, `AdvancedMarkerElement` markers and the light or dark color scheme. Empty: classic map and classic `google.maps.Marker`. |
| `ApiVersion` | `weekly` | The API release channel (`weekly`, `quarterly`). |
| `Language` | empty | Language of the map labels (`de`, `fr-CA`). Empty: the visitor's browser language. |
| `Region` | empty | Region bias of the address search (`DE`, `US`). Empty: none. |
| `UseSensor` | `false` | Not used any more. Kept so old overrides still parse. |

```ini
[GMapSettings]
ApiKey=AIza...your-key...
MapId=1234567890abcdef
Region=DE
```

The key is written into the page (it has to be: the browser calls Google). Protect it in the Google
Cloud console with an HTTP referrer restriction and restrict it to the APIs listed in
[GOOGLE_SETUP.md](GOOGLE_SETUP.md).

OpenStreetMap: `[OSMSettings]`
------------------------------

Used when the provider is `osm`. The map is drawn with Leaflet 1.9.4, shipped with the extension
(`design/standard/javascript/leaflet`, `design/standard/stylesheets/leaflet`, BSD 2-Clause, its
LICENSE next to it): nothing from a CDN. The browser loads only the map tiles from another host.

| Setting | Default | Meaning |
|---------|---------|---------|
| `TileURL` | `https://tile.openstreetmap.org/{z}/{x}/{y}.png` | Leaflet tile URL template. The OpenStreetMap Foundation's server is for light use ([tile usage policy](https://operations.osmfoundation.org/policies/tiles/)); a busy site uses its own or a commercial one. |
| `Attribution` | `&copy; OpenStreetMap contributors` (linked) | The credit line in the map corner, HTML. Keep the one your tile server asks for. |
| `MaxZoom` | `19` | Highest zoom level of the tiles. |
| `GeocodeURL` | `https://nominatim.openstreetmap.org` | The Nominatim server the address search asks. |
| `Email` | empty | Optional contact for the Nominatim operators, sent as the `email` parameter. Empty: none. |
| `UserAgent` | empty | Optional User-Agent. Empty: `Exponential/<version> ezgmaplocation/<version> (+https://github.com/se7enxweb/ezgmaplocation)`, no site or personal data. |
| `CacheTTL` | `2592000` | Seconds an answer is cached (30 days). |
| `Timeout` | `8` | Seconds the site waits at most for Nominatim. |
| `AnonymousGeocode` | `disabled` | `enabled`: anonymous visitors may use the address search too. |

The address search runs on the server, in the view `ezgmaplocation/geocode`
(`?q=<address>` or `?lat=..&lng=..`, JSON). It keeps to the
[Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/): one request a
second at most (a lock file in the cache directory serializes the requests of one server), every
answer cached (cluster file handler, `var/<site>/cache/ezgmaplocation/nominatim/`), and a User-Agent
that names the software. The `Accept-Language` follows the siteaccess locale, so the addresses come in
the site's language. The view needs no policy (`site.ini [RoleSettings] PolicyOmitList[]=ezgmaplocation/geocode`)
and answers signed-in users only, unless `AnonymousGeocode=enabled`.

```ini
[GMapSettings]
Provider=osm

[OSMSettings]
Email=maps@example.com
```

In the edit form: type an address and press "Find address" (or Enter in the field); the marker moves
and latitude and longitude are filled. Drag the marker or click the map: latitude and longitude are
filled and the address of the point is looked up. "My current location" uses the browser's
geolocation. The map is keyboard usable (arrows pan, `+`/`-` zoom; without a mouse, set the point
by the address search or the latitude and longitude fields, which move the marker); messages are
read out through a status line. Without JavaScript the plain fields remain.

How the script gets its settings
--------------------------------

The templates print the settings as `data-ezgml-*` attributes on the map element and mark it with
`data-exp-gmaplocation`. The expui module of that name (design/standard/javascript/ezgmaplocation_map.js,
loaded with `ezscript_require( array( 'exp::core', 'ezgmaplocation_map.js' ) )`) reads them. No
template prints a script.

Which marker you get
--------------------

| `MapId` | Marker | Map |
|---------|--------|-----|
| set | `AdvancedMarkerElement` (library `marker`) | vector, follows the admin's light or dark mode (`colorScheme`) |
| empty | classic `google.maps.Marker` (deprecated by Google, still works) | raster |

Google asks for a Map ID before advanced markers work. That is why the classic marker stays as the
fallback: a site that has not created a Map ID keeps a working map.
