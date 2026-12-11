/* Builds tour cards and the tour detail page from tours.js.
   You shouldn't need to edit this file to change tour content. */
(function () {
  const tours = window.TOURS || [];

  const card = (t) => `
    <a class="card" href="tour.html?id=${t.id}">
      <div class="card-img"><img src="${t.image}" alt="${t.title}" loading="lazy"><span class="tag">${t.category}</span></div>
      <div class="card-body">
        <h3>${t.title}</h3>
        <p>${t.summary}</p>
        <div class="card-meta"><span class="price">From <strong>${t.priceFrom}</strong></span><span class="more">View tour →</span></div>
      </div>
    </a>`;

  const featured = document.getElementById("featured-tours");
  if (featured) featured.innerHTML = tours.filter((t) => t.featured).slice(0, 6).map(card).join("");

  const all = document.getElementById("all-tours");
  if (all) all.innerHTML = tours.map(card).join("");

  const detail = document.getElementById("tour-detail");
  if (!detail) return;

  const id = new URLSearchParams(location.search).get("id");
  const t = tours.find((x) => x.id === id);
  if (!t) {
    detail.innerHTML = `<div class="wrap empty"><h1>Tour not found</h1><p>That tour may have moved.</p><a class="btn" href="tours.html">See all tours</a></div>`;
    return;
  }

  // ----- Online booking: the same rules as server/pesapal/book.php -----
  const S = window.SITE;
  const pct = S.depositPercent || 50;
  const parsePrice = (text) => {
    const v = text.trim();
    if (/^free$/i.test(v)) return { currency: null, price: 0 };
    const m = v.match(/^(KES|KSH|KSHS|US\$|USD)\s*([\d,]+(?:\.\d+)?)$/i);
    return m ? { currency: /^U/i.test(m[1]) ? "USD" : "KES", price: Number(m[2].replace(/,/g, "")) } : null;
  };
  const rates = (t.prices || []).map(([label, text]) => ({ label, text, ...parsePrice(text) })).filter((r) => "price" in r);
  const payable = !!(S.paymentsUrl && t.payOnline !== false && rates.length);
  const DAYS = ["sunday", "monday", "tuesday", "wednesday", "thursday", "friday", "saturday"];
  const tourDays = (() => {
    const idx = (t.days || "").split(/\s*[–—-]\s*/).map((p) => DAYS.indexOf(p.trim().toLowerCase()));
    if (!t.days || idx.includes(-1) || idx.length > 2) return [1, 2, 3, 4, 5, 6];
    if (idx.length === 1) return idx;
    const out = [];
    for (let d = idx[0]; ; d = (d + 1) % 7) { out.push(d); if (d === idx[1]) break; }
    return out;
  })();
  const minGroup = parseInt(t.groupSize, 10) || 1;
  const minDate = () => { const d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() + 2); return d; };
  const isoDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
  const money = (n, c) => (c === "USD" ? "US$" + n.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : "KES " + Math.round(n).toLocaleString("en-KE"));

  function quote(form) {
    const d = new FormData(form);
    const lines = rates.map((r, i) => ({ ...r, qty: parseInt(d.get("g" + i), 10) || 0 })).filter((l) => l.qty > 0);
    const guests = lines.reduce((a, l) => a + l.qty, 0);
    if (!guests) return { error: "" };
    if (guests >= 10) return { error: "For groups of 10 or more, please contact us so we can agree a package." };
    if (guests < minGroup) return { error: `This tour is for groups of ${minGroup} or more. For a smaller group, please contact us for a price.` };
    const adults = lines.filter((l) => /adult/i.test(l.label)).reduce((a, l) => a + l.qty, 0);
    if (t.childrenFreeWithAdults && adults >= t.childrenFreeWithAdults) lines.forEach((l) => { if (/child/i.test(l.label)) l.price = 0; });
    const currencies = [...new Set(lines.filter((l) => l.price > 0).map((l) => l.currency))];
    if (!currencies.length) return { error: "There is nothing to pay for this booking. Please send it to us on WhatsApp." };
    const currency = currencies.length === 1 ? currencies[0] : "USD";
    const total = lines.reduce((a, l) => a + l.qty * (l.currency !== currency && l.price > 0 ? Math.round((l.price / S.kesPerUsd) * 100) / 100 : l.price), 0);
    const deposit = currency === "USD" ? Math.round(total * pct) / 100 : Math.round((total * pct) / 100);
    return { currency, total, deposit, mixed: currencies.length > 1 };
  }

  function dateError(value) {
    if (!value) return "Please choose the date of your visit.";
    const d = new Date(value + "T00:00:00");
    if (d < minDate()) return "Please book at least 48 hours ahead. For sooner visits, call or WhatsApp us.";
    if (!tourDays.includes(d.getDay())) return `This tour does not run on ${DAYS[d.getDay()].replace(/^./, (c) => c.toUpperCase())}s. Please choose another day.`;
    return "";
  }

  document.title = `${t.title} | Riara Tea Tours`;
  document.querySelector('meta[name="description"]')?.setAttribute("content", t.summary);
  const facts = [["Duration", t.duration], ["Available", t.days || "By booking"], ["Times", t.times], ["Group size", t.groupSize], ["Languages", t.languages]]
    .filter(([, v]) => v).map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join("");
  const list = (items) => `<ul class="checks">${items.map((i) => `<li>${i}</li>`).join("")}</ul>`;

  detail.innerHTML = `
    <section class="page-banner" style="background-image:url('${t.image}')">
      <div class="wrap">
        <div class="crumbs"><a href="index.html">Home</a> / <a href="tours.html">Tours</a> / ${t.title}</div>
        <h1>${t.title}</h1>
        <p>${t.summary}</p>
      </div>
    </section>
    <section class="section">
      <div class="wrap tour-layout">
        <div>
          <dl class="facts">${facts}</dl>
          <div class="tour-content">
            <h2>About this tour</h2>
            <p>${t.intro}</p>
            ${t.itinerary ? `<h2>The day</h2><ol class="timeline">${t.itinerary.map(([time, what]) => `<li>${time ? `<strong>${time}</strong>` : ""}<span>${what}</span></li>`).join("")}</ol>` : ""}
            <h2>What's included</h2>
            ${list(t.includes)}
            ${t.addons ? `<h2>Optional add-ons</h2>${list(t.addons)}` : ""}
            <h2>Prices</h2>
            <table class="price-table"><tbody>${t.prices.map(([a, b]) => `<tr><td>${a}</td><td>${b}</td></tr>`).join("")}</tbody></table>
            ${t.notes ? `<div class="notes"><strong>Good to know</strong><ul>${t.notes.map((n) => `<li>${n}</li>`).join("")}</ul></div>` : ""}
            ${t.gallery ? `<h2>Gallery</h2><div class="thumbs">${t.gallery.map((g) => `<img src="${g}" alt="" loading="lazy">`).join("")}</div>` : ""}
            ${t.videos ? `<h2>See it in action</h2><div class="videos">${t.videos.map((v) => `<figure><video src="${v.src}" poster="${v.poster || ""}" controls muted playsinline preload="none"></video>${v.caption ? `<figcaption>${v.caption}</figcaption>` : ""}</figure>`).join("")}</div>` : ""}
          </div>
        </div>
        <aside class="sticky">
          <div class="panel" id="book">
            <h3>Book this tour</h3>
            <div class="pay-notice" id="pay-notice" role="status" hidden></div>
            <p>${payable ? `Pay a ${pct}% deposit online to secure your booking, or send us your details and we'll confirm availability.` : "Send us your details and we'll confirm availability."}</p>
            <form class="form" data-enquiry id="book-form">
              <input type="hidden" name="tour" data-label="Tour" value="${t.title}">
              <label>Your name<input name="name" data-label="Name" required autocomplete="name"></label>
              <label>Phone<input name="phone" data-label="Phone" type="tel" required autocomplete="tel"></label>
              ${payable ? `<label>Email (needed to pay online, for your receipt)<input name="email" data-label="Email" type="email" autocomplete="email"></label>` : ""}
              <label>Date<input name="date" data-label="Preferred date" type="date"${payable ? ` min="${isoDate(minDate())}"` : ""}></label>
              ${rates.length
                ? `<fieldset class="guests"><legend>Guests</legend>${rates.map((r, i) => `
                    <label class="guest-row"><span>${r.label}<small>${r.text}</small></span><input name="g${i}" data-label="${r.label}" type="number" min="0" max="9" inputmode="numeric" placeholder="0"></label>`).join("")}
                  </fieldset>`
                : `<label>People<input name="people" data-label="Number of people" type="number" min="1" value="2"></label>`}
              <label>Message (optional)<textarea name="message" data-label="Message" rows="3"></textarea></label>
              ${payable ? `<div class="pay-box">
                <div class="quote" aria-live="polite"></div>
                <button class="btn" type="submit" value="pay">Pay ${pct}% deposit</button>
                <p class="pay-methods">M-Pesa · Airtel Money · Visa · Mastercard, securely through Pesapal</p>
                <p class="pay-error" aria-live="polite"></p>
              </div>` : ""}
              <button class="btn btn-wa" type="submit" value="whatsapp">${window.ICONS.wa} Send via WhatsApp</button>
              <p class="form-alt">or <button type="submit" value="email">send by email</button></p>
            </form>
          </div>
        </aside>
      </div>
    </section>`;

  const form = document.getElementById("book-form");
  if (payable) {
    const box = form.querySelector(".pay-box");
    const quoteEl = box.querySelector(".quote");
    const err = box.querySelector(".pay-error");
    const btn = box.querySelector("[value=pay]");
    const showQuote = () => {
      const q = quote(form);
      err.textContent = "";
      quoteEl.innerHTML = q.error === undefined
        ? `<div><span>Total</span><span>${money(q.total, q.currency)}</span></div>
           <div class="quote-due"><span>Deposit now (${pct}%)</span><strong>${money(q.deposit, q.currency)}</strong></div>
           <div><span>Balance on arrival</span><span>${money(q.total - q.deposit, q.currency)}</span></div>
           ${q.mixed ? `<small>Charged in US$; KES prices converted at ${S.kesPerUsd} KES per US$.</small>` : ""}`
        : q.error ? `<small>${q.error}</small>` : "";
    };
    form.addEventListener("input", showQuote);
    showQuote();

    form.addEventListener("submit", async (e) => {
      if (!e.submitter || e.submitter.value !== "pay") return;
      e.preventDefault();
      if (!form.reportValidity()) return;
      const d = new FormData(form);
      const q = quote(form);
      const problem = dateError(d.get("date")) || (q.error === "" ? "Please add the number of guests." : q.error);
      if (problem) { err.textContent = problem; return; }
      if (!d.get("email")) {
        err.textContent = "Please enter your email address so we can send your receipt.";
        form.querySelector("[name=email]").focus();
        return;
      }
      const guests = {};
      rates.forEach((r, i) => { const n = parseInt(d.get("g" + i), 10); if (n > 0) guests[r.label] = n; });
      const label = btn.textContent;
      btn.disabled = true;
      btn.textContent = "Opening secure payment…";
      try {
        const res = await fetch(S.paymentsUrl + "/book.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ tour: t.id, date: d.get("date"), guests, name: d.get("name"), phone: d.get("phone"), email: d.get("email") || "", notes: d.get("message") || "" }),
        });
        const out = await res.json().catch(() => ({}));
        if (!res.ok || !out.redirect_url) throw new Error(out.error || "We could not start the payment.");
        const dateText = new Date(d.get("date") + "T00:00:00").toLocaleDateString("en-GB", { weekday: "long", day: "numeric", month: "long", year: "numeric" });
        window.saveReceipt(out.ref, [
          `Tour: ${t.title}`,
          `Date: ${dateText}${t.times ? ` (${t.times})` : ""}`,
          "",
          ...rates.map((r) => [r, guests[r.label]]).filter(([, n]) => n).map(([r, n]) => `• ${n} × ${r.label} (${r.text})`),
          "",
          `Total: ${money(q.total, q.currency)}`,
          `Deposit paid (${pct}%): ${money(q.deposit, q.currency)}`,
          `Balance on arrival: ${money(q.total - q.deposit, q.currency)}`,
          "",
          `Name: ${d.get("name")}`,
          `Phone: ${d.get("phone")}`,
          `Email: ${d.get("email")}`,
          d.get("message") ? `Message: ${d.get("message")}` : null,
        ].filter((x) => x !== null).join("\n"));
        location.href = out.redirect_url;
      } catch (ex) {
        err.textContent = (ex.message || "We could not start the payment.") + " You can also send your booking by WhatsApp below.";
        btn.disabled = false;
        btn.textContent = label;
      }
    });
  }

  // Guests come back here from Pesapal with ?payment=…&ref=…
  const params = new URLSearchParams(location.search);
  const result = params.get("payment");
  const notice = document.getElementById("pay-notice");
  const msgs = {
    success: ["Thank you, your deposit was received.", "We'll contact you shortly to confirm your visit. The balance is paid when you arrive."],
    pending: ["Your payment is being processed.", "If you completed the payment, we'll confirm by phone. If not, you can try again below."],
    failed: ["Your payment didn't go through.", "Nothing was charged. Please try again, or send your booking by WhatsApp."],
    cancelled: ["Payment cancelled.", "You can try again whenever you're ready."],
  };
  if (result && msgs[result] && notice) {
    const ref = (params.get("ref") || "").replace(/[^A-Z0-9-]/gi, "");
    notice.innerHTML = `<strong>${msgs[result][0]}</strong>${msgs[result][1]}${ref ? `<br><small>Booking reference: ${ref}</small>` : ""}` + (result === "success" ? window.receiptButton(ref, "tour booking") : "");
    notice.classList.toggle("is-failed", result === "failed");
    notice.hidden = false;
    history.replaceState(null, "", `${location.pathname}?id=${encodeURIComponent(t.id)}`);
    document.getElementById("book").scrollIntoView({ block: "start" });
  }
})();
