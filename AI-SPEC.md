# AI-SPEC: Risyn Digital theme

The parent holds all functionality and is identical on every site. Never edit it.
The child holds the site's styles, rows, Header, Sidebar, Footer and field definitions.

## Deliverable
1. `risyndigital-child.zip`.
2. `acf-import.json`: every field group and options page of that child (ACF > Tools > Import).
3. A short setup list: pages, menus and fields to fill, with the texts from the design.
Check: every ACF field is used in a template and every template field exists in the JSON.

## Child structure
```
risyndigital-child/
  style.css, screenshot.png
  assets/css/  variables.css (colors, fonts, sizes), global.css, buttons.css, forms.css
  assets/fonts/  woff2 + @font-face in variables.css
  option-pages/header|footer|sidebar/  <name>.php + <name>.css
  rows/<slug>/  block.json, <slug>.php, style.css, optional script.js
  acf-json/    row fields, Header, Sidebar, Footer
  scripts/     optional site-wide .js
```

## Rows
Pages are built from full width rows. Every row has this structure:
```
section.row.risyn.<slug>
  .row-container
    .blocks-container
      .blocks-group.text-group | .image-group | .video-group | .logo-group | .post-group | .button-group
        .block.title | .text | .image | .form | .repeater | .button-repeater
          .inner-block.subtitle | .image | .text | .link   (only inside repeating or compound blocks)
```
1. `rows/<slug>/block.json`: copy `text-image`; name `risyn/<slug>`, title `[RD] Row Name`, renderCallback `risyn_render_row`.
2. `rows/<slug>/<slug>.php` prints the whole section with `$row_class` and `$row_id`, `$title_tag` (h1/h2, print row titles with it), as `text-image.php` does. Print nothing when empty.
3. `style.css` scoped to `.row.risyn.<slug>`. Loaded only on pages with this row, as is `script.js`.
4. `acf-json/group_rd_<slug>.json`: title `[RD] Row Name`, location block `risyn/<slug>`, tabs **Content** and **Settings**.
   Settings ends with a seamless clone of `group_rd_row_settings`.
Titles are `text` fields, other written content is `wysiwyg`. Field names start with `risyn_`. Labels use Title Case.
Buttons: clone `group_rd_buttons` (seamless, `prefix_name` 1), print with `echo risyn_buttons(get_field('<prefix>_buttons'))`.

Everything in `<main>` is a row. Pages print only their own content (no automatic title). Core blocks, post titles and post lists are wrapped by the parent as
`section.row.wp.<name> > .row-container > .blocks-container > .blocks-group > .block.<name>`.
Shared styles therefore use `.row:is(.risyn, .wp)`.

## Parent functions

- `risyn_link($link, $content, $attributes)`: `<a>` from an ACF link field.
- `risyn_image($id, $size, $attributes)` returns the img tag. `risyn_buttons($rows)` returns `.block.button-repeater`.
- `risyn_option($name)` reads an options page field.
- `risyn_use('slider')` in a row file loads Swiper for that page. Markup:
  `<div class="swiper" data-risyn-slider='{"slidesPerView":1}'>` with `.swiper-wrapper > .swiper-slide`.
- Forms CSS loads automatically with a Ninja Form, sidebar CSS only when the Sidebar has items.
- Mobile menu (built in, unlimited submenu levels): print `risyn_menu_button()` in the Header and
  `get_template_part('option-pages/header/menu', null, ['logo' => $logo, 'buttons' => $buttons])` after it. Show or hide
  `.risyn-menu-toggle` and the desktop menu in `header.css`. Colors: `--risyn-menu-bg|text|line|marker`.
  Turn off with `add_filter('risyn_mobile_menu', '__return_false')`.
- Filters: `risyn_row_classes`, `risyn_core_blocks`, `risyn_page_core_blocks`, `risyn_client_caps`, `risyn_client_menu`,
  `risyn_required_plugins`, `risyn_hide_posts`, `risyn_disable_comments`.

