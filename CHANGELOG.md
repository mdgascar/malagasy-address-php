# Changelog

`mdgascar/malagasy-address` uses the same version number as the `@mdgascar/places` JavaScript
package: the same version means the same behaviour. Merging `dev` into `main` tags the version in
the first heading below and creates the GitHub release; Packagist picks up the tag.

## 0.1.0

Implements spec 0.1.0: the regions, districts, communes and fokontany of Madagascar from the OCHA
COD-AB list (24, 120, 1 645 and 17 465 places).

| Call                                                     | Does                                                        |
| -------------------------------------------------------- | ----------------------------------------------------------- |
| `Places::find('MG11102')`                                | the place and its parents; `tryFind()` and `safeFind()` too |
| `Places::list('MG11')`                                   | the places directly below; no code lists the regions        |
| `Places::search('avaradrano', $level)`                   | names that contain the text, any case or accent             |
| `safeList()`, `tryList()`, `safeSearch()`, `trySearch()` | the same without throwing                                   |

Error codes: `ErrorCode::InvalidType`, `ErrorCode::InvalidFormat` and `ErrorCode::UnknownPlace`.
