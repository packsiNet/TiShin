# Storefront design system

The Phase 2 foundation uses warm ivory, deep plum ink, wine actions, and a muted champagne accent. This is a working presentation preset. Settings also expose palette options derived from the three Phase 1 boards. Collection photography remains subject to the selected direction.

| Token role | Foundation value |
| --- | --- |
| Canvas, paper, panel | `#FAF7F4`, `#FFFDFA`, `#F1E7DF` |
| Ink, secondary text | `#291824`, `#68555E` |
| Action, action hover, action text | `#632C46`, `#462034`, `#FFF8F6` |
| Visible focus, control boundary | `#7F3857`, `#87717C` |
| Decorative accent | `#C5A477` |
| Body, interface, and display | Self-hosted IRANSansX Regular (400) and Bold (700) in all palettes |
| Controls and corners | 44 CSS px minimum target for custom primary controls, squared corners |
| Layout | 12-column CSS grid, 85 rem maximum content width, fluid inline gutter, 72 ch reading measure |
| Motion | 160 ms interface color response, 320 ms optional editorial entrance |

Cards span 12 columns below 36 rem, six at 36 rem, and four at 61 rem. The hero stacks through mobile and splits at 48 rem. The desktop header appears at 61 rem on an input capable of hover. The native disclosure remains available at other widths, including large touch devices. Theme styles use logical CSS properties for layout and WordPress controls document direction. Mixed-script SKUs and the brand lockup preserve directional isolation where needed.

## Reusable components

- **Header and footer** render assigned WordPress menus, optionally show configured announcements, and rely on published WooCommerce pages for actions. They use inline decorative icons with accessible link names.
- **Hero** accepts a title, description, attachment ID and action. WordPress supplies responsive image markup for the attachment and the featured hero receives eager loading. The layout works without media.
- **Section heading and action** render semantic headings and links. An action with no valid URL or label is omitted.
- **Entry grid and card** use the current WordPress query, normal links, thumbnails and excerpts. WooCommerce retains its own catalog and product markup.
- **Search, empty states and forms** use plain native HTML, visible focus, screen-reader labels, and editor content as appropriate.

## Motion contract

`data-luxe-motion="enter"` opts a component into a one-time local entrance using Intersection Observer and the Web Animations API. The default DOM is visible. The script begins near full opacity and animates opacity and a small vertical translation. Reduced motion disables the entrance, and switching the preference on cancels an active animation. Header details render and toggle natively. JavaScript adds mutual exclusion, Escape handling and focus restoration. Larger scroll-driven scenes and campaign transitions can extend this system in Phase 3.

The storefront and editor load IRANSansX from the theme’s `assets/fonts/IRANSansX` directory. Both weights use WOFF2 with WOFF as a fallback.
