# MerTools for Gridbox

> Version 1.0.0 was the first stable release, after a full code audit (security, correctness, speed). Report problems in the [issues](https://github.com/merserwis/plg_system_mertools/issues).

A Joomla system plugin with fixes and optimisations for **Balbooa Gridbox** that cannot be done from Gridbox's own settings, for any Joomla 6 + Gridbox site. Each fix is a separate tool that can be turned on or off. **The Gridbox core files are never changed**, so Gridbox updates install cleanly.

First built for the Merserwis shop (Joomla 6, Balbooa Gridbox, PHP 8.5), in the same style as [Better Search for Gridbox](https://github.com/merserwis/plg_system_bettersearch); since 1.7.0 meant for any Joomla + Gridbox site. The figures quoted below (load times, sample sizes) come from that shop.

> **Check your site.** After installing, after updating and after turning on any tool, check on your own site that it works as it should: as a guest (in a private window), on a computer and on a phone, on several kinds of pages (home page, post, product, cart, form). Every Joomla + Gridbox site is built differently; if something does not work right, turn that tool off and [report it](https://github.com/merserwis/plg_system_mertools/issues). Some tools are on right after installing — the control panel shows which.

## The administrator (1.7.0)

Everything is under **Components → MerTools for Gridbox**, laid out like Akeeba Admin Tools:

- **Control Panel** — the tools as tiles in sections (*Speed*, *Search engines*, *Shop* — only with a Gridbox store —, *Gridbox in the administrator*, *Configuration*), each with a dot that says whether it is on; on the side the state of MerTools, shortcuts (quick setup, configuration, clear the cache, open Gridbox) and the reminder to check the site.
- **The sidebar menu** opens the tools used day to day: *Page Cache*, *Images*, *Sitemap*, *404 Pages*, *Edit History*; the cog beside each opens its settings. A tool's page starts with its *Overview* (what it did, its buttons), its settings follow in the next tabs.
- **Configuration** — what is set once and forgotten, one page with a vertical tab per tool: *Addresses (URL)*, *Site hygiene*, *Structured data*, *Blog*, *Shop*, *First view*, *Page layout*, *Tabs*, *Phone numbers*, *Dark mode*, *Lists in the administrator*, *Edit lock*, *In the editor*.
- **Settings in a file** (control panel, 1.10.0) — *Export the settings* downloads every setting of MerTools as a JSON file (without the PageSpeed key, which is the site's own), to keep a copy or to set up another site the same way; *Import the settings* takes such a file: its settings are checked as when their page is saved, the ones it does not have stay as they are, and the ones this version does not know are left out and listed. The choices of Gridbox apps refer to the apps of the site the file comes from.
- **Quick Setup** — 15 switches with the main tools, each marked *recommended* or *optional*; *Turn on the recommended* switches on the recommended ones and leaves the optional ones as they are, and only the switches you change are saved. A fresh install offers it first.

The settings are still the parameters of the plugin, so nothing changes for the site itself; opening the plugin in Joomla's plugin manager leads to the control panel (the plugin's own form, with every setting at once, opens only when the component is disabled).

| Tool | Where |
|---|---|
| Page cache, warm-up, *Clear cache* button in the top bar | *Page Cache* |
| Images without waiting, WebP, AVIF and JPEG XL copies, compressed originals, size on upload | *Images* |
| PageSpeed Insights measurements | *Speed Measurements* |
| Recommended settings of Gridbox, Joomla and the server | *Diagnostics* |
| Faster first view (page shown at once, icons, main photo, videos, popups, marketing scripts) | *Configuration → First view* |
| Sitemap, AI bots in robots.txt, llms.txt | *Sitemap* |
| 404 log, moved pages, redirects | *404 Pages* |
| Canonical URL, guard of the sorting, pages of the lists | *Configuration → Addresses (URL)* |
| Site hygiene, Content-Security-Policy | *Configuration → Site hygiene* |
| Structured data of the site | *Configuration → Structured data* |
| Blog feeds, article data, even grid of the lists of posts, import and export of a Markdown document (a post, a page, a product), many documents as products | *Configuration → Blog* |
| Product option links, discount %, price on request, product data | *Configuration → Shop* |
| Omnibus | *Omnibus* |
| Product badges (corner, colours, style, on the product page) | *Badges* |
| Tidy up old carts | *Carts* |
| Customers' data encrypted in orders and forms | *Customers' data* |
| Gridbox lists (columns, sorting, pinned pages, editing in the list, media), dashboard range of dates, dark Gridbox panel | *Configuration → Lists in the administrator* |
| Edit lock | *Configuration → Edit lock* |
| Warning before closing the editor unsaved, automatic save, SEO fields filled in | *Configuration → In the editor* |
| Edit history | *Edit History* |
| Apps protection and backups | *Gridbox Apps* |
| Indexes of Gridbox tables, “<” in introductions | *Database* |
| Post rows, no sideways shift, main menu on narrower screens, finished items out of the lists | *Configuration → Page layout* |
| Tabs on phones, link to a tab | *Configuration → Tabs* |
| Phone numbers | *Configuration → Phone numbers* |
| Dark mode | *Configuration → Dark mode* |

## Tools

Every option in the settings has a **?** beside its name with an explanation of what it does (hover, keyboard focus or click). Where a tool below names a tab, see the table above for where it is since 1.7.0.

### 🔗 Canonical URL — collapse duplicate slashes

Gridbox serves a page under any number of slashes in the address:

```
/oferta
//oferta
//////oferta
/oferta/mierniki////mierniki-instalacji-elektrycznych
```

All of these return the same page with **status 200**, so search engines see several addresses for one page (**duplicate content**) and the link equity is split across them.

MerTools redirects every such address to the one clean address with single slashes, e.g. `//////oferta/mierniki` → `/oferta/mierniki`, with a **301** (permanent, recommended) or **302** (temporary) redirect.

- Only the **path** is normalized; the query string after `?` is left exactly as it is (a `//` there can be a real value, e.g. `?return=https://…`).
- Percent-encoded slashes (`%2F`) are part of a segment value and are not touched.
- The address always stays on the same host, so this can never redirect off-site.
- Runs in `onAfterInitialise`, before routing, so Gridbox's own routing is untouched.

**Settings:** tab *Canonical URL* — on/off and the redirect type.

#### If it still opens with duplicate slashes and does not redirect (Cloudflare / CDN)

If the addresses keep opening with duplicate slashes (status 200, no redirect) even with the tool on, the site is behind **Cloudflare** (or another CDN/proxy) that **cleans the address before it reaches the server** — it merges the extra slashes itself, so this plugin never sees them and cannot redirect them. The redirect then has to be set at Cloudflare, the only place that still knows the original address. It is a one-time setup and needs no paid plan (no regular expressions are used):

1. Log in to `dash.cloudflare.com` and choose the domain.
2. Open **Rules → Redirect Rules** and click **Create rule**.
3. Rule name, e.g. *Collapse duplicate slashes*.
4. Under **When incoming requests match**, switch to **Edit expression** and paste:
   ```
   (raw.http.request.uri ne http.request.uri and (http.request.method eq "GET" or http.request.method eq "HEAD"))
   ```
5. Under **Then**, set **Type = Dynamic** and the **URL expression**:
   ```
   concat("https://", http.host, http.request.uri)
   ```
6. **Status code 301**, **Preserve query string = off**.
7. Click **Deploy**.
8. If it still does not redirect, open **Rules → Settings → URL Normalization** and turn on *Normalize incoming URLs*.

Test by opening `https://your-site/////oferta` — it should return a **301** to the single-slash address. Leave this plugin's tool on as well: it still handles any request that reaches the server directly (not through the CDN).

How it works: `raw.http.request.uri` is the original address the visitor sent; `http.request.uri` is the address after Cloudflare's normalization (single slashes). When they differ, the rule sends a 301 to the clean one. A clean address has nothing to normalize, so the two are equal and no redirect loop happens.


### 🔢 Pages of the lists (?page=N)

Gridbox gives every page of a list of products or posts (a category, a blog, a tag: `?page=2`, `?page=3`…) the canonical of the first page and the same title and description, so search engines take them for copies of page 1 and the products further down are found only through the sitemap (on merserwis.pl `/oferta/akcesoria` has 144 pages). A page past the last one (`?page=999`) answered 200 with an empty list and links up to page 1000, and `?page=0` or `?page=abc` repeated page 1. With *Pages of the lists* on (tab *Canonical URL*, off by default): page 2 and further get their own canonical (`…?page=2`) and “– page 2” in the title and the description, a page whose list came out empty answers **404** with noindex, and a page number that is not one (0, 1, 01, abc) is redirected (301) to the list without it, the other parameters kept.

### 🛡 Gridbox lists — guard of the sorting (security)

Gridbox puts the sorting of a list from the address (`?sort-by=…`) into the `ORDER BY` of its database query without checking it, and its editor's task that lists posts (`editor.getBlogPosts`, which takes an order too) checks no rights — on Gridbox 2.20.4 an address with another value gave an error page and could reach the database. With *Guard the sorting of the lists* (**on by default**), a sorting other than the ones Gridbox offers (default, price low/high, newest, highest rated, most reviewed, most popular) is taken out of the address with a 301 (other requests: 400) before Gridbox runs, and that task needs the right to edit in Gridbox (403). Comments and reviews sort by a fixed list of their own and are not touched; nothing changes for visitors.
### 🗂 Page layout — finished items out of the lists

Cards of Gridbox lists (recent posts, a blog, a category, products) whose title has a word of your list in it (e.g. `[ZAKOŃCZONE]` of a promotion that is over) are left out of the home page or of all the lists, while the page itself stays open, in the sitemap and in a search.

### 🗺 Structured data of the site (off by default)

The organization (address, hours, NIP/KRS, contact points, accreditations), the WebSite with the search box, the BreadcrumbList of every page (with the page itself last) and the Service of the pages of a service, as JSON-LD. A skeleton to fill in yourself: every field is empty and an empty field is left out of the data.

### 🧼 Site hygiene — the small things audits find

Campaign tags (`?srsltid=`, `?utm_*`…) out of `og:url` (the page cache kept them for everybody), `Secure` and `SameSite=Lax` on the cookies, no obsolete `X-XSS-Protection`, the language code `pl` instead of `pl-pl`, and an optional Content-Security-Policy (report only or enforced; the default policy cannot break a page).

### 🛒 Shop — links to a product option

A link to a chosen product option or set (Gridbox adds it to the address, e.g. `?Zestawy+Metrel+MI+3155=…`) opens the product with that option selected, with its price, SKU and images, so a customer can be sent a link to a specific set. Without it, Gridbox opened such links with nothing selected whenever the option group name had a space, a dot or a square bracket, because PHP renames those parameters, or when the option name had a symbol written as HTML code (e.g. a red dot `&#128308;`), because Joomla's input filter decodes it. Server side, Gridbox pages only, nothing in the Gridbox files is changed. Works with every kind of Gridbox option (drop-down list, tags, colours, images, radio buttons) and with several option groups in one product. On by default, tab *Shop*.

### 🏷 Shop — discount % in the product editor

Gridbox works out the discount badge from the regular and the sale price, but the sale price itself has to be calculated by hand. MerTools adds **Discount %** under *Sale price* in the Gridbox editor of a product (a small line inside the field, Gridbox's layout unchanged; a long currency such as “zł netto” is also shown on one line): typing e.g. `10` sets the sale price to the regular price − 10 % (rounded to the store's decimals) and the sale price of **every version/set from its own price**; `0` or an empty field removes the sale price. A sale price typed by hand shows its discount in the field; once a percentage was typed, a changed regular price recomputes the sale price. Gridbox saves only the prices, as always. In the Gridbox lists, `10%` typed as the sale price does the same for the product. On by default, tab *Shop*.

### 👁 Folding the fields in the editor

An eye right of the name of every field in the Gridbox editor of a product (or a post) hides the field, so the form shows only the fields in use. Gridbox's *Show hidden elements* (the crossed-out eye in the editor's left bar) shows the hidden fields again, greyed and folded down to their names; the eye of a field shows it for good (1.20.2; before, a folded field always stayed in the form as its name). The user's account remembers which fields are folded, so every other product of the app opens with the same ones folded, in any browser and on any computer (the folds a browser kept before 1.11 are taken over by the account the first time). A required field Gridbox finds empty on saving is shown even when folded; nothing is saved with the page. On by default, tab *Shop*.

### 💬 Shop — price on request

A product without a price (0 or empty in Gridbox) shows a text such as **“On request”** where its price would be — on the product page and in the product lists and sliders (Gridbox leaves the place empty). A product without a price of its own whose **models (a Gridbox option list) have prices** shows **“Choose a model from the list”** instead, until a model is chosen; then the price of that model is shown, or “On request” when that model has no price either. On the product page the script reads the models and the chosen one from Gridbox's own data; in the lists, which carry no models, the server marks those products (one query for the products of the page). The texts use Gridbox's price classes, so they look like the prices of that element, in a size of their own (18 px by default, `0` = the price size). Only lists and sliders that show prices get them: one whose prices are switched off in its Gridbox settings has an empty price for every product and stays as it is. Lists loaded later (filters, more products, search) and a model chosen on the product page are followed too. A “lowest price of the last 30 days” line of an Omnibus plugin that says 0,00 is hidden. The texts and the size are set on tab *Shop*; off by default. It replaces a separate script for the same task, which is taken off the pages (`plugins/system/omnibus/assets/scprice.js`).

### 🔎 Shop — product data for search engines (JSON-LD)

Gridbox fills the Product data Google reads from a schema template, and on merserwis.pl that went wrong on most product pages: a product without a price said `"price": "0"` and “in stock” (42% of a sample), the default template called every product *used* and gave it an empty description (73%), a brand from a link field came out as `index.php?option=com_gridbox&…`, and a line break or a quotation mark in an introduction broke the whole block, which Google then drops. With *Product data for search engines* on (tab *Shop*, off by default), MerTools makes the block of a product page from the product itself with `json_encode`, in place of Gridbox's:

- no offer for a product without a price (price on request), a price range (`AggregateOffer`) when only its versions have prices, the sale price when there is one — as Gridbox shows it;
- a new product (`NewCondition`), the VAT status of the store's prices (`priceSpecification`, from *Gridbox → Store → Tax*);
- the introduction, or the meta description, as the description; the brand from the product's field named *Producer*/*Brand* (the name, not the link); every picture of the product's gallery; `mpn` from the SKU (setting: the whole SKU or the part after its last `/`);
- the availability from a field of the product (setting *Availability from the field*, e.g. *Delivery time* filled by an import) by rules `text = Value` (`Brak na magazynie = BackOrder`, `W magazynie = InStock`…), and a value for the products no rule matches (Gridbox's “in stock”, or e.g. *Back order* when the goods are mostly ordered after a sale);
- keys of Gridbox's block that MerTools does not make (`gtin`, `aggregateRating`…) are kept; other blocks (FAQ) are not touched.

On a copy of merserwis.pl, 61 product pages had one valid Product block each, no price 0, brand, description and mpn on all of them.

### 🏷 Shop — Omnibus: lowest price before a reduction

The lowest price of the 30 days before a price reduction, shown next to the reduced price as the law asks for it (EU Omnibus directive; in Poland art. 4 of the act on informing about the prices of goods and services) — no separate Omnibus plugin needed.

- **Price history.** Gridbox keeps none, so MerTools keeps the regular and sale prices of every product and every version with the time of each change (tables `#__mertools_omnibus` and `#__mertools_omnibus_log`, kept two years and left in place when MerTools is uninstalled). Changes are picked up after anything sent to Gridbox by a logged-in user, once an hour (imports, changes made past Gridbox) and when the settings are saved.
- **The reference price.** When a price goes down to a sale price, the lowest price that applied in the 30 days before that moment is worked out — the price in force when the 30 days began and every price after it, an earlier sale price of those days included; a product offered for less than 30 days: since it is offered. It is kept for as long as the sale lasts. A further reduction takes the 30 days before itself; a sale price raised or a regular price changed during the sale keep it; the end of the sale clears it.
- **Shown** on the product page under the price, for the version chosen, only while it is on sale (no checking on a timer), and — setting *Also in the lists*, on by default — in small letters under the sale price in the lists and sliders that show prices. The text is set on tab *Shop* (`{price}` = the lowest price in the store's format).
- **Moving from a separate Omnibus plugin.** At the start, every sale running then takes that plugin's reference price when it belongs to the same sale (same regular and sale price; never above the regular price), else the regular price; new products on sale from their first day: their own price. The panel on tab *Shop* lists every product and version on sale with the price shown and where it came from. The plugin's lines and its script (`plugins/system/omnibus/assets/scr_omnibus.js`) are taken off the pages and the line keeps the look of its stylesheet; what it did for category pages is done by Better Categories for Gridbox 1.7.0 (below). With both, the plugin can be removed.
- **Gridbox's own sales** (*Gridbox → Discounts*: a percentage or an amount off every product, the products of chosen categories or chosen products and versions, with or without dates) are reductions like any other. A product or version without a sale price of its own gets the price such a sale makes of it in the history, the way Gridbox works it out (the first sale that is for it, guests' access levels), so the line shows the lowest price of the 30 days before the sale started. The prices are compared again the moment a sale starts or ends (at the first visit after it), not only once an hour. The Omnibus panel lists every Gridbox sale with its state and whether the line follows it: a cart discount (an amount off the order above a total) lowers no product price, and a sale for some users only (an access level other than the guests') is not what guests see — both are marked there.

A visitor who views prices in another currency (currency switcher, currency of the language) sees the line in that currency: the history is kept in the store's default currency and its lowest price is converted as Gridbox converts the prices shown (the rate of the currency list, or the rate Gridbox fetched with its automatic rates on, rounded to the currency's decimals). A currency without a rate gets no line. Off by default, tab *Shop*.


### 🏷 Shop — product badges: corner, colours, style, also on the product page (1.13.0)

Gridbox's product badges (Sale, New, Discontinued, Out of stock…, set at the product in Gridbox) in a look chosen on page *Badges* (off by default):

- **On the picture of the product page**, where Gridbox shows none: over the product's slideshow (not on its thumbnails) or on the first picture of its gallery, kept when a variation swaps the pictures. Worked out as on Gridbox's tiles: the sale badge as "- n%" from the price and the sale price; a product without variations and without stock gets only *Out of stock*.
- **Corner** of the picture (top left as Gridbox, top right, bottom left, bottom right) and the distance from the edges; on tiles with the wishlist heart, badges in the top right corner go below it.
- **Colours**: Gridbox's colour of each badge (the text dark or light, whichever reads better), or monochrome — all dark, all light, all in one colour chosen.
- **Style**: *Gridbox* (as before), *Pill*, *Soft*, *Outline*, *Glass*, *Dot*, *Label* (capitals), *Tag*, *Gradient*; three sizes; one under another or side by side.
- **In the lists** (on by default): the same look on the tiles of categories, search, the wishlist and product sliders; off, only the badges of the product page.
- **Store discounts in the sale percentage** (on by default, 1.13.3; works also with the badges above off): Gridbox works out the sale badge only from the product's own sale price, so a product lowered by a discount of the store (Gridbox → Discounts) shows "- 0%" beside its lowered price. MerTools shows the percentage of the price the customer sees, on the tiles (a product with variations: its default variation) and on the product page, where it follows the variation chosen; a discount of an amount as a percentage, a discount for other access levels not for a guest, a product with a sale price of its own as before.

The settings sit beside a preview on a product picture of the site with its own badges, which follows the form as it is changed: a card for every style (a click chooses it) and the corners of the picture to click.
### 🗂 Page layout — category pages: now in Better Categories

Since 1.4.0 the category descriptions (where the category layout holds the placeholder “Category Description”) and the click on a whole row of Gridbox's Categories element are done by **Better Categories for Gridbox 1.7.0**, with more settings (place of the description, only its beginning with a “Read more” button). Better Categories switches both on at its update when *Category pages* was on here.

### 🔎 Blog — article data for search engines (JSON-LD)

Gridbox writes the publishing date of a post's schema in words of the site's language (`12 czerwiec 2020`), which no search engine reads as a date — on merserwis.pl all 196 articles of the SEO audit — puts the values in unescaped, and a schema copied by hand into a post can be broken (two posts had a whole `<script>` pasted into `@id`, or a missing quotation mark). With *Article data for search engines* on (tab *Blog feeds*, off by default), MerTools makes the BlogPosting block of every post of a blog app from the post itself, in place of the one of its schema field or Gridbox's template:

- the dates in ISO 8601 with the time zone (`2020-06-12T09:30:00+02:00`), and `dateModified` when MerTools knows the last change of the content (the dates of the sitemap, else the edit history) — never a date it does not know;
- the post's Gridbox authors as people, else the organization; the publisher with the `@id` of the organization of the home page (`/#organization`), its name (setting, the site name by default) and logo (setting, else the one of the post's block);
- the language, the introduction (or meta description) as the description, the intro image; other keys of the post's block are kept, other blocks (FAQ) are not touched.

On a copy of merserwis.pl, 344 posts had one valid BlogPosting each, the two broken ones included.

### 🧱 Blog — an even grid of the lists of posts

Gridbox's masonry gives every card of a list of posts the height of its own content, so a post with no image, a shorter title or a shorter intro lifts everything below it. With the switch **Even grid of the lists of posts** (*Configuration → Blog*, off by default) every row is as high as its highest post and the cards of a row start and end on the same lines; the columns, gaps and look of a card stay Gridbox's.

### 📝 Blog — importing a Markdown document into a post

The button **MD** next to the *Advanced Editor* switch in the editor of a blog post asks for a Markdown file (`.md`) and puts it into the post divided into the modules Gridbox has: a **Headline** for every heading (its level is the tag of the module) and a **Text** for everything between two headings, with the Markdown made into formatting — bold, italics, strike-through, code, links, images, lists, quotes, code blocks, tables and rules. No module is an `h1`: Gridbox shows the title of the post as the `h1` of the page, so a `# heading` that is the title is left out and any other one becomes `h2`.

Lines at the top of the document fill the fields of the post — the way an article written for the site begins:

```
**Tytuł:** Szukasz, filtrujesz, zamawiasz. Co zmieniło się na merserwis.pl
**Adres (slug):** nowosci-na-stronie-wyszukiwarka-filtry-szybkosc
**Opis meta (do 155 znaków):** Nowa wyszukiwarka z podpowiedziami…

---
```

*Tytuł / Title* → Title, *Adres / URL / Slug / Alias* → Alias (an address gives its last part), *Opis meta / Wstęp / Description / Intro* → Intro text, *Słowa kluczowe / Keywords* → Meta keywords; the same keys work in a front matter. Without them the `# heading` the document begins with is the title. A new post — nothing in it but Gridbox's *click here and start typing* — takes them in place of the title and alias of the *New Page* window, and that empty text is removed; a post with content gets them only in its empty fields. The modules go to the end of the post, *Undo* takes them back in one step and nothing is saved before *Save*. HTML in the document is shown as text, never added to the page.

### 📝 Pages and products — importing a Markdown document (1.19.0)

The same import works in every Gridbox editor, not only in a blog post: a **document icon** in the editor's left bar, with the icons that add content (*Library* follows it). The same switch turns it on and off (*Configuration → Blog*).

- **A page**: a new, empty page takes the document where its *click here and start typing* is; a page with content gets it in a new section of one column at its end. The `# heading` of the document stays a **Headline h1** — nothing else shows the title of a page — or `h2` when the page has an `h1` already.
- **A product, or an item of any app with fields**: the document also fills the fields of the item's form, found by their labels — the labels of that app, in any language, so it works with any set of fields.

A line `Label: value` at the top of the document (also right under its `# heading`, also a single one) fills the field of that label; a heading named as a field fills it with everything under it — sub-headings, lists and tables too — up to the next heading of its level or the next field's heading. A field written as `# Cechy i funkcje` keeps the `## headings` under it as its own `h2`; under `## Field` its sub-headings are `###`:

```
# Sonel MI-3155 EurotestXD

SKU: WMPLMI3155
Cena: 6 950,00 zł
Producent: [Sonel](/sonel)

## Dane techniczne

| Pomiar | Zakres |
|---|---|
| Rezystancja izolacji | 0,12 kΩ … 10 GΩ |

## Opis

Everything under a heading that is no field goes into the content of the item's page.
```

- The store's own fields of a product are also found by their common names: *SKU / Kod / Kod produktu / Symbol / Indeks / Numer katalogowy / MPN* → SKU, *Cena / Price* → Price, *Cena promocyjna / Sale price* → Sale price, *Stan / Stan magazynowy / Stock* → Stock, *Minimalna ilość / Min. qty* → Minimum quantity.
- Fields filled: text, number, price, date, text area (with CKEditor or JCE), URL and button (the address and text of a link: `[Sonel](/sonel)`, or the first link of a section), select and radio (by the name of an option), checkbox (several options separated by commas), file (1.20.1; a path on the site, such as `/images/karty/x.pdf` or its full address, of a type the field accepts; the file itself is not checked or uploaded).
- Tables are plain `<table>` elements, styled by the theme.
- A line with only a picture's path in brackets, `[/images/produkt/a.jpg]`, becomes that picture, centred, its file name in words as the alternative text (1.20.2).
- Amounts are read exactly — `6 950,00 zł` is 6950.00, `0.125` stays 0.125. One that can be read two ways (`6.950`) or has other figures around it (`100 zł + 23% VAT`) is not filled in, and the notice names the field.
- When fields have content already, the editor asks before replacing it; *Cancel* fills only the empty ones. A new link text without an address does not keep the address of the old one.
- What fits no field goes into the content of the item's page, and the notice says how much.
- Nothing in a document can become HTML: Gridbox writes fields into the page and its editor as they are, so `< > "` go into a field as `‹ › ”`, and an address goes in only when it leads to the web, an e-mail, a phone or the site itself (no `javascript:`, also not written with character references).

Nothing is saved before *Save*. *Undo* takes back, in one step, what the import added to the content of the page; the fields of the form are not in Gridbox's history, so after an import that filled fields a bar at the bottom of the editor names them, with the button **Restore the fields** (1.19.3): it puts back what they held before the import. A field changed by hand since the import is left as it is, and the notice names it. The bar stays until it is closed (×) or the next import.

**Export** (1.20.0): the download icon under the import icon (in a post a second **MD** button) saves the page as a `.md` file in the same form: the title, alias, intro and keywords and the item's fields as `**Label:** value` lines, the headlines, texts and images of the page, and each field with a text editor as a section named after it. Importing that file into another item gives the same fields and content. Modules Markdown has no form for (buttons, galleries, films) are left out and counted in the notice.

**Many documents as products** (1.20.0): in a store's list of products, Gridbox's *Import/Export CSV* dialog has a second choice under its CSV file: *choose Markdown documents (.md)*, one per product. Each is read as above (label lines, `Kategoria:`, sections named after fields); a category for documents without one and a text field for what belongs to no field can be chosen, and a report lists each file with its fields before anything is saved. The documents become one CSV file in Gridbox's own format, and Gridbox's dialog checks and imports it as its own: new products, unpublished unless *Publish at once* is ticked, with Gridbox's backup when asked.

### 📰 Blog feeds — RSS and Atom

Gridbox has no feeds. MerTools gives every Gridbox blog an **RSS 2.0** and an **Atom 1.0** feed of its newest posts, for feed readers, RSS-to-email newsletters and aggregators: the address of a blog page with Joomla's usual feed parameters.

```
/blog?format=feed&type=rss
/blog?format=feed&type=atom
/blog/poradniki?format=feed&type=rss      ← a category and its subcategories
```

- **What is in it:** only what a guest sees — published, public, already started and not ended posts, not in the trash; on a multilingual site those of the page's language. Newest first, each with its title, address, the introduction (or the meta description), the intro image (optionally also as the item's attachment: RSS `enclosure` / `media:content`, Atom enclosure link), the date, the authors and the category, and under the text a button-like link **“Read the full article →”** to the post. A category page gives the posts of that category and its subcategories, a tag or author page the posts of that tag or author.
- **Found by readers:** the blog pages and their posts get `<link rel="alternate" type="application/rss+xml">` (and Atom) in the head — a category, tag or author page its own feed and the blog's; or every page the feeds of all blogs; or none.
- **Light:** the feed is sent before Gridbox runs (Gridbox's own answer to `format=feed` would be an error page). An `ETag` and `Cache-Control` let readers and Cloudflare keep it; a reader asking again gets **304 Not Modified** while nothing changed. Dates are given in UTC (Gridbox keeps them in the site's time zone).
- A blog without a feed (not chosen, unpublished, not public) and a format not offered answer **404**; with the tool off, nothing changes.

**Settings:** tab *Blog feeds (RSS / Atom)* — on/off (off by default), the formats (both, RSS or Atom only), which Gridbox apps have a feed (none chosen: every blog; a portfolio or the shop can be chosen too), the number of posts (20), the text of a post (introduction, meta description, or title only), the intro image and whether it is also an attachment (off), the link to the full article and its text, the links in the head (blog pages, every page, none) and the refresh time in minutes (60). The panel *Feed addresses* lists every blog with a feed and its addresses.

### 🛒 Shop — checkout page fixes (1.15.0)

Two things of Gridbox's checkout page its settings cannot change. A store whose currency is "zł netto" (prices without tax) showed every amount with it, the total with tax too ("5 897,85 zł netto" next to *Total (gross)*): the total, *Paying now* and *Left to pay* now say "zł brutto", the amounts of tax "zł", the net rows keep "zł netto" (only a currency with the word "netto" is changed). The drop-down fields of the checkout form, whose text Gridbox puts right on the frame, get the same inner space as its text fields, their height and their width. Setting *Checkout page fixes* (tab *Shop*, on by default).

### 🧭 Shop — conditional logic of the checkout fields (1.16.0)

The fields of the checkout form show or hide depending on other fields, as in Balbooa Forms (e.g. *Address* and *Delivery* only for the topic *Order*). The rules are made in the Gridbox editor of the checkout page: the settings of the checkout form element, group **Conditional logic** under its fields. A rule has conditions (a field: filled, not filled, equal, not equal, greater than, less than, contains, does not contain a value) and actions (show or hide a field), and works when all its conditions are met. A field with *Show* is hidden until one of its rules works; a field with *Hide* hides while one works. A hidden field is not required, counts as not filled for other rules and goes into the order empty. The rules are saved with the page. Setting *Conditional logic of the checkout fields* (tab *Shop*, on by default).

### 🧹 Shop — tidy up old carts

Gridbox never removes a cart, so its cart tables only grow. **Clean and optimise** (tab *Shop*) removes the carts nobody can open any more — empty carts at once, carts with products unused for N days (default 30, at least 8, since Gridbox's cart cookie lives 7 days) — and rebuilds the tables so the database shrinks; **Check** shows what would go. Orders and their data, carts with attached files and carts in use are never touched. Can also run automatically once a day or above a cart limit (default: by hand only).

### 🔐 Customers' data — encrypted in orders and forms (2.1.0)

Off until you set a password on the page **Customers' data**. From then on what customers gave in Gridbox's orders and in Balbooa Forms' submissions is kept encrypted in the table `#__mertools_vault`, and the tables of Gridbox and Forms hold a mask: the first letters of a first name and surname and `*****` (`J***** K*****`), `*****` for everything else. Order numbers, dates, amounts, products, statuses and countries stay readable, so the lists, statistics and Gridbox's own exports work, only without the customers.

- **The password** has at least 20 characters, is not stored and must differ from the password of every administrator account. The site keeps only a public key, with which it can encrypt but not read. The **recovery key**, shown once, opens the data when the password is forgotten: print it and keep it away from the server. Without both the data is lost for good.
- **When:** a submission as soon as it is sent, its files after 10 minutes at the earliest (the e-mails of Forms need them); an order after the status completed, refunded or cancelled (the panel lists the shop's statuses that count), at the latest after the days of the setting *Encrypt orders after* (30, from 1 to 365), but not before the day of its booking; with it the files the customer added to a product. The rounds run every 15 minutes with the visits of the site; **Encrypt now** runs one at once.
- **Reading:** tick rows in the list of orders or submissions and choose **Show customers' data**, or **Export customers' data** for a ZIP encrypted with AES-256 with a password of its own (Windows needs 7-Zip to open it). The password is asked for each time; five wrong ones shut the data for 15 minutes. Each opening, export and wrong password goes to Joomla's User Actions Log.
- **Decrypting everything** keeps the key until every item is back: when an order is being saved at that moment or a folder of attachments cannot be read, the panel says how many items are left and it is tried again. A backup must hold the database and the files of the same moment.
- **Deleted:** what Gridbox remembers of a customer for the next order (except of customers with a subscription, whose renewals are made from it), exports left in the temporary folder, and the encrypted data of an order or submission once that is deleted.
- **After an order is encrypted** Gridbox no longer finds it by name or e-mail, the customer sees the mask in it too, and an e-mail about a new status has no address to go to. The same goes for Gridbox's delayed e-mails set to more days than that.
- **Not covered:** orders still being handled, what a customer typed into a product's own text option, Joomla's user accounts, the IP addresses of submissions, e-mails already sent, other services the shop or forms send data to, and backups made earlier. Someone who can change the site's code can still read what customers send from then on.
- **Off again:** *Decrypt everything and turn off* puts all data back in the clear for good. Choose it before you uninstall MerTools. The table stays after an uninstall, so nothing is lost if you forget.

### 📋 Gridbox lists — your own columns and prices edited in the list

**Columns:** the button **Columns** above the lists of products, posts and pages in the Gridbox panel shows, hides and orders Gridbox's columns (the tick box and the title always stay) and adds others: sale price, minimum quantity, **product badges** and **versions/sets** (yes/no) for products, the **tags** of posts and products, publishing date and end, and the fields of the app — e.g. *Producent* with the names of its options (fields without a name and those listed in *Hidden app fields* are not offered). Each user arranges each list for themselves; the choice is kept on the server (Joomla user profile), **As in Gridbox** brings Gridbox's columns back. The page is rearranged on the server, so the list does not flicker, and Gridbox's own functions (selection, context menu, featured, sorting, drag-ordering) work as before.

**Sorting by the added columns:** a click on the head of an added column — a field of the app, sale price, tags, publishing dates, badges, minimum quantity, versions/sets, author — sorts the **whole list** by it (not only the rows of the page shown; the pages of the list follow), a second click the other way; ▲/▼ shows the column and the direction, rows with nothing in that column come last. A choice field sorts by the names of its options (ticked boxes by the first one), a link by its label (or its address when it has none), a number as a number. A click on one of Gridbox's own columns brings Gridbox's sorting back; a list in Gridbox's order dragged by hand leaves it when an added column is clicked, and turning that order on again ends the sorting.

**Pinned pages:** a pin before the title of a page, post or product (shown when the row is pointed at) keeps it **at the top of its list**, above the list's sorting — on the first page of the list and in its folder; a second click unpins it. Each user pins for themselves, per list (kept in the Joomla user profile). Setting *Pin pages to the top* (on by default).

**Editing in the list:** a click on a product's **price, sale price, stock or SKU** turns the cell into a field (a click on its **badges** opens the list of the store's badges to tick) — Enter (or leaving it) saves, Esc cancels. Amounts may be typed as `1234,50`, `1 234,50` or `1234.5`; an empty sale price removes the sale. The change is checked on the server, noted in the edit history and the kept pages are emptied. A product open in the Gridbox editor cannot be changed in the list (the editor's next save would put the old value back), and a product with options shows ⓘ — the list changes its base price, the prices of the options stay in the editor. For users who may edit in Gridbox; both can be switched off on the tab *Gridbox lists*.

**Author:** Gridbox's column *Author* of the blog lists shows only Gridbox's own authors, as avatars; MerTools adds the Joomla user who created the page (from the edit history; for pages older than the history the first person who changed it, in grey). The lists without that column (products, pages) can add it with **Columns**.

**Gridbox's dashboard keeps its range of dates** (1.13.1): its sales statistics open in the range last chosen (*Week*, *Month*, *Year*, *Custom* with its dates) instead of always *Day*, kept in the browser. Setting *Dashboard keeps its range of dates* (on by default).

**The status of many orders at once** (1.15.0): Gridbox's list of orders gets a **Change status** button in its toolbar. The orders ticked get the status and comment chosen once in Gridbox's own window, each exactly as when changed on its own in Gridbox (a line in its status history, the customer's e-mail, stock and promo codes on a refund), one after another; the list shows the new status, an order whose change was not confirmed is named and stays ticked; leaving the page while they are being changed asks first. With **Mark as read** (1.17.0, ticked by default) the unread orders among them are also marked read, as when opened — their grey rows and the count of new orders in the menu go; with it ticked the window works also without a status, marking them only. With **Send the customer an e-mail** unticked (1.17.0) the status changes without any of Gridbox's e-mails, also its delayed ones. More buttons (1.17.0): **Select unread** ticks the grey rows of the page, **Mark as unread** makes the orders ticked unread again, counted in the menu, **Mark all as read** reads every new order of every page (asked first), **Download PDF** gives Gridbox's own PDF of each order ticked, in one ZIP for more than one. For users who may edit in Gridbox. Setting *Orders: actions on many at once* (on by default).

**Settings kept per device marked in the editor** (1.17.0): a small mark of devices beside the name of each setting of an element that Gridbox keeps for each device on its own (the number of columns of a gallery, a height, margins…), blue when a device has a value of its own, its tip naming the devices and their values. Nothing changed or saved. Setting *Settings kept per device marked* (on by default).

**Drag and drop in the media manager:** files dragged from the computer and dropped on Gridbox's media manager — in the panel and in the editor — are uploaded to the folder open in it, as with its button *Upload* (the same allowed types, the progress count, the folder reloaded). Setting *Drag files into the media manager* (on by default).

**Resizing the media manager** (1.19.2): Gridbox's media manager — in the panel and in the editor — is made larger or smaller by dragging its edges and corners; the size and place are kept in the browser for the next time and fitted into a smaller screen. A double click on an edge gives Gridbox's own size back; its full-screen button works as before. Setting *Resize the media manager* (on by default).

**Items from other folders:** Gridbox lists a product (or post) only in its main folder, so a folder whose products were only added to it from other folders looked empty. Each folder now also lists them, after its own items and greyed out, under *Also in this folder, edited in their main folder: N*: no tick box, no editing in the list, no row menu, and the title says **Main folder: …** with a link there. The list's search and filters apply to them; on a list of more pages they are on the last one. Setting *Items from other folders* (on by default).

**Dark Gridbox panel:** when the Joomla administrator is dark — the style of the Atum template set to *Dark*, the user's own choice in their account, or the system's setting when the style follows it — the Gridbox panel is dark too (dashboard, lists, store, settings, windows): its light backgrounds, borders and texts in dark colours, Gridbox's coloured buttons and marks as they are. Gridbox has only a light panel, so in a dark Joomla its white boxes stayed white while the texts that take Joomla's colours turned light and could not be read. The dark colours are made from Gridbox's own stylesheet (made again after a Gridbox update) and kept in `media/mertools-admin`. The control panel and pages of MerTools follow Joomla's dark mode too. Setting *Dark Gridbox panel* (on by default). Gridbox 3 darkens its panel by itself: with it the setting is not shown and MerTools' own boxes in the panel always follow the dark mode.

**“<” in introductions:** with libxml older than 2.9.11 (PHP on some hosts) Gridbox loses the text of an introduction from a “<” that starts no tag (“<30 mK”, “< 0,5 Ω”) to the next “>”, the end of its card with it — the grid or list breaks. MerTools keeps such a “<” as `&lt;` (after saves in Gridbox, at installation, daily) and fixes the description meta tags; it is shown as “<” everywhere.

### 🎞️ Content Slider — a warning before Gridbox 3, and Content Carousel in its place (2.0.1)
Gridbox 3 has no Content Slider of Gridbox 2: a page with it shows nothing in its place and the first save in Gridbox 3's editor removes it. The control panel lists every place that uses it (pages and posts with a link to the editor, app layouts, system pages, the theme's header and footer, the library), on Gridbox 2 and on Gridbox 3, with what each slide holds. With Gridbox 3 *Turn into Content Carousel* changes a page's sliders into Content Carousels with the same slides, backgrounds, overlays, height, arrows, dots and autoplay; the page as it was is kept first in Gridbox's *Versions*. Only for those who may edit the page, and not while it is open in Gridbox's editor. A link of a whole slide and the fade between slides cannot be kept; MerTools says so.

### ✳️ Icons of Gridbox 2 with Gridbox 3 — as SVG (2.0.3)
Gridbox 3 has no Font Awesome, Flaticon or Material of Gridbox 2, so their icons were empty after the update. MerTools brings the three fonts: pages and Gridbox 3's editor show the old icons from them where the site no longer has its own. Gridbox 3's *Icon Library* gets a tab for each pack (Font Awesome Solid, Regular, Brands, Flaticon, Material); an icon picked there is made as SVG from the font and added to the site's own icons. The control panel lists the pages and posts with icons of the fonts and *Turn icons into SVG* changes them, in the page and in the settings of its elements, into the same icons as SVG; the page as it was is kept first in Gridbox's *Versions*. Only for those who may edit the page, and not while it is open in Gridbox's editor.

### 🔤 Google fonts of Gridbox 2 in Gridbox 3's editor (2.0.4)
Gridbox 3's editor lists only the fonts of Gridbox's library, so a Google font chosen with Gridbox 2 outside the library was an empty *Family* there (the site still showed it). When the editor opens, MerTools adds such fonts, with the weights in use, to the library, as Gridbox's own *Add* of a Google font does.

### 🎨 Gridbox 2's stylesheets made again after the update to Gridbox 3 (2.0.4)
Gridbox 3 keeps the stylesheets Gridbox 2 made of the pages and the theme, so after the update elements looked wrong until each page was saved in the editor. Once after Gridbox 3 is installed or updated, MerTools removes them as Gridbox's save does (with its minified files, Joomla's cache and MerTools' kept pages) and gives the theme and each page, blog and system page a new time in the addresses of their stylesheets; Gridbox makes each again at the first view.

### 🛡 Apps protection — no app deleted by one click, and copies to restore

Gridbox deletes an app — a shop, a blog — with one click on the **X** of its card on the Gridbox dashboard and one “Delete” in its question: the app, every product or post in it, its categories, fields, product data, tags, comments and reviews, past the trash and for good. There is no undo.

- **Lock.** Every app is locked against deletion (on by default): the X of its card shows a 🔒, and a click on it says how to unlock the app instead of opening Gridbox's question. The server refuses the deletion whatever sends it — the X of a card, the trash icon of an app in a folder of apps, *Delete app* in the toolbar of a single page app, or a request sent by hand (Gridbox asks for no form token there) — so the lock holds without the script too. To delete an app: choose it under *Apps that may be deleted*, save, delete it in Gridbox, take it off the list again.
- **Copy before a deletion.** Before Gridbox deletes an app that may be deleted, MerTools writes a copy of everything Gridbox deletes with it; with *No copy, no deletion* (on by default) an app whose copy cannot be written is not deleted, and Gridbox shows why.
- **Regular copies** of every app, daily or weekly (daily by default), made after a visit to the site — after the response has gone to the visitor where the server allows it (PHP-FPM, LiteSpeed), else one app an hour. An app that has not changed since its last copy gets no new one. The newest 7 regular copies of each app are kept (setting); copies made before a deletion or by hand stay until deleted. They also cover what the lock does not: products deleted one by one from the trash, an import gone wrong.
- **A copy** is a gzip file of JSON lines with the rows of the app in Gridbox's tables (the app, its order on the dashboard, categories, fields and their options, products or posts, their fields, files, category and tag links, product data and versions, tags, comments and reviews with their attachments and likes, badges, related products, authors) and the files Gridbox deletes with it (the styles of the app and its pages, files of the fields, attachments; a file over 20 MB is left out and noted). It is written and read a line at a time, so a large shop fits the memory. The copies are kept in `administrator/backups/mertools` (closed to the web with `.htaccess` and `web.config`, names with a random part) or in a folder of your own, best outside the web root.
- **Restore** (panel *Copies of the apps*) brings back what is missing and changes nothing that exists: the app when it is gone, the categories, fields and tags whose ids are free, and every product or post that is missing with its product data, fields, tags, categories, comments and reviews, then the missing files — with their own ids, so links, menu items and orders point at them again. A restore is checked first (the copy must be whole, no id it needs may be used by another app now) and the rows are written in one transaction. Restoring a copy again changes nothing. Smart Search: index the site again after a restore.
- The panel lists the apps with their state and a *Copy now* button, and every copy with its date, kind, content and size, to download, restore or delete. Copies put into the folder by hand (e.g. downloaded from another site) are listed too. The copies and their list (table `#__mertools_app_backups`) stay when MerTools is uninstalled.

Tested on Gridbox 2.20: a shop of 636 products and a blog deleted with Gridbox's own X and restored came back identical, row for row.

### 🔒 Edit lock — one person at a time in the editor of a page

Gridbox has no check-out: two people could open the same article, product or page in the Gridbox editor and the later save overwrote the other one's work. With MerTools whoever opens the editor first holds the page; anybody else who opens it sees a page saying who edits it, since when and their last activity, with **Try again**, **Back** and — by the setting — **Take over editing** (after a confirmation). In the Gridbox lists the page shows “🔒 Edited by … (since …)”.

* The open editor confirms the lock every 30 s and gives it back when it is closed; a lock its editor stopped confirming (a closed laptop, a crashed browser) is free after 2 minutes, and one whose holder did nothing in the editor after the idle time (default 30 minutes; the holder just continues if nobody took it).
* A save from an editor that no longer holds the lock is **refused on the server** (Gridbox shows “Not saved: this page is now being edited by …”), and that editor gets a red bar saying who took it over — unsaved changes stay in it to be copied. Nothing is overwritten.
* Taking over: everybody who may edit (default), administrators only, or nobody. On by default, tab *Edit lock*. Layouts, headers and other templates of the editor are locked the same way.

### 💾 Saving in the editor — a warning before closing it unsaved, and saves of its own

Gridbox closes its editor without asking: a closed tab, a reload or a link clicked with changes not saved, and the work was gone. With MerTools the browser asks first whether to leave the page, and while there are changes not saved, the **Save** button has an orange dot. A change is the page differing from the page as last saved, as Gridbox's undo history has it (an undo back to the saved page is no change), or a field of the editor's panels holding another value than before it was typed in (typed back is no change; a search box is not one). The pages of the history are compared as Gridbox saves them: a click on an element, its settings opened, a slider or a sticky header moving, Gridbox's lists on the page and MerTools' own buttons in the editor are no change. A save counts only when Gridbox answers that it saved the page: one refused by the edit lock, for missing permission or for empty required fields keeps the changes as not saved, and a save only as a version leaves the page as it was. On by default.

* **Save automatically every N minutes** (off by default): that many minutes after the first change not saved the editor saves the page as the Save button does, once nothing has been typed or clicked for a few seconds; Gridbox's notice then says *Saved automatically at 14:05*. Without changes nothing is saved. A save that does not go through is not tried again before the next change.
* In Gridbox a save publishes the page, so a save of its own puts unfinished changes on the site; every save is also a step of the edit history (and a version of the page, with Gridbox's automatic versions on).
* Tab *In the editor*. It works in the editor of every page, product, post and template.

**Link Picker** (1.15.0): the Link Picker of the editor opens with the folders (apps, categories, menus) that were open the last time, at the same place of its list, instead of all closed. Kept in the browser, for each user. Setting *Link picker keeps its open folders* (on by default).

### 🏷️ SEO fields filled in by themselves

With **Fill empty SEO fields** (*Configuration → In the editor*, off by default) the editor of a page, a blog post or a product puts texts set once into the SEO and sharing fields that are empty when it opens. Pages, blog posts and products have a set of their own (browser page title, meta description, meta keywords, sharing title and description); a text is as a rule Gridbox's data tags, which Gridbox replaces with the page's own values on the site (by default `[Page Title] | [Site Name]` and `[Intro Text]`), or any other text. A field left empty in the settings is not touched; a field with anything in it in the editor is left as it is; the text is saved with the page at the next *Save* and can be changed there for one page. Meta keywords go in as plain text: Gridbox does not replace data tags in them.

### 🕘 Edit history — who changed which page or product, and when

Gridbox keeps no record of who edited a page: its page versions have no author or date and it writes nothing to Joomla's User Actions Log. MerTools notes every save in the **Gridbox editor** and every action of the **Gridbox lists** by a logged-in user — publish, unpublish, featured, duplicate, move to another category, trash, restore, delete for good — with what really changed: title, status, category, address, publishing dates, access, language, image, content, intro text, meta texts, the app's fields (description, specifications, producer…), other categories, tags, and for products price, sale price, SKU, stock and options (long texts as “changed”, the others with the old and the new value). The page is read before the request and again after it, so a request that changed nothing leaves no entry (a save in the editor is noted as “saved without changes”).

* **In the Gridbox lists** (products, articles, pages, trash): under each title the date and the user of the last change; a click opens a window with the whole history of the page.
* **Tab *Edit history***: all changes, newest first, with filters by title or ID, user, kind of change and dates.
* **User Actions Log** (optional, on by default): every change also in Joomla's *Users → User Actions Log*, with its filters and CSV export.

Kept for 365 days by default (0 = for ever) in `#__mertools_history`. Changes made before MerTools 1.0.3 and imports from CSV files are not in the history. On by default, tab *Edit history*.

### 🗄 Database — indexes of Gridbox tables

Gridbox creates its tables with a primary key only, so each lookup of product data, categories, tags or cart products reads the whole table (on merserwis.pl a query of the search index took 6 s). MerTools creates 8 plain indexes (`idx_mt_…`) and keeps them: checked after Gridbox or MerTools is installed or updated and once a day, missing ones are created again; an index Gridbox adds on the same column counts as present. The tab shows the state of each index and has a **Check and create missing** button. No data is changed; uninstalling MerTools leaves the indexes in place.

### 🗄 Database — tables of the site (1.20.0)

The panel *Tables of the site* in the tab *Database* shows what audits (mySites.guru, Joomla's own checks) report, with the repair:

- **Character set**: tables not in `utf8mb4_unicode_ci`. *Convert* changes those in utf8, utf8mb3 or another utf8mb4 collation (`ALTER TABLE … CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`: no character is lost, and InnoDB converts the whole table or nothing). latin1 and other character sets are shown for a conversion by hand; binary and case-sensitive collations (`_bin`, `_cs`) in utf8mb4 are left alone.
- **Permission rows (assets) of deleted items**: modules, articles, Joomla categories (of the components that keep their categories in `#__categories`) and Gridbox's pages, categories and apps, which Gridbox deletes without their rows. They are deleted through Joomla's asset table, 200 at a time, so the nested tree (`lft`/`rgt`) stays right.
- **Size and free space**: the ten largest tables and any with at least 1 MB of free space, with *Optimize* (`OPTIMIZE TABLE`, one table at a time).

Only the tables of the site's prefix; `SHOW TABLE STATUS`, no `information_schema`. Changes only for a Super User, after a question; a backup of the database first is recommended.

### 📞 Phone numbers — click to call

Phone numbers written as plain text (contact rows, footers, product pages) become `tel:` links, so a tap on a phone dials them — no need to add links by hand in Gridbox. Numbers written with the international prefix (`+48 22 531 00 94`, `0034 612 345 678`) are always found, and numbers without it (nine digits in groups: `22 531 00 94`, `(22) 531-00-94`, `533 394 222`) once the country's calling code is set (since 1.7.0 empty by default; installs updated from older versions keep 48); links, buttons, forms, code and numbers that are not phones (NIP, REGON, KRS, bank accounts, serial numbers, prices, standards, fax numbers) are left alone. The links look like the text around them (or like the site's links), the country code is added to those numbers for dialling from abroad, and areas can be excluded with a CSS selector. A small script does it in the browser when it is idle; the page content is not changed. On by default, tab *Phone numbers*.

### ⏱ Page speed — PageSpeed Insights panel with before/after

At the top of the tab, **Recommended settings** shows how Gridbox (Deferred Loading, page cache, lazy loading, image and CSS compression), Joomla (page cache plugin, platform specific caching), the server (PHP, GD with WebP, OPcache, and whether Joomla may clear OPcache after a save — where the hosting forbids it and PHP does not check the files, a saved Global Configuration seems to come back until OPcache is reset) and Cloudflare (Rocket Loader) are set on the site now, what MerTools works best with, why, and where to change it.

Tab *Page speed*: measure chosen pages with PageSpeed Insights (phone and desktop, median of 1–5 tests) and compare every result with a baseline taken before the changes — score and LCP, TBT, CLS, FCP, Speed Index and server time, with the change in green or red; the server column is the time until Google’s test had the whole HTML (Lighthouse’s own server time can be far too low behind Cloudflare). The history keeps the MerTools version and the tools that were on, and the real-user figures of Chrome (CrUX) show how fast the site is for its visitors. Needs a free PageSpeed Insights API key.

The same tab has the **faster pages** tools, done on the finished page (Gridbox files untouched): the page shown at once with Gridbox’s Deferred Loading (its style sheets back in the head instead of a page hidden until all scripts have run), images with their proportions at once, the first section loaded at once and the rest lazily (no layout jumps, Gridbox’s sizing kept), **lighter WebP copies in the size of the screen** made by PHP after the page has been sent (`srcset`, also for slideshow backgrounds; copies no picture uses any more — those of a changed or removed picture — removed a week later), optionally also in **AVIF and JPEG XL** offered in a `<picture>` before WebP (made by GD, Imagick, avifenc or cjxl, whichever the server has, only after the page has been sent; kept only when lighter than the WebP copies; behind Cloudflare nothing has to be set, as each format has an address of its own — Cloudflare keeps `.webp` and `.avif` files by default but not `.jxl`: a Cache Rule *URI Path starts with `/media/mertools-img/`* → *Eligible for cache* keeps them too), the **first frame of a heavy animated GIF** at once and its animation later, **icon style sheets that do not hold up the page**, **Google Fonts served by the site** (Gridbox's link to `fonts.googleapis.com` replaced by a copy of the style sheet and its fonts the server asks Google for once and keeps in `media/mertools-fonts`: visitors' browsers do not connect to Google, so their IP addresses are not sent there before consent; when Google cannot be reached, the page keeps its link), **timed Gridbox popups opened not before the first interaction**, the main product photo shown and fetched first, **product photos as real pictures with the product's name as alt** laid on Gridbox's backgrounds (for image search; same look, same requests, Gridbox's zoom and dots untouched), a YouTube section background started after the first interaction or a few seconds after loading (on phones left out, with a dark section colour, or replaced by a picture), **background videos filling their section** (no bands above and below on narrower screens), **YouTube and Vimeo films loaded only when played** (a film or a playlist with its first film, in a frame of a text, a product's description or a Custom HTML: its picture and a play button in that frame, the player only on a click, playing at once; a Vimeo film's picture asked from Vimeo once and kept; Gridbox's *Video* element with *Lazy load* plays at the first click too, where Gridbox's own frame needs a second one outside popups, and shows YouTube's standard picture where the film has no large one), Gridbox’s own page data requests kept, and — optionally — marketing scripts (Tag Manager, Facebook, Clarity…) started at the first interaction and a **page cache for guests**: the finished page is kept and the next guests get it at once (their own form token and nonce put in; never for logged-in users, carts, checkout or pages with parameters; emptied on every save, order or comment; **warmed up** in the background, a few pages a minute from the sitemap, so that the first visitor after an emptying does not wait for a page to be built).

**Clear cache button in the top bar:** the administrator's top bar (next to the Joomla version) gets a **Clear cache** button. One click empties the pages kept by MerTools and the whole Joomla cache — as *System → Clear Cache* — from any screen of the administrator, and a message says what was removed. Shown to users who may clear the cache in Joomla; can be turned off in tab *Page speed*.

**Gridbox's new files after its update:** Gridbox puts only its version in the addresses of its scripts and styles (`gridboxSave.js?2.20.5.0`), and they may be kept for a year. A corrected package of the same version (as Balbooa's fix of 2.20.5) stayed unseen: Cloudflare and the browsers kept the old files, and with them the editor could not save a product with extra options. MerTools adds the time Gridbox was installed to these addresses (`?2.20.5.0.<stamp>`), on the site and in the editor, so after every installation of a package the files are fetched again. On by default (page *Page Cache*); modules Gridbox loads without its version are not covered.

### 🗜 Images — compressed originals on the server (1.12.0)

Lighter originals of the JPEG and PNG pictures, made like TinyJPG / TinyPNG but on the site's own server (nothing is sent to another service). Page *Images*, tabs *Compressed originals* and *Compression settings*:

- **Compress on upload** (off by default) — pictures uploaded in Gridbox or in Joomla's media manager are compressed right after the upload; MerTools takes them from what the uploader answers, without going through the whole images folder.
- **Compress all pictures** — a window with a progress bar and the log of every picture (before → after, the saving, *Restore*); stopped, it goes on later from where it was.
- **Try on one picture** — a picture from the disk compressed with the settings of the form (saved or not), shown next to the original with a slider; nothing of the site changes.
- **Copies of the originals** — kept in `media/mertools-originals` for the days set (30), restored one by one or all at once (in a window with a progress bar and a line for every picture, which can be stopped), then removed by themselves.

A JPEG is saved again at the quality set (82), progressive, without EXIF/XMP/IPTC (camera, GPS) but with its colour profile, turned upright; a PNG gets a palette of up to 256 colours with transparency, checked against the picture. A result is used only when it is lighter by the share set (10 %). With `jpegoptim` and `pngquant` on the server they are used (better PNGs), else PHP's GD; the panel shows what the server has. Compressed pictures are marked and never compressed twice; animated PNGs, CMYK JPEGs and very large pictures are left alone; folders can be left out.


**Size on upload** (1.13.0, off by default; tab *Size on upload*) — a picture uploaded larger than the frame of its place is made smaller right after the upload, its proportions kept, never made larger: **Shop** (the editor of a product or a shop app, the panel of a shop app; 1600 × 1600), **Blog** (the same for a blog app; 1920 × 1920), **Other** (any other page, Joomla's media manager; 2560 × 2560); 0 leaves a side free. The place is read from the page the upload comes from (Gridbox's media manager adds it to its uploads, so no Referer is needed). The smaller picture is saved with the compression settings, also with *Compress on upload* off, and its original is kept as a copy to restore (the list of copies shows the sizes). Pictures already on the site keep their size.
### 🧭 404 pages — moved pages followed, missing addresses logged and redirected

A missing page (404) gets, in this order:

1. **A redirect of its own**, typed for that address in the log (below) — a 301.
2. **The page it was** (setting *Follow renamed and moved pages*, on by default). A Gridbox address ends with the alias of its page or category (`/oferta/mierniki/…/sonel-mpi-540`). When a product or post gets another alias, or goes to another category, Gridbox answers its old address with 404 and the links to it — in Google, in e-mails, on other sites — lead nowhere. MerTools keeps the aliases of every Gridbox page and category (`#__mertools_aliases`), notes each one that changes (`#__mertools_moved`: after a save in Gridbox that may change an alias, once an hour and at installation; the alias changes the edit history holds since 1.0.3 are taken over at the start), and sends a missing address whose last part is the alias of a page or category — of today or an earlier one — to where it is now, with a **301**. Of several such pages (the same alias in two apps), the one sharing the longest beginning with the missing address wins (the same app and category). Only published pages and categories a guest may see; never to the missing address itself.
3. **410 Gone for a withdrawn page** (setting *Withdrawn pages*, 410 by default): when everything with the alias the missing address ends with is unpublished, in the trash, past its end of publishing or deleted — MerTools keeps the aliases of deleted pages and categories (`#__mertools_gone`) — the address answers **410** with the same error page, so search engines drop it sooner than after a 404. On merserwis.pl withdrawn products are unpublished, not deleted: 290 of the addresses in the log were such products, sent to the home page until 1.6.2. Or the visitor goes to the category the page was in (a 301) when a guest may see it.
4. **The general target** (setting *Redirect missing pages*, **off by default since 1.6.2**): the home page, a menu item or any address, with a permanent (301) or temporary (302) redirect. Not recommended: Google counts a missing page sent to the home page as missing anyway (a “soft 404”), and agents probing addresses (`/.well-known/…`) take the home page for what they asked. Off, a missing address gets the error page with a real 404, and the log shows which addresses deserve a redirect of their own.

**Log of missing addresses** (setting *Log missing addresses*, on by default): every page address that answered 404 (`#__mertools_notfound`) with its number of visits, the first and the last one, the page the last visitor came from and what MerTools did with it — no IP address or any other data of the visitors. The panel on the tab lists them (search; all, not redirected to a page of their own, or redirected; newest or most visited first) with a field for a redirect of its own and a **suggestion** — a page or category with a similar alias, one click to use it. The old aliases of renamed pages and categories are listed under it, with the address of each page today, and can be deleted. Addresses not visited for 90 days (setting) go; those with a redirect of their own stay; never more than 10 000.

Redirects set for single addresses in Joomla's Redirects component come before all of it; form posts, AJAX/JSON requests and excluded paths keep the normal 404 (excluded paths are not logged either). The log, the old aliases and the aliases of deleted pages stay when MerTools is uninstalled. Tab *404 pages*.

### 🗺 Sitemap — only the addresses worth indexing, with true dates, one map per app

Gridbox writes one static `sitemap.xml` with every address it knows: pages with `noindex`, tag pages that robots.txt blocks, and nearly all of them with a date from the last few days — every save in Gridbox's editor deletes the CSS of all pages, and the next visit of each page writes it again with a new `saved_time`, which Gridbox gives as the page's date. Search Console reports the blocked and `noindex` addresses as errors, and Google learns to ignore the dates.

With the tool on (setting *Sitemap of MerTools*, off by default), `/sitemap.xml` is an **index** and each Gridbox app has its own map — `sitemap-products-2.xml`, `sitemap-blog-4.xml`, `sitemap-pages.xml` for the menu items and single pages, `-p2`, `-p3`… over 10 000 addresses (setting) — so Search Console shows the indexing of the shop, the blog and the pages apart. Or all in one file.

- **The addresses**: Gridbox's own scope (menu items, single pages, and for each app its home page, categories, tags, authors and pages, an item with a menu item of its own once), its links (built by Gridbox's functions, so the addresses are the same as in its sitemap — on merserwis.pl all 4655 of them), its include flags (setting).
- **Left out**, each with a reason counted in the panel: not published, switched off in Gridbox, `noindex` (the robots of the page as Gridbox writes it: the menu item, the page, the Global Configuration), blocked by robots.txt for `*` or Googlebot (groups, Allow/Disallow, the longest match wins, `*` and `$`), types switched off (tags and authors by default), excluded apps, excluded paths (`/sandbox`, `/blog/regulamin/*`), excluded titles (`[ZAKOŃCZONE]`), addresses with parameters, repeated addresses.
- **The dates** (`lastmod`, in UTC to the second): the moment the content of a page changed, not the moment it was saved — a hash of its texts, fields (a product's parameters), title, address and picture, kept in `#__mertools_sitemap`; with *Count price and stock changes* a product's price, stock, variations and options too. A page seen for the first time takes its newest change from the edit history; without one it has no date (or, by setting, the date of publishing). A category, an app's home page, a tag and an author take the newest date of their pages, a menu item the date of what it shows. No `changefreq` and no `priority` (Google ignores them).
- **Fast**: the maps are built into files in Joomla's cache folder (about 4 s for 4500 addresses) and sent from there before Joomla's router, with `ETag`, `Last-Modified` and 304 for a repeated request; a map that does not exist is a real 404. They are built again after the refresh time (360 min, setting), after a change in Gridbox or the menus, robots.txt or the settings — the request that finds them out of date gets them at once, the new ones are built after its answer.
- **Take over from Gridbox**: while Gridbox's `sitemap.xml` exists, the server sends it before Joomla runs, so `/sitemap.xml` answers with it; the maps `/sitemap-…xml` answer from the start. The button *Take over from Gridbox* copies its file to `/tmp`, switches Gridbox's sitemap off (so it is not written again), deletes the file, builds the maps and checks `/sitemap.xml`; *Undo* puts it all back. *Compare with Gridbox's sitemap* lists the addresses of Gridbox's file that are not in the maps, each with its reason.
- **Other sitemaps** (setting, 1.10.0): the sitemaps of other extensions — a gallery, a forum, a catalogue — one per line, a full address on this site or a path from its root (`/index.php?option=com_example&view=sitemap&format=xml`). They are listed in the index `/sitemap.xml` next to MerTools' maps, so search engines that read it find them too; with one file, `sitemap.xml` then becomes the index of `sitemap-all.xml` and of them. Only maps of this site (the sitemap protocol allows no other in an index): another site's address is left out and shown in the panel. A map of another extension named `/sitemap-….xml` is answered by that extension, not by MerTools' 404.
- **The panel**: who answers `/sitemap.xml`, Gridbox's flag and file, the Sitemap line of robots.txt, the last build, the maps (addresses, newest date, size), what is left out per reason (with a search), a field *Why is this address not in the map?* and a warning when the dates look changed in bulk.

The dates stay when MerTools is uninstalled (without them every date would start again as unknown); the built files go. Tab *Sitemap*.

### 🤖 AI bots — robots.txt and llms.txt (1.20.0)

The tab *Sitemap* shows what the site's robots.txt says to each bot of an AI service (GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User, Google-Extended, Applebot-Extended, meta-externalagent, Amazonbot, CCBot, Bytespider, MistralAI-User, DuckAssistBot): allowed, partly blocked or blocked, by its own rules or by those for all bots (`*`), read from the whole file. Bots ticked in *Block in robots.txt* get `User-agent: … / Disallow: /` in a block of MerTools' own at the start of robots.txt, between `# BEGIN MerTools: AI bots` and `# END MerTools: AI bots`. The rest of the file and its line endings stay as they are, and with no bot ticked the file is back byte for byte. robots.txt is written only when the settings are saved and the block changes, after a copy of the old file is put in Joomla's tmp folder (`mertools-robots-YYYYMMDD-HHMMSS.txt`); a file that cannot be written is reported, not forced. robots.txt is a request the bots of large companies follow; a firewall (Cloudflare's *Block AI bots*) may refuse them before they read it.

*llms.txt* (off by default) answers `/llms.txt` with a description of the site in Markdown (llmstxt.org): your own text, or the site's name and description from the Global Configuration, the first level of the home page's menu and the sitemap. An `llms.txt` uploaded to the server takes priority.

### 📱 Page layout — no sideways shift on phones

A Gridbox element that sticks out to the right (a row with a slide-in animation or a motion effect, an off-canvas menu) makes phones lay the page out wider than the screen. Gridbox hides that part on `<body>`, but the browser still widens the page, so everything fixed to the screen edges — the hamburger in a fixed header, the accessibility button, floating buttons — ends up off-screen. MerTools keeps the page as wide as the screen (`overflow-x: clip` on `html` and `body`; unlike `hidden` it creates no scroll container, so sticky elements and scrolling keep working). On by default, tab *Page layout*.


**Post sliders in several rows:** a Gridbox posts or products slider gets 2–4 rows when its *Class suffix* contains `mt-rows-2` … `mt-rows-4` (`mt-rows-tablet-N` / `mt-rows-phone-N` for smaller screens); the slider still moves column by column.
### 🧭 Page layout — the main menu on screens a little too narrow for it

On a laptop at 1366 pixels, or on a 1920 screen with Windows set to 150 % (the browser has 1280), the items of a Gridbox main menu wrap onto a second line. Gridbox puts the drop-down and the mega menu under the whole menu, not under the item, so the mouse going down to the panel crosses a strip where it leaves the item, and the panel disappears under the cursor. **Drop-down menu stays open on the way to it** (on by default) keeps the panel open while the pointer is in that strip; another item of the menu or leaving the strip closes it. **Main menu on one line** (off by default) makes the spaces between the items smaller step by step (side padding, then letter spacing) until the menu fits on one line; a menu that does not fit even then, a menu that fits, hamburger mode and vertical menus are left as they are, and a style set on a link is kept. Tab *Page layout*.

### 📱 Page layout — tabs as expandable sections on phones

On narrow screens a Gridbox tab bar has to be scrolled sideways and nobody sees the other tabs. Up to a chosen width (768 px by default) every tab becomes a row with its icon, name and an arrow, with its content opening below it; all closed at first (or the first one open). Sliders and carousels inside are measured again when a section opens. Gridbox's own tab is still selected, computers keep the tabs, and a turned tablet switches on the fly.

**Sliders inside the sections:** a Gridbox posts or products slider in a tab (e.g. *Promotions*, *Bestsellers*) shows one post at a time on a phone; a bar under it — previous, the position (*2 / 12*), next, and a hint that it can be swiped — shows that there are more. Or its posts one under another, or as Gridbox shows it.

### 🔗 Page layout — a link to a tab

Choosing a tab of a description writes its name in the address, without reloading the page: *Dane techniczne* → `…/product?dane_techniczne` (lower case, no accents, spaces as `_`). Whoever opens the copied address gets the page on that tab, scrolled to it below a fixed header — on phones with that section open. Closing the section on a phone takes the name out again; other parameters (e.g. a chosen product option) stay. The page cache of MerTools serves such an address as the plain page. On by default, tab *Page layout*, option *Link to a tab in the address*.

### 🌙 Dark mode

An elegant dark theme for the whole front-end, with a toggle button in the header. It is built from Gridbox's own CSS colour variables (which the theme sets on `html body`), so overriding them for a dark palette flips the whole site cleanly — nothing is inverted, so brand colours and images stay intact. The palettes are soft dark greys and blues, **never a harsh pure black**, so they are easy on the eyes.

- **Palettes:** Slate (default), Charcoal, Midnight, Warm, Sepia (dark brown paper, cream text), Dim, or Custom (every colour set by hand).
- **Intensity:** a slider 0–100 — softer (lighter greys) or deeper (never pure black); 50 is the palette as designed. A **live preview** in the settings shows the result while you change the palette, intensity, colours and accent.
- **Palette dots:** when the pointer is over the toggle button (or on a long press on phones), dots in the colours of the palettes slide out; a visitor picks e.g. Sepia instead of Slate and dark mode switches to it, remembered. Which palettes are offered is set in the settings.
- **With the cookie button:** with MerTools' cookie consent on, its cookie button stands right above the floating toggle, in the toggle's look; or both hide under one gear whose list holds the mode, the palette dots and the cookie settings (*Cookie consent → Button to change the consent*).
- **Accent as in Gridbox:** keep the site's brand accent in dark mode, or choose another.
- **Buttons in the accent colour:** Gridbox's light and grey buttons no longer blend into the dark page — a button with a background takes the accent colour (with text that reads best on it) and an outlined one an accent outline; or every button an accent outline on a dark background; or as before. The search field gets an accent outline as well.
- **Default for new visitors:** Automatic (follows the visitor's system setting), Light or Dark. A remembered choice always wins, and the theme is applied before the first paint (no flash).
- **Adapted colours:** Gridbox writes many colours straight into section and element styles (text, links, headings, header and accordion backgrounds), so the variables alone do not reach them. Bright brand-coloured buttons are drawn as outlined dark buttons (or softened, or kept — an option). In dark mode the script darkens light backgrounds (also the light colours of gradients, and backgrounds that Gridbox adds later — lazy sections, the sticky header) and lightens text that is too dark for its background just enough for a 4.5:1 contrast, keeping its hue; readable brand colours and texts on vivid buttons stay as designed, and content loaded later is adapted too. The fixes are data attributes used only by the dark theme, so the light theme is unchanged. Option *Adapt the site colours* (on by default).
- **Logo for dark mode:** a second logo (light lettering) chosen in the media manager replaces the header logo in dark mode, also with Gridbox lazy loading; other logos via a CSS selector.
- **Toggle button:** at the end (or start) of the menu, in the colour of the menu links, in the size you type in pixels (24–96, default 44). On phones, where the menu is folded behind the hamburger, it moves next to the hamburger, or floats in the corner of the visible screen. A floating button can also be chosen: bottom right, bottom left, above or next to the site’s accessibility button, with the distances from the edges in pixels. The header selector can be changed for other templates. Phones can have their own position: next to the hamburger, floating, by the accessibility button, inside any element given by a CSS selector, or hidden — from a width you set (default 768 px).
- **Options:** smooth cross-fade on switch; optionally dim bright photos in dark mode.
- **Light on the page:** colours are read in batches, what is on screen first and the rest while the browser is idle, so scrolling never waits; a click switches the theme at once. The package ships minified scripts (8 KB gzipped).

How it works: the toggle sets `data-mertools-theme="dark"` on `<html>`; the plugin's CSS then redefines the Gridbox variables (`--bg-primary`, `--text`, `--title`, `--border`, …) for that state at a higher specificity (`html[data-mertools-theme="dark"] body`). The choice is kept in `localStorage`. The Gridbox core files are not touched.

**Settings:** tab *Dark mode*. Saving the settings, installing and updating empty Joomla's page cache (`administrator/cache/page`, or the configured cache path), so the change is visible at once. If the site is behind Cloudflare, its cache needs no purge — the script address changes with every version.

## Languages

English (default) and Polish. The settings follow the language of the Joomla administrator; for any other language — or a text a translation lacks — English is shown.

## Installation

1. Download `pkg_mertools-<version>.zip` from [Releases](https://github.com/merserwis/plg_system_mertools/releases).
2. Install it in Joomla (Extensions → Install). The package installs the system plugin and its administrator component.
3. The plugin is enabled on a fresh install. Open **Components → MerTools for Gridbox** and start with the **Quick Setup**.
4. Check your site (see the note at the top) after every tool you turn on.

**Updates** come through Joomla (*System → Update → Extensions*). Its **Changelog** button shows the short list of changes of the version offered (and in *Extensions: Manage*, of the version installed): the titles of [CHANGELOG.md](CHANGELOG.md), from `changelog.xml` (made by `tools/changelog_xml.py`).

**Right after an update** PHP may for a while still run some files of the previous version from OPcache, next to the new ones — on hosting where Joomla may not clear OPcache, where every PHP process keeps its own, or where PHP checks the files rarely. Since 1.13.2 MerTools then leaves its work on that page instead of breaking it, notes it in `administrator/logs/plg_system_mertools.php` and says so in the administrator; it works again by itself once PHP has the new files, at once after OPcache is cleared or PHP restarted in the hosting panel. *Components → MerTools for Gridbox → Diagnostics → OPcache after a save* shows how this hosting does it.

## Package structure

| Extension | What it is |
|---|---|
| `plg_system_mertools` | The system plugin — the tools and their settings. |
| `com_mertools` | The administrator: control panel, quick setup, the pages of the tools and the configuration (the settings themselves are the plugin's parameters). |

## Requirements

- Joomla 6 (tested with Joomla 6.2)
- Balbooa Gridbox
- PHP 8.2+ (tested with PHP 8.5.12), with GD for the images; with sodium and zip (AES) for the encryption of customers' data
- optional, for lighter compressed originals: `jpegoptim` and `pngquant` on the server, and PHP allowed to run them (`exec`)

## License

GNU General Public License version 3. Copyright © 2026 Merserwis.

The icon fonts in `media/icons`, from Gridbox 2: Font Awesome Free 5 by Fonticons, Inc. (fonts SIL OFL 1.1, icons CC BY 4.0), Material Design Iconic Font by Sergey Kupletsky (SIL OFL 1.1), and the Flaticon outline set of Gridbox by Balbooa.
