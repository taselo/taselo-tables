<p align="center">
  <a href="https://taselo.com/tables"><img src=".github/banner.png" alt="Taselo Tables: every table on every screen." width="100%"></a>
</p>

# Taselo Tables

Tables that people can read on a phone. Write the table like a spreadsheet, choose a layout, and see the real result: the same layout fits the computer, the tablet and the phone by itself, and Table turns into cards where it does not fit. Or choose a different one for each screen.

| | |
|---|---|
| ![The same table, in the same layout, on a computer and on a phone.](.github/screenshot-1.jpg) | ![Six layouts: here a list with pictures and a timeline of events.](.github/screenshot-2.jpg) |
| The same table, in the same layout, on a computer and on a phone. | Six layouts: a list and a timeline. |
| ![The cells, written like a spreadsheet.](.github/screenshot-3.jpg) | ![The layout, what it takes from the table, and a quick style.](.github/screenshot-4.jpg) |
| Write the cells like a spreadsheet. | The layout and a quick style. |

This is the source code of the free plugin [Taselo Tables](https://wordpress.org/plugins/taselo-tables/), with its JavaScript and CSS as we write them (on WordPress.org the same files are minified), plus the `tokens/` folder (see below) and the pictures of this page (`.github/`). Guide: [taselo.com/docs/tables](https://taselo.com/docs/tables).

## Source code

Every JavaScript and CSS file is human-readable here, as it was written: nothing is bundled or transpiled. The plugin on WordPress.org has the same files, under the same names, minified one by one with [esbuild](https://esbuild.github.io):

```
npx esbuild@0.28.2 $(find . -name '*.js') --minify --target=esnext --charset=utf8 --outdir=. --outbase=. --allow-overwrite
npx esbuild@0.28.2 $(find . -name '*.css') --minify-whitespace --target=esnext --charset=utf8 --outdir=. --outbase=. --allow-overwrite
```

It works without this step too. Put this folder in `wp-content/plugins/taselo-tables` and it works.

- `taselo-tables.php` – the plugin.
- `includes/` – the PHP of the plugin: the panel, the cells, the block, the Elementor widget and the copies from other table plugins (`includes/Import/`).
- `layouts/` – the PHP and CSS of each layout: table, scroll, flip, cards, list, timeline, fold and pricing.
- `blocks/` – the block (`block.json`).
- `assets/js/` – the panel (`tsl-editor.js`), the reader of Excel files (`tsl-xlsx.js`, our own, it runs in the browser) and the table in the page (`tsl-tables.js`).
- `assets/css/` – the styles.
- `framework/` – the PHP shared with other Taselo plugins, with its namespace and text domain changed to this plugin's (`Taselo\Tables\Framework`, `taselo-tables`).

Two files are written by a tool, and both are plain text you can read:

- `assets/css/tsl-tokens.css` – the colours, type and sizes of the design of Taselo, as CSS custom properties. Its source is `tokens/tokens.json`, and `tokens/tokens.py` writes it (Python 3, nothing to install). The `tokens/` folder is only here, not in the plugin on WordPress.org:

  ```bash
  python3 tokens/tokens.py
  ```

- `languages/taselo-tables.pot` – the list of the texts to translate, made from the PHP files with `xgettext` (GNU gettext). WP-CLI makes the same list:

  ```bash
  wp i18n make-pot . languages/taselo-tables.pot
  ```

## Contributing

Issues and pull requests are welcome. The plugin is made in a larger repository with the other Taselo products: a change accepted here is brought there and comes back with the next version.

## License

Copyright 2026 Taselo Ltd.

GPLv2 or later. See [LICENSE](LICENSE).
