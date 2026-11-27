# GlocalSaino Auctions Displayed by Shortcodes

Plugin gratuito de subastas directas e inversas por shortcode. Publicado en WordPress.org. **Repo público.**

- Versión 1.4.1 (sin publicar: en WordPress.org la última es la 1.4.0). Prefijos: clases `GSADS_`; globales WP `glocalsaino_auction*` / `glocalsaino_bid*`; JS `glocalsainoAuction`; CSS `gsads-`.
- Shortcodes: `[glocalsaino_auction id=""]` (caja de puja), `[glocalsaino_auctions category="" limit=""]` (galería).
- MVC: `includes/`, `models/`, `views/` (cada vista envuelta en una closure con `$auction_id` para cumplir PrefixAllGlobals).
- Pujar requiere usuario conectado. Puja como invitado y depósitos = add-on de pago `glocalsaino-guest-bidding-and-deposits` (hooks de extensión desde 1.4.0, p. ej. filtro `glocalsaino_auction_settings_tabs`).
- Apariencia: colores como variables CSS `--gsads-*`, textos sobreescribibles con `GSADS_Auction_Helper::text( $key, $default )`, CSS propio eliminado en 1.3.0.
- Página Extensions en `includes/class-gsads-settings.php` (`render_extension_card`); iconos en `assets/img/`.
- Los assets del front se encolan en `wp_enqueue_scripts` con `has_shortcode()`; el encolado dentro del shortcode queda como respaldo.
- Zip: `git -C ~/proyectos/wordpress/glocalsaino-auctions-displayed-by-shortcodes archive --format=zip --prefix=glocalsaino-auctions-displayed-by-shortcodes/ -o ~/Desktop/glocalsaino-auctions-displayed-by-shortcodes-<versión>.zip HEAD` (ver ~/.claude/CLAUDE.md).
