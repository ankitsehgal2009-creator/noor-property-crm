/*
 * NOOR Property Capture — page reader.
 * Runs in the page (isolated world) and returns the property listings the page is SHOWING the person.
 * It reads three things and merges them: structured data (JSON-LD), the app state some portals embed
 * (passed in from the page), and the visible listing cards. It never clicks, submits or reveals anything.
 */
(() => {
  if (globalThis.PCRMReader) return;

  const PRICE_RE = /(?:₹|rs\.?|inr)\s*[\d.,]+\s*(?:cr(?:ore)?s?|lacs?|lakhs?|l|k)?\.?(?!\s*\/\s*sq)|\b[\d]+(?:\.\d+)?\s*(?:cr(?:ore)?s?|lacs?|lakhs?)\b\.?/i;
  const AREA_RE = /(\d[\d,]*(?:\.\d+)?)\s*(sq\.?\s*ft\.?|sqft|square\s*feet|sq\.?\s*yards?|sq\.?\s*yd\.?|sqyd|gaj|sq\.?\s*m(?:eters?|tr)?\.?|sqm|acres?|marlas?|kanals?)/i;
  const BHK_RE = /\b(\d{1,2})\s*(?:bhk|rk)\b|\b(\d{1,2})\s*(?:bed(?:room)?s?)\b/i;
  const PHONE_RE = /(?:\+91[\s-]?|\b0)?\b[6-9]\d{2}[\s-]?\d{3}[\s-]?\d{4}\b/g;
  const POSSESSION_RE = /(ready to move|under construction|new launch|possession\s*(?:by|in|from|:)?\s*[a-z]{3,9}\.?\s*'?\d{2,4}|immediately available|available from\s*[a-z0-9 ,']{3,20})/i;
  const POSTER_RE = /\b([Oo]wner|OWNER|[Dd]ealer|DEALER|[Aa]gent|AGENT|[Bb]uilder|BUILDER|[Bb]roker|[Dd]eveloper)\b\s*[:\-–]\s*([A-Z][A-Za-z.&']*(?: [A-Z][A-Za-z.&']*){0,4})/;
  const LISTING_TYPES = /^(Apartment|House|SingleFamilyResidence|Residence|Accommodation|RealEstateListing|Offer|Product|Place|LandmarksOrHistoricalBuildings|Room|Suite|ApartmentComplex|GatedResidenceCommunity)$/i;

  const clean = (s) => (s == null ? '' : String(s).replace(/\s+/g, ' ').trim());
  const textOf = (el) => clean(el && (el.innerText || el.textContent));
  const abs = (u) => { try { return u ? new URL(u, location.href).href : ''; } catch { return ''; } };
  const keyOf = (u) => { try { const x = new URL(u); return (x.hostname.replace(/^www\./, '') + x.pathname.replace(/\/+$/, '')).toLowerCase() + (/[?&](id|pid|propid|property_id|listing)=/i.test(x.search) ? x.search : ''); } catch { return u; } };
  const sameSite = (u) => { try { const h = new URL(u).hostname.replace(/^www\./, ''); const me = location.hostname.replace(/^www\./, ''); return h === me || h.endsWith('.' + me) || me.endsWith('.' + h); } catch { return false; } };
  const isJunkLink = (h) => !h || /^(javascript:|mailto:|tel:|whatsapp:|sms:|#)/i.test(h) || /\/(login|signin|register|post-property|contact-us|help|faq)\b/i.test(h);

  function matchRule(rules) {
    const host = location.hostname.replace(/^www\./, '');
    return (rules || []).find((r) => r && r.host && (host === r.host || host.endsWith('.' + r.host))) || {};
  }

  function firstMatch(re, s) { const m = re.exec(s || ''); return m ? clean(m[0]) : ''; }

  function phonesIn(el, text) {
    const out = new Set();
    el.querySelectorAll('a[href^="tel:"]').forEach((a) => out.add(a.getAttribute('href').slice(4)));
    (text.match(PHONE_RE) || []).forEach((p) => out.add(p));
    return [...out].map((p) => p.replace(/[^\d+]/g, '')).filter((p) => p.replace(/\D/g, '').length >= 10 && !/x/i.test(p)).slice(0, 3);
  }

  function imageIn(el) {
    for (const img of el.querySelectorAll('img, source')) {
      const cands = [img.getAttribute('data-src'), img.getAttribute('data-lazy-src'), img.getAttribute('data-original'), img.currentSrc, img.getAttribute('src'),
        (img.getAttribute('srcset') || img.getAttribute('data-srcset') || '').split(',').pop().trim().split(' ')[0]];
      for (const c of cands) {
        const u = abs(c);
        if (/^https?:/.test(u) && !/\.svg(\?|$)|data:|placeholder|blank|logo|icon|sprite|loader/i.test(u)) return u;
      }
    }
    const bg = el.querySelector('[style*="background-image"]');
    const m = bg && /url\(["']?([^"')]+)/.exec(bg.getAttribute('style'));
    return m ? abs(m[1]) : '';
  }

  function bestLink(card, rule) {
    if (rule.link) { const a = card.querySelector(rule.link); if (a) return abs(a.getAttribute('href') || a.dataset.href); }
    if (card.tagName === 'A' && !isJunkLink(card.getAttribute('href'))) return abs(card.getAttribute('href'));
    let best = '', score = -1;
    for (const a of card.querySelectorAll('a[href]')) {
      const h = a.getAttribute('href');
      if (isJunkLink(h)) continue;
      const u = abs(h);
      if (!/^https?:/.test(u)) continue;
      let s = 0;
      if (a.querySelector('h1,h2,h3,h4') || a.closest('h1,h2,h3,h4')) s += 3;
      if (textOf(a).length > 15) s += 2;
      if (/\d{5,}|[-_/]p?id[-_=]?\d+|propid|property-detail|\/pdp|-r\d+|spid/i.test(u)) s += 2;
      if (sameSite(u)) s += 1;
      if (/\/(search|srp|listing|property-for|buy|rent)\/?$/i.test(new URL(u).pathname)) s -= 2;
      if (s > score) { score = s; best = u; }
    }
    if (!best) {
      const d = card.querySelector('[data-href],[data-url],[data-link]') || card;
      best = abs(d.getAttribute && (d.getAttribute('data-href') || d.getAttribute('data-url') || d.getAttribute('data-link')));
    }
    return best;
  }

  function pick(card, sel) { if (!sel) return ''; try { return textOf(card.querySelector(sel)); } catch { return ''; } }

  function byClass(card, re) {
    for (const el of card.querySelectorAll('[class]')) {
      if (re.test(typeof el.className === 'string' ? el.className : '') && textOf(el).length < 160 && textOf(el).length > 2) return textOf(el);
    }
    return '';
  }

  function priceIn(card, rule) {
    const fromRule = pick(card, rule.price);
    if (fromRule) return firstMatch(PRICE_RE, fromRule) || fromRule;
    // the smallest element whose own text is a price, so "₹5,500 per sq.ft" next to it is not taken
    for (const el of card.querySelectorAll('*')) {
      if (el.children.length > 3) continue;
      const t = textOf(el);
      if (t.length < 40 && PRICE_RE.test(t) && !/\/\s*sq|per\s*sq|emi/i.test(t)) return firstMatch(PRICE_RE, t);
    }
    return firstMatch(PRICE_RE, textOf(card));
  }

  function fromCard(card, rule) {
    const text = textOf(card);
    const url = bestLink(card, rule);
    if (!url) return null;
    let title = pick(card, rule.title);
    if (!title) {
      const h = card.querySelector('h1,h2,h3,h4,[class*="title" i],[class*="heading" i]');
      title = textOf(h) || clean(card.querySelector('a[title]')?.getAttribute('title')) || clean(String(card.innerText || card.textContent).split(/\n/).find((l) => l.trim()));
    }
    const poster = pick(card, rule.posted_by) || byClass(card, /(owner|agent|dealer|seller|posted|broker|builder)/i) || '';
    const pm = POSTER_RE.exec(poster || text);
    const extra = {};
    const furn = /(semi[- ]furnished|fully furnished|furnished|unfurnished)/i.exec(text); if (furn) extra.Furnishing = clean(furn[1]);
    const floor = /(\d+(?:st|nd|rd|th)?\s*(?:of|out of)\s*\d+\s*floors?|ground floor)/i.exec(text); if (floor) extra.Floor = clean(floor[1]);
    const facing = /((?:north|south|east|west)(?:[- ](?:east|west))?)\s*facing/i.exec(text); if (facing) extra.Facing = clean(facing[1]);
    const carpet = /carpet\s*area\s*:?\s*(\d[\d,.]*\s*(?:sq\.?\s*ft|sqft|sq\.?\s*m|sq\.?\s*yd))/i.exec(text); if (carpet) extra['Carpet area'] = clean(carpet[1]);
    const desc = pick(card, rule.description) || byClass(card, /(desc|summary|about)/i);
    return {
      url,
      title: clean(title).slice(0, 250),
      price_text: priceIn(card, rule),
      bhk: (BHK_RE.exec(pick(card, rule.bhk) || title + ' ' + text) || []).slice(1).find(Boolean) || '',
      area_text: firstMatch(AREA_RE, pick(card, rule.area) || text),
      location: pick(card, rule.location) || byClass(card, /(locality|location|address|loc\b|place)/i),
      possession: firstMatch(POSSESSION_RE, pick(card, rule.possession) || text),
      posted_by: (pm ? clean(pm[1]).replace(/^./, (c) => c.toUpperCase()) : clean(poster)).slice(0, 120),
      contact_name: pm && pm[2] ? clean(pm[2]) : '',
      phones: phonesIn(card, pick(card, rule.phone) || text),
      image: rule.image ? abs(card.querySelector(rule.image)?.getAttribute('src')) : imageIn(card),
      description: desc.slice(0, 400),
      extra,
    };
  }

  /* ---------- finding the cards ---------- */

  function classes(el) {
    return (typeof el.className === 'string' ? el.className : '').split(/\s+/).filter((c) => c && !/\d|active|selected|hover|odd|even|first|last|hidden|show/i.test(c));
  }

  /** Same tag, and either share a class or neither has one: how listing cards in one result list look. */
  function similar(a, b) {
    if (a.tagName !== b.tagName) return false;
    const ca = classes(a), cb = classes(b);
    if (!ca.length && !cb.length) return true;
    return ca.some((c) => cb.includes(c));
  }

  function heuristicCards() {
    const priceEls = [];
    for (const el of document.body.querySelectorAll('span,div,p,strong,b,td,h3,h4,li,label')) {
      if (el.children.length > 4) continue;
      const t = textOf(el);
      if (t.length && t.length < 50 && PRICE_RE.test(t) && !/\/\s*sq|per\s*sq|emi/i.test(t)) priceEls.push(el);
    }
    const found = new Set();
    for (const pe of priceEls) {
      let a = pe;
      for (let depth = 0; depth < 14 && a && a !== document.body; depth++, a = a.parentElement) {
        const p = a.parentElement;
        if (!p) break;
        const len = textOf(a).length;
        if (len < 30) continue;
        if (len > 5000) break;
        const siblings = [...p.children].filter((c) => similar(c, a)).length;
        if (siblings >= 2 && (a.matches('a[href]') || a.querySelector('a[href]'))) { found.add(a); break; }
      }
    }
    // keep the innermost cards only
    const list = [...found];
    return list.filter((c) => !list.some((o) => o !== c && c.contains(o)));
  }

  function domItems(rule) {
    let cards = [];
    if (rule.card) { try { cards = [...document.querySelectorAll(rule.card)].filter((c) => textOf(c).length > 30); } catch { cards = []; } }
    if (cards.length < 2) cards = heuristicCards();
    return cards.map((c) => fromCard(c, rule)).filter((i) => i && (i.price_text || i.bhk || i.area_text));
  }

  /* ---------- JSON-LD ---------- */

  function ldItems() {
    const out = [];
    const visit = (o, depth = 0) => {
      if (!o || typeof o !== 'object' || depth > 8) return;
      if (Array.isArray(o)) { o.forEach((x) => visit(x, depth + 1)); return; }
      if (o['@graph']) visit(o['@graph'], depth + 1);
      if (o.itemListElement) visit((Array.isArray(o.itemListElement) ? o.itemListElement : [o.itemListElement]).map((e) => e.item || e), depth + 1);
      const types = [].concat(o['@type'] || []);
      if (types.some((t) => LISTING_TYPES.test(t)) && (o.url || o['@id'])) {
        const offer = [].concat(o.offers || [])[0] || (types.includes('Offer') ? o : {});
        const addr = o.address || (o.contentLocation && o.contentLocation.address) || offer.availableAtOrFrom?.address || {};
        const size = o.floorSize || {};
        const price = offer.price || offer.lowPrice || o.price;
        out.push({
          url: abs(o.url || o['@id']),
          title: clean(o.name),
          price_text: price ? (/₹|rs|cr|lac|lakh/i.test(String(price)) ? String(price) : '₹' + price) : '',
          bhk: o.numberOfBedrooms || o.numberOfRooms || '',
          area_text: size.value ? `${size.value} ${size.unitText || size.unitCode || 'sq ft'}`.replace(/FTK/i, 'sq ft').replace(/MTK/i, 'sq m') : '',
          locality: clean(addr.addressLocality || addr.streetAddress),
          city: clean(addr.addressRegion),
          image: abs([].concat(o.image || [])[0]?.url || [].concat(o.image || [])[0]),
          description: clean(o.description).slice(0, 400),
        });
      }
    };
    document.querySelectorAll('script[type="application/ld+json"]').forEach((s) => { try { visit(JSON.parse(s.textContent)); } catch { /* ignore broken blocks */ } });
    return out.filter((i) => i.url && sameSite(i.url) && i.url.split('#')[0] !== location.href.split('#')[0]);
  }

  /* ---------- embedded app state (Next.js / Redux) ---------- */

  const KEYS = {
    url: ['url', 'propertyurl', 'detailurl', 'pdpurl', 'seourl', 'shareurl', 'canonicalurl', 'propurl', 'link', 'landingurl', 'href', 'listingurl'],
    title: ['title', 'propertytitle', 'heading', 'prop_heading', 'name', 'projectname', 'listingtitle', 'displayname'],
    price_text: ['formattedprice', 'pricedisplay', 'displayprice', 'price_label', 'pricelabel', 'pricestring', 'pricetext', 'price', 'expectedprice', 'rent', 'minprice', 'priceinwords'],
    bhk: ['bedrooms', 'bedroom', 'bhk', 'noofbedrooms', 'bedroomnum', 'bedroomcount', 'bed'],
    area_text: ['areastring', 'superarea', 'carpetarea', 'builtuparea', 'plotarea', 'area', 'size', 'coveredarea'],
    locality: ['locality', 'localityname', 'locality_name', 'localitylabel', 'sublocality'],
    city: ['city', 'cityname', 'city_name'],
    location: ['displayaddress', 'address', 'location', 'fulladdress'],
    posted_by: ['postedby', 'ownername', 'agentname', 'dealername', 'sellername', 'contactname', 'buildername', 'companyname', 'advertisername', 'listedby'],
    phone: ['phone', 'mobile', 'contactnumber', 'phonenumber', 'mobileno', 'contact'],
    image: ['image', 'imageurl', 'coverimage', 'thumbnail', 'mainimage', 'photo', 'thumbimage', 'coverphoto'],
    possession: ['possession', 'possessionstatus', 'availability', 'constructionstatus', 'possessiondate'],
  };
  const scalar = (v) => {
    if (v == null) return '';
    if (typeof v === 'object') return v.url || v.src || v.name || v.label || v.displayValue || v.value || v.text || '';
    return String(v);
  };
  function mapState(o) {
    const lower = {};
    for (const k of Object.keys(o)) lower[k.toLowerCase()] = o[k];
    const get = (f) => { for (const k of KEYS[f]) if (lower[k] != null && lower[k] !== '') return scalar(lower[k]); return ''; };
    const url = get('url');
    if (!url || /^(javascript|#)/.test(url)) return null;
    let price = get('price_text');
    if (/^\d+(\.\d+)?$/.test(price)) price = '₹' + price;
    return { url: abs(url), title: clean(get('title')), price_text: clean(price), bhk: get('bhk'), area_text: clean(get('area_text')), locality: clean(get('locality')),
      city: clean(get('city')), location: clean(get('location')), posted_by: clean(get('posted_by')), phones: get('phone') ? [get('phone')] : [], image: abs(get('image')), possession: clean(get('possession')) };
  }
  function stateItems(states) {
    const out = [];
    let budget = 400000; // objects visited
    const looksLikeListing = (o) => {
      if (!o || typeof o !== 'object' || Array.isArray(o)) return false;
      const ks = Object.keys(o).map((k) => k.toLowerCase());
      return ks.some((k) => KEYS.price_text.includes(k)) && ks.some((k) => KEYS.url.includes(k));
    };
    const walk = (v, depth) => {
      if (budget-- < 0 || depth > 14 || !v || typeof v !== 'object') return;
      if (Array.isArray(v)) {
        const objs = v.filter((x) => x && typeof x === 'object');
        if (objs.length >= 2 && objs.filter(looksLikeListing).length >= Math.max(2, objs.length * 0.6)) {
          objs.forEach((x) => { const m = mapState(x); if (m) out.push(m); });
          return;
        }
        v.forEach((x) => walk(x, depth + 1));
        return;
      }
      for (const k in v) walk(v[k], depth + 1);
    };
    for (const s of states || []) { try { walk(typeof s === 'string' ? JSON.parse(s) : s, 0); } catch { /* not JSON */ } }
    document.querySelectorAll('script#__NEXT_DATA__, script[type="application/json"]').forEach((s) => {
      if (s.textContent.length < 5_000_000) { try { walk(JSON.parse(s.textContent), 0); } catch { /* ignore */ } }
    });
    return out.filter((i) => /^https?:/.test(i.url) && sameSite(i.url) && (i.price_text || i.bhk || i.area_text));
  }

  /* ---------- paging and challenges ---------- */

  function nextUrl(rule) {
    const cands = [];
    if (rule.next) { try { document.querySelectorAll(rule.next).forEach((a) => cands.push(a.getAttribute('href'))); } catch { /* bad selector */ } }
    document.querySelectorAll('link[rel="next"], a[rel="next"], a[aria-label*="next" i], a[title*="next" i]').forEach((a) => cands.push(a.getAttribute('href')));
    document.querySelectorAll('a[href]').forEach((a) => { if (/^\s*(next|next page|›|»|>|>>)\s*$/i.test(textOf(a))) cands.push(a.getAttribute('href')); });
    for (const c of cands) {
      const u = abs(c);
      if (/^https?:/.test(u) && !isJunkLink(c) && sameSite(u) && u.split('#')[0] !== location.href.split('#')[0]) return u;
    }
    // ?page=2 / -page-2 / /page/2 style addresses
    const href = location.href;
    const m = /([?&](?:page|pg|p|pageno|page_no)=)(\d+)/i.exec(href) || /([-/]page[-/])(\d+)/i.exec(href);
    if (m) return href.replace(m[0], m[1] + (parseInt(m[2], 10) + 1));
    return '';
  }

  function challenge(words) {
    if (document.querySelector('iframe[src*="captcha" i], iframe[src*="challenges.cloudflare" i], #challenge-form, .g-recaptcha, .h-captcha, [id*="captcha" i]')) return true;
    const t = (document.title + ' ' + textOf(document.body).slice(0, 4000)).toLowerCase();
    return (words || []).some((w) => t.includes(w)) && textOf(document.body).length < 6000;
  }

  /* ---------- merge ---------- */

  function merge(groups) {
    const map = new Map();
    for (const list of groups) {
      for (const it of list) {
        if (!it || !it.url) continue;
        const k = keyOf(it.url);
        const cur = map.get(k);
        if (!cur) { map.set(k, { ...it }); continue; }
        for (const [f, v] of Object.entries(it)) {
          if (f === 'phones') cur.phones = [...new Set([...(cur.phones || []), ...(v || [])])].slice(0, 3);
          else if (f === 'extra') cur.extra = { ...(v || {}), ...(cur.extra || {}) };
          else if ((cur[f] == null || cur[f] === '') && v) cur[f] = v;
        }
      }
    }
    return [...map.values()];
  }

  globalThis.PCRMReader = {
    read(rules, states, opts = {}) {
      const rule = matchRule(rules);
      if (challenge(opts.challengeWords)) return { challenge: true, items: [], nextUrl: '', portal: location.hostname, title: document.title };
      const dom = domItems(rule);
      const ld = ldItems();
      const st = stateItems(states);
      const tx = /\b(rent|lease|pg|rental)\b/i.test(location.pathname + ' ' + document.title) ? 'rent' : (/\b(sale|buy|resale)\b/i.test(location.pathname + ' ' + document.title) ? 'sale' : '');
      const items = merge([dom, st, ld]).map((i) => ({ transaction: tx, ...i }));
      return { challenge: false, items, nextUrl: nextUrl(rule), portal: location.hostname.replace(/^www\./, ''), portalName: rule.name || '', title: document.title, counts: { dom: dom.length, ld: ld.length, state: st.length } };
    },
  };
})();
