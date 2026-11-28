# mod_qlcontact

Joomla module displaying contacts of the Joomla contact component (com_contact) in a module position.

## Display types

Option **Display type**:

- **Single contact**: one contact, chosen in the tab *Single*
- **Single category**: one category (tab *Category*), optionally with its title/description and its contacts
- **Subcategories**: all published subcategories of a parent category (tab *Subcategories*),
  each optionally with title/description and its contacts

Categories are shown in the order of the category manager, contacts in their contact ordering.
Only published categories and contacts are displayed.

## Contact card

Each contact shows name, position, image, e-mail (mailto link), telephone and mobile (tel links, number
normalized) and the miscellaneous information. Empty fields are left out.

## Layout options

- **Category item class** (default `col-md-12`) and **Contact item class** (default `col-md-4`):
  CSS classes of the category and contact boxes, e.g. Bootstrap columns
- **Debug**: shows the ids and dumps the SQL queries and loaded data

Markup (for styling or a template override in `templates/<template>/html/mod_qlcontact/`):

```html
<div class="qlcontact content">
  <div class="categories">                              <!-- subcategories only -->
    <div class="qlcontact category col-md-12">
      <h3>Category title</h3><div class="description">…</div>
      <div class="contacts">
        <div class="qlcontact contact-card col-md-4">
          <h2>Name</h2>
          <div class="position">…</div><div class="image"><img …></div>
          <div class="email">…</div><div class="telephone">…</div><div class="mobile">…</div>
          <div class="misc">…</div>
        </div>
      </div>
    </div>
  </div>
</div>
```

Layout files: `tmpl/default.php`, `subcategories.php`, `category.php`, `contact.php`.

## Usage in an article

Publish the module in a custom position, e.g. `ansprechpartner`, and add `{loadposition ansprechpartner}`
to the article (content plugin "Content - Load Modules" must be enabled).

## Development

```sh
composer install
vendor/bin/phpunit        # needs a Joomla installation: the surrounding site or JOOMLA_ROOT=/path/to/joomla
```

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
