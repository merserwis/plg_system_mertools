# Changelog

All changes of **MerTools for Gridbox**, newest first. Versions 0.0.x were beta versions; 1.0.0 is the first stable release. Each version is also published as a [GitHub release](https://github.com/merserwis/plg_system_mertools/releases) with its installation package.

## 2.1.1 — 2026-12-23

### 🎬 Background videos fill their section in Gridbox's editor too

*Background video fills its section* worked on the site only: in the editor, most visibly in its phone and tablet views, a tall section still showed bands above and below the video. The page in the editor now gets the same style, with Gridbox 3 and Gridbox 2.

### 🖼️ One unusual photo no longer switches off a page's speed-ups

A JPEG with an empty metadata block (some programs save one) stopped MerTools in the middle of its work on a page: the rest of *First view* was left out there, among them the reserved space of pictures, the late start of a background video and the video filling its section. Such a block is now passed over. After the update, empty the page cache of MerTools if you use it.

### 🔢 The progress of encrypting customers' data

While *Encrypt now* works, it shows how many orders and submissions are encrypted of all of them; it showed the encrypted orders and the encrypted submissions as if one were the total of the other. An order or submission encrypted only in part (an attached file that could not be encrypted, a field changed since) now counts once, as not encrypted yet, and a submission deleted in Forms no longer counts. The encryption itself is unchanged. Orders that are not due yet are part of the total, so the figure may end below it.

## 2.1.0 — 2026-12-22

### 🔐 Customers' data encrypted in orders and forms <!-- addition -->

A new page, *Customers' data*, encrypts what customers gave in Gridbox's orders and in the submissions of Balbooa Forms, with the files they attached. The lists, windows, exports and PDFs of Gridbox and Forms then show stars, and only the first letters of a first name and surname; order numbers, amounts, products and statuses stay as they were. The site can only encrypt: reading the data takes a password of its own, at least 20 characters long, different from every administrator account's and stored nowhere, so a copy of the database or a stolen administrator account does not give the customers away. A submission is encrypted at once, its files a few minutes later, an order once it is completed, refunded or cancelled, at the latest after 30 days (or as many as you set). *Show customers' data* and *Export customers' data* above the two lists ask for the password each time; the export is a ZIP encrypted with AES-256. Five wrong passwords shut the data for 15 minutes, and each opening is noted in Joomla's User Actions Log. A recovery key, shown once to be printed, helps when the password is forgotten. What Gridbox remembers of a customer for the next order is deleted. Off until a password is set.

## 2.0.6 — 2026-12-21

### 🧱 A page's layout to another Gridbox site, as it looks <!-- addition -->

The editor's left bar (and, in a blog post, the bar next to *Advanced Editor*) has two more buttons beside the Markdown ones. **Export the layout** saves the page's sections as a `.gridbox-layout.json` file: rows and columns with their widths, every element with its settings (colours, fonts, spacing, buttons, icons, backgrounds, animations) and the pictures of the site it shows. **Import a layout** puts such a file into the page or post open in the editor of another site with MerTools, after its own sections, the way Gridbox puts a block of its library: with new ids, one step of the editor's history (*Undo* takes the whole import back), nothing saved until *Save*. A file holding scripts or HTML that would run in the editor at once is imported only after a warning is confirmed. A new page or post with nothing in it gets the layout in place of its empty section. The pictures are written under `images/` at the paths they had; a different file already at that path is kept and the picture written next to it (`-1`); only pictures are written, no SVG, and only under `images/`. Modules Gridbox keeps outside the sections while editing (fixed in position, *Scroll to top*, the reading progress bar) and the window of an *Overlay Section* go with the layout. Whoever may edit the page in Gridbox's editor may import into it (also with *Edit Own*). The post stays in its own blog and category and keeps the theme of the site it is on, so what comes from the theme (its colours and fonts by name, the header and footer) is that site's. Gridbox's own *Export* of a page carries a post as a page outside its blog, adds a copy of the source site's theme and leaves the pictures behind. Gridbox 2 to Gridbox 2 and Gridbox 3 to Gridbox 3.

### 🏷️ No empty headings under images <!-- fix -->

Gridbox writes the caption of every Image element as a heading (`<h3 class="ba-caption-title">`, the level chosen in the editor), also when the image has no title, so pages and posts had empty headings that audits and search engines count. MerTools now writes an empty caption title as a `<div>` with the same class: the page looks and works as before. A caption with a title stays a heading.

## 2.0.5 — 2026-12-14

### 📱 The editor's phone and tablet views right at any zoom

Gridbox's editor shows a device as a preview exactly as wide as the device's breakpoint, for example 435 px for a phone held upright. With the browser zoomed out or in (90 %, 110 %…) or the screen scaled by the system (125 %), that width can fall between two of the screen's pixels, and the browser then makes the preview a fraction wider. The device's own rules (*up to 435 px*) then did not apply in it: the editor showed the page as on the next, wider device, for example the phone held sideways, and the changes made for this device, such as margins, padding or text, did not show while editing, though the site showed them on a phone. MerTools now keeps the preview of each device a whole number of the screen's pixels wide, just under the breakpoint, also when the zoom changes while the editor is open. Gridbox 2 and Gridbox 3, whether or not *Settings kept per device marked* is on.

## 2.0.4 — 2026-12-11

### 🔤 Gridbox 2's Google fonts in Gridbox 3's editor

A Google font chosen with Gridbox 2 but not added to Gridbox's library of fonts (*Fonts* of the site) showed on the site and in Gridbox 2's editor, which named it in the field; Gridbox 3's editor lists only the fonts of the library, so its *Family* of that text (for example the theme's H1) was empty, though the site still showed the font. When Gridbox 3's editor opens, MerTools now adds to the library every Google font, with each of its weights, that the theme, the pages, the system pages, the apps or the global library use and the library lacks, as Gridbox's own *Add* of a Google font does; the editor then shows the font again. Fonts uploaded to the site and since removed from the library are not added.

### 🎨 Pages look right after the update to Gridbox 3 without a save of each

Gridbox writes a stylesheet of each page, post, app, system page and of the theme from their settings, and keeps it. Gridbox 3 does not remove the stylesheets Gridbox 2 made when it is installed, so after the update pages showed Gridbox 2's rules on Gridbox 3's elements — tabs without their look, icons of another size, some elements out of place — until the page was saved in Gridbox 3's editor, even with nothing changed: Gridbox's save removes all the stylesheets it made, and each is made again at its next view. Once Gridbox 3 is installed or updated, MerTools now does the same on the first view of the site: Gridbox's stylesheets, its minified files and Joomla's cache removed, the pages kept by MerTools emptied, and a new time of the theme and of each page, blog and system page in the addresses of their stylesheets, so a CDN or a browser that keeps the old stylesheet by its address takes the new one. Only one request does it, however many arrive at once. The first view of each page afterwards is a little slower, as after a save in Gridbox's editor. Nothing changes with Gridbox 2.

## 2.0.3 — 2026-12-11

### ✳️ Gridbox 2's icons back with Gridbox 3, as SVG <!-- addition -->

Gridbox 3 has no icon fonts of Gridbox 2 — Font Awesome, Flaticon and Material — so after the update the icons of a page were empty: on the site and in the editor, and the fields of an icon showed only the name of a class. MerTools brings the three fonts with it. Where the site no longer has them, its pages and Gridbox 3's editor show the old icons again from MerTools' copy. Gridbox 3's *Icon Library* has tabs *Font Awesome Solid*, *Font Awesome Regular*, *Font Awesome Brands*, *Flaticon* and *Material* beside the site's own icons, with Gridbox's search; an icon picked there is made as SVG from the font on the site and added to the site's own icons, once. The control panel lists the pages and posts that still use icons of the fonts, with a link to their editor and how many there are, and *Turn icons into SVG* (for one page or all of them) changes them into the same icons as SVG, which Gridbox 3 knows: the icons in the page and those chosen in the settings of its elements (buttons, icon lists, social icons, breadcrumbs, menus). Each page as it was is kept first in Gridbox's own *Versions* of the page; only for whoever may edit that page, and not while it is open in Gridbox's editor. An Icon element gets back the size it had in Gridbox 2. The theme's header and footer and the layouts of apps keep their icons from the fonts.

## 2.0.2 — 2026-12-11

### 🎞️ Every Content Slider turned at once <!-- addition -->

With Gridbox 3 the control panel's list of Content Sliders has a button *Turn all into Content Carousel* above it: it changes the sliders of every page that has them into Content Carousels in one go, also the pages past the 50 of the list. Each page is checked as with its own button: it must be yours to edit in Gridbox, it must not be open in Gridbox's editor, and each page as it was is kept first in Gridbox's own *Versions* of the page. One message says how many pages and sliders were changed and how many pages were left as they were; those stay on the list, and their own button tells why.

## 2.0.1 — 2026-12-10

### 🎞️ Content Slider: a warning, what its slides hold, and Content Carousel in its place <!-- addition -->

