=== Taselo Tables – Responsive Tables, Price Lists & Size Charts ===
Contributors: taselo
Tags: table, responsive table, price list, size chart, tables
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Every table on every screen. Write it like a spreadsheet, choose a layout for each screen, and see the real result.

== Description ==

Taselo Tables makes tables that people can read on a phone. You write the table like a spreadsheet and choose a layout for the computer, one for the tablet and one for the phone. The preview is your real site, at the real width of each screen.

For price lists, restaurant menus, size charts, opening hours and product details: an example of each is ready to change.

The first time, four steps take you from a new table to a page that shows it, and tick themselves as you go.

**Six layouts, one for each screen**

* **Table**: the table as you write it.
* **Scroll**: it goes sideways under the finger, and its first column stays.
* **Flip**: the headings go down the side and stay, and each row becomes a column.
* **Cards**: each row becomes a card: the picture, the name and the price first, the rest under them.
* **Fold**: some columns stay, and a touch on a row opens the rest.
* **Pricing**: each column becomes a plan. On a phone the plans are one under the other.

There are no fields to fill in: each layout reads your columns by itself, and under its name the panel says what it took, such as the title, the picture and the price of each card. A column can also be hidden on a computer, a tablet or a phone.

Each layout has three quick styles, drawn with the words of your own table: one click sets the lines, the colours and the corners, and you can change anything after. Eighteen in all, and My styles keeps yours. Your colours, in every layout, takes the colours of your site, chosen once in Settings for tables and galleries alike.

**Write it like a spreadsheet**

* Copy cells in Excel or Google Sheets and paste them.
* Open an Excel (.xlsx) or CSV file, or save the table as CSV. The file is read in your browser.
* Menus to filter the rows: by material, by size, by day, by any column you choose.
* Allergens for restaurant menus: write them in a column, gluten, milk, nuts, or as their numbers from 1 to 14, and each shows as an icon, with a key under the table. Visitors leave dishes out: Without gluten.
* Folders, when the tables become many.
* Drag rows and columns by their heading. Undo and redo.
* Bold, links, buttons and pictures in the cells.
* Icons in the words: telephone, email, place, time, delivery, payment and more, in the colour of the text.
* The shortcode of another plugin in a cell, for example the Buy button of a WooCommerce product.

**For your visitors**

* Order the rows by a column: numbers, prices and dates are ordered as such.
* Search the table, and divide it into pages. Accents do not count, several words are found in any order, and a word written wrong offers the word that is near: "Did you mean…".
* With Taselo Gallery, a gallery in a cell: its first photo and how many more, all of them in the lightbox with a click, sliding in Cards.
* A click on a picture in a cell shows it as large as the screen. With Taselo Gallery on the site, the pictures of a table open in its lightbox, one after the other.
* A Print button: it prints the table alone, every row of it.
* Headings that stay while a long table goes past.

**Your look**

* Lines, stripes, colours, round corners, text size.
* Light or dark: the colours of your theme, light, dark, or dark when the visitor's device is set to dark.
* Width: Automatic makes the table as wide as its words; or Whole width, or a width of your own, at the start, centre or end of the page.
* Height: as tall as its rows, or a largest height above which the rows scroll under the headings.
* My styles: save a design and use it in other tables.

**For the site**

* Who can make tables: administrators, editors too, or authors too.
* Deleting the plugin keeps your tables, unless you choose to delete them too.

**Safe to change**

* Changes are drafts until you choose Publish.
* A trash for the tables you delete.

**In your pages**

A block, a widget for Elementor and a shortcode that works everywhere else. The tables of TablePress, Ninja Tables and wpDataTables, and the Table blocks of WordPress, can be copied here.

The tables are real HTML tables, readable by screen readers and search engines, also in Cards. Nothing is loaded from other sites.

== External services ==

This plugin does not connect to any outside service. Tables, their pictures and the plugin's files are all served by your own site.

The file assets/engine/tsl-lightbox.js is shared with Taselo Gallery, which uses it when both plugins are installed; Taselo Tables never loads it. The video and share addresses in it (YouTube, Vimeo, Dailymotion, TikTok and the share pages of social networks) are used only by a gallery, when a visitor plays a video or shares a photo.

YouTube: [terms](https://www.youtube.com/t/terms), [privacy](https://policies.google.com/privacy). Vimeo: [terms](https://vimeo.com/terms), [privacy](https://vimeo.com/privacy). Dailymotion: [terms](https://legal.dailymotion.com/en/terms-of-use/), [privacy](https://legal.dailymotion.com/en/privacy-policy/). TikTok: [terms](https://www.tiktok.com/legal/terms-of-service), [privacy](https://www.tiktok.com/legal/privacy-policy).

== Installation ==

1. Install and activate the plugin.
2. Open Taselo → Tables and create a table.
3. Choose Publish, then add the Taselo Tables block to a page.

== Frequently Asked Questions ==

= Is there a limit to the tables, the rows or the columns? =

No.

= Can I copy my tables from another plugin? =

Yes, from TablePress, Ninja Tables and wpDataTables (those of wpDataTables for administrators). Open Taselo → Tables: if one of them has tables on this site, the panel offers to copy them. Theirs are not touched. Tables that show a file, a database or a service from elsewhere cannot be copied. Formulas are copied as they are written, without being calculated.

= Which columns does each layout use? =

Cards takes the first column as the title of each card, a column of pictures as its picture and a column of prices as its price; Fold keeps the first columns and opens the others; Pricing makes each column a plan. Under the layout, the panel says what it took from your table. The whole guide is at [taselo.com/docs/tables](https://taselo.com/docs/tables).

= Does it work with Elementor or another page builder? =

Yes: a widget for Elementor, with a list of your tables. Any other builder can use the shortcode, copied from the **Use it** tab.

= What happens to my tables if I delete the plugin? =

They stay in your database, unless you choose in Settings to delete them too. Install the plugin again and they are back.

= Where is the source code? =

Our JavaScript and CSS files are minified one by one, under the same names, with [esbuild](https://esbuild.github.io). Their human-readable source, with the command that minifies them, is public on GitHub: [github.com/taselo/taselo-tables](https://github.com/taselo/taselo-tables). The tools that write the two generated files (`assets/css/tsl-tokens.css` and `languages/taselo-tables.pot`) are on GitHub too.

== Screenshots ==

1. The same table on a computer and on a phone.
2. The first time, four steps from a new table to a page that shows it.
3. Write the cells like a spreadsheet.
4. A layout for each screen, what it takes from your table, and a quick style to start from, with the real result beside it.
5. On a phone: cards, plans and a price list.
6. A menu above the table leaves only the rows your visitors want.
7. Plans, side by side.

== Changelog ==

= 1.0.0 =
* First version.