## Header, Sidebar, Footer
Options pages appear under "Sections". Their markup and CSS live in `option-pages/<name>/<name>.php` and `<name>.css`
(header, footer, sidebar). Fields: `header_logo`, `header_buttons`, `sidebar_items` (icon + link), and the Footer fields `footer_top_left_text`/`_repeater` (icon, link), `footer_top_middle_text`,
`footer_top_right_text`/`_repeater` (social icons, link), `footer_bottom_text` (company name), `footer_bottom_repeater` (links).
All fields start empty and empty fields print nothing.
Keep the classes `row risyn header|footer` and `sidebar risyn`.

## CSS scope
Nest everything inside `.row.risyn` (rows: `.row.risyn.<slug>`), `header .row.risyn.header`, `footer .row.risyn.footer`
or `aside.sidebar.risyn`. No bare element or global class selectors. Only `:root` variables and `body` are global.
Colors: Theme Settings > Colors (administrators; name + picker). Each gets a fixed variable `--risyn-color1`, `--risyn-color2`, ... plus `-text` for readable text on it. The Color select of buttons and the row Background list them by name; rows get `has-bg-colorN`.

## CSS nesting
Applies to all CSS on every site. Write it nested like SCSS, as far as native CSS allows. Never `&__element`.
- One root selector per component; everything else sits inside it. No repeated prefixes in flat rules.
- Each level of the markup is its own nested block; states, modifiers and pseudo-elements sit inside their element.
- Media queries go inside the selector they change. Exception: `::before` and `::after` cannot hold a media query,
  so put the pseudo-element inside the media query there.
```css
.row.risyn.example {
    & .block {
        padding: 30px;

        &:hover {
            border-color: var(--risyn-color-accent);
        }

        @media screen and (max-width: 767.98px) {
            padding: 20px;
        }
    }
}
```

## If statements
Applies to every row and option page template.
- Wrap each `.blocks-group` in one check on all values printed inside it.
- Check every value again before printing its element, repeater sub fields too. Skip empty repeater items.
- Print nothing at all when the row is empty.
```php
<?php if ($title || $items): ?>
    <div class="blocks-group text-group">
        <?php if ($title): ?>
            <h2><?php echo esc_html($title); ?></h2>
        <?php endif; ?>
    </div>
<?php endif; ?>
```

## Override contract
Same relative path in the child replaces the parent file. Exceptions: both `functions.php` run, `style.css` is only a header.
Site-specific PHP (post types) goes in `inc/<name>.php`. Use `get_theme_file_path()` or `risyn_files()`, never `__DIR__`.

## Default style
Deliberately plain: white, no background effects, no scroll effects. Risyn Digital feel through Poppins, outlined square buttons
(`fill` class for filled), underline-on-hover links, orange accents, a menu that slides in below 77.5rem and the three column footer.
Colors and fonts: `variables.css` and Theme Settings > Colors. Add effects only when a design asks for them.

## Rules
- No SCSS, build step, jQuery, CSS `@layer`, CDNs or remote fonts. Follow "CSS nesting" and "If statements".
- Colors and sizes via `--risyn-*` variables. No plugin-specific code (WooCommerce) in the parent.
- PHP names start with `risyn_`. Short English comments. Backend strings in English.
- Audience includes 50+: body text 16px or more, visible focus, contrast 4.5:1, one H1 per page.
- Add only what was asked for; propose anything extra first.

## Setup and release
Activate the child, install the plugins from the admin notice, set homepage, permalinks "Post name", menus and Site Icon.
Before release: editor matches site, mobile menu works, forms send, LiteSpeed purged and checked with minify on.

## Built into the parent

- SEO fallback (description, Open Graph) only when no SEO plugin is active.
- XML-RPC off, usernames hidden, login locked for 15 minutes (username after 5 failures, IP address after 20).
- "Duplicate" for pages and posts.
- Every `assets/fonts/*.woff2` is preloaded.
- Updates from GitHub: set `RISYN_GITHUB_REPO` in `inc/updates.php`; raise `Version` to release.

