# Storefront homepage

Local preview at `http://127.0.0.1:8791/`. Current views show the [desktop storefront](preview/boutique-desktop.jpg) and [mobile storefront](preview/boutique-mobile.jpg). The [Phase 3 desktop](preview/homepage-desktop.jpg) and [Phase 3 mobile](preview/homepage-mobile.jpg) screenshots are archived.

## Edit the homepage in WordPress

1. Activate Luxe Lingerie, Luxe Commerce Core and WooCommerce. Install the Persian language packs and publish the shop and any categories you want to feature.
2. Open **Campaigns → Add campaign**. Enter a title, optional campaign label and copy, link text and URL, and a placement. Choose separate Media Library images for desktop and mobile.
3. Publish the campaigns. Choose **اسلایدر تصویری میان صفحه** for the banner gallery between product rows or **Hero slide** for the top carousel. Set **Order** in Page Attributes to control slide order. The homepage shows up to six active slides per carousel and one active campaign per other placement. The newest publication wins when campaigns share a placement and order.
4. Open **Campaigns → Homepage layout** and turn on the editorial homepage. Set optional category and highlighted product IDs in display order. IDs appear in the WordPress admin edit URLs. Set gallery image IDs and an optional social profile URL. For the newsletter, supply the URL of the hosted signup page for your approved provider.
5. Use **Settings → Store identity** for the announcement, storefront name, palette, logo, footer note, optional public support number and address. Assign the primary and footer menus in **Appearance → Menus**.

Start and end fields use the WordPress site timezone. The browser's date input uses its native calendar. The end boundary is exclusive. Draft, future, expired and invalid campaigns are omitted. If page caching is enabled, configure cache expiry or purging for the homepage at editorial transitions so an expired campaign cannot remain in an older full-page response.

## Content and presentation

| Section | Content source |
| --- | --- |
| Announcement, header and footer | Business plugin identity settings, native menus and WooCommerce page assignments |
| Collections menu and circular category links | Selected WooCommerce categories and their thumbnails. With no selection, the most populated top-level categories appear. |
| Full-width hero | Ordered published hero campaigns with optional mobile artwork |
| New arrivals | Up to eight published WooCommerce catalog products, newest first. Cards show the WooCommerce title, price, color and size attributes. Customers open the product page to choose a valid variation. |
| Bestsellers | Positive WooCommerce sales totals. The row only shows products that did not appear earlier on the homepage. |
| Featured, editorial, story and seasonal banners | Published campaigns assigned to those placements |
| Product highlights | Explicitly selected products, or WooCommerce featured products when the list is empty, excluding products already shown above |
| Reviews | Approved, rated WooCommerce reviews attached to visible published products |
| Brand gallery | Selected WordPress Media Library attachments and optional social link |
| Newsletter | Configured hosted signup and optional introduction. WordPress does not collect or store subscriber data in Phase 3. |

Collection links sit below the hero. Featured and seasonal campaigns share a row and stack on phones. The editorial carousel separates the two sets of new products.

The [mid-page slider](preview/banner-slider.jpg) includes a thumbnail strip and an elapsed-time indicator. Each carousel uses its own published campaign images and advances every six seconds while visible. Shoppers can pause, select a banner, swipe, or use the arrow keys. Reduced motion starts with rotation paused. Without JavaScript the image strip has scroll snapping and direct slide links.

GSAP and ScrollTrigger 3.15.1 are served from the theme only on the editorial front page. Persian words remain intact during staggered text animation. The page works with the same content when the animation assets are unavailable. [GSAP license and package](wp-content/themes/luxe-lingerie/assets/vendor/NOTICE.md)

## Recreate the local preview

The preview artwork and sample catalog are for visual and functional review. No final name was chosen. Prices and sales counts are illustrative, and the importer creates no payments, orders, real reviews or subscribers. The eight campaigns and eight sample products are ordinary editable WordPress and WooCommerce records.

On a fresh, disposable local installation, run from the workspace root.

```bash
LUXE_ALLOW_TEST_FIXTURES=1 wp --path=/path/to/local/wordpress eval-file "$PWD/tools/seed-editorial-preview.php"
```

The importer is limited to a local loopback WordPress installation. It uses the files in [preview/media](preview/media/) and configures the homepage, menus, campaigns, and catalog examples. The preview uses the descriptive wordmark «فروشگاه». Replace the sample imagery with approved campaign and product media before launch.

For an existing disposable editorial preview, run the one-time boutique fixture update.

```bash
LUXE_ALLOW_TEST_FIXTURES=1 wp --path=/path/to/local/wordpress eval-file "$PWD/tools/seed-boutique-preview.php"
```

Use WooCommerce product attributes named color (`pa_color`) and size (`pa_size`) to add options to cards. Product titles, prices and variations are editable through the WooCommerce product editor. Keep a clear title and confirm each variation's price and stock before publishing.

### Boutique artwork

The built-in image generator created five preview assets. The selected WebP files are in [preview/media](preview/media/).

