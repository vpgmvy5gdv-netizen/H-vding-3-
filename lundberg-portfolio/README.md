# Lundberg Portfolio

Ett lättviktigt WordPress-plugin som ersätter **Visual Portfolio PRO** på lundbergdesign.se.
Pluginet har inga beroenden: ingen jQuery, inget Isotope, ingen Fancybox och ingen licens.

## Installation

1. Zippa mappen `lundberg-portfolio/` och ladda upp den under **Tillägg → Lägg till nytt → Ladda upp**, eller kopiera mappen till `wp-content/plugins/`.
2. Aktivera **Lundberg Portfolio**. Visual Portfolio kan vara aktivt samtidigt medan du byter.
3. Gå till **Portfolio → Byt från Visual Portfolio**. Där listas alla sidor som fortfarande använder VP-block eller VP-kortkoder.
4. Ersätt dem med blocket **Portfolio** eller med kortkoden `[lundberg_portfolio]`. Inaktivera sedan Visual Portfolio.

Projekt, kategorier och taggar flyttas inte. Pluginet använder samma innehållstyp (`portfolio`) och samma taxonomier (`portfolio_category`, `portfolio_tag`) som Visual Portfolio, så befintliga projekt och URL:er finns kvar.
Om en sida har missats när VP inaktiveras visar den ett standardrutnät i stället för att bli tom.

> Testa först på en staging-kopia. Pluginet har testats på WordPress 6.8 med temat Twenty Twenty-Five, men inte mot er riktiga databas. Kontrollera särskilt att era projekt verkligen ligger i innehållstypen `portfolio`.

## Köra båda samtidigt (rekommenderat vid många sidor)

Lundberg Portfolio och Visual Portfolio kan vara aktiva samtidigt hur länge som helst.

- **Besökarna märker ingenting** förrän ni själva byter ut ett block eller inaktiverar Visual Portfolio.
- **Förhandsvisning:** Lägg till `?lp_preview=1` i adressen till en sida, eller använd länken "Förhandsvisa utan VP" under *Portfolio → Byt från Visual Portfolio*. Då ser ni hur sidan blir utan Visual Portfolio. Det syns bara för inloggade redaktörer.
- **Adresserna behålls:** Medan Visual Portfolio är aktivt sparas dess adresser för projekt, arkiv och kategorier, och de används även efter bytet. Gamla länkar och Google-resultat fortsätter därför att fungera.
- **Byt i egen takt:** Byt block sida för sida. Listan krymper allt eftersom.
- **Inaktivera, radera inte:** När Visual Portfolio inaktiveras ligger dess data kvar, och ni kan aktivera det igen om något ser fel ut. Radera det först när allt är klart.

## Användning

**Block:** Lägg till blocket "Portfolio". Sök på *portfolio*, *bilder* eller *galleri* i blockinfogaren. Blocket frågar sedan vad som ska visas:

- **Välj bilder:** Välj bilder direkt på sidan. Ni kan ladda upp, dra in eller välja från mediabiblioteket. Under *Bilder* i sidopanelen ger ni varje bild en titel, en kategori (som blir filterknappar), en valfri länk och en storlek i rutnätet. Bilder utan länk öppnas i lightboxen. Knappen **Lägg till / ändra bilder** i blockets verktygsrad lägger till fler bilder och ändrar ordningen.
- **Visa projekt:** Visar projekten från Portfolio-menyn, med deras utvalda bild och galleri.

Allt annat (layout, kolumner, hover, filter) ställer ni in i sidopanelen.

**Kortkod:**

```
[lundberg_portfolio layout="grid" columns="3" filter="yes" per_page="9" link="gallery" priority="3"]
[lundberg_portfolio layout="justified" row_height="280" hover="zoom" link="lightbox"]
[lundberg_portfolio layout="carousel" columns="3" category="webb,varumarke" filter="no"]
[lp_gallery]                          ← det aktuella projektets galleri
[lp_gallery ids="12,34,56" layout="justified"]
```

| Attribut | Värden (standard i fetstil) |
|---|---|
| `layout` | **grid**, masonry, justified, carousel |
| `columns` / `columns_tablet` / `columns_mobile` | **3** / **2** / **1** |
| `gap` | mellanrum i px, **16** |
| `ratio` | **4/3**, 1/1, 16/9, 3/4 … eller `auto` (bildens eget format) |
| `row_height` | radhöjd för justified, **280** |
| `count` / `per_page` | max antal (**-1** = alla) / "Visa fler" efter N (**0** = av) |
| `category`, `tag`, `include`, `exclude` | slugs eller ID:n, kommaseparerade |
| `filter` | **yes**, no |
| `orderby` / `order` | **menu_order**, date, title, rand / **ASC**, DESC |
| `hover` | **overlay**, below, zoom, none |
| `link` | **page** (projektsidan), lightbox, gallery (projektets alla bilder), none |
| `meta` | **category**, year, client (kommaseparerat) |
| `priority` | antal bilder som laddas direkt (för rutnät högst upp på sidan) |
| `class` | extra CSS-klass, t.ex. `alignwide` |

**Per projekt** (rutan "Projektdetaljer"): kund, år, uppdrag, länk, storlek i rutnätet (normal, bred, hög, stor) och ett galleri som du sorterar genom att dra bilderna.
Faktarutan och galleriet läggs automatiskt till på projektsidan. Det går att stänga av med `add_filter( 'lp_auto_append', '__return_false' );`.

**Utseende:** Ändra CSS-variablerna i temat, t.ex.

```css
.lp-portfolio { --lp-radius: 0; --lp-filter-bg: #c8102e; --lp-overlay: rgba(0,0,0,.6); }
```

## Hooks för utvecklare

`lp_query_args`, `lp_items`, `lp_auto_append`, `lp_single_gallery_args`, `lp_schema`, `lp_schema_data`, `lp_portfolio_slug`, `lp_vp_fallback_args`.
