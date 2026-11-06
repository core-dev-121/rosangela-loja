# Launch checklist (rosangelaotica.com.br)

State on 2026-11-03: store live but hidden from Google (`blog_public=0`), Mercado Pago in production mode with Pix, card and boleto **switched off**, real e-mail (SPF/DKIM/DMARC pass), 9 real sunglasses, shipping still the R$ 35 placeholder.

## A. Blocked on the client's answers

| Item | What to do when Pedro answers |
| --- | --- |
| Installments | **Decided 2026-11-05: up to 6x interest-free, min R$ 50; set live.** The site only displays it: Pedro must offer 6x sem juros in his Mercado Pago account (the plugin has no max-installments setting), or customers pay interest at checkout. Confirm before launch |
| Pix discount | **Decided: 5%, set live** (theme fee when Pix is chosen). Do not also set the Mercado Pago plugin's own Pix discount (it would apply twice) |
| Shipping | **Decided: free pickup + Correios with calculated price** (needs box size and a Melhor Envio account in the CNPJ). See "Shipping" below. Replace the "Envio pelos Correios (valor provisório)" flat R$ 35 before launch |
| Free-shipping threshold | Shipping method option "free above" once a method is chosen |
| Warranty / policies | Policy brackets in `politicas/politicas.md`, then `python politicas/build.py` and redeploy the pages |
| Autenticidade page | Confirm the store really gives certificate + serial number on the invoice for every watch |

## B. Can be done before the answers

- [x] **Product package data** (2026-11-06): provisional standard box 20 × 12 × 8 cm, 0,5 kg (Pedro agreed; he is choosing a real box). Stored in option `rosangela_package`, applied to all products by `loja/tools/embalagem-remote.php` (`wp --user=1 eval-file ~/embalagem-remote.php L W H KG`), and the importer applies it to new products. Hidden from the product page.
- [ ] **Melhor Envio** 3.0.8 installed and active on live (2026-11-06; checkout unchanged, no duplicate fields because the Brazil fields plugin is detected). Pedro connects his account at WooCommerce > Melhor Envio. Then: check quotes in cart/product page for a few CEPs, declared value/insurance on, then disable the flat-rate placeholder.
- [ ] **Plugin updates** (auto-update is off): Cart Abandonment 2.2.2, Hostinger 3.0.80, LiteSpeed Cache 7.9.3. Update on the live site, then run the checks in D.
- [ ] Give Pedro his own administrator user (his e-mail needed); stop using the shared login for him.
- [ ] Put the final home banner and "A Loja" photos in when they arrive (the hero is still the drawn watch).
- [ ] Remove or keep the disabled gateways (cheque "Pedido de teste", bacs, cod): they are off, harmless.

## C. Launch day (needs the client's OK)

1. Backup in hPanel (Backups > Generate now).
2. `bash loja/tools/lancar.sh` — asks for confirmation, then: `blog_public=1` (removes noindex), Pix/card/boleto ON, cache flush.
3. Check as a visitor: robots meta says `index`, `https://rosangelaotica.com.br/wp-sitemap.xml` returns 200, checkout shows Pix/card/boleto.
4. Mercado Pago: the credentials were pasted in the chat on 2026-10-30. At launch Pedro must **renew** them (Credenciais de produção > renovar) and send the new pair only through a one-time link, then `bash loja/tools/mercadopago.sh credenciais`.
5. Google Search Console: add the property (DNS TXT at Registro.br or the HTML tag), submit `wp-sitemap.xml`. Pedro or the freelancer adds the TXT; ask Pedro to confirm the full DNS list afterwards.
6. Optional but recommended: Pedro makes one real purchase of the cheapest item with his own card, then refunds it.

## D. Checks after any change

- Home, a product, cart, checkout, My Account load (HTTP 200, no PHP warnings).
- Order e-mail arrives in the inbox and has no `Mercado Pago:` note duplicates.
- Lighthouse mobile (last: home 80, product 88, shop 96; accessibility and best practices 100).

## Shipping

Options, from simplest to most capable:

| Option | Cost | Needs | Notes |
| --- | --- | --- | --- |
| **Flat rate per region** (WooCommerce zones: MT, Centro-Oeste, rest of Brazil) | Free | Pedro's price table | No integration, no risk. Good if sunglasses and watches are small and similar. Prices are guesses, not real quotes |
| **Melhor Envio plugin** (`melhor-envio-cotacao`, free) | Pay only per label from the Melhor Envio balance | A Melhor Envio account, weight and dimensions on every product | Quotes Correios plus private carriers at the cart, label printing, tracking. Version 3.0.8 (updated 2026-10-28), 10,000+ installs but rating 2.2/5 on wordpress.org; 3.0.7 had reported problems (SSL verification, webhook loop) that the 3.0.8 changelog says are fixed (not verified by us). Test on the local copy and on the live site with a full checkout before trusting it |
| Correios plugin by Claudio Sanches | Free | A Correios contract under the CNPJ (Bronze 1 or higher) | Last tested with WordPress 6.7 and WooCommerce 8.6; wordpress.org flags it as possibly unmaintained. Not recommended |
| Free shipping + local pickup only | Free | Nothing | Possible for the first weeks while Pedro decides |

Recommendation: start with flat rates or Melhor Envio depending on how many different destinations Pedro expects, and decide with his answers. Insured shipping matters here: these are items of R$ 2.500 to R$ 4.700, so declared value must be on and the carrier must cover it.