Gridbox 3 no longer has Gridbox 2's Content Slider and does not convert it: a page that uses it shows nothing in its place, its editor does not show it either, and the first save of the page in Gridbox 3 removes its slides for good. MerTools' control panel now lists every place that uses it (pages and posts with a link to their editor, layouts of apps, system pages, the theme's header or footer, the library), on Gridbox 2 before the update and on Gridbox 3 after it, with what each slide holds: its title, background, link, and the texts, pictures and links of its elements. With Gridbox 3 the button *Turn into Content Carousel* changes a page's sliders into Content Carousels with the same slides: their content, each slide's background and overlay, the slider's height (or full screen), arrows, dots, autoplay and its delay. The page as it was is kept first in Gridbox's own *Versions* of the page. The button works for whoever may edit that page in Gridbox (its permissions of the page), and not while the page is open in Gridbox's editor, also by the same person in another tab, whose save would undo it. A carousel cannot keep a link of a whole slide or the fade between slides; MerTools says so when it changes them. Past 50 places of one kind the list says how many more there are. The list disappears once no place uses the slider.

### 🌙 Gridbox 3 darkens its panel itself <!-- change -->

Gridbox 3 follows the dark mode of Joomla's administrator by itself, so the setting *Dark Gridbox panel* is shown only with Gridbox 2. With Gridbox 3 MerTools' own boxes in the panel (columns, the edit history, the drop area of images) always follow its dark mode.

## 2.0.0 — 2026-12-09

### 🧩 Works with Gridbox 3 <!-- change -->

MerTools works with Gridbox 3 as well as with Gridbox 2, and finds out by itself which one the site has. Gridbox 3 changed its panel (the lists of apps, products and pages, the windows of settings, the item's form, the editor) and the classes of its pages (store tiles, prices, checkout fields), so every tool that works in them now knows both: the locked apps, the folded fields and the import of products, the discount and Omnibus price lines, the prices on request, the badges, the checkout conditions, the order statuses of the list, the statistics' period, the CSV import, the folder tree of links, the edit history's links to the editor, the dark mode and the page cache's checks of what was changed. After the update to Gridbox 3 nothing needs to be set again.

### 🔒 Locked apps also in Gridbox 3's list of content <!-- change -->

Gridbox 3 deletes apps in its list of content: *Delete* in the toolbar for the apps ticked, also several at once, and *Delete* in a row's context menu. A locked app among them is refused there too, and apps that may be deleted are copied first, as before. Restoring a copied app no longer adds its authors a second time.

### 🧾 Order statuses in Gridbox 3's list of orders <!-- change -->

Gridbox 3's list of orders has no window to change a status. MerTools adds one with the list of statuses, made of Gridbox's own window; the change is written into the order's history as Gridbox's window of an order does.

### ⚙️ Steadier background work <!-- fix -->

The hourly cleaning of carts, the adding of database indexes and the copying of an app before its deletion now run one at a time, so two visits at once never do the same work twice. A page too large for a regular expression no longer comes out empty: the page is shown as Gridbox made it. Image sizes are remembered in a way PHP keeps in memory, so pages with many images are faster.

## 1.21.4 — 2026-12-04

### 📅 Google calendars and Jotform forms load on a click <!-- addition -->

A Google calendar embedded in a frame (`calendar.google.com/calendar/embed`) and a Jotform form in a frame (`form.jotform.com/…`) no longer connect to Google or Jotform as the page loads. Before, the calendar set Google's cookie `NID` and the form Jotform's cookies `guest` and `userReferer` for every visitor, before any consent, and both sent the visitor's IP address. Now a button of the same size stands in their place, *Show the calendar* or *Show the form*, and a click opens them there. Jotform's script that fits the frame's height to the form (`cdn.jotfor.ms`) waits too and runs with the click, so the form opens once, at its full height. Settings *Google calendars on a click* and *Jotform forms on a click* in the cookie consent tab, both on by default. What visitors type in a Jotform form still goes to Jotform, so a data processing agreement with Jotform is needed.

### 🏷️ Google's tags wait for consent to analytics <!-- change -->

Google Tag Manager and Google's tag (`gtag.js`) now run only once the visitor allows analytics: a new rule `tracking: googletagmanager.com` in *Scripts waiting for consent*. Before, they ran at once with every consent denied and sent Google signals without cookies before any choice. After an update the rule is added to the rules saved on the site, unless they already name Google's tags. Remove the line to let the tags run at once as before. Tags that Google Tag Manager starts, such as Google Ads, now wait together with it.

## 1.21.3 — 2026-12-04

### 🛡 No PHP files in the media folder <!-- fix -->

The compressed originals kept their notes (the list of copies, the key of their folder and the run of *Compress all*) in `state.php`, `key.php` and `job.php` in `media/mertools-originals`. They were data behind a line that stops PHP, but security scanners rightly flag any PHP file in `media` (Admin Tools: *PHP files should not be in media, image, file and language folders*). The notes are now plain JSON files named by the same random key as the folder of the copies, so nobody can guess their address either. The update moves the existing notes at once, keeping every copy and its key; if that is not possible then, they move with the next compression.

## 1.21.2 — 2026-12-03

### 🎬 YouTube and Vimeo video backgrounds wait for consent <!-- addition -->

A section, row or column (also a flipbox side or the page's own background) with a YouTube or Vimeo film as its background now starts the film only once the visitor has allowed functional cookies. YouTube's player writes to the browser's storage (localStorage, IndexedDB) as soon as it loads, also from youtube-nocookie.com. Until then the section shows the film's picture on the colour set in *Background colour instead of the video*, so white text on it stays readable. Choosing "Accept" starts the films at once on the same page. A background playing a video file of the site does not wait. Setting *YouTube and Vimeo video backgrounds after consent* in the cookie consent tab, on by default; it works when the window offers the functional category.

### 🗺️ Google maps load on a click <!-- addition -->

A Google map embedded in a frame (`google.com/maps/embed`, My Maps, `output=embed`) no longer connects to Google as the page loads: a button *Show the map* of the same size stands in its place, and a click opens the map there. Before, every visitor's IP address went to Google with the page. Setting *Google maps on a click* in the cookie consent tab, on by default. Gridbox's own Map element is not changed.

## 1.21.1 — 2026-12-02

### 🍪 Consent version: ask everybody again after a policy change <!-- addition -->

A new field **Consent version** in the cookie consent tab. Changed the privacy policy or the cookies the site uses? Enter a new version there, such as the date of the policy (`2026-12`). Choices made before, under another version or without one, no longer count: every visitor sees the window again, and Google's tags stay denied until they choose. A choice made now is stored with the version. A choice carried over from TermsFeed's window is no longer taken once a version is set. Left empty, the window works as before.

With *Delete cookies when consent is withdrawn* on (now named *Delete cookies of refused categories*), refusing now removes those cookies also on a visitor's first choice (after a version change, an expired consent, or cookies left from before the window), not only when an earlier consent is taken back.

## 1.21.0 — 2026-12-02

### 🔤 Google Fonts served by the site itself <!-- addition -->

The fonts chosen in Gridbox come from Google: every visitor's browser asked `fonts.googleapis.com` and `fonts.gstatic.com` for them before any consent, and so sent its IP address to Google. With the new setting **Google Fonts served by the site** (tab *Speed*, on by default) the site asks Google for the fonts once itself, keeps them in `media/mertools-fonts` and pages link that copy. Visitors no longer connect to Google for fonts, and the page needs no connections to two more servers. The fonts look the same, in the same weights, character sets and with *font-display: swap*.

The first view of a page with a new set of fonts waits for the download (at most 10 seconds; usually a second or two). If the server cannot reach Google, the page keeps Google's link, so the fonts are never lost, and the download is tried again after an hour. A set of fonts is downloaded by one request at a time; a page shown with Google's link while the download is under way is not kept in the page cache, so the next view gets the copy. Fonts added by hand (an `@import` in a style, custom code, modules of other makers) and the Gridbox editor are not covered.

## 1.20.3 — 2026-12-01

### 🖼 Uploads with compression no longer stall <!-- fix -->

With *Compress on upload* on, an upload in Gridbox's media manager could stay on "Uploading media… 0 / 1". The compression after an upload no longer keeps the editor's session busy, so the editor's next requests do not wait for it, and an error during that compression (too little memory or time for a large photo) is no longer added to the answer Gridbox reads.

## 1.20.2 — 2026-11-27

### 👁 Hidden fields out of sight in the product editor <!-- change -->

A field hidden with the eye next to its name in the editor of a product (or a post) is no longer shown as a greyed name in the form. The form shows only the fields in use. To see the hidden ones, click Gridbox's *Show hidden elements* (the crossed-out eye in the editor's left bar; Gridbox greys out the left bar while the fields are open, and this one button now stays clickable there): they come back greyed, folded down to their names, and the eye of a field shows it again. The same button hides them again. A required field Gridbox finds empty on saving is shown as before. A field hidden with the keyboard passes the focus to the next field's eye.

### 🖼 Markdown import: a picture by its path in brackets <!-- addition -->

A line with nothing but a picture's path in square brackets, such as `[/images/produkt/miernik-widok-z-przodu.jpg]`, goes in as that picture, centred in the text. The file's name in words is its alternative text. It works for paths starting with `/` or `images/` and for full addresses, with jpg, png, gif, webp, avif and svg files. A bare file name without a path, or a path inside a sentence, stays text. The usual Markdown `![opis](/images/a.jpg)` works as before. The export writes such a centred picture back as `[path]`, so it comes back centred.

### ⏱ Markdown import: a long run of spaces no longer stalls the editor <!-- fix -->

A document with tens of thousands of spaces in one line (pasted from a PDF, for instance) made the browser stop for several seconds while the import read it. It is read at once now.

## 1.20.1 — 2026-11-27

### 📝 Markdown import: file fields, headings inside a field, plain tables <!-- addition -->

- **File fields** of a product (such as a datasheet) are filled from the document too. Write the file's path on the site, `Karta katalogowa: /images/karty/x.pdf`, or put it under a heading named as the field. A full address of the same site works as well. The field gets the path the way Gridbox's media manager gives it and shows the file's name. An address of another site, a path out of the site's folder or a file type the field does not accept is not filled in, and the notice names the field. The file itself must already be on the server. The same works when many documents become products through Gridbox's CSV import.
- **`## headings` inside a field**: a field's section ends at the next heading of its own level or at the next field's heading. Write the field as `# Cechy i funkcje` and the `## headings` under it stay in the field as `h2`, with their tables and lists. Before, a field under `#` took the next field's `## heading` in too.
- **Tables** go in as plain `<table>`, styled by the theme, without the border and padding the import used to give them.

## 1.20.0 — 2026-11-26

### 📤 Markdown export of pages, posts and products

Next to the Markdown import, the editor has an **export** (a download icon in the editor's left bar, and a second **MD** button next to *Advanced Editor* in a blog post). It saves the page as a `.md` file named by its alias. The file has the title, alias, intro and keywords, then the item's fields as `**Label:** value` lines (a link field as `[text](address)`), then the headlines, texts and images of the page, and at the end each field with a text editor (or of many lines) as a section named after the field, keeping its lists, tables, sub-headings, bold, links and images. The import reads such a file back into the same fields and content, so a product can be copied to another site, edited in any text editor, or kept as a plain text copy. Modules Markdown has no form for (buttons, galleries, films and the like) are left out, and the notice says how many.

### 📥 Many Markdown documents as products at once

Gridbox's own CSV import of a store (*Import/Export CSV* in the list of products) can now take **Markdown documents** instead of a CSV file: choose any number of `.md` files, one per product. Each is read as the import into a single product reads it: `SKU:`, `Cena:`, `Stan:` and the other label lines, a `Kategoria:` line, the app's fields by their labels, and sections named after a field. Choose a category for documents without one, and a text field for everything that belongs to no field (or leave it out). Before anything is saved, a short report lists each file with the fields it fills and any value that does not fit its field. The documents become one CSV file in Gridbox's own format, given to Gridbox's dialog: Gridbox checks it (new, updated, errors), makes its backup when asked and creates the products. They are saved as unpublished unless *Publish at once* is ticked. HTML in a document stays text, and only safe addresses become links, as in the single import.

### 🤖 AI bots: robots.txt and llms.txt

New part of the tab *Sitemap*: a table of the bots of AI services (OpenAI, Anthropic, Perplexity, Google, Apple, Meta, Amazon, Common Crawl, ByteDance, Mistral, DuckDuckGo). For each bot it shows what the site's robots.txt says to it now: allowed, blocked or partly blocked, and whether the bot has its own rules or follows those for all bots. Bots ticked in *Block in robots.txt* get `Disallow: /` in a block MerTools keeps at the start of robots.txt, between two comment lines. The rest of the file is not changed, and unticking them all gives the file back byte for byte. The file is written only when the settings are saved and the block changes; a copy of the old file goes to Joomla's tmp folder first. A file that cannot be written is reported and left as it is. The table also notes that Cloudflare and other firewalls may refuse AI bots before they read robots.txt.

**llms.txt** (setting, off by default): the site answers at `/llms.txt` with a Markdown description for AI models: your own text, or the site's name and description, the first level of the home page's menu and the sitemap. An `llms.txt` file uploaded to the server takes priority.

### ▶️ Vimeo films loaded only when played

As YouTube films since 1.19.0: a Vimeo film in a frame (pasted in a text, Gridbox's *Video* element) first shows its picture and a play button. Vimeo's player loads, and plays at once, only on a click, in the same frame and at the same size. Vimeo has no fixed address for a film's picture, so the site asks Vimeo for it once and keeps it for 30 days (at most three films per page view, three seconds each). Films playing as a background or by themselves, and private films Vimeo gives no picture of, are left as they are. New setting *Vimeo films loaded only when played* (tab *Speed*), on by default.

### 🖼️ Gridbox's video picture when YouTube has no large one

Gridbox's *Video* element with *Lazy load* shows YouTube's largest picture of a film, which YouTube does not have for every film: such films showed a small grey box. The film's standard picture now takes its place.

### 🗄️ Tables of the site: character set, leftover permission rows, free space

New panel *Tables of the site* in the tab *Database*. It covers what audits such as mySites.guru report:

- **Character set**: the tables not in `utf8mb4_unicode_ci`, Joomla's own. A table in utf8/utf8mb3 cannot store emoji or some scripts, and two collations in one query stop it with *Illegal mix of collations*. *Convert* (one table or all) changes tables in utf8, utf8mb3 or another utf8mb4 collation: nothing is lost, and the database converts the whole table or leaves it as it was. Tables in latin1 and the like are only shown (their text may be stored wrongly, and a conversion would garble it), as are binary and case-sensitive collations, which extensions choose on purpose.
- **Permission rows of deleted items**: the assets of modules, articles and categories that no longer exist, and of Gridbox's pages, categories and apps. Gridbox deletes those from its trash without their rows: on the copy of merserwis.pl there were 387 of pages alone. They are deleted through Joomla, so the tree of permissions stays right, and rows under a deleted one move to its parent.
- **Size and free space**: the ten largest tables and any with free space after deletes, with *Optimize* (OPTIMIZE TABLE) giving that space back. It does not make the data smaller: Gridbox's tables are large because they keep the styles of every element of a page.

Changes of the database are offered to a Super User only, after a question; the state is shown to whoever may edit the settings.

MerTools' own five tables (speed measurements, cart clean-up, state) were created in the server's default collation, `utf8mb4_general_ci` on many servers, next to Joomla's `utf8mb4_unicode_ci`. They are now created in Joomla's, and the update converts the existing ones.

### 🧩 With Gridbox's *Compress JavaScript*

- *Start the video background later* and *Timed popups after the first interaction* did nothing when Gridbox's *Compress JavaScript* was on: Gridbox then joins its scripts into one file, and MerTools looked only for the separate file. Both now work either way.
- The speed measurements recorded *Background video fills its section* as off on sites that never saved that setting, though it is on by default.

## 1.19.3 — 2026-11-24

### ▶️ Gridbox's Video element with *Lazy load* plays at the first click

Gridbox's *Video* element with *Lazy load* on shows its own picture of the film. A click on it put YouTube's player in its place without starting it, so the film needed a second click. It started at once only in a popup or an overlay section. Now the first click plays the film on every page. Gridbox's other settings of the film stay as they were, and with the cookie consent's *YouTube without cookies* the player still comes from youtube-nocookie.com. It is part of the setting *YouTube films loaded only when played* (tab *Speed*), on by default; a page without such a picture gets nothing more. On an iPhone or iPad a film may still need a second tap to play with sound (Safari's rule for sound).

### 🎞️ A background video fills its section

A section, row or column with a video background showed bands of its colour above and below the video on a narrower screen or when the section is tall: Gridbox gives the video the width of the window and a height of 16:9 of it. Now the video fills the whole section like a picture set to *cover*: it grows to the section's height, stays centred and its sides are cut off. On a wide screen nothing changes. On tablets and phones Gridbox already covered the section, but with a video about three and a half times as wide as the screen is tall, so little of it showed; now it is just large enough to cover the section. YouTube, Vimeo and video files; new setting *Background video fills its section* (tab *Speed*), on by default. A browser older than 2023 keeps Gridbox's size.

### ↩️ Markdown import: the fields restored with one button

Gridbox's *Undo* takes back the modules an import added to a page, but not the fields of the form: they are not in its history. After an import that filled fields (a product's SKU, price, links, text fields; the title, alias and intro of a post or page), a bar at the bottom of the editor now names them, with the button **Restore the fields**. It puts back what each field held before the import, also the text editor fields and the options of checkboxes. A field changed by hand since the import is left as it is, and the notice names it. The bar stays until it is closed or the next import; nothing is saved before *Save*.

## 1.19.2 — 2026-11-23

### 🗓️ The calendar of dates in Gridbox's panel works again

In Gridbox 2.20.5 the calendar of a date field in the panel (the settings of a page, tab *Publication*: *Start publishing*, *Finish publishing*) showed an error page “403 Invalid Token” in place of the days of a month. The panel asks the site for the calendar with the panel's token, and the site, which has a session of its own, refused it. MerTools now gives such a request the site's own token — only for the calendar of a month and a product's free booking hours, which only read and which any visitor of the site may ask for. The panel's other requests to the site, which change something, keep Gridbox's check.

### 🖼️ Media manager: resizable, without the visitor's buttons

- Gridbox's media manager (in the panel and in the editor) is made larger or smaller by dragging its edges and corners. The size and place are kept in the browser for the next time and fitted into a smaller screen; a double click on an edge gives Gridbox's own size back. Its full-screen button works as before. New setting *Resize the media manager* (tab *Gridbox lists*), on by default.
- The cookie button and the light/dark toggle are no longer shown inside the media manager and the other windows Gridbox's editor opens in frames (icons, fonts, menu, modules, the pick of a page); none of the tools for visitors run there.

## 1.19.1 — 2026-11-20

### ▶️ YouTube playlists loaded only when played

A YouTube playlist embedded with its first film (`https://www.youtube.com/embed/FILM_ID?list=PLAYLIST_ID`, e.g. in a *Custom HTML* element) now shows only that film's picture with a play button, as single films do since 1.19.0. YouTube's player loads only on a click, in the same frame, with the whole list. Before, every playlist loaded YouTube's player at once (about 1 MB and a dozen requests), also when nobody played it.

- A playlist embedded without a film (`/embed/videoseries?list=…`) stays as it is: there is no picture to show for it. To have it loaded on a click, put the ID of its first film in place of `videoseries`.
- A list of films given with `playlist=` is handled the same way.
- A channel's live stream (`/embed/live_stream?channel=…`) stays as it is; before, it was shown with a picture that does not exist.

## 1.19.0 — 2026-11-19

### ▶️ YouTube films loaded only when played

Every YouTube film embedded in a page loads YouTube's player at once — about 0.5–1 MB and a dozen requests of scripts each, also when nobody plays it. On a product page with four films in its description that doubled the page: about 45 requests and 1.7–2.4 MB more, and the page finished loading half a second later. A YouTube film in a frame (pasted in a text or a product's description, Gridbox's *Video* element) now shows only its picture with a play button; YouTube's player loads, and plays at once, only when it is clicked, in the same place.

- The frame stays a frame: its place, size and the theme's styles for it do not change. No script is added to the page.
- Nothing of YouTube is asked for before the click (only the film's picture), so it also sets no cookies before then.
- Left as they are: video backgrounds of sections, films that play by themselves, playlists and sandboxed frames, and a frame written inside a script.
- On a site with a Content Security Policy of style nonces the picture and button carry the page's nonce, also on pages served from MerTools' page cache. Such a site must allow pictures from `i.ytimg.com`.
- On an iPhone or iPad a film may need a second tap to play with sound (Safari's rule for sound).

Search engines lose nothing here: Google indexes a film only on a page whose main subject is that film, and does not index films embedded in product or article pages anyway (Search Console, *Video pages*: “Video isn't on a watch page”). New setting *YouTube films loaded only when played* (tab *Speed*), on by default.

### 📝 Markdown import — into pages and products too

The Markdown import worked only in blog posts. It now works in every Gridbox editor:

- **Pages**: a document icon in the editor's left bar, with the icons that add content. In a new, empty page the document goes where its empty text is; in a page with content, into a new section of one column at its end. The document's `# heading` stays a headline h1 (h2 when the page has an h1 already), since nothing else shows a page's title.
- **Products, and the items of any app with fields**: the same icon. A line `Label: value` at the top of the document fills the field of that label in the item's form — `SKU:`, `Price:`/`Cena:`, `Manufacturer:`/`Producent:` (a link as `[Sonel](/sonel)`), or any field of the app — and a heading named as a field (`## Technical data`, `## Accessories`) fills it with everything under it, sub-headings, tables and lists too, up to the next heading of its level. The labels are read from the form itself, so it works with any set of fields, in any language; SKU, price, stock and minimum quantity are also found by their common Polish and English names. What is in no field goes into the content of the item's page, and the notice says so.
- When fields have content already, the editor asks whether to replace it; *Cancel* fills only the empty ones.
- Amounts are read exactly (`6 950,00 zł` → 6950.00, `0.125` stays 0.125); one that can be read two ways (`6.950`) or has other figures around it (`100 zł + 23% VAT`) is not filled in, and the notice names the field.
- A new label without an address does not keep the address of the old one.
- Gridbox writes the fields into the page and into its editor as they are, so nothing in a document can become HTML there: the characters `< > "` go into fields as `‹ › ”`, and an address goes in only when it leads to the web, an e-mail, a phone or the site (no `javascript:`, also not written with character references).

## 1.18.2 — 2026-11-18

### 🍪 Cookie consent — the cookie button with the light/dark toggle, or both in one gear

The button that opens the cookie settings again had a look of its own, and when it shared a corner with the light/dark mode button it jumped above it a moment after the page appeared. *Button to change the consent* (tab *Cookie consent*) now offers:

- **Above the light/dark mode toggle** (the new default): the cookie button stands right above the floating toggle, centred on it, 12 px apart, of the same size, ring, shadow and colours, in light and dark mode. It is there from the first moment, without jumping.
- **In one button with the mode toggle (a gear)**: one gear where the toggle was. A click opens a small list above it: light or dark mode, the palette dots when they are offered, and the cookie settings, each with its name. Escape or a click elsewhere closes it; it works by keyboard, and screen readers are told whether it is open.
- **Bottom left / bottom right corner**, as before, now in the toggle's look too (new switch *Look of the mode toggle*, on by default). The button is shown once it is in its place, so it no longer jumps above the accessibility icon or the toggle.

When the toggle does not float (dark mode off, the toggle in the menu or hidden on phones), the button stands alone in the bottom left corner. Sites that saved their settings before keep the corner they chose.

### ▶️ YouTube films without cookies before consent

YouTube films on a page (Gridbox's video element, a film pasted into a text) and the video backgrounds of sections came from youtube.com, which sets its cookies (`YSC`, `VISITOR_INFO1_LIVE`…) as soon as the page opens, before any consent. With the cookie consent on they now play from youtube-nocookie.com, YouTube's address that sets no cookies, neither when the page opens nor while a film plays. This covers Gridbox's video backgrounds, slideshows, lightboxes and the thumbnails that turn into the film on a click. New setting *YouTube without cookies*, on by default.

### 🔘 Cookie consent — each button on one line

In the window in the middle of the screen, *Accept all* broke into two lines on some sites (three buttons in a box 620 px wide). Each button now keeps its label on one line; a button too wide for the row goes whole to the next one, and on a phone they stand one under another as before.

## 1.18.1 — 2026-11-18

### 🍪 Cookie consent — space between the title, the text and the buttons

On sites whose Gridbox theme takes the margins of headings and paragraphs away, the text of the cookie consent window stood right under its title and the buttons right under the text, as did the descriptions of the categories in *Settings*. The window now keeps its own spacing on every theme, a little roomier than before: the text 16 px under the title, the buttons 24 px under the text.

## 1.18.0 — 2026-11-17

### 🍪 Cookie consent — MerTools' own window, with Google Consent Mode v2

A cookie consent window without an outside service (until now sites used TermsFeed's), in the middle of the screen and large, so it is not missed: the page behind it is dimmed until the visitor chooses **Accept all**, **Reject** or, in **Settings**, the categories one by one (*Necessary* always on, *Functional*, *Analytics*, *Marketing*). It takes the colours of the site (the button in the theme's main colour, its text dark or light, whichever reads better), dark mode too; on a phone it fits the screen. Instead of the centre it can be a bar at the bottom or a box in the corner, and the page need not be dimmed. Tab *Cookie consent* of the configuration, off by default.

- **Google Consent Mode v2**: before any Google tag runs (Tag Manager, Analytics, Ads) every consent is *denied*; the visitor's choice is passed on at once (`analytics_storage` for analytics; `ad_storage`, `ad_user_data`, `ad_personalization` for marketing) and, on later visits, from the first line of the page, so Google's tags know it before they start. Microsoft Clarity gets the choice through its own consent API. Google Tag Manager gets the event `mertools_consent` on every page, with the choice in it (`mertools_consent.tracking`, `mertools_consent.targeting`…), for tags of other companies: fired on it, they check their category, since the event comes after a refusal too.
- **Scripts of other companies wait** for consent to their category: Facebook's pixel (with its image for browsers without scripts), LinkedIn, TikTok, Hotjar, Yandex by default; the list can be changed in the settings, and a script can be marked by hand in the page's code (`type="text/plain" data-mertools-consent="tracking"`; TermsFeed's marks work too). Allowed, they run at once, without reloading the page.
- **Withdrawing** consent is as easy as giving it: a small round button with a cookie in a corner of the page (it moves above Joomla's accessibility icon or the dark-mode button when they share the corner), or a link to `#mertools-consent` in the footer. A category taken back reloads the page, and the cookies its known tools left (Google Analytics and Ads, Facebook, Clarity, Hotjar…) are deleted.
- **TermsFeed's window is replaced**: its code is taken out of the pages, and visitors who already chose in it are not asked again — their choice is carried over.
- The choice is kept for a year (the setting allows up to 13 months) in the site's cookie `mertools_consent`; everything is decided in the browser, so pages kept by MerTools' page cache work as before.

### 🌗 Light mode for sites designed dark

Dark mode so far made a light site dark. A site designed dark in Gridbox (dark sections, light text) can now offer the opposite: new setting *The site is designed* — **Dark**, and the button switches to **light mode**.

- Four light palettes, none pure white: **Paper**, **Cream** (warm, goes with gold), **Mist** (cool blue-grey), **Stone** (soft grey); the visitor can choose among them with the dots by the button, and the intensity slider makes them brighter or softer.
- The dark backgrounds of the sections become light and their texts dark enough to read (4.5:1), keeping their hue: gold headings stay golden, a little deeper. Photos and videos with a dark veil over them stay as they are, with their light text, and so do deep brand colours (a navy, a burgundy). Gridbox's colours for text on dark sections (*Title inverse*, *Text inverse*) become dark.
- The logo for the other mode (setting *Logo in dark mode*) is shown in light mode on such a site. With the default *Dark* everyone first sees the site as it was designed; the choice of a visitor is kept, as in dark mode.

### 📝 Markdown import — the texts after a heading come in whole <!-- fix -->

Importing a document into a new post stopped at its first heading: the text after it stayed Gridbox's *Click here and start typing*, and so did every later one. In the editor of a post Gridbox starts its text editor on each new text a moment later, and it then wrote back what the text held when it was added. MerTools now fills a text only once its editor is ready, so every text, heading and list of the document comes in.

## 1.17.1 — 2026-11-17

### 📏 Orders — the new buttons of the toolbar spaced as Joomla's own

The buttons MerTools adds to the toolbar of Gridbox's list of orders (*Change status*, *Select unread*, *Mark as unread*, *Mark all as read*, *Download PDF*) stood one against the other, while *Delete* and *Import / Export CSV* have a space between them. They now have the same space, and a second row of buttons, on a narrower screen, starts under *Delete*. On a phone they stand one under another, as before.

### 📋 The list of changes in Joomla's updates — the whole x.y line and the full list <!-- change -->

The *Changelog* button of Extensions: Update and Extensions: Manage shows the short list of one version. A fix version (1.17.1, say) now also lists the changes of the versions of its line before it (1.17.0), each with its version, so an update from 1.16 shows all that 1.17 brings. Every version also ends with two links: its GitHub release, with the full list of its changes, and all the releases.

## 1.17.0 — 2026-11-17

### ✅ Orders — the ones changed at once also marked as read

Gridbox marks an order as read only when it is opened, so orders whose status was changed many at once kept their grey rows and the count of new orders on the shop's icon in Gridbox's menu. The window of **Change status** now has a box **Mark as read** under the comment, ticked by default.

- The unread orders among those ticked are marked read exactly as when Gridbox opens them (its own opening of an order); their rows lose the grey background and the count in the menu goes down, or away, at once. An order that could not be marked is named in the notice and keeps its grey row; its status, if changed, is not sent again.
- With the box ticked the window applies also without a status: the orders are only marked read, their status and its history stay as they were, no e-mail goes to the customer. The notice counts the orders marked. Apply is active once there is something to do: a status chosen, or an unread order with the box ticked.
- Untick the box to change the status only, as before. An order's own window is Gridbox's, without the boxes.

### ✉️ Orders — the status of many without e-mails

Every change of a status sends Gridbox's e-mail of that status, so tidying up old orders (closing fifty of them as *Completed*, say) wrote to fifty customers. The window of **Change status** now has a box **Send the customer an e-mail**, ticked by default.

- Unticked, the orders get their status, comment, history line, stock and promo codes as before, through Gridbox's own change of a status, but none of the e-mails Gridbox sends with it (to the customer or to the shop) goes out; the e-mails Gridbox would send later (a notification with a delay) are not queued either.
- Asked so by somebody without the right to edit in Gridbox, or without the form of the page, the change is refused rather than made with its e-mails.

### 👁️ Orders — select the unread, mark as unread, all as read

Two more buttons in the toolbar of the list of orders:

- **Select unread** ticks the grey rows of the page, and only them, ready for *Change status* or for marking them read.
- **Mark as unread** makes the orders ticked unread again, as new ones are: their rows grey, counted on the shop's icon in the menu. Gridbox can do this for comments and reviews, not for orders; useful to keep an order opened by mistake, or one still to be dealt with, in sight.
- **Mark all as read** marks every new order read at once, of every page of the list: the count on the shop's icon goes. It asks first, saying how many. Gridbox has this for comments and reviews, not for orders.
- Setting *Orders: actions on many at once* (until now *Change the status of many orders*), Configuration → Lists, on by default.

### 📄 Orders — the PDF of many at once

Gridbox gives the PDF of one order at a time, from the order's own window. The list of orders now has a **Download PDF** button: the orders ticked come as Gridbox's own PDF of each (the same file as its button gives, by the same name, `order-<number>.pdf`), in one ZIP file; a single order comes as its PDF. An order whose PDF could not be fetched is named in the notice, the others still come. Gridbox's PDF opens the order, so a new order is read once its PDF is fetched: its row and the count in the menu show it at once. Made in the browser from Gridbox's own PDFs, nothing kept on the server.

### 📱 Editor — the settings kept per device marked

Many settings of an element (the number of columns of a gallery, a height, margins…) Gridbox keeps for each device on its own: set in the view of a phone they stay on the phone, the computer keeps its own value. Nothing in its windows says which, so it was easy to miss that a gallery could have one column on a phone. A small mark of devices now stands beside the name of each such setting, blue when a device has a value of its own; its tip names the devices and their values. Only shown, nothing is changed or saved. Setting *Settings kept per device marked* (Configuration → In the editor), on by default.

### 🌙 Dark mode — buttons that cannot be used yet look so <!-- fix -->

In the dark mode of the Gridbox panel, an *Apply* that cannot be used yet (before a status is chosen, for example) was light grey, as light as the active text around it, so it looked usable. It is now dimmed, in every window of Gridbox where it is so.

## 1.16.0 — 2026-11-16

### 🧭 Checkout form — conditional logic of its fields

The fields of Gridbox's checkout form can now show or hide depending on other fields, as in Balbooa Forms: for example *Delivery*, *Payment* and *Address* only once the topic *Order* is chosen, or the name hidden once a tax number is filled in.

- The rules are made in the Gridbox editor of the checkout page: the settings of the checkout form element, group **Conditional logic** under the list of its fields. Its window has the rules on the left (switched off with the eye, copied, deleted) and on the right the conditions and actions of the rule chosen.
- A condition: a field, how it is compared (*Filled*, *Not filled*, *Equal*, *Not equal*, *Greater than*, *Less than*, *Contains*, *Does not contain*) and a value. A field with options (drop-down, radio buttons, check boxes) offers its options as values. Comparison ignores upper and lower case; *Greater* and *Less* compare numbers (also "1 234,5").
- An action: show or hide a field (a headline too). A rule works when all its conditions are met. A field with *Show* is hidden until one of its rules works; a field with *Hide* hides while one works (hiding wins). The e-mail and the country of the order are not hidden: Gridbox needs them.
- A hidden field counts as not filled in the conditions of other rules, so the fields it showed hide as well. It is not required: Gridbox's check of the form passes it over and its warning goes. It goes into the order empty, so the order, its e-mails and the invoice have nothing of it. What was typed into it stays for when it shows again.
- The rules are saved with the page by Gridbox's *Save* (every change is a step of the undo history). Fields added since the last save of the page come into the lists after the next one.
- On the checkout page the fields a rule shows are hidden from the start, before the script has looked at them. A customer logged in, whose values Gridbox fills in, sees the form as the rules make it at once.
- Setting *Conditional logic of the checkout fields* (tab *Shop*, on by default). Switched off, the form is as Gridbox shows it, and the rules stay saved.

## 1.15.1 — 2026-11-16

### 🛒 Checkout page — the arrows of the drop-down fields inside the frame

The browser draws the arrow of a drop-down field at its right edge, whatever the inner space of the field, so on the checkout form with round frames it sat on the frame. MerTools now draws its own arrow, a chevron in the colour of the field's text (in dark mode too), as far from the frame as the text is on the left; the text never runs under it. In high contrast (which shows no background images) the browser's own arrow stays. Setting *Checkout page fixes*, as before.

### 📋 The list of changes in Joomla's updates <!-- addition -->

Joomla's *Extensions: Update* shows a **Changelog** button for MerTools with the short list of changes of the version offered, and *Extensions: Manage* one for the version installed (from 1.15.1 on). The list is the titles of this changelog, sorted into new features and fixes.

## 1.15.0 — 2026-11-16

### ✅ Orders — the status of many at once

Gridbox changes the status of one order at a time: open the order, its status, choose, apply — again for every order. The list of orders now has a **Change status** button in its toolbar: tick the orders, choose the status and a comment once in Gridbox's own window, and every order ticked gets them.

- Each order changes exactly as when its status is changed on its own in Gridbox (its own change of a status, one order after another): a line in its status history with the user and the comment, the e-mail of that status to the customer, stock and promo codes on a refund and back.
- The list shows the new status at once; an order whose change was not confirmed (an error page instead of Gridbox's answer) is named in the notice and stays ticked, to be checked after the list is reloaded.
- While the orders are being changed, leaving the page asks first: the orders not reached yet would keep their status.
- The button is there for users who may edit in Gridbox (where Gridbox shows its own *Apply*). An order's own window is Gridbox's as before, with its history.
- Setting *Change the status of many orders* (Configuration → Lists in the administrator), on by default.

### 🔗 Link Picker — the folders open as last time

The Link Picker of the Gridbox editor (*Link Picker*, the tree of apps, categories, pages and menus) opened all closed every time, so the same app and category had to be opened again for every link. It now opens with the folders that were open the last time, at the same place of the list.

- Kept in the browser, for each user; a folder closed stays closed. Choosing a link works as before.
- Setting *Link picker keeps its open folders* (Configuration → Editor), on by default.

### 🛒 Checkout page — brutto at the total, room in the drop-down fields <!-- fix -->

- **The total said "netto".** Gridbox writes every amount of the checkout with the store's currency, so a store whose currency is "zł netto" showed the total with tax as "5 897,85 zł netto" next to *Total (gross)*. The total, *Paying now* and *Left to pay* now say "zł brutto", the amounts of tax only "zł"; the net rows (products, subtotal, shipping) keep "zł netto". Only a currency with the word "netto" is changed; the amounts are not touched, also after another shipping is chosen.
- **The drop-down fields of the checkout form** had their text on the frame: Gridbox takes away their inner space at the sides, which cannot be set in Gridbox. They now have the same space as the text fields of the form, their height, and end where the text fields end.
- Setting *Checkout page fixes* (Configuration → Shop), on by default.

### 🔄 Gridbox's corrected files seen at once <!-- fix -->

Gridbox puts only its version in the addresses of its scripts and styles (`…/gridboxSave.js?2.20.5.0`), and the server lets them be kept for a year. Balbooa's corrected package of Gridbox 2.20.5 has the same version, so its files stayed unseen: Cloudflare kept serving the old ones, and after its cache was emptied a browser still used its own copies. With the old files the editor could not save a product with extra options — a click on *Save* did nothing.

- MerTools adds the time Gridbox was installed to the addresses of its files (`?2.20.5.0.<stamp>`): the scripts and styles in the page and the modules its scripts load later (`gridboxVersion`), on the site and in the editor, in the administrator too. After every installation of a Gridbox package the addresses are new, and Cloudflare and the browsers fetch the files again.
- Setting *Gridbox's new files after its update* (page *Page Cache*), on by default. Modules Gridbox loads without its version (its ES modules, the modules of its administrator lists) are not covered.
- The pages kept by MerTools are emptied by the installation itself, as before, so none of them keeps the old addresses.

## 1.14.0 — 2026-11-06

### 🖼 Images in AVIF and JPEG XL — lighter than WebP, with WebP still there

Besides its WebP copies, MerTools can now make the copies of the site's images in **AVIF** and **JPEG XL** (page *Images*, settings *Also AVIF* and *Also JPEG XL*, both off by default). The page puts such an image in a `<picture>`: the browser takes the first format it can show — JPEG XL (Safari, Chrome from version 155), then AVIF (every current browser), then the WebP copy, the oldest browsers the original. Each browser still takes the width that fits its screen.

- **How much lighter**: measured on photos of a shop against the WebP copies, at the same look (SSIMULACRA2): AVIF about a fifth lighter; JPEG XL a little better and lighter mostly for large photos. A format is kept for an image only when its copies are lighter than its WebP copies.
- **Made with what the server has**: AVIF by PHP's GD (built with AVIF), by Imagick or by the program avifenc; JPEG XL by Imagick with JPEG XL (ImageMagick 7 with libjxl) or by the program cjxl. Each way is tried once on a small picture and read back — ImageMagick lists formats it can only read —, again when the panel *Overview* opens; the panel shows for each format whether it is on, what makes it and its copies.
- **Transparency**: ImageMagick 6 writes AVIF without it; made that way, AVIF is not used for a PNG with transparency (it keeps its WebP copies). The quality of AVIF made by ImageMagick 6 is set where it takes it (the settings of the wand, not of the image — set only there, every AVIF came out at one quality).
- **Never while a visitor waits**: AVIF and JPEG XL take much longer to make than WebP, so they are made only after a page has been sent (PHP-FPM or LiteSpeed); with mod_php the panel says so and the pages keep WebP. A picture whose encoding stops PHP (memory, time) is noted first and not tried again with every page.
- **The look of the page does not change**: the `<picture>` makes no box of its own. An image that is a link of its own keeps WebP only (Gridbox's lightbox opens only for an image whose parent is not a link), so do the images of a before/after slider and an image already in a `<picture>` or `<noscript>`. The largest image at the top is still fetched first.
- The copies folder `media/mertools-img` tells Apache and LiteSpeed the types of AVIF and JPEG XL (an older server may not know them, and with *nosniff* a wrong type can keep an image from showing).
- Copies no image uses any more are removed a week later, as the WebP ones, and so are those of a format switched off; *Remove all copies* removes them too. Backgrounds and the product slideshow keep their WebP copies; an image shown only where it cannot be in a `<picture>` (a background, a link of its own) gets no AVIF or JPEG XL copies.

### 📊 Dashboard — own dates kept without a race

With *Dashboard keeps its range of dates* (1.13.1) and own dates kept, the dashboard asked for the statistics of today and of the dates kept at the same moment, and Gridbox drew whichever answer came last — now and then today's figures under the label of the dates kept. Now only the dates kept are asked for.

## 1.13.3 — 2026-11-06

### 🏷 Sale badge — the store's discounts in its percentage

Gridbox works out the percentage of the sale badge ("- n%") only from the product's own sale price. A product lowered by a discount of the store (Gridbox → Discounts) showed its lowered price with **"- 0%"** beside it — on the tiles of the lists and, with MerTools' badges, on the picture of the product page.

Now the badge shows the percentage of the price the customer sees:

- On the tiles of categories, search, the wishlist and product sliders, and on the picture of the product page.
- A product with variations: on the tiles the percentage of its default variation, whose price the tile shows; on the product page it follows the variation chosen (with a discount of an amount each variation has its own percentage).
- A discount of a set amount is shown as a percentage too (e.g. 25 zł off 100 zł: "- 25%").
- As Gridbox applies its discounts: only to a product without a sale price of its own (a product with one keeps its own percentage), only while the discount runs, and only for the access levels it is for — a guest does not see the percentage of a discount for logged-in customers.
- Setting *Store discounts in the sale percentage* on page *Badges*, on by default; it works also with MerTools' badges off.

## 1.13.2 — 2026-11-06

### 🧯 Right after an update — the pages no longer break

After the update to 1.13.1 one site showed *"Call to undefined method …Compress::boxes()"* on every page of the administrator, and its visitors got an error too, until it went away by itself minutes later. PHP still ran some files of the previous version of MerTools from OPcache, next to the new ones. MerTools already tells OPcache to drop its files after an update, but some hosting does not allow it, keeps an OPcache for every PHP process, or lets PHP look at the files only now and then.

Now MerTools leaves its work on that page when it meets such a mix, so the page opens as if MerTools were off, and it works again by itself once PHP has the new files:

- In the administrator a message says why, and that clearing OPcache or restarting PHP in the hosting panel brings it back at once.
- The error is noted in `administrator/logs/plg_system_mertools.php`, and MerTools tells OPcache to drop its files once more.
- Only the step that meets it is left out; the guards still work — of the deletion of apps, of the edit lock, of Gridbox's sorting, of the requests of the settings panels, the emptying of kept pages after a change —, and a guard that meets such an error still stops the request, as before. The security headers are set too.
- A page made without part of MerTools' work is not kept in MerTools' page cache, so later visitors do not get it after PHP has the new files.
- Only this kind of error is passed over: something of MerTools that its other file does not have yet. Any other error shows as before, and so does every error with Joomla's debug on.

This works from the next update on: the update to 1.13.2 itself still runs the old files for that while, but no file the old ones use has changed.

## 1.13.1 — 2026-11-06

### 🛠 Gridbox 2.20.5 — the editor's saves seen again

Gridbox 2.20.5 saves a page from its editor under another name (`editor.saveGridbox`, the page as a form field). MerTools knew only the names of the earlier versions, so with Gridbox 2.20.5 the editor's saves passed it by:

- **Edit history** noted none of them: the line under the title in the Gridbox lists stayed at the last change made in another way, the history of the page had no new entry.
- **Edit lock** did not stop a save while somebody else edited the page — two people could save over each other's changes again.
- **404 pages**: an alias changed in the editor got no redirect from the old address.
- **Database**: an introduction with "<" saved in the editor was not set right.

All four see the saves of Gridbox 2.20.5 now, and still those of the earlier versions. A saved version (*Save as version*) changes no page and is not noted, as before.

### 📊 Gridbox dashboard — the range of dates kept

The sales statistics of Gridbox's dashboard opened in *Day* every time. Now they open in the range last chosen — *Week*, *Month*, *Year*, or *Custom* with its dates —, kept in the browser. The arrows that move the day or the week are not a choice and are not kept. Setting *Dashboard keeps its range of dates* (*Configuration → Lists in the administrator*, on by default).

## 1.13.0 — 2026-11-05

### 📐 Images — Size on upload: a frame for the shop, the blog and the rest

A picture uploaded larger than it needs to be can now be made smaller right after the upload, to fit a frame of its own place. **Images → Size on upload** (off by default): **Make smaller on upload** and a width and height at most for each place — **Shop** (1600 × 1600), **Blog** (1920 × 1920) and **Other** (2560 × 2560); 0 leaves that side free, both 0 leave the pictures of that place in their size.

- The place is the page the picture is uploaded from: the editor of a product or of a page of a shop app, the panel of a shop app (also its layouts) — the shop; the same for a blog app — the blog; any other Gridbox page and Joomla's media manager — other. Gridbox's media manager adds the address of the editor it is open in to its uploads, so this works also on a site that sends no Referer.
- A picture keeps its proportions and is never made larger; a photo stored on its side counts as it is shown (and is turned upright).
- The smaller picture is saved with the compression settings (JPEG and PNG quality), also with *Compress on upload* off; with it on, a picture that fits its frame is compressed as before.
- Its original is kept as a copy like that of a compressed picture: the list of copies in *Compressed originals* shows the sizes (e.g. 4000×3000 → 1600×1200) and *Restore* brings the large picture back. The panel shows the frames of the places.
- Only uploads are made smaller: *Compress all pictures* never changes the size of the pictures already on the site.

### 🏷 Shop — product badges in the corner, colours and style chosen, also on the product page

The badges of the products (Sale, New, Discontinued, Out of stock… — set at the product in Gridbox) get a page of their own, **Shop → Badges** (off by default):

- **On the picture of the product page** — Gridbox shows its badges only on the tiles of its lists; now they are also on the picture of the product: over its slideshow (not on the thumbnails) or on the first picture of its gallery. They stay when a variation with pictures of its own is chosen. They are worked out as Gridbox does for its tiles: the sale badge as "- n%", and a product without variations and without stock gets only *Out of stock*.
- **The corner of the picture** — top left (as Gridbox), top right, bottom left or bottom right, with the distance from the edges; on the tiles with the wishlist heart, badges in the top right corner go below it.
- **Colours** — Gridbox's colour of each badge, or monochrome: all dark, all light, or all in one colour chosen. On a colour of its own the text is dark or light, whichever reads better.
- **Styles** — *Gridbox* (as before), *Pill*, *Soft*, *Outline*, *Glass*, *Dot*, *Label* (capitals), *Tag* and *Gradient*, in three sizes, one under another or side by side.
- **In the lists** (on by default) — the same look on the tiles of categories, search, the wishlist and product sliders; off, only the product page gets it.
- **A preview** beside the settings, on a product picture of the site with its own badges, follows the form at once (unsaved changes too): a card for every style (a click chooses it) and dots in the corners of the picture to choose the corner.

## 1.12.2 — 2026-11-05

### 🗜 Images — Restore all originals in a window with its progress

**Restore all originals** (Images → Compressed originals) only changed a line on the panel while it worked. Now it opens a window like the one of *Compress all pictures*: a progress bar, the counts (gone through, restored, changed after compression, errors) and a line for every picture — restored, left as it is because it was changed after the compression, or not written (its copy stays). **Stop** ends it after the part on its way; the pictures not reached keep their copies and the button finishes them later.

- Many pictures that cannot be restored at the front of the copies (changed after the compression, a folder without the right to write) no longer stop the restore before the others: each part goes on after them.
- *Compress all pictures* clicked while a part of the restore was still on its way (its window already closed) no longer mixes the two in one window: nothing starts until that part is in.

## 1.12.1 — 2026-11-05

### 🗜 Images — an upload no longer goes through the whole images folder

With **Compress on upload** on, MerTools found the new pictures of an upload by going through every file of the images folder after it. On a site with many pictures and a server where PHP cannot close the response first (mod_php), the editor waited for that after every upload. Now the new pictures are taken from what the uploader answers to the editor — Gridbox's media manager and the uploaders of the editor and of the apps, Joomla's media manager, also with Joomla's *Gzip page compression* on — so only they are read and compressed.

- Only a request that brings a JPEG or PNG file counts as an upload: an extension, a CSV or a theme sent no longer starts anything.
- A picture changed in the folder in another way during an upload (FTP, another extension) is no longer compressed with it.
- When an uploader does not say where the picture went, the folder is still looked through, but only for the pictures changed during that upload and never while the editor waits: right after the response where PHP can close it, else when the panel *Compressed originals* is opened. Several such uploads share one look.

## 1.12.0 — 2026-11-04

### 🗜 Images — compressed originals, on the site's own server

The originals of the JPEG and PNG pictures can now be made lighter the way TinyJPG and TinyPNG do it, but on the server of the site itself: the pictures are never sent to another service. **Images → Compressed originals**:

- **Compress on upload** (off by default): a picture uploaded to the images folder in Gridbox (its media manager, the uploaders of the editor and of the apps) or in Joomla's media manager is compressed right after the upload. Where PHP can close the response first, the editor does not wait for it; else it is done for a few seconds at once and the rest when the panel is opened.
- **Compress all pictures**: a window with a progress bar and a log of every picture — its size before and after, the saving, how it was done, a *Restore* button; the skipped ones (saving too small, compressed already, animated…) can be shown too. The run goes a few seconds at a time: it can be stopped and goes on later from where it was, also after the window or the browser was closed.
- **Try on one picture** before that: a JPEG or PNG from the disk is compressed with the settings of the form as they are (unsaved ones too) and shown next to the original — a slider moves the border between them — with the sizes, the saving and a download of the result. Nothing of the site changes and the file does not stay on the server.
- **Copies of the originals**: before a picture is replaced its original is copied to `media/mertools-originals`, in a folder of a random name (not at an address anyone could guess, also where the web server ignores `.htaccess`), and it can be restored — only over the very file the compression made — one by one in the window of the copies (with a search) or all at once — for the number of days set (30 by default); then the copy is removed by itself. A picture uploaded again after it was compressed is never overwritten by its old copy, and a restored picture is not compressed again by itself.

How it works: a JPEG is saved again at the quality chosen (82 by default), progressive, without its EXIF, XMP and IPTC data (camera, GPS) but with its colour profile, a photo stored on its side turned upright; a PNG gets a palette of at most 256 colours with transparency, checked against the picture (when it would change the picture more than the PNG quality allows, the PNG is only saved again without loss). A result is used only when it is lighter by the share set (10 % by default). With **jpegoptim** and **pngquant** on the server they do the work (better PNGs; jpegoptim never saves a photo again at a higher quality than it has), else PHP's GD; the panel says which ones this server has. A compressed picture carries a mark, so it is never compressed twice; animated PNGs, CMYK JPEGs and very large pictures are left alone, and folders can be left out. Gridbox's own compression on upload is best turned off then (a JPEG would be compressed twice).

## 1.11.0 — 2026-11-04

### 💾 Saving in the editor — no warning when nothing changed

The warning before closing the editor unsaved (and the orange dot on **Save**) came also when nothing had changed. These no longer count as changes:

- **A click on an element of the page**, a double click, its settings opened: for Gridbox each click on an element is a step of its undo history, and the step differed from the saved page by the editor's own bars and markers. The pages of the history are now compared as Gridbox saves them: without the editor's bars, the classes and styles its scripts change while the page is shown (sliders, animations, menus, a sticky header; inside a text its colours and marks are content and still compared), the lists it fills on the site, the marks of the text editor on the text in focus, the order of the classes, the styles it writes from the settings, and the empty defaults it fills in when an element is chosen.
- **In the editor of a blog post**, MerTools' own button (the import of a Markdown document) put into the editor's bar after the page was loaded.
- **A field typed in and typed back** (a digit added to the price and deleted, a box ticked and unticked): a field is a change only when it holds another value than before it was typed in. Text typed in a text field of a product (its text editor) counts as well now, the same way.
- **The switch of the fields editor** of a product or post (editing the fields of the app) only changes the view.

A real change still brings the dot and the question, until it is saved or undone.

### 👁 Folding the fields — kept on the account

Which fields are folded in the editor is now kept on the user's Joomla account instead of in the browser: the same fields are folded in any browser and on any computer, also after the browser's data is cleared. The first time, an account takes over the folds the browser kept before; an account that already keeps some is not changed by another browser's old ones.

### 🖼 Lighter images — a lighter list and the old copies removed

- The list of the pictures that have copies is kept in 256 parts by the path of the picture: a page reads only the parts of its own pictures, and the work in the background writes only the parts it changed. On a site with thousands of pictures every page is a few milliseconds faster. The list of one file is moved into its parts by itself once after the update.
- **The copies no picture uses any more are removed**: a picture changed gets new copies under a new name and the old ones stayed on the disk for good, as did the copies of a removed picture. Once a day the entries of pictures that are gone are dropped and such copies are removed a week after they were found unused (a page kept before, by MerTools, a proxy or a browser, may still show them). On a server that cannot finish the response before such work (mod_php) it is done when an administrator opens the panel of the images. The panel shows how many old copies wait for removal.

### 🏷 Omnibus — the line in another currency

A visitor who views prices in another currency (Gridbox's currency switcher, or the currency of the page's language) gets the Omnibus line in that currency instead of none: the lowest price of the history (kept in the store's default currency) is converted as Gridbox converts the prices shown — with the rate of the currency list, or with the rate Gridbox fetched when its automatic rates are on — rounded to the currency's decimals and written in its format. A currency without a rate still gets no line.

## 1.10.0 — 2026-11-04

### 💾 Settings in a file — export and import

On the control panel of MerTools (*Components → MerTools for Gridbox*), a new box *Settings in a file*:

- **Export the settings** downloads every setting of MerTools as a JSON file (`mertools-settings-<site>-<date>.json`): the saved ones and the defaults of those never saved, so the file describes the whole configuration. To keep a copy before changes, or to set up another site the same way. The PageSpeed key is not in it: it is the site's own.
- **Import the settings** takes such a file (after a confirmation). Its settings are checked as when their page of settings is saved; a page whose values do not pass is left as it is and named in a message. The settings the file does not have stay as they are, those this version does not know (a file of a newer MerTools) are left out and listed. The saving goes through Joomla, as a save of a page does: the kept pages are emptied, the sitemap built again, and Joomla's action log notes who did it.
- A list of Gridbox apps never chosen goes into the file as an empty list, so importing the file empties such a list again. The choices of Gridbox apps (in the sitemap, the feeds, the protection of apps) refer to the apps of the site the file comes from: check them after importing into another site.
- Both need the right to edit plugins, as saving the settings does.

### 🗺 Sitemap — other sitemaps in the index

A new setting *Other sitemaps* (*Sitemap*, its first tab): the sitemaps of other extensions — a gallery, a forum, a catalogue — one per line, as a full address on this site or a path from its root (e.g. `/index.php?option=com_example&view=sitemap&format=xml`). They are listed in the index `/sitemap.xml` next to MerTools' own maps, so search engines that read the index find them too; with the maps in one file, `sitemap.xml` then becomes the index of `sitemap-all.xml` and of them.

- Only maps of this site: the sitemap protocol does not let an index list another site's maps. Such a line, a line that is not an address, and the index itself or one of MerTools' own maps are left out; the panel lists them next to the maps that were added.
- A map of another extension whose address is `/sitemap-….xml` (with parameters or not) is answered by that extension: MerTools answers 404 only for its own maps that do not exist. The index or one of MerTools' own maps with parameters added is still left out: the index never lists itself.

## 1.9.0 — 2026-11-04

### 🌗 The Gridbox panel in Joomla's dark mode

When the Joomla administrator is dark — the style of the Atum template set to *Dark*, the user's own choice in their account, or the system's setting when the style follows it — the **Gridbox panel is dark too**: the dashboard, the lists of pages, posts and products, the store, the tags, the settings and their windows. Gridbox has only a light panel, so in a dark Joomla its white boxes stayed white while the texts that take Joomla's colours turned light and disappeared — among them the button *Columns* above the lists and the columns window. Now the light backgrounds, borders and texts of Gridbox are dark, while its coloured buttons and marks (the blue header, the red and green buttons, the dark sidebars) stay as they are; in a light Joomla nothing changes.

- The dark colours are made from Gridbox's own stylesheet, so they follow it: after a Gridbox update they are made again. They are kept in `media/mertools-admin` (about 20 KB to download, once).
- MerTools' own boxes in the Gridbox panel (the columns window, badges, edit history, items from other folders, files dropped on the media manager) are dark as well, and so are the control panel and the pages of MerTools: the names of the tiles, the outline buttons, the table of recommended settings, the colours of the speed measurements and of the 404 log could not be read there in dark mode.
- New switch *Dark Gridbox panel* in *Configuration → Lists in the administrator* (on by default).

### 📋 Gridbox lists — tags, sorting by the added columns, pinned pages

- **Tags column.** The window *Columns* of the lists of posts and products offers *Tags*: the tags of each post or product, in alphabetical order.
- **Sorting by the added columns.** A click on the head of a column added in *Columns* — a field of the app (e.g. *Producent*), sale price, tags, publishing dates, badges, minimum quantity, versions/sets, author — sorts the **whole list** by it, across all its pages, not only the rows shown; a second click sorts the other way. ▲/▼ shows the column and the direction; rows with nothing in that column come last. A choice field sorts by the names of its options (ticked boxes by the first one), a link by its label (or its address when it has none), a number as a number. The sorting is kept while you move between the pages of the list, filter or search it; a click on one of Gridbox's own columns brings Gridbox's sorting back. A list in Gridbox's order dragged by hand leaves it when an added column is clicked (as with Gridbox's own button), and turning that order on again ends the sorting.
- **Pinned pages.** A pin before the title of a page, post or product (it shows when the row is pointed at) keeps it **at the top of its list**, above the list's sorting: on the first page of the list and in its folder. A second click unpins it. Each user pins for themselves, per list. New switch *Pin pages to the top* in *Configuration → Lists in the administrator* (on by default).

Thanks to **JJManufaktura** for the remarks and the bugs found — the tags column, the sorting and the pinned pages are their suggestions.

## 1.8.3 — 2026-11-03

### 🧭 Main menu on screens a little too narrow for it

On a laptop at 1366 pixels, or on a 1920 screen with Windows set to 150 % (the browser then has 1280), the items of a Gridbox main menu no longer fit on one line and the last ones go onto a second line. Gridbox puts the drop-down and the mega menu of an item under the whole menu, not under the item, so between the item and its panel there is a strip as high as that second line: the mouse going down to the panel leaves the item there and the panel disappears under the cursor. Two new switches in *Configuration → Page layout*:

- **Drop-down menu stays open on the way to it** (on by default): the panel stays open while the pointer is in the strip between the item and the panel; moving onto another item of the menu or out of the strip closes it. Where there is no strip, nothing changes.
- **Main menu on one line** (off by default, it changes the look): when the items do not fit on one line, the spaces between them (the side padding of the items, at the end the letter spacing) get smaller step by step until the menu fits. If it does not fit even with the smallest spaces, it is left as it was, and so are menus that fit, menus in hamburger mode and vertical menus; a style set on a link of the menu is kept. Worked out when the page has loaded and after the window is resized.

## 1.8.2 — 2026-11-02

### 🏷️ Default texts of the SEO fields, separately for pages, blog posts and products

*Fill empty SEO fields* (*Configuration → In the editor*) had one set of texts for everything. Now **pages, blog posts and products each have their own set**, so a new article or product starts with its fields already filled instead of being typed again or copied from another page:

- three groups of fields in the settings: *Pages (not of an app)*, *Blog posts*, *Products* — each with *Browser page title*, *Meta description*, *Meta keywords*, *Sharing: title* and *Sharing: description*;
- a text is Gridbox's data tags (`[Page Title] | [Site Name]`, `[Intro Text]`, `[Category Title]`, `[Author]`…) or any other text you type; a field left empty in the settings is left alone in the editor, and so is a group with nothing in it;
- *Meta keywords* are new: they go in as plain text (comma-separated), because Gridbox does not replace data tags there;
- a field that already has something in it is never changed; the texts are saved with the page at the next *Save* and can be changed there for one page;
- the choice *In the editor of* (pages and blog posts / blog posts only / all) is gone: it is now decided by which group has texts. The texts typed in 1.8.1 have to be typed again in their group. Posts of other apps (a booking app, for one) are left as they are.

## 1.8.1 — 2026-10-30

### 📝 Blog — the fields of the post from the Markdown document, no h1 in the post

- **Title, alias, intro text from the document.** Lines at its top — `**Tytuł:**`, `**Adres (slug):**`, `**Opis meta:**`, `**Słowa kluczowe:**` (also *Title*, *Slug*, *URL*, *Description*, *Intro*, *Keywords*, plain or in bold, with a note in brackets, and the same keys in a front matter) — fill the fields *Title*, *Alias*, *Intro text* and *Meta keywords*, and are not part of the post, nor is the rule `---` under them. An address as the alias gives its last part. In a new post they replace the title and alias of the *New Page* window; in a post with content they go only into empty fields, and the editor says which were left.
- **No `h1` in the post.** Gridbox shows the title of the post as the `h1` of the page: a `# heading` that is the title (the one the document begins with, or one repeating the title named above it) is left out, any other `#` heading becomes a Headline `h2`, and a `#` heading inside a quote is `h2` too. The switch *First-level heading is the title of the post* is gone: it is how it always works.
- **The empty first text of a new post is removed in every language**: Gridbox writes it in the language of the editor (*Kliknij i zacznij pisać* on a Polish site); before, only the English *Click Here And Start Typing* was recognised.
- A document that starts with a heading no longer leaves the settings of that Headline open.

### 🏷️ SEO fields filled in by themselves

A new switch *Fill empty SEO fields* in *Configuration → In the editor* (the tab *Saving in the editor* renamed), off by default. When the editor of a page or blog post opens (or, as set, of blog posts only, or of every page, post and product), its empty fields *Browser page title*, *Meta description*, sharing title and sharing description get the text set for them — as a rule Gridbox's data tags, which Gridbox replaces with the values of the page on the site; by default `[Page Title] | [Site Name]` and `[Intro Text]`. A field with anything in it is left as it is; the text is saved with the page at the next *Save*. Meta keywords are not among them: Gridbox does not replace data tags there.

## 1.8.0 — 2026-10-30

### 📝 Blog — importing a Markdown document into a post

In the editor of a blog post a new button **MD** sits next to the *Advanced Editor* switch. It asks for a Markdown file (`.md`) and puts the document into the post already divided into the modules Gridbox has:

- every heading becomes a **Headline** whose tag is the level of the heading (`##` → `h2`, `###` → `h3`…), and everything between two headings becomes one **Text**;
- the Markdown is made into formatting: **bold**, *italics*, ~~strike-through~~, `code`, links, images, lists (also inside each other, numbered, with tasks), quotes, code blocks, tables (with the alignment of the columns) and horizontal rules; line breaks and `\` escapes work as in Markdown, and so do links written as `[text][name]`;
- a heading of the first level at the top of the document is the title of the post, which the layout shows by itself: it fills the *Title* field when that is empty and is not repeated as a module (a title already there is kept and the editor says so; the switch *First-level heading is the title of the post* turns it off);
- the modules go to the end of the post, the empty text a new post begins with is replaced, and the whole import is one step of *Undo*; nothing is saved before *Save*;
- HTML written in the document is shown as text and links with an address other than `http(s)`, `mailto`, `tel`, a relative address or `#` are left without the link, so a document cannot add anything that runs to the page; a file saved as Windows-1250 (Notepad's "ANSI") is read as well as UTF-8.

Switch *Import a Markdown document into a post*: *Configuration → Blog*, on by default. The button is where Gridbox shows the *Advanced Editor* switch, that is in the desktop view of a blog post.

## 1.7.5 — 2026-10-30

### 🧱 Blog — an even grid of the lists of posts

Gridbox puts the posts of a list (a category, a tag, an author) in a masonry: every card has the height of its own content, so a post with no image, a shorter title or a shorter intro lifts everything below it and the cards stand at different heights. A new switch **Even grid of the lists of posts** (*Configuration → Blog*, off by default):

- every row of the list is as high as its highest post, and the cards of a row start and end on the same lines — as the lists of products in Better Categories;
- the number of columns, the gaps and the look of a card stay as set in Gridbox (the Blog posts element); switching it off brings the masonry back.

## 1.7.4 — 2026-10-30

### 💾 Saving in the editor

Gridbox closes its editor without asking, also with changes not saved. A new tab *Configuration → Saving in the editor*:

- **A warning before closing the editor unsaved** (on by default): with changes not saved, the browser asks whether to leave the page when the tab or window is closed, on a reload and on going to another page. While there are such changes the **Save** button has an orange dot.
- A change is the page differing from the page as last saved, as Gridbox's undo history has it (an undo back to the saved page is no change), or text typed in the editor's panels and in the page since the last save, not in a search box. A save counts only when Gridbox answers that it saved the page; one refused by the edit lock, for missing permission or for empty required fields keeps the changes as not saved, and so does a save only as a version.
- **Save automatically every N minutes** (0 = off, the default): that many minutes after the first change not saved the editor saves the page as the Save button does, once nothing has been typed or clicked for a few seconds, and Gridbox's notice says *Saved automatically at …*. Without changes nothing is saved; a save that does not go through is not tried again before the next change. In Gridbox a save publishes the page, so unfinished changes go on the site, and each save is a step of the edit history.
- In the editor of every page, product, post and template.

## 1.7.3 — 2026-10-29

### 🐞 Fixes

- **Saving a page of the settings counts only its own settings.** Joomla lists the fields inside a list of rows together with the settings of the page, and the save set every listed setting that was not sent back to its default. No page of MerTools has such a list today, so nothing changes for a site; a list of rows with a field named like a setting of another page would have reset that setting on every save.

## 1.7.2 — 2026-10-28

### 🛠 The quick setup on a fresh install

- A fresh install of MerTools opens its control panel with the **quick setup** first, as meant since 1.7.0. Before, the control panel told a fresh site by the number of saved settings, but Joomla saves the defaults of a new install, so the quick setup was not offered. The installation now marks a fresh site (also one installed through *Discover*), and saving the quick setup takes the mark away.
- A site updated from an older version is not asked again: it keeps its settings as they are.

## 1.7.1 — 2026-10-28

### 👁 Folding the fields in the product editor

A product with many fields (descriptions, accessories, calibration, service, files…) is a long page in the Gridbox editor. Each field now has an **eye** right of its name: a click folds the field down to its name, another click shows it again. The browser remembers which fields are folded, so the editor of every other product of the app opens with the same ones folded. It works in the editor of any Gridbox app (products, posts).

- A required field Gridbox points out as empty when saving is shown even when folded.
- A text editor folded when the page opens shows its content and toolbar as usual once unfolded.
- Folding is only a view: nothing of it is saved with the product. Where the browser cannot store it (private mode, full storage), the folds last until the editor is closed.
- On by default; *Configuration → Shop → Folding fields in the editor*.

## 1.7.0 — 2026-10-28

### 🧭 A control panel, a menu and a quick setup (like Admin Tools)

The settings were one page of the plugin with 16 tabs and about 250 options, all at once. They are now an administrator of their own under **Components → MerTools for Gridbox**, laid out like Akeeba Admin Tools:

- **Control Panel**: the tools as tiles in sections (*Speed*, *Search engines*, *Shop* — only with a Gridbox store —, *Gridbox in the administrator*, *Configuration*), each with a dot that says whether it is on; on the side the state of MerTools, shortcuts (quick setup, configuration, clear the cache, open Gridbox) and a reminder to check the site.
- **The sidebar menu** drops down to the tools used day to day — *Page Cache*, *Images*, *Sitemap*, *404 Pages*, *Edit History* —, each with a cog that opens its settings. Every tool's page starts with its *Overview* (what it did, its buttons); its settings follow in the next tabs.
- **Configuration**: what is set once and forgotten, on one page with a vertical tab for each tool.
- **Quick Setup**: 15 switches for the main tools, each marked *recommended* or *optional*, with a sentence on what it does. *Turn on the recommended* switches on the recommended ones and leaves the optional ones as they are; only the switches you change are saved. A fresh install offers it first.
- The settings are still the plugin's, so nothing changes on the site. Opening the plugin in Joomla's plugin manager leads to the control panel (the plugin's own form opens only when the component is off, or for an administrator who may edit plugins but not open the component). Saving a page keeps the settings of all the other pages.

### ⚠️ Check your site after every change

After installing, after updating and after every save, a message asks to check on the site itself that what was turned on or changed works as it should — as a guest, on a computer and a phone, on several kinds of pages. The control panel says the same, and which tools are on.

### 🌍 For any Joomla + Gridbox site

MerTools was built for one shop; some of its defaults assumed it.

- The product data for search engines takes the currency of the store (the default one of its list, or the single currency of an older store) instead of falling back to PLN.
- The address of the organization in the structured data no longer becomes Polish when no country is typed: the country of the site's language is used, or none.
- No product field is hidden from the columns of the Gridbox lists by default (it was a field of the original shop).
- The texts of the settings no longer quote that shop's addresses, products and measurements as if they were yours.
- A fresh install changes no content of the site: the indexes of Gridbox's tables are created at an update only when they are on (on a fresh site by the daily check, if left on), and stored introductions with “<” are changed only on servers whose libxml needs it (older than 2.9.11), and then only for the pages just saved.
- Click to call no longer assumes Poland: on a new site only numbers written with + or 00 become links; numbers without a prefix are linked once the country's calling code is set. A site updated from an older version that never saved this setting keeps 48, so it works as before (the same for the hidden-field default above).
- Sites in a subfolder: sitemap addresses no longer repeat the folder, the sitemap index points to the right files, product and article images and the dark logo get correct addresses, and the PageSpeed panel measures the site's own home page.
- Sites without SEF URLs keep their pages in the sitemap and get each page's own address in the structured data; multilingual sites keep the kept pages of each language apart and give each language's home page the home-page data.
- Links to a tab work for titles in any alphabet, for tabs without a title and for the same title in two tab elements; links shared before still open the same tab.

### 🔍 Code audit (Codex) — security, bugs and speed

The whole plugin and the new administrator were reviewed by Codex, file by file; every finding was checked against the code before it was fixed (54 findings, 5 of them already fixed by the changes above; none critical, none rejected).

**Security and privacy**
- **The thank-you page after an order is never kept by the page cache.** Gridbox prints the order just placed into that page (for the shop's analytics); a kept copy could show the next buyer the previous buyer's order and count it twice in the analytics. Pages an extension marks as private (`Cache-Control: private`, `Vary: Cookie`) or excludes from Joomla's page cache are no longer kept either.
- The list of the pages left out of the sitemap (with unpublished and restricted ones) can no longer be downloaded from the cache folder, on any server.
- MerTools' Content-Security-Policy is added to the site's own policy instead of replacing it; the scripts and styles MerTools adds carry the policy's nonce.
- Only people who may edit a page in Gridbox can take or hold its edit lock; an ordinary logged-in user can no longer block an editor.
- Blog feeds no longer list posts of unpublished or restricted categories.
- Pictures in protected folders, or shown only to logged-in users, get no public lighter copies.
- App backups: no copy is written into a folder MerTools cannot protect, new copies have unguessable names, and the panel warns when the server (e.g. nginx) ignores the folder's protection.
- The pages of MerTools' administrator check the rights of the user on every way in.

**Bugs**
- Kept pages are refreshed after every order or comment (a second one within 20 seconds was ignored, so stock and prices could stay stale for hours).
- Product data for search engines shows the price a visitor pays during a Gridbox discount; the Omnibus line is left out for a visitor who views prices in another currency (the history is kept in the store's default one).
- Omnibus: the lowest price of the 30 days is right for products with very many price changes and for prices unchanged for over two years; prices changed in the Gridbox lists reach the price history at once.
- Discount %: stores without decimal places get whole-number sale prices (5954, not 5954.4); in the lists, a percentage works with currencies of 3 or 4 decimals and a price the list cannot keep is refused instead of clearing the sale price.
- With *No copy, no deletion* on, an app whose copy is incomplete (a file over 20 MB or unreadable) is not deleted.
- Two editors opening the same page at the same moment no longer both get its lock; pages created at the same moment by two people are credited to the right one; the edit history works on Gridbox sites without the store.
- Phone and camera photos stored on their side get upright lighter copies; *Remove copies* no longer leaves broken images, and a missing copy is made again.
- Post sliders in several rows keep their order when the screen width changes, also when another optimiser loads Gridbox's script later.
- Dark mode applies its default theme also when the browser blocks site storage.
- The delaying of scripts leaves alone the scripts that are not JavaScript (`type='text/plain'`, modules).
- Structured data other extensions write as a `@graph` is replaced node by node, without duplicates; `?page[]=…` and `?sort-by[]=…` no longer make a redirect loop; a missing `index.php?…` page can be redirected to another one.

**Speed**
- Customers' cart, order and review requests no longer start a full price check of the catalogue; Gridbox requests that write no introduction no longer search all introductions.
- App copies are read in small batches (a large app used about half the memory or less); the page warm-up never holds a server process for more than about 40 seconds; a 404 and a sitemap build run fewer database queries; the image list is written at most once a second; dark mode and click to call do less work on large pages.

## 1.6.10 — 2026-10-28

### 🔥 The warm-up works where the server cannot reach its own address

The warm-up asked for the site's sitemap and pages at the site's public address. Some servers cannot reach their own public address (a firewall, the DNS, a proxy such as Cloudflare in front): the list of addresses stayed empty, and the warm-up did nothing, without a word.

- The list of addresses is read from the sitemap files MerTools builds, without a request; the sitemap is asked for over HTTP only when there are none.
- The pages are asked for on this server itself, under the site's name. When that fails to connect or is refused, the public address is tried, and the way that worked is tried first next time.
- The page cache panel in the settings shows the warm-up: how many addresses it has and when they were read, the last page asked for and what came of it, and how the pages are reached. A failure reads as it is (e.g. `curl 7: …` or `HTTP 403`).

## 1.6.9 — 2026-10-27

### 🛠 Background jobs run once at a time

The copies of pictures and the hourly tidying of kept pages are started after a page is sent, at most every so often. Two pages sent at the same moment could both start the same job. Now the first one takes it and the other leaves; the time of the last start is checked again while the job is held.

## 1.6.8 — 2026-10-27

### 🗂 Finished items leave no empty places in the lists

Until now a card with a word of *Leave finished items out of the lists* in its title (e.g. `[ZAKOŃCZONE]`) was taken out of the finished page, after Gridbox had already chosen its items: a module or a page of the blog showed an empty place, and fewer items than set.

- **In all lists**, MerTools now gives such an item an **end of publishing** of the moment it finds the word. Gridbox itself then leaves it out of every list (blog, category, recent posts, slideshows of posts, related posts) and **puts the next item in its place**.
- **The page itself stays**: it opens at its address (Gridbox's page view does not look at that date) and stays in the sitemap of MerTools. The RSS feed and Gridbox's search leave it out.
- **The date is MerTools' own**: it is noted, and taken away again when the word leaves the title or the setting is emptied or changed to the home page only. A date typed or changed in Gridbox is left as it is; an item in the trash keeps its note until it comes back.
- The dates follow a change sent to Gridbox at once, the settings when they are saved, and anything else (an import) within an hour.
- *On the home page only* works as before (the card is taken out of the page, so the archive still lists the item).

### 🧭 Breadcrumbs

- An item of the breadcrumbs that is only a heading of the menu (address `#` or `javascript:`) is no longer given the address of the home page in the structured data: it is left out, and the trail starts with the home page.

## 1.6.7 — 2026-10-27

### 🖼 Product photos for search engines (on by default)

Gridbox shows the pictures of a product slideshow as CSS backgrounds: no `<img>`, no alt, so the photos are not in Google Images.

- **Every slide of a product slideshow gets a real picture** of the same address, with the **product's name as its alt** (from the title of the product, else `og:title`; the next ones `Name – picture 2`, `– zdjęcie 2` in Polish), laid exactly on the background (cover, centred, as Gridbox shows it; a slideshow set to *contain* is followed by a line of script).
- **Nothing else changes**: the background stays (Gridbox's zoom reads it), clicks, the zoom, the dots and swiping go to Gridbox's slide as before (the picture lets them through), and when another variation of the product with its own photos is chosen Gridbox builds the slideshow anew with backgrounds only, as today.
- A product shown with a variation chosen beforehand (no slide marked active) gets its first photo fetched first too; the address is taken from `data-src`, so a `)` in a file name does not cut it.
- **No photo is fetched twice**: with the lighter copies of the backgrounds the picture is a `<picture>` with the same screen rules (480 / 768 px), so each screen asks for the address of the background. The active slide's picture is fetched first, the others lazily.
- Product slideshows only. Switch: *Product photos for search engines* (tab *Page speed*).

### 🔥 Page cache warm-up (on with the page cache)

The page cache is filled by visitors, so the first one after a change, an expiry or an emptying paid for building the page. Now the pages are built before anybody asks.

- **Once a minute, after the response has gone to the visitor** (only where PHP can close it early, as with the pictures: PHP-FPM, LiteSpeed; never while a visitor waits), the plugin asks for the next pages of the sitemap that have no kept copy, as a guest, and the usual page cache keeps them. **Pages per minute**: 5 by default (1–20).
- **The home page and the main pages of the sections first**, then the deeper ones. The list is read from `/sitemap.xml` (an index is followed) and read again every 6 hours; only addresses of the site without a query are used.
- **A page is not asked for again and again**: an address that was asked for is left alone for the time a kept page stays valid, whatever the answer (a page that cannot be kept, a 403 from a firewall).
- **The address of the site is never the visitor's.** The warm-up works on Joomla's `live_site`, else the domain of Gridbox's sitemap, else the address remembered when the MerTools settings are saved in the administrator: **save the settings once after updating**. A request with another `Host` header starts nothing, a sitemap index pointing elsewhere is not followed, and a download stops at its size limit while it runs.
- **Not a visit:** the warm-up's requests are taken back from the hits of Gridbox pages (Gridbox counts every view) and are not written in the log of missing pages. Pages excluded from the page cache are not warmed.
- Works with the setting *Page cache for guests* only; switch it off with **Warm up the page cache**. The requests introduce themselves as `MerTools-Warmup` and never start a warm-up themselves. Needs PHP cURL and a server that can reach its own address (a Cloudflare or firewall rule that blocks the server stops the warm-up quietly).

### 🗺 Structured data of the site (new tab, off by default)

A skeleton to fill in yourself: **nothing is filled in for you**, every field is empty and an empty field is left out of the data (what the page already has stays). Switch **Structured data of the site** on in the new tab **Structured data**, then fill in what is true and the same as on the site.

- **Organization on the home page.** One block with the `@id` `/#organization` (the one the blog posts and the products point to) instead of the thin Organization the home page had: the type (LocalBusiness, ProfessionalService, Store or Organization), name, legal name, description, logo, picture, phone, e-mail, map, NIP (`vatID`), KRS, year founded, the address and coordinates, **opening hours** (`Mo-Fr 08:00-16:00` or `Pn-Pt 08:00-16:00`), **contact points** (a kind for every number), **accreditations and certificates** (`name | issued by | address`; write only what the body confirms), membership, competence areas, profiles (`sameAs`). What the old block says and the fields do not stays in it. *Pages with the full organization too* (e.g. `firma/kontakt`) get the same block in place of their own, so the data do not differ between pages.
- **WebSite on the home page**, in the same block (`@graph`), with the organization as publisher and, when you give the address of the search (`/szukaj?query={search_term_string}`), the search box.
- **BreadcrumbList on every page but the home page**: the home page first, absolute addresses and **the page itself last** (Gridbox's breadcrumbs leave it out). Taken from the breadcrumbs Gridbox writes in the page, else from a BreadcrumbList the page already has, else from Joomla's path of the page; the page's own list is replaced, the visible breadcrumbs stay.
- **Service for the pages of a service**: one line per page (`address | name | type | description`), the organization as provider, the area served and the audience when you give them; the main page of the services lists the others as an offer catalog. No price is written.
- Not written on error pages. Switch each part off separately; the page cache is cleared when the settings are saved.

### 🧼 Site hygiene (new tab)

Small things that matter for search engines and security. Each one is a switch in the new tab **Site hygiene**; they work on the pages kept by the page cache, too.

- **No campaign tags in `og:url` (on by default).** `?srsltid=`, `?utm_*`, `?gclid=`, `?fbclid=` and the like are taken out of `og:url` and `twitter:url`. The cause was in the page cache: its key ignores the campaign tags (so a page is served to everybody), and a page kept for a visitor who came from Google Shopping carried the tag in its `og:url` to all the others. The pages kept before are cleared when the settings are saved.
- **Secure and SameSite on the cookies (on by default).** `Secure` (on HTTPS) and `SameSite=Lax` are added to every cookie the site sets without them, the session cookie included. Lax is what current browsers assume anyway; turn it off if a payment or login service that sends the visitor back with a POST loses the session.
- **No `X-XSS-Protection` (on by default).** The header is obsolete. Removed when Joomla or PHP sends it (the HTTP Headers plugin); a web server or a CDN has to drop it itself.
- **Short language code (off by default).** `lang="pl-pl"` of the `<html>` tag becomes `lang="pl"` (`de-de`, `cs-cz` and the like: a region that repeats the language; `en-gb`, `pt-br` stay).
- **Content-Security-Policy (off by default).** *Report only* (the browser lists in its console what the policy would block, nothing is blocked) or *Enforce*. The default policy cannot break a page: `upgrade-insecure-requests; object-src 'none'; base-uri 'self'` (it also upgrades the `http://` pictures and scripts of a few pages). A policy of Joomla's HTTP Headers plugin stays and is applied together with this one. A stricter `script-src` has to name every script source of the site: try it in *Report only* first.

### 🗂 Finished items out of the lists (off by default)

- **Promotions that are over no longer sit on the home page.** New setting **Leave finished items out of the lists** (tab *Page layout*): the words that mark an item as finished, one per line (e.g. `[ZAKOŃCZONE]` in the title of a promotion), any letter case. A card of a Gridbox list (a slider or a grid of recent posts, a blog, a category, products) with such a word in its title is taken out of the list. **The page itself stays**: it opens, is in the sitemap and in a search, so a visitor who comes from a search engine or an old mail still finds the conditions of the promotion (unpublishing it, or setting its end of publishing, would take it out of the index). The second setting says where: on the home page only (the default; the page of the promotions and the blog still list them as an archive) or in all the lists.

## 1.6.6 — 2026-10-23

### 🛡 Security: guard of Gridbox's sorting (on by default)

- **Gridbox up to 2.20.4.1 puts the sorting of a list from the address (`?sort-by=…`) into the `ORDER BY` of its database query without checking it**, and its editor's task `editor.getBlogPosts` (which takes an order too) checks no rights; found while testing the pages of the lists (`?sort-by=price` gave an error 500). New setting *Guard the sorting of the lists* (tab *Canonical URL*, **on by default**): a sorting other than the ones Gridbox offers is taken out of the address with a 301 (other requests: 400) before Gridbox runs, and `editor.getBlogPosts` needs the right to edit in Gridbox (403). Comments and reviews are not touched; nothing changes for visitors.
- **Fixed by Balbooa in Gridbox 2.20.4.2** (27.10.2026, a security hardening update): the sorting of a store list is checked against its list and `editor.getBlogPosts` needs the right to edit. **Update Gridbox.** The guard stays on: it protects sites with an older Gridbox, and it still takes a sorting that is not one out of the address (one address per list, no 500 or a second copy of the list for search engines).

### 🔢 Pages of the lists (?page=N)

- **New setting *Pages of the lists*** (tab *Canonical URL*, off by default): page 2 and further of a Gridbox list get their own canonical (`…?page=2`, not the first page's) and “– page 2” in the title and the description; a page whose list came out empty (`?page=999`) answers **404** with noindex instead of 200 with links up to page 1000; a page number that is not one (`?page=0`, `1`, `01`, `abc`) is redirected (301) to the list without it, the other parameters kept.

## 1.6.5 — 2026-10-23

### 🔎 Article data for search engines (JSON-LD)

- **New tool *Article data for search engines*** (tab *Blog feeds*, off by default): the BlogPosting block of a blog post is made by MerTools from the post, in place of the one of its schema field or Gridbox's template. Fixes what search engines got from Gridbox on every article: the publishing date in words (`12 czerwiec 2020`, now ISO 8601 with the time zone), no `dateModified` (now the last change of the content when MerTools knows it), the author a “person” named after the company (now the post's Gridbox authors, else the organization), a publisher without `@id` (now the organization of the home page by `@id`), and two posts whose hand-copied schema was broken (a `<script>` pasted into `@id`, a missing quotation mark) — now always valid JSON.
- Settings: the name of the organization (the site name by default) and the logo of the publisher (else the one of the post's block).
- The product data and the article data share the code that finds and replaces the blocks (`JsonLd`); nothing changes for the product data.

## 1.6.4 — 2026-10-23

### 🔎 Product data: availability

- **Availability from a field of the product** (tab *Shop*, under *Product data for search engines*): Gridbox gives every product with an empty stock “in stock”. A field that says how soon the product ships (*Delivery time*, filled by an import) can now decide it, by rules `text = Value`, one per line, the first that matches wins (`Brak na magazynie = BackOrder`, `tygodni = BackOrder`, `W magazynie = InStock`); the values Google reads: InStock, BackOrder, OutOfStock, PreOrder, MadeToOrder, LimitedAvailability.
- **Availability without a rule**: the value of the products whose field is empty or matches no rule — Gridbox's by default (no change), or e.g. *Back order* when the goods are mostly ordered from the producer after a sale.
- The list of fields shows the label of the page and the field's own name (*Termin dostawy / Dostawa*).

## 1.6.3 — 2026-10-23

### 🔎 Product data for search engines (JSON-LD)

- **New tool *Product data for search engines*** (tab *Shop*, off by default): the schema.org Product block of a product page is made by MerTools from the product, in place of the one Gridbox fills from a template. Fixes what search engines got from Gridbox on most product pages: `"price": "0"` with “in stock” on products without a price (now no offer; a price range when only the versions have prices), `UsedCondition` and an empty description from Gridbox's default template (now `NewCondition` and the introduction or meta description), a brand that was a link (`index.php?option=com_gridbox…`, now the producer's name), and blocks broken by a line break or a quotation mark in the introduction (now always valid JSON).
- Also: every picture of the product's gallery, `mpn` from the SKU (setting: whole SKU or the part after the last `/`), the VAT status of the prices from the store's settings, the sale price as Gridbox shows it; other keys of Gridbox's block are kept, other blocks (FAQ) untouched.

## 1.6.2 — 2026-10-23

### 🧭 404 pages: no more soft 404

- **Withdrawn pages answer 410 Gone** (new setting *Withdrawn pages*, 410 by default): a missing address whose alias belongs only to pages or categories that are unpublished, in the trash, past their end of publishing or deleted gets **410** with the same error page — search engines drop it sooner than after a 404 and no longer take it for a page sent elsewhere. On merserwis.pl withdrawn products are unpublished: 290 of the addresses in the log were such products, all sent to the home page until now. Or, by setting, the visitor goes to the category the page was in (301), when it is still there.
- **The aliases of deleted pages and categories are kept** (`#__mertools_gone`, from now on; also right after Gridbox's *Delete* in the trash): their addresses answer 410 too, not a bare 404. A page restored with its number is taken off the list.
- **Redirect missing pages is off by default** for new installations, with a description of why: Google counts a missing page sent to the home page as missing anyway (a “soft 404”), and agents and crawlers probing addresses (`/.well-known/security.txt`, `ai-catalog.json`…) took the home page for what they asked. A saved setting is not changed: on a site where it is on, switch it off on the tab *404 pages* to get real 404s.
- The log shows the new answers (*Withdrawn page (410)*, *Category of a withdrawn page (301)*); the order is: a redirect typed in the log, a moved page, a withdrawn page, the general target, the error page.

## 1.6.1 — 2026-10-23

### 🗺 Sitemap: tidying up

- **Excluded apps** lists only the apps that can be in the sitemap: Gridbox's own system apps (canonical, code-editor, performance, sitemap) are left out of the list — they never have addresses in a map, so excluding them changed nothing and only confused. The list of *Apps protection* still shows them.
- **No session cookie with the maps**: Joomla starts a session before any plugin runs, so every request of `/sitemap.xml` and `/sitemap-…xml` (Googlebot's too) got a session cookie it does not need; the maps are now sent without it. The pages of the site keep theirs.

## 1.6.0 — 2026-10-23

### 🗺 Sitemap

- **A sitemap of MerTools in place of Gridbox's**: `/sitemap.xml` as an index and one map per Gridbox app (`sitemap-products-2.xml`, `sitemap-blog-4.xml`, `sitemap-pages.xml`; parts over 10 000 addresses), or all in one file. Off by default; tab *Sitemap*.
- **Only the addresses worth indexing**: pages and categories with `noindex` and addresses blocked by robots.txt (the tags) are left out — on merserwis.pl 4510 of Gridbox's 4655 addresses stay, the 145 others each with its reason. Tags and authors off by default; excluded apps, paths (`/blog/regulamin/*`) and titles (`[ZAKOŃCZONE]`).
- **True dates**: `lastmod` is the moment the content of a page changed (a hash of its texts, fields, title, address and picture), not its `saved_time`, which Gridbox renews for every page after any save in its editor. Categories, apps, tags and authors take the newest date of their pages. No `changefreq` or `priority`.
- The addresses are built by Gridbox's own functions, so they are the same as in its sitemap; the maps are kept as files in Joomla's cache folder and sent before the router, with `ETag` and 304, a real 404 for a map that does not exist, and built again after a change (Gridbox, menus, robots.txt, settings) or the refresh time — after the answer, so nobody waits.
- **Take over from Gridbox** (its `sitemap.xml` copied aside, its sitemap switched off, the file deleted) and **Undo**; **Compare with Gridbox's sitemap**; the panel shows who answers `/sitemap.xml`, the maps, what is left out and why, and answers *Why is this address not in the map?*.
- New table `#__mertools_sitemap` (the dates; it stays when MerTools is uninstalled).

### 🛠 Fixes

- The check of Joomla's *Platform Specific Caching* (tab *Page speed*) names the option as Joomla's Polish translation does — *Platforma pamięci podręcznej*, not “Buforowanie zależne od platformy”, which is nowhere in the Global Configuration — with the exact names of the cache levels it shows under.
- **New check *OPcache after a save*** (tab *Page speed*, *Recommended settings*): whether Joomla may clear OPcache after a save of the Global Configuration or an update. Where the hosting forbids it (`opcache.restrict_api`) and PHP does not check the files (`opcache.validate_timestamps` off), a saved setting seems to come back — e.g. *Platform Specific Caching* switched off and on again after *Save* — because the site keeps running the old `configuration.php` until OPcache is reset; the check says so (red), or how often PHP checks the files (amber over 5 s).

## 1.5.0 — 2026-10-22

### 🖼 Media manager: drag and drop

- **Files dragged from the computer and dropped on Gridbox's media manager are uploaded** to the folder open in it — in the panel and in the editor (images for posts, products, sections). Until now only the button *Upload* and the file window could add them.
- While the files are over it, the media manager says where they go (“Drop the files to upload them — to the folder: …”).
- The files go through Gridbox's own upload: the same allowed types (others are left out, as with the button), the count of uploaded files, the folder reloaded. Moving files between folders by dragging them in the list works as before.
- Setting *Drag files into the media manager* on the tab *Gridbox lists*, on by default.

## 1.4.1 — 2026-10-22

### 👤 Gridbox lists: who created the page

- **The column *Author* of the blog lists shows the Joomla user who created the post.** Gridbox shows there only its own authors (the profiles of Gridbox → Authors), as avatars without names, so for posts without such an author the column was empty. MerTools adds the name of the user who made the page — from the edit history, or the user who sent the post from the site; the date is in the tooltip.
- **Pages older than the edit history**: who made them is not kept anywhere (Gridbox does not keep it), so the column shows, in grey italics, the first person the history knows changed the page, and its tooltip says so.
- **The lists without Gridbox's column *Author*** (products, pages) can add it in the window *Columns*.
- **New pages are now in the edit history as “Created”**: a page made with Gridbox's button for a new item (the window *Create* of the editor) was not noted at all; only duplicated pages were.
- The column *Author* in the window *Columns* is no longer called “Author Author” (its label took in the text of Gridbox's author filter).

## 1.4.0 — 2026-10-22

### 🗂 Category pages: now in Better Categories

- **The setting *Category pages* (tab *Page layout*) moved on to the plugin Better Categories for Gridbox 1.7.0**, which shows category pages anyway: the category description where the category layout holds the placeholder “Category Description”, and the click on a whole row of Gridbox's Categories element. There it has more settings — the place of the description, only its beginning with a “Read more” button, tidy spacing, only on the first page of a list — and works also on the store home page and without leaving the placeholder on tag and search pages.
- **Nothing to set by hand:** Better Categories 1.7.0 switches both on at its update when this setting was on (MerTools keeps the saved value for it). The tab *Page layout* says where the setting is now.
- **The update warns** when the setting was on and Better Categories is missing, switched off or older than 1.7.0 — until it is updated, the category pages show the placeholder instead of the description.
- The files of the tool (`Tool/Categories.php`, `mertools-categories.js`) are removed at the update.

## 1.3.1 — 2026-10-19

### 🧰 Inside the plugin

- **Nothing changes in what MerTools does.** The plugin's main class had grown to almost 3 500 lines; it now only listens to Joomla's events and hands the work to one class per setting tab (`src/Feature`: blog feeds, Gridbox lists, apps protection, edit lock, edit history, page speed, database, carts, 404 pages, shop), each made only when a request needs it. Easier to read, review and change, with less risk for the next tools.
- Checked on a copy of the shop with Gridbox 2.20: 63 requests — pages, product pages with Omnibus lines, feeds, missing addresses, moved pages, kept pages, the settings panels and their requests, saves and list actions in Gridbox, a refused app deletion, the editor lock — gave the same answers and left the same data with 1.3.0 and 1.3.1.

## 1.3.0 — 2026-10-19

### 🧭 404 pages: moved pages followed, missing addresses logged

- **A renamed or moved page keeps its links.** A Gridbox address ends with the alias of its page or category; a product or post given another alias, or put in another category, answered its old address with 404 (Gridbox redirects nothing). MerTools now keeps the aliases of every Gridbox page and category, notes each one that changes (after a save in Gridbox, once an hour, at installation — and takes over the alias changes of the edit history), and sends such an address with a **301** to where the page or category is now; of several with that alias, the one in the same app and category. Setting *Follow renamed and moved pages*, on by default.
- **Log of missing addresses**: each address that answered 404 with its visits, the first and the last one, where the last visitor came from and what was done with it (no IP addresses). A panel on the tab lists them with search, filters and order, a field for a **redirect of its own** (301) and a suggestion of a page with a similar alias; under it the old aliases of renamed pages and categories. Settings *Log missing addresses* (on by default) and *Keep for (days)* (90).
- A redirect of its own comes first, then a moved page, then the general target (home page, menu item or address) — which can now be switched off with the rest still working; its description says why the error page plus redirects of their own are better for search engines than sending every missing page to the home page (“soft 404”). Excluded addresses are not logged.

### 🏷 Omnibus: Gridbox's own sales

- **Gridbox's sales** (*Gridbox → Discounts*: a percentage or an amount off every product, chosen categories or chosen products and versions) lowered the price shown without the line “lowest price of the 30 days before the reduction” — MerTools read only the sale prices of the products themselves. A product or version without a sale price of its own now gets, in the price history, the price such a sale makes of it, worked out as Gridbox does it (the first sale that is for it, the access levels of guests); the line follows it on the product page and in the lists.
- The prices are compared again **the moment a Gridbox sale starts or ends** (at the first visit after it), not only once an hour.
- The Omnibus panel lists Gridbox's sales with their discount, what they are for, dates and state, and whether the line follows them — not for a cart discount (it lowers the order, not a product's price) or a sale for some users only.

## 1.2.0 — 2026-10-16

### 🛡 Apps protection

- **No app deleted by one click any more.** Gridbox deletes an app (a shop, a blog) with the X of its card and one “Delete”: the app, every product or post, its categories, fields, product data, tags, comments and reviews, past the trash and for good. Every app is now locked against it: the X shows a 🔒 and a click says how to unlock the app; the server refuses the deletion whatever sends it (the X of a card, the trash icon in a folder of apps, *Delete app* in the toolbar of a single page app, a request sent by hand). An app is deleted only after it is chosen under *Apps that may be deleted*.
- **A copy before every deletion** that is allowed, of everything Gridbox deletes with the app (rows of its tables and the files that go with them); with *No copy, no deletion* (on by default) the app is not deleted when its copy cannot be written.
- **Regular copies** of every app, daily or weekly (daily by default), after a visit to the site; an unchanged app gets no new copy; the newest 7 of each app are kept.
- **Restore** brings back what is missing and changes nothing that exists: the app when it is gone, the missing categories, fields, tags and products or posts with their own ids, product data, fields, tags, comments, reviews and files. Checked before it starts, written in one transaction; restoring the same copy again changes nothing.
- New tab *Apps protection* with the settings and a panel of the apps (state, *Copy now*) and of the copies (download, restore, delete). Copies are kept in `administrator/backups/mertools`, closed to the web, or in a folder of your own. The copies and their list stay when MerTools is uninstalled.

## 1.1.1 — 2026-10-16

### 📰 Blog feeds

- **“Read the full article →” under each item**: a button-like link to the post on the site, in the reader's link colour (setting *Link to the full article*, on by default; its text of your own in *Text of the link*, empty = “Read the full article” in the language of the site).
- **The intro image no longer also as an attachment** by default: it is above the text already, and readers such as Feedbro showed the attachment as one more line, “View enclosure”. Setting *Image also as an attachment* (RSS enclosure and media:content, Atom enclosure link) for services that take the picture from there.
- **The panel *Feed addresses* shows the addresses as the site does** (e.g. `https://www.merserwis.pl/blog?format=feed&type=rss`) instead of the plain `index.php?option=com_gridbox…` ones.
- **The links to the feeds in the page head are full addresses** (with the domain), as some feed readers and browser extensions expect.

## 1.1.0 — 2026-10-16

### 📰 Blog feeds: RSS and Atom

- **Every Gridbox blog has an RSS 2.0 and an Atom 1.0 feed** (Gridbox has none): the address of a blog page with `?format=feed&type=rss` or `&type=atom`, e.g. `/blog?format=feed&type=rss`. A category page gives the posts of that category and its subcategories, a tag or author page those of that tag or author. Only what a guest sees (published, public, started and not ended, not in the trash; the page's language on a multilingual site), newest first, with the title, the introduction or the meta description, the intro image, the date, the authors and the category.
- **Links in the head** of the blog pages and their posts (`<link rel="alternate">`), so feed readers and browsers find the feeds — or on every page, or none.
- `ETag` and `Cache-Control` for readers and Cloudflare, **304** while nothing changed; dates in UTC.
- New tab *Blog feeds (RSS / Atom)*, off by default: the formats, the blogs with a feed (none chosen: every blog), the number of posts, the text of a post, the intro image, the links in the head, the refresh time, and a panel with the address of each feed.

## 1.0.14 — 2026-10-15

### 🐞 Fixes

- **Omnibus line without the currency.** The lowest price was shown as “15 595,00”, without “zł netto”: MerTools read the store currency from Gridbox's old single currency setting, which stores set up with Gridbox's list of currencies (merserwis.pl) do not have. It now takes the default currency of that list, as Gridbox does, so the price is in the store's format — symbol, its position, separators and decimals (“15 595 zł netto”). The prices shown in the Gridbox lists of the administrator (*Columns*) take the same currency.

## 1.0.13 — 2026-10-15

### 🏷 Omnibus without a separate plugin

- **The lowest price of the 30 days before a reduction is now worked out by MerTools**, as the law asks for it (EU Omnibus directive; in Poland art. 4 of the act on informing about prices): a separate Omnibus plugin is no longer needed. MerTools keeps a history of the regular and sale prices of every product and version (Gridbox keeps none) — after every change sent to Gridbox, once an hour and when the settings are saved. When a price goes down to a sale price, the lowest price of the 30 days before that moment (an earlier sale price of those days included; a product offered for less than 30 days: since it is offered) is kept for as long as the sale lasts; a further reduction takes the 30 days before itself.
- **Shown** on the product page for the version chosen, only while it is on sale, and under the sale prices in the lists and sliders (setting *Also in the lists*, on by default). Text with `{price}` of your own (setting *Text*).
- **Moving over:** at the start, the sales running then take the reference price of the Omnibus plugin when it belongs to the same sale (same regular and sale price; never above the regular price), else the regular price. On merserwis.pl that plugin's price watching had been switched off in its code since April 2025 and its line showed the current regular price, so for most sales the regular price is all there is to go on. The panel *Price history* (tab *Shop*) lists every product and version on sale with the lowest price shown and where it came from. The plugin's lines and script are taken off the pages; the line looks as its stylesheet made it.
- The history stays when MerTools is uninstalled.

### 🗂 Category pages (from the Omnibus plugin)

- New setting *Category pages* (tab *Page layout*, off by default) with what the same plugin did for the shop's category pages, so it can be removed: **the category description** where the category layout holds the placeholder “Category Description” (the description block was moved out of Gridbox's category intro, so Gridbox does not fill it — without this the placeholder would show), a click on a whole category row in Gridbox's Categories element opens its subcategories (highlighted on hover), 25 px above the description and clicks through the background overlay.

## 1.0.12 — 2026-10-15

### 💬 Price on request

- **A product without a price shows “On request”** (or a text of your own) where its price would be, on the product page and in the product lists and sliders — Gridbox leaves the place empty.
- **A product without a price of its own whose models have prices asks for a model:** “Choose a model from the list” (or a text of your own) is shown until a model is chosen in its Gridbox option list, then the price of that model — or “On request”, when that model has no price either. In the lists and sliders too: the server marks these products, as the lists carry no models.
- **Only where prices are shown:** a list or slider whose prices are switched off in its Gridbox settings has an empty price for every product, priced or not, and stays as it is (a separate script that filled every empty price showed “On request” there next to products that do have a price).
- Lists loaded later (filters, more products, search) and a model chosen on the product page are followed. The texts look like the prices of that element, in a size of their own (18 px by default).
- A “lowest price of the last 30 days” line of an Omnibus plugin that says **0,00** (the price of a product on request) is hidden.
- Settings *Price on request*, *Text*, *Text when the models have prices* and *Text size* (tab *Shop*, off by default). A separate script that did this before (`plugins/system/omnibus/assets/scprice.js` on merserwis.pl) is taken off the pages — nothing has to be deleted on the server.

### 🏷 Omnibus: lowest price of the last 30 days

- For an Omnibus plugin that prints a “lowest price of the last 30 days” line per product and per version: the line is shown **only while the product, or the version chosen, is on sale** (Gridbox shows a sale price), following each change of version. The plugin's own script showed it with every product with versions, also with no sale, and the product's own price first (“0,00 zł” with a product on request).
- **No more checking every half second:** that script looked for a chosen version every 500 ms for as long as the page was open. It is taken off the pages (`plugins/system/omnibus/assets/scr_omnibus.js`); what else it did is kept — a category with subcategories in Gridbox's Categories element opens and closes with a click on its whole row. The plugin itself and its lines stay as they are. Setting *Omnibus: lowest price of the last 30 days* (tab *Shop*, off by default).

## 1.0.11 — 2026-10-14

### 🐞 Fixes

- **A “<” in a product's introduction broke Gridbox's lists.** “sensitivity <30 mK” or “RE < 0,5 Ω” in the introduction: on servers whose PHP uses libxml older than 2.9.11 (e.g. 2.9.10), Gridbox's lists lost the text from the “<” to the next “>” together with the end of the introduction, so the following products fell into that card and the grid or list went to pieces; the meta description made from *[Intro Text]* was cut there too. Such a “<” (one that starts no tag) is now kept as `&lt;` — after every save in Gridbox, at the installation of MerTools and once a day — so it is shown as “<” in the lists, on the page and in Gridbox's editor, and the description meta tags show it right. Setting *“<” in introductions* (tab *Page layout*, on by default).

## 1.0.10 — 2026-10-14

### 👻 Products of other folders in the Gridbox lists

- A product added to more folders (categories) was listed by Gridbox only in its main folder: a folder holding only such products looked empty. Each folder now also lists the products (and posts) added to it whose main folder is another one, **after its own items, greyed out**, under a line *Also in this folder, edited in their main folder: N*. They cannot be ticked, edited in the list or reached from Gridbox's row menu; the title shows **Main folder: …** with a link to that folder, where the product is edited. Price, stock, SKU and the columns chosen in *Columns* are shown as for the other rows; the list's search and filters apply to them too. On a list of more pages they are on the last one. Setting *Items from other folders* (tab *Gridbox lists*, on by default).

## 1.0.9 — 2026-10-14

### 🐞 Fixes

- **Product editor: the fields of *Pricing and Inventory* fit again.** *Discount %* (1.0.8) was added as a field of its own and pushed *In Stock* into the second row, squeezed against *SKU*. It is now a small line under the sale price, inside its field, so Gridbox's three-per-row layout stays as it is. What is typed there never reaches Gridbox's copying of prices to the versions.
- **A long currency** (e.g. “zł netto”) is shown on one line next to the price, as wide as its text, and the price makes room for it (Gridbox reserves 50 px and broke it into two lines).

## 1.0.8 — 2026-10-14

### 🏷 Discount % in the product editor

- Gridbox works out the discount badge from the prices, but the sale price had to be calculated by hand. **Discount %** next to *Sale price* in the Gridbox editor of a product: e.g. `10` sets the sale price to the regular price − 10 % (rounded to the store's decimals) and the sale price of every version/set from its own price; `0` or empty removes the sale price. A sale price typed by hand shows its discount; after a percentage was typed, a new regular price recomputes the sale price. Only the prices are saved (by Gridbox). Setting *Discount % in the product editor* (tab *Shop*, on by default).
- **Gridbox lists:** `10%` (or `12,5 %`) typed as the sale price sets the regular price minus that discount; `0%` removes the sale price.

## 1.0.7 — 2026-10-14

### 📋 Gridbox lists

- **Product badges column**, editable: a click opens the badges of the store (Gridbox's *New*, *Hot*, the discount…) to tick; the product's badges are replaced in the order kept, noted in the edit history and the kept pages emptied. The discount badge shows its percentage as in the store (“- 25%”). Refused while the product is open in the Gridbox editor (it saves its badges too).
- **Versions/sets column**: Yes when the product has options with their own prices (versions, sets), else No.
- Fewer columns to choose from: featured, language, tags and last change are no longer offered, nor fields of the app without a real name (empty or only a dot, e.g. the description fields); new setting **Hidden app fields** (names or numbers) — by default “Instrukcja obsługi Metrel”.
- Edit history: changes of the badges in the Gridbox editor are noted too.

## 1.0.6 — 2026-10-14

### 📋 Gridbox lists

- **Your own columns.** A **Columns** button above the lists of products, posts and pages in the Gridbox panel: show, hide and order Gridbox's columns (the tick box and the title always stay) and add others — sale price, minimum quantity, publishing date and end, featured, language, tags, last change (edit history) and the fields of the app (e.g. *Producent*, with the names of its options). Kept per user and list on the server (Joomla user profile); **As in Gridbox** restores Gridbox's columns. The list is rearranged on the server (no flicker); Gridbox's selection, context menu, featured star, sorting and drag-ordering work as before.
- **Prices edited in the list.** A click on a product's price, sale price, stock or SKU edits it in place (Enter or leaving the field saves, Esc cancels; `1234,50`, `1 234,50` or `1234.5`; an empty sale price removes the sale). Checked on the server, noted in the edit history, kept pages emptied. Refused while the product is open in the Gridbox editor (its next save would undo it); products with options show ⓘ (the list changes the base price). New tab *Gridbox lists* (both on by default).

### 🐞 Fixes

- **Edit history: the Settings window of the Gridbox lists** (right click → Settings: title, address, dates, meta texts…) was not noted; it is now. While somebody else has the page open in the editor, saving it there is refused with a message (the editor's next save would undo it).

## 1.0.5 — 2026-10-14

### 🔒 Edit lock

- **One person at a time in the Gridbox editor of an article, product or page.** Gridbox has no check-out, so two people could edit the same page and the later save overwrote the other one's work. Whoever opens the editor first now holds the page; anybody else sees who edits it, since when and their last activity, with *Try again*, *Back* and *Take over editing* (after a confirmation; setting *Taking over*: everybody who may edit, administrators only, or nobody).
- The open editor confirms the lock every 30 s and gives it back when closed (each editor tab has its own key, so the late “closed” signal of a reloaded editor never removes the new lock). A lock is free again 2 minutes after its editor stopped confirming it (a closed laptop, a crashed browser) or after the idle time without anything done in the editor (setting, default 30 minutes; 0 = only when closed).
- **A save from an editor that no longer holds the lock is refused on the server** — Gridbox shows “Not saved: this page is now being edited by …” — and that editor gets a red bar saying who took it over, so nothing is overwritten; unsaved changes stay in it to be copied.
- The Gridbox lists show “🔒 Edited by … (since …)” under the title of a page being edited. Layouts, headers and other templates of the editor are locked the same way. New tab *Edit lock* (on by default), new table `#__mertools_locks` (removed on uninstall).

## 1.0.4 — 2026-10-14

### 🐞 Fixes

- **Settings page after the update to 1.0.3: “Call to undefined method …MerTools::historyTexts()”.** On servers where PHP's OPcache checks the files rarely or never, PHP kept running the previous version of the plugin's main class next to the new files of 1.0.3, and the new *Edit history* field called a method the old class does not have. The installer now drops every PHP file of MerTools from OPcache after an install or update, so the new version is used at once (as AI Markdown does), and the field no longer calls any method of the other classes. Updating to 1.0.4 through *Extensions → Update* also repairs a site where the settings show this error.

## 1.0.3 — 2026-10-14

### 🕘 Edit history

- **Who changed which Gridbox page or product, and when.** Gridbox keeps no such record (its page versions have no author or date). MerTools now notes every save in the Gridbox editor and every action of the Gridbox lists by a logged-in user — publish, unpublish, featured, duplicate, move, trash, restore, delete — with what changed: title, status, category, address, dates, access, language, image, content, intro and meta texts, the app's fields (description, specifications, producer…), other categories, tags, and for products price, sale price, SKU, stock and options. Long texts are noted as “changed”, the others with the old and the new value.
- The page is read before the request and again once it has finished (Gridbox ends its requests with `exit`, so at shutdown), so only real changes are kept; a save in the editor that changed nothing is noted as “saved without changes”. Both ways the editor saves (the request body and the `obj` field) are read.
- **In the Gridbox lists** (products, articles, pages, trash): the date and the user of the last change under each title; a click opens a window with the whole history of the page.
- **New tab *Edit history***: all changes, newest first, with filters by title or ID, user, kind of change and dates; **also in Joomla's User Actions Log** (*Users → User Actions Log*, on by default), with its filters and CSV export.
- Entries are kept for 365 days by default (setting *Keep for (days)*, 0 = for ever) in the new table `#__mertools_history` (removed on uninstall). Changes made before 1.0.3 and imports from CSV files are not in the history.

## 1.0.2 — 2026-10-13

### 🔗 A link to a tab

- **Choosing a tab writes it in the address.** A click on a tab of a description — *Dane techniczne*, *Wyposażenie*… — puts its name in the page address without reloading the page: `?dane_techniczne` (the tab title in lower case, without accents, spaces as `_`). On phones, where the tabs are sections, opening a section does the same and closing it takes the name out. Other parameters of the address (e.g. a chosen product option) stay.
- **The copied address opens that tab.** When the page has loaded, the tab named in the address is opened and the page scrolls to it, below a fixed header (measured, also when the header becomes fixed only while scrolling); on phones that section is opened. Scrolling stops trying as soon as the visitor scrolls on their own.
- **Page cache:** a bare tab name in the address does not stop the MerTools page cache — the page is the same, the tab is chosen in the browser.
- Option *Link to a tab in the address* in the *Page layout* tab (on). The tab script is now loaded when either this or *Tabs as expandable sections on phones* is on.

## 1.0.1 — 2026-10-13

### 🐛 Pictures shown too small

- **Pictures in descriptions, tabs and blog articles shrank to 300 px** (e.g. the *Equipment* tab of a product, the pictures of an article) when *Images in the size of the screen (WebP)* was on. The copies come with a `srcset`, and its `sizes` started with `auto`; Gridbox gives most pictures no CSS width (`width="100" height="100"` with `width: auto`), and for such a picture the browser takes 300 px as the width. Now `sizes` says the picture's own width, or the whole screen when the screen is narrower: `(max-width: 800px) 100vw, 800px` — the pictures are as large as without the copies (checked on merserwis.pl at 1400 and 390 px: 800 / 777 / 602 / 419 px instead of 300) and still load the lighter files.
- Pictures of blog and store lists ask for at most 400 px, as before; on phones they again fill the card (338 px, they had 300).
- The pages kept by MerTools and Joomla's page cache are emptied by the update, so the pictures are right at once.

## 1.0.0 — 2026-10-13

### 🎉 First stable release

After 34 beta versions and the code audit below, MerTools leaves beta: the “(Beta)” mark is gone from the extension name, the settings and the package.

### 🔍 Code audit: security, bugs and speed

A full review of the plugin's code (three independent passes: security, correctness, performance), with every finding checked in the code and fixed:

**Security**
- **Gridbox data answers kept for everyone.** The kept answers of Gridbox's page data requests (prices, formatting) were served to all guests, also when the visitor who first fetched them had their own currency, cart or wishlist cookie — Gridbox builds prices for the currency of the cookie, so a visitor could make every other guest see prices in another currency for up to 4 hours. Now the cookie checks of the page cache (cart, wishlist, order, currency, comments, and the cookies listed in the settings) apply to the data answers as well, and an answer that sets a cookie is not kept.
- **Anybody could empty the cache.** A guest's GET of a Gridbox order or payment address (`task=store.…Callback`) emptied the whole page cache, even when Gridbox did nothing with it; a loop of such requests kept the cache cold. For a guest the emptying now counts only when Gridbox answered as it does to a real order or payment (a POST, or a redirect) and at most every 20 seconds; the emptying also no longer makes that visitor wait for the deleting of the files.
- **Copies of protected pictures.** A picture address in a page could point into any folder of the site, and the WebP copy made of it was public. Copies are made only of pictures in the public asset folders (`images`, `media`, `templates`, `modules`, `components`, `plugins`, `uploads`, `files`), never of hidden files or folders.
- The **Clear cache** button sends its form token in the request body instead of the address (no token in web-server logs); the dark-mode selectors and logo address from the settings are checked more strictly before they go into a style rule (an open quote or comment could swallow the rules after it).
- A message that comes up while a page is rendered (Joomla's message queue) stops the page from being kept.
- A flood of made-up addresses of Gridbox data requests cannot fill the disk between the hourly tidy-ups: the tidy-up also runs after about every 32nd kept answer.

**Bugs**
- A picture that made PHP run out of memory while its copies were made came first again with every page and blocked the rest of the queue for ever; also animated GIFs were decoded without the memory check. The queue is now written before a picture is worked on, the memory limit is checked after it was raised (a picture that does not fit is skipped), and while a visitor still waits (servers without `fastcgi_finish_request`) only pictures up to 4 megapixels are made, for half a second.
- A page adding new pictures to the queue could put back pictures a parallel request had just finished, which made them again and emptied the page cache for nothing. The queue is merged with the file now.
- A Gridbox data answer could be kept after the cache had been emptied (the time of the emptying was read once, at the start of the request).
- An image address with `$1` or a backslash in it (`data-gridbox-lazyload-src`) was changed when put into `src`.
- The async loading of icon stylesheets also caught `materialize.css` (a whole CSS framework, unstyled first paint).
- The daily index check finished the response on its own and so left the image and cart work with the short budgets; the hourly and daily work ran on every request when the cache folder could not be written; the page speed history did not record whether icon styles, WebP copies, GIF frames, popups, slider rows, tabs and DB indexes were on.
- The image size cache dropped everything when full (every picture read again); now the older half goes.
- Uninstalling leaves no kept pages, picture lists or time stamps in Joomla's cache folder.
- The `Tabs` helper no longer depends on Joomla's `Text` (its test crashed since 0.0.34); the tab rows no longer look up their item through the DOM, and a tab whose id starts with a digit is found too.

**Speed**
- The first visitor of every page got it **uncompressed** (gzip was switched off to keep the page as sent — 400 KB instead of 80 KB). The page is now kept from its uncompressed copy and the response stays compressed.
- Everything after the response — keeping the page, the hourly tidy-up, the daily index check, pictures, carts — now runs after the response has been **closed** (`fastcgi_finish_request`), not before: 10–20 ms less for every page not yet kept, up to a few hundred ms less once an hour.
- The language file (60 KB) is loaded only where a text is needed, not on every page view.
- Dark mode: the three observers start with the first dark view (nothing to watch while the page is light); an icon-font stylesheet arriving late (MerTools loads them async) no longer makes the whole page be adapted again; the slides of Gridbox's sliders moving (class changes every few seconds) no longer trigger work, nor does anything while the tab is hidden.
- The slider bar in the tab sections updates its number once per frame; the "mt-rows" check skips pages without such a class; the cache folder path is worked out once per request.

## 0.0.34 (Beta) — 2026-10-13

### 🧹 New: *Clear cache* button in the administrator's top bar

- The top bar of the administrator, next to the Joomla version, has a **Clear cache** button. One click empties the pages kept by MerTools and every group of the Joomla cache — the same as *System → Clear Cache* (Joomla's own code, so other extensions are told about it as usual) — without leaving the screen you are on. A Joomla message says how many cache groups were cleared, their size and how many kept pages were removed.
- Shown only to users who may clear the cache in Joomla (*Access Administration Interface* of *Cache*); the request needs the form token. On narrow screens the button moves into the *more* (⋯) menu of the bar with the other items.
- Can be turned off: *Clear cache button in the top bar* (tab *Page speed*, on by default).

### 🌙 Dark mode: buttons and the search field in the accent colour

- In dark mode Gridbox's light and grey buttons (*Read more*, *Contact us*, header buttons) got the dark colours of the palette and blended into the page. Now a button with a background takes the **accent colour** — the dark-mode accent, or Gridbox's — with its text in the colour of the palette that reads best on it; a button drawn with an outline only gets an **outline in the accent colour**. Checked on the merserwis.pl home page: 11 buttons in orange with dark text, 10 outlined ones with an orange outline.
- The **search field** gets an outline in the accent colour too (its frame — on Gridbox's store search the box around the field — instead of a faint grey line).
- New option *Buttons in dark mode* (tab *Dark mode*): **Accent colour** (default), **Accent outline** (every button dark with an outline in the accent colour) or **As before** (then *Bright buttons in dark mode* applies as until now).

### 📱 Tabs as sections: sliders show that there are more

- A Gridbox posts or products slider inside a tab (on merserwis.pl *Promotions*, *Bestsellers*, *New products*) shows one post at a time on a phone, with no arrows or dots — nothing said that it can be swiped. Now a bar under it shows **previous**, the **position** (*2 / 12*) and **next** — Gridbox's own steps, the number follows swipes and autoplay too — with the hint *Swipe sideways or use the arrows to see more*.
- New option *Sliders inside the sections* (tab *Page layout*): **Arrows and number** (default), **One under another** (all posts in a column instead of sliding) or **As Gridbox shows it**. Only while the tabs are sections; computers keep the slider unchanged.

## 0.0.33 (Beta) — 2026-10-12

### 🐞 Recommended settings: Platform Specific Caching

- Joomla shows *Platform Specific Caching* (and uses it) only while *System Cache* is Conservative or Progressive. With the System Cache off the check no longer asks to change an option that cannot be seen: it is marked as recommended with “not used (System Cache off)”.
- The *where* of the check now says that the option appears only with the System Cache on: *System → Global Configuration → System → Cache → Platform Specific Caching*.

## 0.0.32 (Beta) — 2026-10-12

### ✅ New: recommended settings (top of the *Page speed* tab)

- A table of the settings of Gridbox, Joomla, the server and Cloudflare that let MerTools work best — for each: the state on this site now (✔ as recommended, ✖ to change, ⚠ worth changing, ℹ for information), the recommended value, why, and where to change it. *Check again* reads the state anew after a change.
- **Gridbox** (read from its own settings): Deferred Loading on together with MerTools' *Page shown at once*; Gridbox's page cache off (it keeps the first visitor's form token; use the MerTools page cache); Lazy load images on; Compress / Adaptive images not needed with the MerTools WebP copies; Compress CSS worth a try.
- **Joomla:** the System - Page Cache plugin off while the MerTools page cache is on; Platform Specific Caching off (phones kept old settings and scripts on merserwis.pl).
- **Server:** PHP 8.2 or newer; GD with WebP (for the image copies); OPcache on with enough room — its use, free memory, hit rate and cached files are shown when the hosting allows it (a full OPcache was the main cause of the slow server on merserwis.pl).
- **Cloudflare:** Rocket Loader off — checked in the page a guest gets.

## 0.0.31 (Beta) — 2026-10-12

### 🧱 New: post sliders in several rows (tab *Page layout*, on by default)

- Gridbox shows the posts of a slider — *Recent posts slider*, *Related posts slider*, *Recently viewed products* — in one row only, with no setting for more. Now a slider can have 2, 3 or 4 rows: in Gridbox open the slider's settings and enter in **Class suffix** e.g. `mt-rows-2`. Different rows on smaller screens: `mt-rows-tablet-N` (up to 1024 px) and `mt-rows-phone-N` (up to 768 px), e.g. `mt-rows-3 mt-rows-tablet-2 mt-rows-phone-1`.
- The posts fill the rows one after the other (first row 1 2 3, second row 4 5 6 with three visible columns) and the slider moves column by column as before; arrows, dots and autoplay work as set in Gridbox, and the posts keep their markup (add to cart and wishlist still work). Turning a tablet or resizing the window regroups the slider.
- Sliders without such a class are not changed. The settings show the steps and the classes in a box under the option (*Page layout* tab).
- Checked on the merserwis.pl home page: 2 rows of 3, sliding, 1 row on phones, regrouping on resize, images and cards as before, no script errors.

### ↩️ Closing the settings opens the Gridbox panel

- **Close**, **Save & Close** and **Save** then **Close** in the MerTools settings now go to the Gridbox panel instead of the list of plugins (when Gridbox is installed).

### 🐞 Fixes

- The history of speed measurements now also records the tools added in 0.0.29–0.0.30 (icon styles, WebP copies, GIF first frame, popups after the first interaction).

## 0.0.30 (Beta) — 2026-10-12

### ⚡ New: popups after the first interaction (tab *Page speed*, on by default)

- A Gridbox popup (lightbox) set to open after a time — trigger *Time delay* — now opens at that time, but not before the visitor has first used the page: scrolled, touched the screen, moved the mouse or pressed a key. If the time has already passed, it opens right at that moment.
- Why: a large popup that opens while the visitor is still only looking at the page becomes the largest element of the page, and Google measures the loading time of real visitors (LCP) by it — on akademia.merserwis.pl a popup with a banner opened 4 s after loading and moved LCP to about 4.6 s. On phones Google also counts a popup before any interaction as an intrusive interstitial. Interaction ends the LCP measurement, so a popup opened after it does not count.
- Checked on akademia.merserwis.pl (popup set to 4 s): no interaction → no popup; mouse moved after 1 s → popup at 4.4 s; mouse moved after 7 s → popup at 7.0 s. No script errors.
- Popups that open on scrolling or when leaving the page, and Gridbox’s own cookie notice, are not changed. Gridbox’s files are not changed either: its popup function is wrapped right after its script.

## 0.0.29 (Beta) — 2026-10-12

### ⚡ Faster pages on any Gridbox site (tab *Page speed*)

Measured on the home page of merdroid.pl (Lighthouse, phone, median of 3): **score 69 → 86, LCP 15.5 s → 3.7 s, FCP 3.0 s → 2.6 s**. The page had no Gridbox lazy loading, so MerTools did nothing to its images until now; it downloaded all six of them (3.4 MB, one of them a 1.4 MB animated GIF at the top) at once, and the picture the visitor waits for arrived last.

- **Images without waiting and without jumping — now for every image.** Until now only images of Gridbox's own lazy loading were handled. Now every image of the site gets its proportions from the file (no layout shift when it arrives), the header and the first section of the page (up to 4 images) load at once with the largest of them first (`fetchpriority="high"`), and every image further down waits until the visitor scrolls near it (`loading="lazy"`). Sites with Gridbox's lazy loading on now also load the images of the first section at once instead of lazily.
- **New: images in the size of the screen (WebP)**, on by default. MerTools makes lighter WebP copies of every JPEG and PNG of the site in a few widths (480 – 1920 px, never wider than the original) and the page offers them (`srcset`/`sizes`, from the Gridbox column the picture is in); each browser takes the one that fits its screen — on merdroid.pl the photos went from 300–400 KB to 25–60 KB on a phone. The copies are made by PHP's GD after the page has gone to the visitor, a few at a time, so nobody waits; they live in `media/mertools-img`, the originals are never changed, and a changed original gets new copies under a new name. Small pictures (under 300 px or 20 KB) are left as they are.
- **Background pictures too:** pictures given as a background in the page (the slides of Gridbox slideshows and post sliders) get the lighter copy, and phones a smaller one through a media rule. The main product photo is preloaded in the size each screen will show.
- **New: heavy GIF animations — first frame at once**, on by default. An animated GIF at the top of a page (over 150 KB) shows its first frame at once as a small WebP image (13 KB instead of 1.4 MB on merdroid.pl) and the animation is loaded when the page has loaded. A GIF converted to animated WebP and put next to it under the same name (`animation.webp` beside `animation.gif`) is used for the animation instead.
- **New: icon styles without holding up the page**, on by default. The style sheets of icon fonts (Font Awesome, Material Icons, Gridbox's icon libraries) load alongside the page: text and pictures appear sooner, the icons a moment later.
- **Image copies panel:** pictures with copies, waiting ones, the space the copies take, *Make copies now* and *Remove all copies*. Removing the copies or making new ones empties the kept pages, so no page points at a missing file. Uninstalling MerTools removes the copies.
- Updating MerTools now empties the pages kept by MerTools as well, so the new version applies at once.

### ❓ Help tooltips in the settings

- Every option has a **?** beside its name: hover it, focus it with the keyboard or click it to read what the option does. The explanation moves into the tooltip, so the settings are shorter. Options that had no explanation (the panels, the colours of a custom dark palette) got one.

### 🐞 Fixes

- No PHP 8.5 deprecation notices from the image tools (`imagedestroy()` is not used).

## 0.0.28 (Beta) — 2026-10-09

### 🛠 Tabs as sections on phones: fixes

- **Sliders and carousels in a section** (e.g. *Bestsellers* and *New products* on the home page) stayed empty after opening: Gridbox measures them while the content is hidden (height 0) and builds them again a moment after a tab is shown. Now the content is visible before Gridbox's tab is selected, an already active tab gets its "shown" too, and for a few seconds after opening every carousel that gets a height of 0 is measured again with Gridbox's own function.
- **All sections closed by default** (the first one can still be opened at start: *First section open*).
- **More space** above and below a row: taller rows, a gap between an open row and its content and before the next row.

## 0.0.27 (Beta) — 2026-10-09

### 📱 New: tabs as expandable sections on phones (tab *Page layout*, on by default)

- On a phone a Gridbox tab bar is wider than the screen (the product tabs on merserwis.pl: 751 px on a 340 px column): it has to be scrolled sideways and visitors do not see that there are more tabs.
- Now, up to a chosen screen width (768 px by default), every tab becomes a row with its icon, its name and an arrow, one under the other, and its content opens right below it. The first section is open (can be switched off). Several sections can be open at once; opening one does not move the page.
- Opening a section also selects Gridbox's own tab, so whatever Gridbox does when a tab is shown still happens. Computers keep the tabs; turning a tablet switches between the two on the fly.
- Accessible: the rows are buttons with `aria-expanded`/`aria-controls`, the content a region labelled by its row. Colours come from the theme variables (also in dark mode).

## 0.0.26 (Beta) — 2026-10-09

### ⚡ New: indexes of Gridbox tables (tab *Database*, on by default)

- Gridbox creates its tables with a primary key only: every lookup of product data by product, of categories and tags by page and of cart products by cart reads the whole table. On merserwis.pl the indexing query of Better Search took 6 s on the server; with one index the same query took 0.07 s instead of 1.6 s in a test with the same amount of data (about 0.3 s expected on the server). Gridbox joins its product data by product in more than 50 places (product and list pages, cart, orders), so the shop gains too.
- MerTools creates 8 plain indexes (named `idx_mt_…`) on Gridbox's product data, product variations, cart products, category and tag maps and page fields. No data is changed.
- They are kept: checked after Gridbox or MerTools is installed or updated, and once a day (after the page has gone to the visitor); missing ones are created again. An index Gridbox may add one day on the same column counts as present — no second one is made. Only `SHOW TABLES` / `SHOW INDEX` are used: many hosting accounts cannot read `information_schema`.
- The *Database* tab shows the state of every index and has a **Check and create missing** button.
- Uninstalling MerTools leaves the indexes in place (they only speed Gridbox up).

## 0.0.25 (Beta) — 2026-10-09

### ⚡ New: page shown at once (tab *Page speed*, on by default)

- With Gridbox's **Deferred Loading** on (Gridbox → Settings → Performance), Gridbox moves all style sheets to the end of the page as preloads and hides the whole page (`<body style="opacity: 0">`) until DOMContentLoaded — that is until every script at the end has been fetched and run, Gridbox's own *getItems* request included. Nothing is painted before that, the main product photo neither: on a phone that is seconds of white screen and a low PageSpeed score (FCP, LCP).
- MerTools now puts the style sheets back into the head as normal style sheets (same order, after the inline styles, so the result is the same as after Gridbox's script) and takes the hiding style off the page. The scripts still load at the end. Without Deferred Loading nothing changes; the tool can be switched off in *Page speed*.
- Measured on a merserwis.pl product page (Lighthouse, phone): score 71 → 78 (simulated) and 78 → 85 (real throttling), LCP −1.5 s, blocking time 141 → 12 ms, no layout shift; computer 94 → 96. The page looks the same before and after Gridbox's scripts have run.
- The dark mode script stays in the head with Deferred Loading too, so dark mode visitors see no light flash now that the page is not hidden any more.

## 0.0.24 (Beta) — 2026-10-08

### 🛠 Fixed: page cache with a relative cache folder

- When Joomla's cache folder is set as a relative path (Global Configuration → *Path to Cache Folder*, e.g. `cache/` on merserwis.pl), the site kept its pages in `<site>/cache`, but the administrator looked in `administrator/cache`, and at the end of a request the working folder can be another one again. So the panel showed no pages, **Empty the page cache** and the emptying after saves in the administrator did not reach the kept pages, and Gridbox data (kept at the end of the request) was not kept at all. MerTools now always uses an absolute path: a relative one is taken from the site root, as the site sees it. Also the emptying of Joomla's own page cache after saving the MerTools settings now finds the right folder.
- Checked with `cache/` and with the default setting: the panel shows the site's pages and Gridbox data, an administrator save and the button empty them, Gridbox data is kept.

## 0.0.23 (Beta) — 2026-10-08

### ⚡ New: page cache for guests (tab *Page speed*, off by default)

- Gridbox builds every page anew on every visit: on merserwis.pl the browser waits 2–4 s for the first byte (real visitors, Chrome UX Report: 3.9 s on the home page), and only then can anything load. A guest gets the same page as any other guest, so the finished page is now kept in a file and the next guests get it at once (on the test site 15–20 ms instead of the full build).
- The visitor's own form token (`csrf.token` and token fields) and the CSP nonce are put into every page served from the cache, so forms and AJAX keep working.
- Never from the cache: logged-in users, anything but GET/HEAD, addresses with parameters (search, filters — campaign tags such as `utm_*`, `gclid`, `fbclid` do not count), pages with a message, the Markdown version of a page (AI Markdown), visitors with products in the cart, a wishlist, another currency, an order in progress or a comment author cookie, pages with a checkout, login, wishlist or submission form, answers other than 200 and answers that set a cookie MerTools does not know. More addresses and cookies can be excluded.
- Product pages with *Recently viewed products* are served from the cache only to visitors who have not viewed another product (the list would not be theirs); Gridbox's cookie is set as Gridbox sets it, and Gridbox's hit counters keep counting.
- Emptied on every save, delete, publish… by a logged-in user (Joomla or the Gridbox editor), on a new order, payment, comment or review, with the **Empty the page cache** button, and after the set time (default 240 minutes). The panel shows the pages kept and their size. A cached answer has the header `X-MerTools-Cache: HIT`.

### ⚡ New: Gridbox data from the cache (on by default)

- Before it shows any page, Gridbox's script loads the settings of the page's elements (`task=editor.getItems`) and its texts (`module=gridboxLanguage`) as blocking scripts — two more Joomla requests of 0.4–0.5 s each on merserwis.pl. Their addresses carry the time of the last change of the page, so they are now kept and sent at once. Works also without the page cache; only complete answers are kept.

### 📱 YouTube background on phones

- New setting *On phones* for the video background: **no video** (default), **a picture instead** or **the video as on computers**. Without the video a phone on merserwis.pl downloads about 1.1 MB less (the YouTube player and the video) and TBT drops; LCP does not change. The section gets a background colour (default dark) under its overlay, because the light colour behind a video would leave white text unreadable; it is set in the same frame in which Gridbox shows the page, so nothing flashes.
- A picture instead of the video (a chosen one, or the video's YouTube thumbnail) becomes the largest element on the screen, so Google counts LCP from it: in the test on merserwis.pl LCP got 1–2 s worse — hence not the default.
- "Phone" = a window up to 768 px (setting) or the browser's data saver on.

### ⏱ Speed panel: real server time

- The *Server* column showed Lighthouse's *server response time*, which behind Cloudflare can be far too low (merserwis.pl: 60–80 ms, while the HTML took 3.6 s). It now shows the time until Google's test had the whole HTML of the page. Measurements made before 0.0.23 show "–" there and are not compared on it.

## 0.0.22 (Beta) — 2026-10-08

### 🛠 Fixed: stretched images with *Images without waiting or jumping*

- With the option on, some images were stretched or too big: the logo and the Forbes / Gazele Biznesu badges in the header, pictures in the menu, blog lists and category pages. Gridbox sizes images by its 100×100 placeholder (its style `img[width="100"][height="100"]` lets them take their natural size within the layout), and 0.0.21 replaced it with the real size of the file, so that style no longer applied. Now the 100×100 stays, and the real proportions are added as `aspect-ratio`: the images look exactly as without the option, and the place for each image is still kept before it loads.
- Only the first two images of the header (the logo) load at once. The pictures in the menu (the mega menu and the phone menu) are left to Gridbox as before — the browser's own lazy loading never loaded them while the menu was closed.
- Checked on merserwis.pl (home, category, product, blog list, article; computer and phone, with the menu open): every image has the same size as without the option.

## 0.0.21 (Beta) — 2026-10-08

### 🚀 New tools: faster pages (tab *Page speed*)

Done on the finished page after Gridbox has made it; the Gridbox files are not changed. Each tool can be switched off, and the speed panel shows what it brought.

- **Images without waiting or jumping** (on by default): Gridbox’s lazy loading gives every image a 100×100 placeholder and loads the real one by script — also the logo and the images at the top, so the page jumps as they arrive and the top waits for the script. Now the site’s images get their real address and their real size (read from the file, cached) at once; images further down use the browser’s own lazy loading, the first images of the header load at once, and the header backgrounds show at once. Tracking pixels and images of other sites are left alone.
- **Main product photo at once** (on by default): the first picture of the product slideshow is shown at once (Gridbox hides it until its script runs) and fetched first — it is the element Google measures LCP by on product pages.
- **YouTube background after the page has loaded** (on by default): a section background video still starts by itself, at the first mouse move, scroll or touch, or a set number of seconds (default 3) after loading — the page no longer waits for the YouTube player (about 1 MB of scripts and several MB of video on the merserwis.pl home page).
- **Marketing scripts at the first interaction** (off by default): Tag Manager, Analytics, Google Ads, the Facebook pixel, Clarity, Elfsight, Cloudflare Insights and any other scripts listed start at the first mouse move, scroll, touch or key press. The cookie consent script is never delayed. Optionally also after a number of seconds.

## 0.0.20 (Beta) — 2026-10-08

### ⏱ New tool: Page speed panel (tab *Page speed*)

- Measures chosen pages with Google PageSpeed Insights, on phone and desktop, straight from the plugin settings (**Measure all pages**, or one page with **Measure**). Each page can be tested 1, 3 or 5 times; the median is kept, because the score varies by a few points between tests.
- The first measurement of a page is its **baseline** (the state before the changes). Every later one is shown next to it with the change in score and in each metric (LCP, TBT, CLS, FCP, Speed Index, server time), in green or red. Small changes within the usual noise are not shown. Any measurement can be made the baseline.
- The **history** of each page keeps the MerTools version and the tools that were on at each measurement, so it shows what a change brought, plus the biggest opportunities of the latest test.
- **Real users:** the figures of the Chrome UX Report for the whole site (TTFB, FCP, LCP, INP, CLS of the last 28 days), which tell how fast the site is for its visitors — Google's lab test runs from its own servers, usually in the USA.
- Needs a free PageSpeed Insights API key from Google Cloud Console (without one Google often refuses: the shared quota is used up). The test runs in the administrator's browser, so the PHP time limit of the host does not matter. Up to 10 pages; full addresses of other sites can be added to compare.
- Uninstalling MerTools removes the table of measurements.

## 0.0.19 (Beta) — 2026-10-08

### 🧹 New tool: Tidy up old carts (tab *Shop*)

- Gridbox keeps every cart ever started in the database and never removes one, also the carts of orders placed long ago, so the cart tables only grow (on merserwis.pl over 192,000 carts).
- The **Clean and optimise** button removes the carts nobody can open any more and then rebuilds the cart tables, so the database really gets smaller (deleted rows alone do not shrink InnoDB tables). **Check** first shows what would be removed. The panel shows the number of carts, cart items and the size of the cart tables.
- Which carts go: **empty carts** right away, and **carts with products** that nobody has used for the set number of days (default 30, at least 8). A visitor gets back to a cart only through Gridbox's cookie, valid for 7 days after the last change, so a cart unused for longer can never be opened again. The carts table has no dates, so MerTools notes when each cart is used, and carts with products can only be removed after MerTools has watched them for that many days (the panel shows the date).
- Never touched: orders and all their data (they keep their own copies of the products), carts with files attached to their products, carts used in the last hour, the newest carts. If a visitor whose cart was removed comes back, Gridbox simply starts a new cart.
- Optionally automatic: once a day, or when there are more carts than a limit (default: by hand only). The automatic run goes after the page has been sent to the visitor, in small batches, at most once an hour.
- Uninstalling MerTools removes its own tables; the Gridbox tables stay.

## 0.0.18 (Beta) — 2026-10-08

### 🧭 New tool: Redirect missing pages (tab *404 pages*, on by default)

- Instead of the 404 error page, the visitor is sent to a chosen page: the home page (default), a menu item, or any address (a path such as `/kontakt` or a full `https://` address).
- It replaces the redirect added by hand to the template's `error.php`, which every Gridbox update overwrote. The setting stays through Gridbox and Joomla updates.
- Permanent (301, default) or temporary (302) redirect.
- Redirects set for single addresses in Joomla's *Redirects* component still take precedence; MerTools only takes the missing pages that have none.
- Only pages are redirected. Form posts, AJAX and JSON requests get the normal 404, and so do addresses whose path starts with an excluded beginning (e.g. `/api/`).
- If the chosen page is itself missing, the normal error page is shown, so there is never a redirect loop. A deleted or unpublished menu item falls back to the home page.

## 0.0.17 (Beta) — 2026-10-08

### 🛠 Fixed: links to a product option shown as radio buttons (tab *Shop*)

- Links to an option were checked with every kind of Gridbox option: drop-down list, tags, colours, images and radio buttons, also two kinds in one product. Each link opens the product with the chosen option, its price and SKU, and “Add to cart” adds that option.
- Radio buttons needed a fix in Gridbox's script. The server selected the right option, but when the page opened, the script read the chosen options from an attribute that radio buttons do not have. It took the option as not chosen: on a product with a default option the default replaced the one from the link, and on a product without one “Add to cart” did nothing. MerTools now gives the selected radio button that attribute; nothing else on the page changes.

## 0.0.16 (Beta) — 2026-10-08

### 🛠 Fixed: links to a product option whose name has a symbol (tab *Shop*)

- A link to an option whose name contains a symbol written as HTML code opened the product with its default option. Example: GW Instek GPT-12000, models saved as “GPT-12002 &#128308;” (a red dot 🔴). The link `?Modele+GW+Instek+GPT-12000=GPT-12002+%26%23128308%3B` showed GPT-12001.
- The cause: Gridbox reads the address through Joomla's input filter, which turns `&#128308;` into 🔴. “GPT-12002 🔴” then never matched the saved “GPT-12002 &#128308;”.
- MerTools now passes such a value written so that the filter gives back exactly the value of the link. This works for any `&` in an option value (`&amp;`, `&quot;`, emoji codes), also when the option group name has no space.

## 0.0.15 (Beta) — 2026-10-08

### 🛒 New tool: Links to a product option (tab *Shop*, on by default)

- When an option or set of a product is chosen, Gridbox adds it to the page address, e.g. `?Zestawy+Metrel+MI+3155=MI+3155+EurotestXD+ST%2B+…`. Opening such a link showed the main product with nothing selected, so a customer sent a link to a specific set saw something else.
- The cause: Gridbox looks the option up under the name of the option group (“Zestawy Metrel MI 3155”), but PHP stores parameters whose names have a space, a dot or a square bracket under a changed name (“Zestawy_Metrel_MI_3155”; “Length [m]” even becomes an array). So the lookup failed for nearly every product.
- MerTools now gives Gridbox these parameters under their real names. The link opens the product with the option selected: its price, SKU and images, “Add to cart” ready. This also works for products with several option groups, and with `%20` instead of `+` or other parameters in the address (e.g. `utm_source`). Choosing another option, reloading and copying the address keep working as before.
- Only Gridbox pages are touched, nothing already in the address is overwritten, and the Gridbox files are not changed. A link to an option that no longer exists opens the product as before.

## 0.0.14 (Beta) — 2026-10-07

### 📞 New tool: Click to call (tab *Phone numbers*, on by default)

- Phone numbers written as plain text on the pages become links that dial them (`tel:`), also where nobody set a link — e.g. the contact rows under the products (“Kamil Turowski 22 531 00 94 / 533 394 222”), footers, the contact page.
- Polish numbers in the usual forms (`22 531 00 94`, `(22) 531-00-94`, `533 394 222`, `+48 533-394-222`, `0048…`) and international numbers starting with `+`. The link dials the number with the country code (default +48, can be changed or left empty).
- Left alone: existing links, buttons, form fields, code, numbers that are not phones (NIP, REGON, KRS, PESEL, bank accounts, serial and catalogue numbers, EAN, prices, standards like 60364-4-41, dates, postal codes) and fax numbers (but “tel./fax” is a phone). Areas can be excluded with a CSS selector.
- Looks like the text around it (underlined on hover), or like the site's links. A number never breaks across lines.
- On all devices, or only on phones and tablets.
- Light: a small script runs once the browser is idle after loading (about 15 ms on a product page with the CPU slowed 4×), and only on text with enough digits; content added later is checked the same way. The page content in Gridbox is not changed.

### 🛠 Fixed

- Nothing of MerTools is added inside the Gridbox page builder, so links and the colour marks of dark mode can never be saved into the page content.

## 0.0.13 (Beta) — 2026-10-07

### 📱 New tool: No sideways shift on phones (tab *Page layout*, on by default)

- A Gridbox element that sticks out to the right — e.g. a row with a slide-in animation or a motion effect that stays shifted on phones, or an off-canvas menu — made phones lay the whole page out wider than the screen. Gridbox hides that part, but everything fixed to the screen edges moved with it: the **hamburger** in a fixed header and the **accessibility button** ended up off-screen, and the dark-mode toggle could not be placed next to them (its phone position fell back to the floating corner, whatever was chosen).
- The page now stays exactly as wide as the screen (`overflow-x: clip` on `html` and `body`). Nothing visible is cut off; scrolling and sticky elements are not affected. It can be switched off.
- Example: on merdroid.pl the page was 599 px wide on a 390 px phone; now 390 px, the hamburger is visible again and the toggle stands beside it (or by the accessibility button) as set.

## 0.0.12 (Beta) — 2026-10-07

### 📱 Toggle position on phones

- New option **Toggle position on phones**: *As on desktop* (default, as before), *Beside the menu button (hamburger)*, *Floating* bottom right or left, *above* or *next to the accessibility button*, **In an element of the page** (any CSS selector, inside at the start or end, before or after it) or *Hidden on phones*.
- **Phone width up to (px)** sets where phones begin (default 768); the floating button on phones has its own distances from the edges.
- When the screen crosses that width (rotating a tablet, resizing the window), the button moves at once. If the element given for phones is not on the page, the button floats in the corner.

### ⚡ Speed audit — less work for the browser

Measured on merserwis.pl and merdroid.pl with the CPU slowed down 4× (as on a mid-range phone):

| | 0.0.11 | 0.0.12 |
|---|---|---|
| Adapting colours when the page opens, desktop | 691 ms | ~110 ms |
| Adapting colours when the page opens, phone | 709 ms | ~130 ms |
| Adapting colours, merdroid.pl phone | 169 ms | ~60 ms |
| Click on the toggle until the theme changes | 566 ms | 5 ms |

- Colours are read in batches and written afterwards (no forced style recalculation per element), and every element's computed style and backdrop colour is read once per pass.
- What is on screen is adapted first; the rest of the page follows in small slices while the browser is idle, so scrolling and clicks never wait.
- The click switches the theme at once; the colour fixes follow in the next frame.
- Sliders that rewrite the same class many times a second no longer trigger re-adapting.
- On phones the button is not moved again whenever the address bar hides or shows; following a pinch zoom happens at most once per frame.
- The package ships minified scripts (`mertools-dark.min.js`, 8 KB gzipped instead of 15 KB); Joomla loads the readable source when its debug mode is on.

### 🛠 Fixed

- Texts were sometimes left unreadable after the switch when the site animates its colours itself (e.g. Gridbox hotspot pop-ups, buttons with a colour transition): colours are no longer read in the middle of such an animation.
- The toggle in the menu could take the menu link colour from before the switch (dark icon on a dark header).

## 0.0.11 (Beta) — 2026-10-07

### 🌙 Dark mode

- **Bright buttons** (e.g. orange “Get the offer”) are adapted now too. New option *Bright buttons in dark mode*: **Outline** (default) — the dark background of the palette with a ring in the brand colour, like the other adapted buttons; **Softer** — the brand colour toned down; **Unchanged**. Only buttons with a label: small badges, round icons and large coloured blocks keep their colour.
- **Toggle button**: its outline and its shadow can be switched off.
- The floating button keeps **20 px** from the accessibility button (was 10 px).

## 0.0.10 (Beta) — 2026-10-07

### 🎨 Palette dots — visitors choose the colours of dark mode

- **Sepia is a dark palette now** (dark brown paper with cream text), next to Slate, Charcoal, Midnight, Warm and Dim — not a separate light theme any more. The toggle button switches light ↔ dark again. A visitor who chose the sepia theme in 0.0.8 gets dark mode with the sepia palette.
- **Dots by the toggle button**: when the pointer is over the button (keyboard focus, or a long press on phones), dots in the colours of the palettes slide out — into the page, away from the edge the button is at. A click on a dot switches dark mode to that palette; the choice is remembered. The settings choose which palettes are offered (*Palettes to choose from*); the intensity applies to all of them. The dots can be switched off.

## 0.0.9 (Beta) — 2026-10-07

### 🌙 Toggle button positions

- **Floating on the left** too: *bottom left corner*, *above the accessibility button* or *next to the accessibility button* (e.g. the accessibility panel on the left of the page) — besides the bottom right corner and the menu.
- The distance of a floating button from the side and from the bottom is set in pixels.
- The accessibility button is found by a CSS selector (default `._access-icon`); when it is missing or not visible, the toggle floats in the bottom left corner — and in that corner it never covers the accessibility button, it moves above it.

## 0.0.8 (Beta) — 2026-10-07

### 📖 Sepia theme (new)

- A third, warm paper-like theme for comfortable reading (option *Sepia theme*, on by default). The toggle button switches **light → dark → sepia**, its icon showing the next theme (moon, open book, sun). Sepia can also be the default for new visitors.
- The site colours are adapted to it the same way as in dark mode: white backgrounds take the paper tone, neutral grey or black text the warm brown one; brand colours stay.

### 🎚️ Intensity with a live preview (new)

- A slider *Intensity* (0–100) makes the dark theme softer (lighter greys) or deeper (never pure black); 50 is the palette as designed.
- A **live preview** in the settings shows a small page in the chosen palette, intensity, custom colours and accent as they are changed, before saving — with tabs for dark, sepia and light.

### 🌙 Dark mode

- **Better Search** live results and results page are adapted now: their colours are written with `color-mix()`, which the browser reports as `color(srgb …)` — every CSS colour notation is read now.
- **Breadcrumbs**: the triangles between the items (borders of `::before` / `::after` in the colour of the item) take the same dark colour as the items; thin light borders take the theme's border colour.
- **Text on photos and videos** (hero sections with a parallax image or a video background) keeps its colour — the colours behind it cannot be measured. Text that dark mode itself turned dark there (a Gridbox background variable used as text colour) gets the light text colour.
- Fix: the colour fixes are switched on before they are measured, so text is checked against the already darkened backgrounds (some text could stay dark on a dark background).

- **Gradient backgrounds** are adapted too: the light colours of a gradient (e.g. a footer fading from white to grey) are darkened like plain backgrounds, vivid brand colours in it stay.
- **Backgrounds that appear later**: Gridbox shows some section backgrounds only when the section scrolls into view (lazy loading) and gives the header a background when it becomes sticky. An element whose classes change is now adapted again together with its content — and when it returns to its previous state, so does its colour.

## 0.0.7 (Beta) — 2026-10-07

### 🌙 Dark mode

- **Logo for dark mode** (new): choose a version of the logo for the dark background (e.g. with light lettering) in the media manager; it replaces the site logo in dark mode from the first paint, also with Gridbox's lazy loading. By default the Gridbox Logo element in the header; more logos can be added with a CSS selector.
- **Page cache really emptied**: since Joomla 4 the site keeps its page cache in `administrator/cache` (or the configured cache path); 0.0.6 emptied the wrong folder, so a site with *System - Page Cache* still served the previous pages after an update. Installing, updating and saving the settings now empty the right one.
- **Colours checked again when late styles arrive**: a stylesheet loaded after the page (or a lazy section) no longer leaves a light section unadapted — everything is checked again at once, without flicker.
- **Text written by CSS** (`content: "…"` on `::before` / `::after`, e.g. the message of a cookie banner) is adapted too.

## 0.0.6 (Beta) — 2026-10-07

### 🌙 Dark mode

- **Button size in pixels**: the size of the toggle button is now typed in px (24–96, default 44) instead of chosen from a list; the icon is about half of it. Sites that had *small*, *medium* or *large* get 36, 44 or 52 px.
- **Changes visible at once**: installing or updating MerTools and saving its settings now empty Joomla's page cache (*System - Page Cache*). Until now a site with the page cache on kept serving pages with the previous script and settings, so the dark mode looked unchanged after an update.

### 🐞 Fixes

- Installing or updating no longer shows the warning *JInstaller::Install: File does not exist […]/media/css* — the package declared an empty `media/css` folder (the styles are added inline), and Joomla does not unpack empty folders. The installation itself was not affected.

## 0.0.5 (Beta) — 2026-10-07

### 🌙 Dark mode — readable on every Gridbox site

- **Colours adapted to the site** (new option *Adapt the site colours*, on by default). Gridbox writes many colours straight into the styles of sections and elements — text, links, headings, the header and accordion backgrounds — so the dark palette alone did not reach them: dark text stayed on the dark background and a white header kept its light menu text. In dark mode light backgrounds are now darkened and text that is too dark for its background is lightened just enough to be easy to read (4.5:1), keeping its colour tone. Readable brand colours stay as they are, texts on vivid buttons keep the site's design, and content loaded later (tabs, search results) is adapted too. The light theme is not changed at all.
- **Bigger, clearer toggle button**: three sizes (small 36 px, medium 44 px — default, large 52 px), a stronger icon, and in the menu it takes the colour of the menu links.
- **Always visible**: on phones, where the menu is folded behind the hamburger, the button moves next to the hamburger; when that is not possible it floats in the corner. The floating button now stays in the visible part of the screen also on pages that are wider than the phone screen (it used to end up outside it).
- The position options are now named after what they do: *At the end of the menu*, *At the start of the menu*, *Floating button*.

## 0.0.4 (Beta) — 2026-10-07

### 🌍 Languages

- The settings are in **English (default) and Polish** again. German, French, Czech and Dutch, added in 0.0.3, are removed; their files are removed on update, and those administrators see English.

## 0.0.3 (Beta) — 2026-10-07

### 🧪 Beta

- MerTools is marked as a **beta version** in the extension list, the plugin settings, the package description and on every release.

### 🌍 Languages

- The settings are now in **English (default), German, Polish, French, Czech and Dutch** and follow the language of the Joomla administrator; any other language shows English, also text by text where a translation lacks one.

## 0.0.2 (Beta) — 2026-10-06

### 🌙 Dark mode

- **New tool *Dark mode*** (tab *Dark mode*): an elegant dark theme for the whole front-end, with a **toggle button in the header**. It is built from Gridbox's own colour variables, so the site adapts cleanly — nothing is inverted, brand colours and images stay intact. The palettes are soft dark greys and blues, **never a harsh pure black**, so they are easy on the eyes.
- **Palettes:** *Slate* (elegant blue-grey, default), *Charcoal* (neutral grey), *Midnight* (deep blue), *Warm* (soft brown), *Dim* (low contrast), and *Custom* — set every colour yourself (background, cards, headings, text, muted text, borders, hover, shadow).
- **Accent as in Gridbox:** the site's brand accent is kept in dark mode by default, or you can set a different accent for dark mode.
- **Default for new visitors:** *Automatic* (follows the visitor's system light/dark setting), *Light* or *Dark*. The visitor's own choice is remembered and always wins. The theme is set before the first paint, so there is no flash.
- **Toggle button:** shown in the header next to the menu (or at the start/end of the header, or as a floating button that is always visible — best for mobile). The header element can be changed for other templates.
- **Options:** a smooth cross-fade when switching, and optionally calming the brightness of photos in dark mode.
- No Gridbox core file is changed.

## 0.0.1 (Beta) — 2026-10-06

First version.

### 🔗 Canonical URL (collapse duplicate slashes)

- Gridbox serves a page under any number of slashes in the address — `/oferta`, `//oferta` and `//////oferta` all open the same page with status 200. Search engines then see several addresses for one page (duplicate content) and the ranking is split.
- MerTools redirects every such address to the one clean address with single slashes (`//////oferta/mierniki` → `/oferta/mierniki`). Only the path is changed; the query string after `?` is left as it is, and the address always stays on this site.
- Settings (tab *Canonical URL*): on/off and the redirect type (301 permanent, recommended, or 302 temporary).
- Runs before routing, so it does not interfere with Gridbox's own routing. The Gridbox core files are not changed.
- If the site is behind Cloudflare (or another CDN) that merges the slashes *before* they reach the server, PHP never sees them and the redirect cannot be done in the plugin; the settings panel and the README then give a step-by-step Cloudflare Redirect Rule for that case.
