# mod_qlcontact – notes for Claude

Site module that shows contacts of com_contact: a single contact, the contacts of one category, or the
subcategories of a parent category with their contacts. User documentation: `README.md`.

## Structure

- Joomla 4+ module, namespace `Hoochicken\Module\Qlcontact` (+ `\Site`), `services/provider.php`.
- `src/Dispatcher/Dispatcher.php`: wiring only; builds parameters, calls `DataLoader`, passes
  `parametersBasic`, `parametersCustom`, `contact`, `category`, `subcategories`, `BASE_PATH`, `ROOT_URL`
  to the layout.
- `src/Helper/DataLoader.php`: decides what to load per display type (`single`, `category`, `subcategories`).
- `src/Helper/Database.php`: all SQL (`#__categories`, `#__contact_details`, published only,
  ordered by `lft` / `ordering`); every query is logged into a `MessageCollection` for the debug output.
- `src/Helper/Contact.php`, `Category.php`: value objects; `init(array $row)` maps DB rows and turns
  NULL columns into `''`.
- `src/Helper/ParametersBasic.php` (generic module params) / `ParametersCustom.php` (this module's params).
- `tmpl/default.php` → `subcategories.php` → `category.php` → `contact.php`. Sub layouts are `require`d
  and share variables; `$e` is the escape closure. `misc` and category description are editor HTML and
  are output unescaped on purpose; everything else is escaped.
- Media: `assets/` is installed to `media/mod_qlcontact/` (`css/styles.css` is loaded as
  `mod_qlcontact/styles.css`).
- Unused leftovers from the module template: `DisplayData*`, `QlcontactHelper`, `assets/js/script.js`.

## Tests

```sh
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/modules/mod_qlcontact webserver vendor/bin/phpunit
```

(in any PHP ≥ 8.3 environment: `composer install && vendor/bin/phpunit`; set `JOOMLA_ROOT` if the module
is not inside a Joomla installation.)

- `tests/Unit/Helper/*`: value objects, parameters, `Database` against a stubbed `DatabaseInterface`
  (asserts on the generated SQL), `DataLoader` with a mocked `Database`.
- `tests/Unit/Template/TemplateTest.php`: renders the sub layouts with real objects (escaping, empty
  fields hidden, image URL). `default.php` is not rendered (needs the web asset manager).
- `tests/Unit/Package/PackageTest.php`: manifest ↔ files ↔ media ↔ language keys, PHP lint.

## Conventions / open points

- Add display data in `DataLoader` + `Database`, never SQL in layouts.
- Version 1.0.0 in manifest, `_jupdate/mod_qlcontact.xml` and `assets/joomla.asset.json` – change it only with
  the `joomla-version` skill. Not released yet: the download URL needs the git tag `v1.0.0`.
- `rector.php` (rector 2, `UP_TO_PHP_85`): `vendor/bin/rector process --dry-run`.
