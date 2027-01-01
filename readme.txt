=== Taselo Tables – Responsive Tables, Price Lists & Timetables ===
Contributors: taselo
Tags: responsive table, price list, timetable, pricing table, size chart
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive tables for price lists, timetables, opening hours and plans. Paste from Excel and see them on a phone. Free, no limits.

== Description ==

Taselo Tables is a table builder for tables that people can read on a phone. You write the table like a spreadsheet and choose a layout: the same one fits the computer, the tablet and the phone by itself. The preview is your real site, at the real width of each screen.

For price lists, the timetable of a gym or a school, opening hours, size charts and product details, with an example of each ready to change, and for pricing tables that compare your plans.

https://www.youtube.com/watch?v=ebIkjlNiKdg

https://www.youtube.com/watch?v=ZfuUFyrjje4

**Six layouts, on every screen**

* **Table**: the table as you write it, with the name and the price larger and room between the rows.
* **Side by side**: the headings go down the side and stay, and each row becomes a column, with its name large at the top. A click on a column puts it in your colour.
* **Cards**: each row becomes a card: a large picture, the name and the price, the rest in a quiet line under them.
* **List**: each row is a line, as in booking apps: the picture, the name with the rest under it, the price at the end.
* **Timeline**: each row is a moment on a line, with its day in large numbers: events, courses, the story of the shop. The next date to come stands out by itself.
* **Pricing**: a pricing table, where each column becomes a plan, and the one you recommend is in your colour. On a phone it comes first, and the others follow.

There are no fields to fill in: each layout reads your columns by itself, and under its name the panel says what it took, such as the title, the picture and the price of each card. A column can also be hidden on a computer, a tablet or a phone.

Each layout has at least three quick styles: one click sets the lines, the colours and the corners, and you can change anything after.

**Write it like a spreadsheet**

* Copy cells in Excel or Google Sheets and paste them.
* Formulas as in Excel: =B2*C2, =SUM(B2:B9), =AVERAGE(B2:B9), ROUND, MIN, MAX.
* Open an Excel (.xlsx) or CSV file, or save the table as CSV. The file is read in your browser.
* Copy a table from a link: a sheet of Google Sheets, a file on Dropbox or OneDrive, an Excel or CSV file on a site.
* Menus to filter the rows: by material, by size, by day, by any column you choose.
* Rows in groups: a row merged across the table is the title of the rows under it, or choose a column and each of its values becomes a title by itself: Cuts, Colour, Children. The groups can also be tabs above the table.
* Drag rows and columns by their heading, or sort the rows from A to Z. Undo and redo.
* Bold, links, buttons and pictures in the cells.
* A row can stand out, with a word beside it such as Bestseller; a note goes under the table.
* The shortcode of another plugin in a cell, for example a Buy button.

https://www.youtube.com/watch?v=Nzd4S8UUd3I

**For your visitors**

