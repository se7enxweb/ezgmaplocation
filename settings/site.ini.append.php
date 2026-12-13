<?php /* #?ini charset="utf-8"?

[RegionalSettings]
TranslationExtensions[]=ezgmaplocation

[RoleSettings]
# The address search of the OpenStreetMap map (ezgmaplocation/geocode) needs no policy: everyone who may
# edit a location may search an address. The view itself refuses anonymous users unless
# ezgmaplocation.ini [OSMSettings] AnonymousGeocode=enabled.
PolicyOmitList[]=ezgmaplocation/geocode

*/ ?>
