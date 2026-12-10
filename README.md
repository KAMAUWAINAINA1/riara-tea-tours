# Riara Tea Tours website

Static HTML/CSS/JS site for [Riara Tea Tours](https://www.riarateatours.co.ke), Limuru, Kenya.
It needs no build step or database and is hosted free on GitHub Pages.

## How to edit

| I want to change… | Edit this file |
|---|---|
| Phone, email, WhatsApp, address, hours, social links, top banner | `assets/js/config.js` |
| Add / remove / change a tour, prices, photos | `assets/js/tours.js` |
| Shop products, prices (KES), product photos | `assets/js/products.js` |
| Menu links, footer | `assets/js/layout.js` (the `NAV` list at the top) |
| Colours and fonts | `assets/css/style.css` (the `:root` block at the top) |
| Home, Our Story, About Us (team), Shop, FAQ, Contact, Policies text | the matching `.html` file |
| Photos | drop into `assets/img/` and reference by filename |

**Adding a tour:** copy one `{ ... }` block in `tours.js`, give it a new `id`, and edit the text.
It appears on the Tours page automatically, gets its own page at `tour.html?id=<id>`,
and is added to the booking form dropdown and the footer.

## Preview locally

```sh
python3 -m http.server 8000
# open http://localhost:8000
```

## Online payments (Pesapal)

Payments go through Pesapal (M-Pesa, Airtel Money, Visa/Mastercard).

- **Shop:** visitors pay for their tea online, or send the order by WhatsApp or email.
  Delivery is arranged afterwards.
- **Tours:** on each tour page, guests choose a date and the number of guests per price, then
  pay the deposit (`depositPercent` in `config.js`, 50% per our policy) and the balance on
  arrival. Online booking needs at least 48 hours' notice, fewer than 10 guests, a day the tour
  runs (`days`) and at least the smallest group (`groupSize`). KES prices are charged in KES and
  US$ prices in US$. If one booking mixes both, it's charged in US$ at `kesPerUsd`. The WhatsApp
  and email booking options still work for everything, including schools (`payOnline: false`).

Prices always come from the live `products.js` and the `prices` table in `tours.js`, so
editing a price there is enough.

GitHub Pages can't keep the Pesapal secret key, so payments go through small PHP files in
`server/pesapal/`, hosted on the cPanel server at `pay.riarateatours.co.ke`.

**Setting it up (once):**
1. cPanel → Domains: create `pay.riarateatours.co.ke` (Zone Editor gets an A record to
   102.130.123.32), then run AutoSSL so it has HTTPS.
2. Upload everything in `server/pesapal/` to that subdomain's folder.
3. Copy `config.sample.php` to `config.php` there and fill in the Pesapal consumer key and
   secret (Pesapal dashboard → Invoices → My Invoices → Settings; the newer Developer
   Settings page shows them blank), set `'live' => true`, and point `data_dir` outside public_html.
4. In `assets/js/config.js` set `paymentsUrl` to `https://pay.riarateatours.co.ke` and push.

When a payment goes through, an email goes to info@riarateatours.co.ke (and a receipt to the
customer if they gave an email). Each payment is also saved as a JSON file in `data_dir`, and
it appears in the Pesapal dashboard.

## Enquiries

The contact page form and the tour pages' WhatsApp/email buttons open WhatsApp (or the
visitor's email app) with a pre-filled message.

## Publishing

Every push to `main` goes live on GitHub Pages within a minute or two.