* Order the rows by a column: numbers, prices and dates are ordered as such.
* Search the table, and divide it into pages. Accents do not count, several words are found in any order, and a word written wrong offers the word that is near: "Did you mean…".
* With [Taselo Gallery](https://wordpress.org/plugins/taselo-gallery/), our free gallery plugin, a gallery in a cell: its first photo and how many more, all of them in the lightbox with a click, sliding in Cards.
* A click on a picture in a cell shows it as large as the screen.
* A Print button: it prints the table alone, every row of it.

**Your look**

* Lines, stripes, colours, round corners, text size.
* Light or dark: the colours of your theme, light, dark, or dark when the visitor's device is set to dark.
* Width: Automatic makes the table as wide as its words; or Whole width, or a width of your own, at the start, centre or end of the page.
* Height: as tall as its rows, or a largest height above which the rows scroll under the headings.
* My styles: save a design and use it in other tables.

**Safe to change**

* Changes are drafts until you choose Publish.
* A trash for the tables you delete.

**In your pages**

A block, a page builder widget and a shortcode that works everywhere else. Table blocks of WordPress, and tables of some other plugins, can be copied here.

The tables are real HTML tables, readable by screen readers and search engines, also in Cards. Nothing is loaded from other sites.

== External services ==

Tables, their pictures and the plugin's files are all served by your own site: visitors' browsers never connect to an outside service because of this plugin.

From a link (New table → From a link, or Data → From a link) is the only time the plugin connects to another site, and only when someone who edits tables chooses it. Your site then fetches, once, the address that person pastes, and nothing else is sent: no data about the site or its visitors. The address can be of any site; these ones are read as follows:

* Google Sheets (docs.google.com): the sheet is fetched as an Excel file. [Terms](https://policies.google.com/terms), [privacy](https://policies.google.com/privacy).
* Dropbox (dropbox.com): the shared file is fetched. [Terms](https://www.dropbox.com/terms), [privacy](https://www.dropbox.com/privacy).
* Microsoft OneDrive and SharePoint (1drv.ms, onedrive.live.com, api.onedrive.com, sharepoint.com): the shared file is fetched. [Terms](https://www.microsoft.com/servicesagreement), [privacy](https://privacy.microsoft.com/privacystatement).

The file assets/engine/tsl-lightbox.js is shared with Taselo Gallery, which uses it when both plugins are installed; Taselo Tables never loads it. The video and share addresses in it (YouTube, Vimeo, Dailymotion, TikTok and the share pages of social networks) are used only by a gallery, when a visitor plays a video or shares a photo.

YouTube: [terms](https://www.youtube.com/t/terms), [privacy](https://policies.google.com/privacy). Vimeo: [terms](https://vimeo.com/terms), [privacy](https://vimeo.com/privacy). Dailymotion: [terms](https://legal.dailymotion.com/en/terms-of-use/), [privacy](https://legal.dailymotion.com/en/privacy-policy/). TikTok: [terms](https://www.tiktok.com/legal/terms-of-service), [privacy](https://www.tiktok.com/legal/privacy-policy).

== Installation ==

1. Install and activate the plugin.
2. Open Taselo → Tables and create a table.
3. Choose Publish, then Create the page: the plugin makes a draft page with your table. Or add the Taselo Tables block to a page you have.

== Frequently Asked Questions ==

= Is there a limit to the tables, the rows or the columns? =

No. From an Excel file, the first 2,000 rows and 100 columns are read, and the panel says so when there are more.

= Can I copy my tables from another plugin? =

From some of them, yes. Open Taselo → Tables: if the panel can read the tables of another plugin on this site, it offers to copy them. Theirs are not touched. Tables that show a file, a database or a service from elsewhere cannot be copied. Formulas are copied as they are and keep working: SUM, AVERAGE, MIN, MAX, ROUND and the sums between cells.

= Which columns does each layout use? =

Cards takes the first column as the title of each card, a column of pictures as its picture and a column of prices as its price; List with rows that open keeps the first columns and opens the others; Pricing makes each column a plan. Under the layout, the panel says what it took from your table. The whole guide is at [taselo.com/docs/tables](https://taselo.com/docs/tables).

= Does it work with page builders? =

Yes, with a widget that has a list of your tables, or with the shortcode, copied from the **Use it** tab.

= What happens to my tables if I delete the plugin? =

They stay in your database, unless you choose in Settings to delete them too. Install the plugin again and they are back.

= Where is the source code? =

Our JavaScript and CSS files are minified one by one, under the same names, with [esbuild](https://esbuild.github.io). Their human-readable source, with the command that minifies them, is public on GitHub: [github.com/taselo/taselo-tables](https://github.com/taselo/taselo-tables). The tools that write the two generated files (`assets/css/tsl-tokens.css` and `languages/taselo-tables.pot`) are on GitHub too.

== Screenshots ==

1. A timetable with a tab for each day, on a computer and on a phone.
2. Six layouts: here a list with pictures and a timeline of events.
3. Write the cells like a spreadsheet, with sums and other formulas.
4. The layout, what it takes from your table, and a quick style to start from, with the real result beside it.
5. On a phone: a timeline, plans and a price list.
6. Tabs for each group of rows, and a row that stands out.
7. Plans, side by side.
8. From a link: paste the address of a Google Sheet, an Excel or a CSV file, and the table is copied from it.
9. On a phone: a list with rows that open, rows side by side, and a table whose first column stays.
10. Rows in groups: each value of a column becomes a title with its rows under it.
11. A click on a picture in a cell shows it as large as the screen.
12. Search and filters: visitors keep only the rows they need.

== Changelog ==

= 1.3.3 =
* New: a timetable among the examples, with a tab for each day: for classes, courses and lessons.
* Fixed: with the rows in groups by the first column, each card on a phone has its title again: the next column gives it.
* Fixed: with the rows in groups, Scroll and "First column in colour" keep the first column you see in place, and Pricing has no empty card.
* Better: the colours of your site are chosen in the Settings of the plugin.

The earlier versions are in changelog.txt, in the folder of the plugin.

== Upgrade Notice ==

= 1.3.3 =
A timetable among the examples, with a tab for each day.