| File | Generation prompt |
| --- | --- |
| [Hero](preview/media/boutique-hero.webp) | Wide landscape 3:2 commercial editorial photography for a high-end Persian women's sleepwear boutique. A full deep burgundy satin robe draped neatly onto a plush warm ivory armchair and a folded blush satin pajama garment on the armrest, both occupying center-right, soft daylight, rose-beige plaster wall, minimal deliberate set, rich fabric folds, tailored belt, warm highlights, plum shadows, editorial catalogue look, camera 45 degree angle, understated balanced image, garments only, no people, no logos, no text. The composition must work cropped to 2:1 horizontal or 3:2. |
| [Sage](preview/media/boutique-sage.webp) | Vertical 4:5 premium studio product photograph, single folded sage-green cotton pajama matching set with long sleeves and understated cream piping, flat-lay on warm ivory plaster surface, delicate natural shadow, accurate product silhouette, folded trousers tucked beneath top, airy high-end sleepwear ecommerce packshot, no person, no props, no logo, no text. |
| [Rose](preview/media/boutique-rose.webp) | Vertical 4:5 premium studio product photograph, one dusty rose satin camisole with matching shorts, flat-lay on light peach ivory plaster background, delicate natural window light and gentle shadow, garment fills center naturally with spacing around all edges, high-end fashion ecommerce, no person, no props, no logo, no text. |
| [Cream](preview/media/boutique-cream.webp) | Vertical 4:5 premium studio product photograph, cream waffle-knit cotton women's long lounge robe with a belt, neatly arranged flat-lay on light taupe plaster, exceptionally tactile neatly rendered fabric, gentle diagonal natural shadow, garment fills center with padding around edges, high-end apparel ecommerce, no person, no props, no logos, no text. |
| [Plum](preview/media/boutique-plum.webp) | Vertical 4:5 premium studio commerce photography, one midnight plum soft seamless bralette, laid flat neatly on a light warm beige seamless studio background, modern clean finish without contrast stitches, garment occupies central 65 percent of scene, genuine soft textile, soft sidelight, garment only no model no text no props no logo. |

## Artwork record

The five original image prompts below were sent to the built-in image generator. The source triptych and contact sheet were framed as separate media assets for the local WordPress upload. The responsive WebP files and silent WebM are in [preview/media](preview/media/).

**Hero Wide**

> Landscape 3:2 editorial fashion still life for a premium Persian sleepwear storefront, cinematic photography for a full bleed desktop site hero. A single lustrous deep mulberry silk wrap robe hangs from a slim dark brass rail at the LEFT 38 percent of the frame, sleeve and sash clearly visible, ivory satin folds on low walnut sideboard below. Dark aubergine velvet backdrop and warm walnut architectural frame at the far left, golden side lighting from camera left, gorgeously natural fabric detail. The entire RIGHT half is dark plum, near-black background with soft acoustic cloth texture and ample calm negative space reserved for a large Persian title overlay; keep all right half evenly dark. Keep robe interesting and big, high-end campaign fashion, quiet sophisticated luxury, no people no lettering no logo no borders. Camera 42mm.

**Hero Mobile**

> Portrait 2:3 fashion editorial photograph for a Persian luxury sleepwear site mobile hero. A lustrous deep mulberry silk wrap robe hangs on a slim dark brass rail vertically above draped ivory satin on a walnut sideboard, pared back dark aubergine arches and rich soft wine shadows. Frame garment upper 60 percent clearly, and leave bottom quarter very dark with quiet subdued plum shadows for overlaid typography in Persian. Soft warm side light from left, tangible satin sheen, black-cherry film grain, genuinely photographic. Same restrained brand feel as a cinematic European lingerie still-life campaign. No people, no text, no monogram, no border.

**Category Board**

> Create a high-resolution wide landscape 3:2 contact sheet with three independent edge to edge equally wide vertical photographs, exact triptych, vertical seams at 1/3 and 2/3, equal width; no margins or borders, no text. Make each panel a clean portrait fashion campaign product still life with visual hierarchy and ample breathing room. Left panel: dark black-cherry fine lace bralette and high waist matching brief artfully placed on muted dusty rose paper, fine textile focus. Center panel: cream silk pajamas with espresso piping hung over a walnut chair and ivory travertine, soft afternoon sunlight. Right panel: soft cocoa ribbed loungewear folded and layered over camel linen on pale stone, beautiful directional daylight. Rich premium understated art direction, coherent warm muted palette. Product only, no people, no logos.

**Editorial Wide**

> Wide landscape 3:2 photorealistic cinematic campaign still. Close-up of champagne silk satin rippling and layered dark burgundy lace, aubergine silk ribbon gently folded across warm chestnut plinth, dramatic side lighting, luminous and textured, chiaroscuro. Concentrate distinct beautiful seam details and satin across middle to left of shot, fade to deep plum tonal shadows in right quarter, luxury sleepwear atelier. Clean framing, close-up textile sculpture, no text, no logos, no model. High end editorial product photography.

**Catalog Board**

> Create a square exactly 2x2 perfectly even product photography contact sheet composed of four independent seamless edge-to-edge flatlays with straight centered vertical and horizontal split, with no padding and no labels. High-end clean ecommerce single product per panel with entire product clearly visible fully within its panel, pale neutral backgrounds and calibrated colors. Upper left: ivory satin button-front pajama set with deep wine piping, shirt and trousers neatly folded. Upper right: black-cherry floral lace wireless bra with smooth silk straps. Lower left: plum charmeuse wrap robe belt folded, 3/4 length robe. Lower right: mocha rose ribbed modal shorts and tank top lounge set. Soft directional studio light, silk seams and fabric texture legible, wood tones are absent, matte cream and dusty rose backgrounds. Professional lingerie still life, no models, no lettering, no logo.
