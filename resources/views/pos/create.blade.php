{{--
    resources/views/pos/create.blade.php
    ══════════════════════════════════════════════════════════════
    JEWELLERY POS — Clean Light Theme (No Sidebar)
    ══════════════════════════════════════════════════════════════
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>POS — MSK Jewellery</title>
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/feather/feather.css') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

:root {
  --purple:      #7c3aed;
  --purple-2:    #6d28d9;
  --purple-3:    #5b21b6;
  --purple-lt:   #ede9fe;
  --purple-pale: #f5f3ff;
  --white:       #ffffff;
  --bg:          #f0f2f8;
  --bg2:         #e8ebf5;
  --border:      #e2e4ee;
  --border2:     #eceef7;
  --text:        #0f172a;
  --text2:       #475569;
  --text3:       #94a3b8;
  --green:       #059669;
  --green-lt:    #ecfdf5;
  --green-bd:    #6ee7b7;
  --red:         #dc2626;
  --red-lt:      #fef2f2;
  --blue:        #2563eb;
  --blue-lt:     #eff6ff;
  --orange:      #d97706;
  --orange-lt:   #fffbeb;
  --shadow-sm:   0 1px 3px rgba(15,23,42,.07);
  --shadow:      0 2px 8px rgba(15,23,42,.09);
  --shadow-md:   0 6px 20px rgba(15,23,42,.11);
  --shadow-lg:   0 16px 48px rgba(15,23,42,.14);
  --r:           10px;
  --r-sm:        7px;
}

body {
  font-family: 'Inter', sans-serif;
  background: var(--bg);
  height: 100vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  color: var(--text);
  font-size: 13px;
}

/* ═══════════════════════════════════════════
   TOPBAR
═══════════════════════════════════════════ */
.topbar {
  height: 56px;
  background: var(--white);
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  padding: 0 20px;
  gap: 12px;
  flex-shrink: 0;
  box-shadow: var(--shadow-sm);
  z-index: 100;
}

.tb-brand {
  display: flex; align-items: center; gap: 9px;
  text-decoration: none;
}
.tb-brand-ico {
  width: 36px; height: 36px; border-radius: 10px;
  background: linear-gradient(135deg, var(--purple) 0%, var(--purple-2) 100%);
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; flex-shrink: 0;
  box-shadow: 0 3px 10px rgba(124,58,237,.35);
}
.tb-brand-text { display: flex; flex-direction: column; line-height: 1.2; }
.tb-brand-text strong {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-weight: 900; font-size: 14px; color: var(--text);
}
.tb-brand-text span { font-size: 10px; color: var(--text3); font-weight: 400; }

.tb-divider { width: 1px; height: 28px; background: var(--border); margin: 0 4px; }

/* Rate badges in topbar */
.tb-rates { display: flex; align-items: center; gap: 6px; }
.rate-pill {
  display: flex; align-items: center; gap: 5px;
  padding: 4px 10px; border-radius: 20px;
  border: 1px solid var(--border);
  background: var(--white);
  box-shadow: var(--shadow-sm);
  font-size: 11px; font-weight: 600; color: var(--text2);
  white-space: nowrap;
}
.rate-pill .rp-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
.rate-pill .rp-val { color: var(--purple); font-weight: 800; }

.tb-spacer { flex: 1; }

.tb-clock {
  display: flex; align-items: center; gap: 6px;
  padding: 5px 13px; border-radius: 20px;
  background: var(--purple-pale);
  border: 1px solid rgba(124,58,237,.15);
  font-size: 11.5px; font-weight: 700; color: var(--purple);
  letter-spacing: .3px; font-variant-numeric: tabular-nums;
}
.tb-clock i { font-size: 11px; }

.tb-btn {
  display: flex; align-items: center; gap: 6px;
  padding: 7px 14px; border-radius: var(--r-sm);
  font-size: 12px; font-weight: 600;
  cursor: pointer; border: none;
  font-family: 'Inter', sans-serif;
  transition: all .15s; text-decoration: none;
}
.tb-btn:hover { transform: translateY(-1px); filter: brightness(1.06); }
.tb-btn-ghost { background: transparent; color: var(--text2); border: 1px solid var(--border); }
.tb-btn-ghost:hover { background: var(--purple-pale); color: var(--purple); border-color: rgba(124,58,237,.25); }
.tb-btn-purple { background: var(--purple); color: white; box-shadow: 0 3px 10px rgba(124,58,237,.3); }
.tb-btn-purple:hover { background: var(--purple-2); }

/* ═══════════════════════════════════════════
   MAIN BODY
═══════════════════════════════════════════ */
.pos-body {
  flex: 1;
  display: flex;
  overflow: hidden;
  gap: 0;
}

/* ═══════════════════════════════════════════
   LEFT PANEL — CART
═══════════════════════════════════════════ */
.left-panel {
  width: 42%;
  min-width: 380px;
  display: flex;
  flex-direction: column;
  background: var(--white);
  border-right: 1px solid var(--border);
  box-shadow: 2px 0 12px rgba(15,23,42,.05);
  z-index: 10;
}

/* Customer bar */
.cust-bar {
  padding: 10px 14px;
  background: var(--purple-pale);
  border-bottom: 1px solid rgba(124,58,237,.12);
  display: flex; align-items: center; gap: 8px;
}
.cust-select-wrap {
  flex: 1; display: flex; align-items: center; gap: 7px;
  background: var(--white); border: 1.5px solid var(--border);
  border-radius: var(--r-sm); padding: 0 11px;
  transition: border-color .15s;
}
.cust-select-wrap:focus-within { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(124,58,237,.1); }
.cust-select-wrap i { color: var(--purple); font-size: 13px; flex-shrink: 0; }
.cust-select-wrap select {
  flex: 1; border: none; outline: none; background: transparent;
  color: var(--text); font-size: 12px; padding: 8px 0;
  font-family: 'Inter', sans-serif; cursor: pointer;
}
.btn-add-cust {
  width: 34px; height: 34px; border-radius: 50%;
  background: var(--purple); color: white; border: none;
  font-size: 20px; cursor: pointer; display: flex;
  align-items: center; justify-content: center;
  flex-shrink: 0; transition: all .15s;
  box-shadow: 0 2px 8px rgba(124,58,237,.3);
}
.btn-add-cust:hover { background: var(--purple-2); transform: scale(1.08); }

/* Search bar */
.search-bar {
  padding: 10px 14px;
  border-bottom: 1px solid var(--border);
  background: var(--white);
}
.search-wrap {
  display: flex; align-items: center;
  border: 2px solid var(--purple);
  border-radius: var(--r);
  background: var(--white);
  overflow: visible; position: relative;
  box-shadow: 0 0 0 4px rgba(124,58,237,.08);
}
.search-wrap i.si { padding: 0 11px; color: var(--purple); font-size: 15px; }
.search-wrap input {
  flex: 1; border: none; outline: none; background: transparent;
  color: var(--text); font-size: 13px; padding: 9px 0;
  font-family: 'Inter', sans-serif;
}
.search-wrap input::placeholder { color: var(--text3); }
.btn-scan-qr {
  display: flex; align-items: center; gap: 6px;
  padding: 0 14px; height: 40px;
  background: var(--purple); color: white; border: none;
  border-radius: 0 7px 7px 0; cursor: pointer;
  font-size: 12px; font-weight: 700; font-family: 'Inter', sans-serif;
  transition: background .15s;
}
.btn-scan-qr:hover { background: var(--purple-2); }

/* Search dropdown */
.s-drop {
  position: absolute; top: calc(100% + 5px); left: 0; right: 0;
  background: var(--white); border: 1px solid var(--border);
  border-radius: 12px; box-shadow: var(--shadow-lg);
  z-index: 999; max-height: 290px; overflow-y: auto; display: none;
}
.s-drop.open { display: block; }
.s-row {
  padding: 10px 14px; cursor: pointer;
  border-bottom: 1px solid var(--border2);
  display: flex; justify-content: space-between; align-items: center; gap: 8px;
  transition: background .1s;
}
.s-row:last-child { border-bottom: none; }
.s-row:hover { background: var(--purple-pale); }
.s-row-nm { font-weight: 700; font-size: 12px; color: var(--text); }
.s-row-meta { font-size: 10px; color: var(--text2); margin-top: 2px; }
.s-row-rate { font-size: 10px; color: var(--green); font-weight: 700; margin-top: 1px; }
.s-row-price { font-weight: 900; color: var(--purple); font-size: 14px; white-space: nowrap; }

/* Cart table header */
.cart-thead {
  display: grid;
  grid-template-columns: 2.4fr 1fr 1.5fr 28px;
  padding: 7px 14px;
  background: var(--bg);
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.cart-thead span {
  font-size: 10px; font-weight: 800; color: var(--text3);
  text-transform: uppercase; letter-spacing: .8px;
}
.btn-clear-all {
  background: none; border: none; cursor: pointer;
  color: var(--text3); font-size: 15px;
  display: flex; align-items: center;
  transition: color .15s;
}
.btn-clear-all:hover { color: var(--red); }

/* Cart items list */
.cart-list { flex: 1; overflow-y: auto; }
.cart-empty-state {
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  padding: 50px 20px; color: var(--text3); height: 100%;
}
.cart-empty-state .cev-ico {
  width: 64px; height: 64px; border-radius: 20px;
  background: var(--purple-pale);
  display: flex; align-items: center; justify-content: center;
  font-size: 26px; margin-bottom: 14px;
}
.cart-empty-state p { font-size: 14px; font-weight: 700; color: var(--text2); margin-bottom: 4px; }
.cart-empty-state small { font-size: 12px; color: var(--text3); }

/* Cart item row */
.cart-item {
  display: grid;
  grid-template-columns: 2.4fr 1fr 1.5fr 28px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--border2);
  align-items: start;
  transition: background .12s;
}
.cart-item:hover { background: var(--purple-pale); }

.ci-name { font-weight: 700; color: var(--text); font-size: 12.5px; }
.ci-tag  { font-size: 10px; color: var(--purple); font-weight: 700; font-family: monospace; margin-top: 1px; }
.ci-sub  { font-size: 10px; color: var(--text3); margin-top: 2px; }

.ci-badges { display: flex; flex-wrap: wrap; gap: 3px; margin-top: 5px; }
.badge {
  display: inline-flex; align-items: center; gap: 2px;
  padding: 2px 7px; border-radius: 20px;
  font-size: 9.5px; font-weight: 700; border: 1px solid transparent;
}
.badge-wt     { background: var(--orange-lt); color: var(--orange); border-color: #fde68a; }
.badge-rate   { background: var(--green-lt); color: var(--green); border-color: var(--green-bd); }
.badge-mc     { background: var(--blue-lt); color: var(--blue); border-color: #bfdbfe; }

.ci-qty {
  display: inline-flex; align-items: center; justify-content: center;
  background: var(--purple-pale); color: var(--purple);
  border: 1px solid rgba(124,58,237,.2);
  border-radius: 6px; padding: 3px 10px;
  font-size: 12px; font-weight: 800;
}
.ci-metal-val { font-size: 9.5px; color: var(--text3); margin-top: 4px; font-weight: 500; }

.ci-price { font-size: 14px; font-weight: 900; color: var(--text); }
.ci-price-sub { font-size: 9.5px; color: var(--text3); margin-top: 1px; }
.ci-disc-row  { display: flex; align-items: center; gap: 5px; margin-top: 6px; }
.ci-disc-row label { font-size: 10px; color: var(--text2); font-weight: 600; }
.ci-disc-row input {
  width: 68px; border: 1.5px solid var(--border); border-radius: 6px;
  padding: 2px 7px; font-size: 11px; background: var(--bg);
  color: var(--text); font-family: 'Inter', sans-serif;
}
.ci-disc-row input:focus { outline: none; border-color: var(--purple); }
.ci-net { font-size: 10px; color: var(--green); font-weight: 700; margin-top: 3px; }

.btn-remove {
  width: 24px; height: 24px;
  background: none; border: none; cursor: pointer;
  color: var(--text3); font-size: 14px;
  border-radius: 6px; display: flex; align-items: center; justify-content: center;
  transition: all .15s;
}
.btn-remove:hover { color: var(--red); background: var(--red-lt); }

/* Cart footer / totals */
.cart-footer {
  border-top: 2px solid var(--border);
  background: var(--white);
  flex-shrink: 0;
}
.cf-totals { padding: 10px 14px 0; }
.cf-line {
  display: flex; justify-content: space-between; align-items: center;
  padding: 4px 0;
}
.cf-line-label { font-size: 12px; color: var(--text2); font-weight: 500; display: flex; align-items: center; gap: 5px; }
.cf-line-val   { font-size: 12.5px; font-weight: 700; color: var(--text); }
.cf-sep { height: 1px; background: var(--border); margin: 6px 0; }
.cf-disc-input {
  width: 95px; text-align: right;
  border: 1.5px solid var(--border); border-radius: 7px;
  padding: 3px 8px; font-size: 12px; font-weight: 700;
  background: var(--bg); color: var(--text);
  font-family: 'Inter', sans-serif;
}
.cf-disc-input:focus { outline: none; border-color: var(--purple); }

/* Grand total bar */
.grand-total-bar {
  margin: 10px 14px 12px;
  background: linear-gradient(135deg, var(--purple) 0%, var(--purple-3) 100%);
  border-radius: 12px; padding: 12px 16px;
  display: flex; justify-content: space-between; align-items: center;
  box-shadow: 0 4px 16px rgba(124,58,237,.35);
}
.gt-label { font-size: 12px; font-weight: 700; color: rgba(255,255,255,.8); }
.gt-val   { font-size: 24px; font-weight: 900; color: white; font-family: 'Plus Jakarta Sans', sans-serif; }
.gt-meta  { font-size: 10px; color: rgba(255,255,255,.6); margin-top: 1px; }

/* ═══════════════════════════════════════════
   RIGHT PANEL — PRODUCTS
═══════════════════════════════════════════ */
.right-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--bg);
}

/* Sub-header with rates + filter */
.rp-header {
  background: var(--white);
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}

.rates-row {
  padding: 8px 14px;
  display: flex; align-items: center; gap: 7px; flex-wrap: wrap;
  border-bottom: 1px solid var(--border2);
}
.rate-card {
  display: flex; align-items: center; gap: 6px;
  padding: 5px 12px;
  background: var(--white);
  border: 1.5px solid var(--border);
  border-radius: 8px;
  box-shadow: var(--shadow-sm);
  transition: all .15s;
}
.rate-card:hover { border-color: rgba(124,58,237,.3); box-shadow: 0 2px 10px rgba(124,58,237,.12); }
.rate-card .rc-dot { width: 8px; height: 8px; border-radius: 50%; }
.rate-card .rc-name { font-size: 11px; font-weight: 700; color: var(--text); }
.rate-card .rc-purity { font-size: 10px; color: var(--text3); margin-left: 2px; }
.rate-card .rc-price { font-size: 13px; font-weight: 900; color: var(--purple); margin-left: 7px; }
.rate-card .rc-unit { font-size: 9.5px; color: var(--text3); }
.rate-card .rc-date { font-size: 9px; color: var(--text3); margin-left: 5px; padding-left: 6px; border-left: 1px solid var(--border); }

/* Tabs */
.filter-row {
  padding: 0 14px;
  display: flex; align-items: center; gap: 0;
}
.ftab {
  padding: 10px 16px;
  font-size: 12px; font-weight: 700; color: var(--text3);
  cursor: pointer; border: none; background: none;
  border-bottom: 2.5px solid transparent;
  transition: all .15s; display: flex; align-items: center; gap: 5px;
  font-family: 'Inter', sans-serif;
}
.ftab:hover { color: var(--purple); }
.ftab.active { color: var(--purple); border-bottom-color: var(--purple); }

/* Category pills */
.pills-row {
  padding: 8px 14px;
  display: flex; align-items: center; gap: 5px; flex-wrap: wrap;
  background: var(--white);
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.pill {
  padding: 4px 13px; border-radius: 20px;
  border: 1.5px solid var(--border); background: transparent;
  color: var(--text2); font-size: 11.5px; font-weight: 600;
  cursor: pointer; transition: all .15s;
  font-family: 'Inter', sans-serif; white-space: nowrap;
}
.pill:hover { border-color: var(--purple); color: var(--purple); background: var(--purple-pale); }
.pill.active { background: var(--purple); color: white; border-color: var(--purple); box-shadow: 0 2px 8px rgba(124,58,237,.25); }

/* Stats bar */
.stats-bar {
  padding: 5px 16px;
  background: var(--bg2);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 16px;
  font-size: 11px; color: var(--text2);
  flex-shrink: 0;
}
.sb-stat { display: flex; align-items: center; gap: 5px; font-weight: 600; }
.sb-dot  { width: 6px; height: 6px; border-radius: 50%; }
.sb-note { margin-left: auto; font-size: 10px; color: var(--text3); font-style: italic; }

/* Product grid */
.prod-grid {
  flex: 1; overflow-y: auto;
  padding: 10px;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
  gap: 8px;
  align-content: start;
}

.prod-card {
  background: var(--white);
  border: 1.5px solid var(--border);
  border-radius: 12px; padding: 12px 10px 10px;
  cursor: pointer; text-align: center;
  display: flex; flex-direction: column; align-items: center; gap: 4px;
  position: relative;
  transition: all .2s;
  box-shadow: var(--shadow-sm);
}
.prod-card:hover {
  border-color: var(--purple);
  background: var(--purple-pale);
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(124,58,237,.18);
}
.prod-card.in-cart {
  border-color: var(--green);
  background: var(--green-lt);
}
.prod-card.in-cart:hover { border-color: var(--green); }

.pc-badge-cart {
  position: absolute; top: 6px; right: 6px;
  width: 18px; height: 18px; border-radius: 50%;
  background: var(--green); color: white;
  font-size: 9px; font-weight: 900;
  display: flex; align-items: center; justify-content: center;
}

.pc-icon {
  width: 46px; height: 46px; border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; margin-bottom: 3px;
}
.pc-name  { font-size: 11px; font-weight: 800; color: var(--text); line-height: 1.3; word-break: break-word; }
.pc-tag   { font-size: 9.5px; color: var(--purple); font-family: monospace; font-weight: 700; }
.pc-wt    { font-size: 10px; font-weight: 700; background: var(--orange-lt); color: var(--orange); padding: 2px 8px; border-radius: 20px; border: 1px solid #fde68a; }
.pc-rph   { font-size: 10px; color: var(--green); font-weight: 700; }
.pc-huid  { font-size: 9px; color: var(--text3); font-family: monospace; }
.pc-price { font-size: 13.5px; font-weight: 900; color: var(--purple); font-family: 'Plus Jakarta Sans', sans-serif; margin-top: 2px; }

.grid-empty {
  grid-column: 1/-1; text-align: center;
  padding: 56px; color: var(--text3);
}
.grid-empty i { font-size: 34px; display: block; margin-bottom: 12px; color: var(--purple); opacity: .25; }
.grid-empty p { font-size: 13px; font-weight: 600; color: var(--text2); }

/* ═══════════════════════════════════════════
   BOTTOM ACTION BAR
═══════════════════════════════════════════ */
.action-bar {
  background: var(--white);
  border-top: 1.5px solid var(--border);
  padding: 9px 16px;
  display: flex; align-items: center; gap: 7px;
  flex-shrink: 0;
  box-shadow: 0 -2px 10px rgba(15,23,42,.07);
}

.pay-btn {
  display: flex; align-items: center; gap: 6px;
  padding: 9px 14px; border: none; border-radius: 9px;
  font-size: 12px; font-weight: 700; cursor: pointer;
  font-family: 'Inter', sans-serif;
  transition: all .15s; white-space: nowrap;
}
.pay-btn:hover { transform: translateY(-1px); filter: brightness(1.07); }
.pb-hold   { background: #f1f5f9; color: var(--text2); border: 1.5px solid var(--border); }
.pb-credit { background: var(--red-lt); color: var(--red); border: 1.5px solid #fca5a5; }
.pb-card   { background: var(--purple-lt); color: var(--purple); border: 1.5px solid rgba(124,58,237,.25); }
.pb-split  { background: var(--blue-lt); color: var(--blue); border: 1.5px solid #bfdbfe; }
.pb-cash   { background: var(--green); color: white; box-shadow: 0 3px 10px rgba(5,150,105,.3); }
.pb-gpay   { background: #fff7ed; color: #ea580c; border: 1.5px solid #fed7aa; }
.pb-cancel { background: var(--red-lt); color: var(--red); border: 1.5px solid #fca5a5; }

.action-total {
  margin-left: auto;
  display: flex; align-items: center; gap: 14px;
}
.at-info { text-align: right; }
.at-label { font-size: 11px; color: var(--text2); font-weight: 600; }
.at-val   { font-size: 22px; font-weight: 900; color: var(--purple); font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1.1; }

/* ═══════════════════════════════════════════
   MODALS
═══════════════════════════════════════════ */
.overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(15,23,42,.5);
  backdrop-filter: blur(4px);
  z-index: 9999; align-items: center; justify-content: center;
}
.overlay.open { display: flex; }

.modal {
  background: var(--white);
  border: 1px solid var(--border);
  border-radius: 18px;
  width: 490px; max-height: 92vh; overflow-y: auto;
  padding: 28px;
  box-shadow: var(--shadow-lg);
  animation: modalIn .25s cubic-bezier(.34,1.56,.64,1);
}
@keyframes modalIn { from { opacity:0; transform: scale(.94) translateY(10px); } to { opacity:1; transform: scale(1) translateY(0); } }

.modal h5 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 19px; font-weight: 800; color: var(--text);
  margin-bottom: 18px; display: flex; align-items: center; gap: 8px;
}

.pay-total-card {
  background: linear-gradient(135deg, var(--purple) 0%, var(--purple-3) 100%);
  border-radius: 12px; padding: 16px 20px; margin-bottom: 18px;
  display: flex; justify-content: space-between; align-items: center;
  box-shadow: 0 4px 16px rgba(124,58,237,.3);
}
.ptc-left .ptc-label { font-size: 11px; color: rgba(255,255,255,.7); font-weight: 600; margin-bottom: 4px; }
.ptc-left .ptc-val   { font-size: 28px; font-weight: 900; color: white; font-family: 'Plus Jakarta Sans', sans-serif; }
.ptc-right { text-align: right; font-size: 11px; color: rgba(255,255,255,.7); }
.ptc-right strong { color: white; font-weight: 800; }

.tax-breakdown {
  background: var(--bg); border: 1px solid var(--border);
  border-radius: 10px; padding: 13px 16px; margin-bottom: 18px;
}
.tb-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 3.5px 0; font-size: 12px; color: var(--text2);
}
.tb-row.total { font-weight: 800; color: var(--text); border-top: 1px solid var(--border); padding-top: 8px; margin-top: 5px; font-size: 13px; }

.m-field { margin-bottom: 14px; }
.m-field label {
  display: block; font-size: 11px; font-weight: 800; color: var(--text2);
  margin-bottom: 6px; text-transform: uppercase; letter-spacing: .5px;
}
.m-field input {
  width: 100%; border: 1.5px solid var(--border); border-radius: 9px;
  padding: 13px 16px; font-size: 18px; font-weight: 800;
  color: var(--text); background: var(--white); outline: none;
  font-family: 'Inter', sans-serif; transition: all .15s;
}
.m-field input:focus { border-color: var(--purple); box-shadow: 0 0 0 4px rgba(124,58,237,.1); }

.change-card {
  background: var(--blue-lt); border: 1.5px solid #bfdbfe;
  border-radius: 10px; padding: 12px 16px;
  display: flex; justify-content: space-between; align-items: center;
  margin-bottom: 16px;
}
.change-card span { font-size: 12px; font-weight: 700; color: var(--blue); }
.change-card strong { font-size: 22px; font-weight: 900; color: var(--blue); font-family: 'Plus Jakarta Sans', sans-serif; }

.m-confirm-btn {
  width: 100%; padding: 14px; font-size: 15px; font-weight: 800;
  border: none; border-radius: 10px; cursor: pointer; color: white;
  margin-bottom: 9px; font-family: 'Inter', sans-serif;
  transition: all .15s;
}
.m-confirm-btn:hover { filter: brightness(1.08); transform: translateY(-1px); }
.m-cancel-btn {
  width: 100%; padding: 10px; font-size: 13px; font-weight: 600;
  border: 1.5px solid var(--border); border-radius: 9px;
  cursor: pointer; background: transparent;
  color: var(--text2); font-family: 'Inter', sans-serif;
  transition: all .15s;
}
.m-cancel-btn:hover { border-color: var(--red); color: var(--red); }

/* Success modal */
.suc-ico-wrap {
  width: 72px; height: 72px; border-radius: 24px;
  background: var(--green-lt); display: flex;
  align-items: center; justify-content: center;
  font-size: 34px; margin: 0 auto 14px;
  border: 2px solid var(--green-bd);
}
.suc-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 22px; font-weight: 900; color: var(--green); }
.suc-sub   { font-size: 13px; color: var(--text2); margin: 5px 0 18px; }
.suc-details {
  background: var(--green-lt); border: 1px solid var(--green-bd);
  border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; text-align: left;
}
.suc-d-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 3px 0; font-size: 12.5px;
}
.suc-d-row span { color: var(--text2); }
.suc-d-row strong { color: var(--text); font-weight: 800; }

/* Toast */
.toast {
  position: fixed; top: 68px; right: 16px; z-index: 99999;
  min-width: 300px; max-width: 380px;
  border-radius: 10px; padding: 12px 16px;
  display: flex; align-items: center; gap: 10px;
  font-size: 13px; font-weight: 600;
  font-family: 'Inter', sans-serif;
  box-shadow: var(--shadow-lg);
  transform: translateX(130%);
  transition: transform .4s cubic-bezier(.34,1.56,.64,1);
  border-left: 4px solid transparent;
}
.toast.show { transform: translateX(0); }
.toast.ok   { background: var(--green-lt); border-left-color: var(--green); color: var(--green); }
.toast.err  { background: var(--red-lt);   border-left-color: var(--red);   color: var(--red); }
.toast.warn { background: var(--orange-lt);border-left-color: var(--orange);color: var(--orange); }
.toast-close { margin-left: auto; background: none; border: none; cursor: pointer; font-size: 16px; color: inherit; opacity: .6; }

/* Scrollbar */
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: rgba(124,58,237,.18); border-radius: 3px; }
::-webkit-scrollbar-thumb:hover { background: rgba(124,58,237,.4); }
</style>
</head>
<body>

<div class="toast" id="toast">
  <span id="tIco"></span><span id="tMsg"></span>
  <button class="toast-close" onclick="hideToast()">✕</button>
</div>

{{-- ══════════════ TOPBAR ══════════════ --}}
<div class="topbar">
  <a href="{{ route('dashboard') }}" class="tb-brand">
    <div class="tb-brand-ico">💎</div>
    <div class="tb-brand-text">
      <strong>MSK Jewellery</strong>
      <span>Point of Sale</span>
    </div>
  </a>

  <div class="tb-divider"></div>

  {{-- Rate pills --}}
  <div class="tb-rates">
    @foreach($dailyRates as $r)
    @php
      $dotColor = match(strtolower($r['metal'])) {
        'gold'     => '#b45309',
        'silver'   => '#475569',
        'platinum' => '#7c3aed',
        'diamond'  => '#0891b2',
        default    => '#059669',
      };
    @endphp
    <div class="rate-pill">
      <span class="rp-dot" style="background:{{ $dotColor }}"></span>
      {{ ucfirst($r['metal']) }} {{ $r['purity'] }}
      <span class="rp-val">₹{{ number_format($r['rate'],0) }}/g</span>
    </div>
    @endforeach
  </div>

  <div class="tb-spacer"></div>

  <div class="tb-clock">
    <i class="feather-clock"></i>
    <span id="clk">--</span>
  </div>

  <a href="{{ route('dashboard') }}" class="tb-btn tb-btn-ghost">
    <i class="feather-home"></i> Dashboard
  </a>
  <a href="{{ route('pos.index') }}" class="tb-btn tb-btn-ghost">
    <i class="feather-list"></i> Transactions
  </a>
  <button class="tb-btn tb-btn-purple" onclick="clearCart()">
    <i class="feather-plus"></i> New Sale
  </button>
</div>

{{-- ══════════════ BODY ══════════════ --}}
<div class="pos-body">

  {{-- ══ LEFT — CART ══ --}}
  <div class="left-panel">

    {{-- Customer select --}}
    <div class="cust-bar">
      <div class="cust-select-wrap">
        <i class="feather-user"></i>
        <select id="custSel">
          <option value="">Walk-In Customer</option>
          @foreach($customers as $c)
          <option value="{{ $c->id }}" data-phone="{{ $c->phone ?? '' }}">
            {{ $c->name }}{{ $c->phone ? ' · '.$c->phone : '' }}
          </option>
          @endforeach
        </select>
      </div>
      <button class="btn-add-cust" title="Add New Customer">+</button>
    </div>

    {{-- Search --}}
    <div class="search-bar">
      <div class="search-wrap" style="position:relative">
        <i class="feather-search si"></i>
        <input type="text" id="srchIn"
               placeholder="Search by Tag No, Name, HUID or scan QR…"
               autocomplete="off">
        <button class="btn-scan-qr"><i class="feather-camera"></i> Scan</button>
        <div class="s-drop" id="srchDrop"></div>
      </div>
    </div>

    {{-- Cart header --}}
    <div class="cart-thead">
      <span>Item / Details</span>
      <span>Qty</span>
      <span>Price</span>
      <button class="btn-clear-all" onclick="clearCart()" title="Clear all">✕</button>
    </div>

    {{-- Cart list --}}
    <div class="cart-list" id="cartList">
      <div class="cart-empty-state" id="cartEmpty">
        <div class="cev-ico">🛍️</div>
        <p>Cart is Empty</p>
        <small>Search or click a product from the right panel</small>
      </div>
    </div>

    {{-- Footer / Totals --}}
    <div class="cart-footer">
      <div class="cf-totals">
        <div class="cf-line">
          <span class="cf-line-label"><i class="feather-package" style="font-size:11px"></i> Items: <strong id="iCount" style="color:var(--purple)">0</strong></span>
          <span class="cf-line-label">Wt: <strong id="totWt" style="color:var(--orange)">0.000</strong>g</span>
        </div>
        <div class="cf-sep"></div>
        <div class="cf-line">
          <span class="cf-line-label">Metal Value</span>
          <span class="cf-line-val" id="cfMetal">₹0.00</span>
        </div>
        <div class="cf-line">
          <span class="cf-line-label">Making Charges</span>
          <span class="cf-line-val" style="color:var(--blue)" id="cfMC">₹0.00</span>
        </div>
        <div class="cf-line">
          <span class="cf-line-label">Subtotal</span>
          <span class="cf-line-val" id="cfSub">₹0.00</span>
        </div>
        <div class="cf-line">
          <span class="cf-line-label">GST (CGST 1.5% + SGST 1.5%)</span>
          <span class="cf-line-val" style="color:var(--text3);font-size:12px" id="cfGst">₹0.00</span>
        </div>
        <div class="cf-line">
          <span class="cf-line-label">Extra Discount</span>
          <input type="number" id="discMain" class="cf-disc-input" value="0" min="0" step="0.01" oninput="recalc()">
        </div>
      </div>
      <div class="grand-total-bar">
        <div>
          <div class="gt-label">Total Payable</div>
          <div class="gt-meta" id="gt-meta">0 items · 0.000g</div>
        </div>
        <div class="gt-val" id="cfTot">₹0.00</div>
      </div>
    </div>
  </div>

  {{-- ══ RIGHT — PRODUCTS ══ --}}
  <div class="right-panel">

    <div class="rp-header">
      {{-- Rate cards --}}
      <div class="rates-row">
        @foreach($dailyRates as $r)
        @php
          $dotColor = match(strtolower($r['metal'])) {
            'gold'     => '#b45309',
            'silver'   => '#475569',
            'platinum' => '#7c3aed',
            'diamond'  => '#0891b2',
            default    => '#059669',
          };
        @endphp
        <div class="rate-card">
          <span class="rc-dot" style="background:{{ $dotColor }}"></span>
          <span class="rc-name">{{ ucfirst($r['metal']) }}</span>
          <span class="rc-purity">{{ $r['purity'] }}</span>
          <span class="rc-price">₹{{ number_format($r['rate'],0) }}</span>
          <span class="rc-unit">/g</span>
          <span class="rc-date">{{ \Carbon\Carbon::parse($r['effective_date'])->format('d M Y') }}</span>
        </div>
        @endforeach
        <span style="margin-left:auto;font-size:10px;color:var(--text3);font-style:italic">
          Live rates · auto-applied by weight
        </span>
      </div>

      {{-- Tabs --}}
      <div class="filter-row">
        <button class="ftab active" id="tabCat" onclick="swTab('cat')">
          <i class="feather-grid" style="font-size:11px"></i> By Category
        </button>
        <button class="ftab" id="tabMetal" onclick="swTab('metal')">
          <i class="feather-disc" style="font-size:11px"></i> By Metal
        </button>
      </div>
    </div>

    {{-- Pills --}}
    <div class="pills-row">
      <button class="pill active" onclick="filterGrid(null,this)">All Items</button>
      @foreach($productTypes as $pt)
      <button class="pill" data-id="{{ $pt->id }}" onclick="filterGrid({{ $pt->id }},this)">
        {{ $pt->type_name }}
      </button>
      @endforeach
    </div>

    {{-- Stats bar --}}
    <div class="stats-bar">
      <span class="sb-stat">
        <span class="sb-dot" style="background:var(--green)"></span>
        In Stock: <strong id="sCount" style="color:var(--text)">—</strong>
      </span>
      <span class="sb-stat">
        <span class="sb-dot" style="background:var(--orange)"></span>
        Total Weight: <strong id="sTotWt" style="color:var(--orange)">—</strong>g
      </span>
      <span class="sb-note">Only available items shown • Prices from daily rates</span>
    </div>

    {{-- Product grid --}}
    <div class="prod-grid" id="pgrid">
      <div class="grid-empty">
        <i class="feather-loader"></i>
        <p>Loading products…</p>
      </div>
    </div>
  </div>
</div>

{{-- ══════════════ ACTION BAR ══════════════ --}}
<div class="action-bar">
  <button class="pay-btn pb-hold" onclick="holdSale()"><i class="feather-pause"></i> Hold</button>
  <button class="pay-btn pb-credit" onclick="openPay('credit')">📋 Credit</button>
  <button class="pay-btn pb-card" onclick="openPay('card')"><i class="feather-credit-card"></i> Card</button>
  <button class="pay-btn pb-split" onclick="openPay('multiple')"><i class="feather-layers"></i> Split</button>
  <button class="pay-btn pb-cash" onclick="openPay('cash')"><i class="feather-dollar-sign"></i> Cash</button>
  <button class="pay-btn pb-gpay" onclick="openPay('gpay')">📱 GPay</button>
  <button class="pay-btn pb-cancel" onclick="clearCart()"><i class="feather-x-circle"></i> Cancel</button>

  <div class="action-total">
    <div class="at-info">
      <div class="at-label">Total Payable</div>
      <div class="at-val" id="botTot">₹0.00</div>
    </div>
  </div>
</div>

{{-- ══════════════ PAYMENT MODAL ══════════════ --}}
<div class="overlay" id="payOv">
  <div class="modal">
    <h5 id="payTit">💵 Cash Payment</h5>

    <div class="pay-total-card">
      <div class="ptc-left">
        <div class="ptc-label">Grand Total</div>
        <div class="ptc-val" id="mTot">₹0.00</div>
      </div>
      <div class="ptc-right">
        <div>Items: <strong id="mItems">0</strong></div>
        <div>Weight: <strong id="mWt">0.000</strong>g</div>
      </div>
    </div>

    <div class="tax-breakdown">
      <div class="tb-row"><span>Metal Value</span><span id="tcMetal">₹0.00</span></div>
      <div class="tb-row"><span>Making Charges</span><span id="tcMC" style="color:var(--blue)">₹0.00</span></div>
      <div class="tb-row"><span>Subtotal</span><span id="tcSub">₹0.00</span></div>
      <div class="tb-row"><span>CGST (1.5%)</span><span id="tcCgst">₹0.00</span></div>
      <div class="tb-row"><span>SGST (1.5%)</span><span id="tcSgst">₹0.00</span></div>
      <div class="tb-row"><span>Discount</span><span id="tcDisc" style="color:var(--red)">−₹0.00</span></div>
      <div class="tb-row total"><span>Grand Total</span><span id="tcTotal" style="color:var(--purple)">₹0.00</span></div>
    </div>

    <div id="spay">
      <div class="m-field">
        <label>Amount Received (₹)</label>
        <input type="number" id="pAmt" placeholder="0.00" oninput="calcChg()" step="0.01">
      </div>
      <div class="change-card" id="chgCard">
        <span id="chgLbl">Change / Return</span>
        <strong id="chgAmt">₹0.00</strong>
      </div>
    </div>

    <div id="mpay" style="display:none">
      <div class="m-field"><label>Cash (₹)</label><input type="number" id="mpC" placeholder="0.00" oninput="calcMult()" step="0.01"></div>
      <div class="m-field"><label>Card (₹)</label><input type="number" id="mpD" placeholder="0.00" oninput="calcMult()" step="0.01"></div>
      <div class="m-field"><label>GPay / UPI (₹)</label><input type="number" id="mpG" placeholder="0.00" oninput="calcMult()" step="0.01"></div>
      <div class="change-card"><span id="mRLbl">Remaining</span><strong id="mRem">₹0.00</strong></div>
    </div>

    <button class="m-confirm-btn" id="confBtn" onclick="confPay()" style="background:var(--green)">✅ Confirm Payment</button>
    <button class="m-cancel-btn" onclick="closePay()">Cancel</button>
  </div>
</div>

{{-- ══════════════ SUCCESS MODAL ══════════════ --}}
<div class="overlay" id="sucOv">
  <div class="modal" style="text-align:center;max-width:420px">
    <div class="suc-ico-wrap">🎉</div>
    <div class="suc-title">Sale Completed!</div>
    <div class="suc-sub" id="sucTxt">—</div>
    <div class="suc-details">
      <div class="suc-d-row"><span>Invoice No:</span><strong id="sInv" style="color:var(--purple)">—</strong></div>
      <div class="suc-d-row"><span>Items Sold:</span><strong id="sItems">—</strong></div>
      <div class="suc-d-row"><span>Amount Paid:</span><strong id="sPaid" style="color:var(--green)">—</strong></div>
      <div class="suc-d-row"><span>Change:</span><strong id="sChg">—</strong></div>
    </div>
    <div style="display:flex;gap:10px;justify-content:center">
      <button class="m-confirm-btn" style="background:var(--purple);width:auto;padding:12px 26px;margin:0" onclick="doPrint()">🖨️ Print</button>
      <button class="m-confirm-btn" style="background:var(--green);width:auto;padding:12px 26px;margin:0" onclick="newSale()">➕ New Sale</button>
    </div>
  </div>
</div>

{{-- Daily rates JSON for JS --}}
<script>
const DAILY_RATES = @json($dailyRates);
const RATE_MAP = {};
DAILY_RATES.forEach(r => {
    const key = (r.metal + '_' + r.purity).toLowerCase().replace(/\s+/g,'_');
    RATE_MAP[key] = r.rate;
    if (!RATE_MAP[r.metal.toLowerCase()]) RATE_MAP[r.metal.toLowerCase()] = r.rate;
});

function getDailyRate(metal, purity) {
    if (!metal) return 0;
    const m = metal.toLowerCase();
    const p = (purity || '').toLowerCase().replace(/\s+/g,'_');
    const exactKey = (m + '_' + p).replace(/[^a-z0-9_]/g,'_');
    if (RATE_MAP[exactKey]) return RATE_MAP[exactKey];
    for (const [key, rate] of Object.entries(RATE_MAP))
        if (key.startsWith(m + '_') && p && key.includes(p.slice(0,3))) return rate;
    return RATE_MAP[m] || 0;
}

function calcItemPrice(item) {
    const weight = parseFloat(item.gross_weight) || 0;
    const mc     = parseFloat(item.making_charge) || 0;
    const sp     = parseFloat(item.sale_price) || 0;
    if (sp > 0) return { price: sp, metalVal: sp - mc, mc, rateUsed: 0, isFromRate: false };
    const rate = getDailyRate(item.metal_type, item.purity);
    const metalVal = parseFloat((weight * rate).toFixed(2));
    const price    = parseFloat((metalVal + mc).toFixed(2));
    return { price, metalVal, mc, rateUsed: rate, isFromRate: true };
}

const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let cart = [], payType = 'cash', lastInv = null, srchItems = [], srchT = null;

// Clock
setInterval(() => {
    const n = new Date();
    const d = n.toLocaleDateString('en-IN',{day:'2-digit',month:'2-digit',year:'numeric'}).replaceAll('/','-');
    const t = n.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:true}).toUpperCase();
    document.getElementById('clk').textContent = d + ' · ' + t;
}, 1000);

// Toast
let tTimer = null;
function showT(msg, type='ok') {
    const el = document.getElementById('toast');
    document.getElementById('tIco').textContent = type==='ok'?'✅':type==='warn'?'⚠️':'❌';
    document.getElementById('tMsg').textContent = msg;
    el.className = `toast ${type} show`;
    clearTimeout(tTimer);
    tTimer = setTimeout(() => el.classList.remove('show'), 4500);
}
function hideToast() { document.getElementById('toast').classList.remove('show'); }

// Search
const sIn = document.getElementById('srchIn');
const sDrop = document.getElementById('srchDrop');
sIn.addEventListener('input', function() {
    clearTimeout(srchT);
    const q = this.value.trim();
    if (!q) { sDrop.classList.remove('open'); return; }
    srchT = setTimeout(() => doSearch(q), 260);
});
sIn.addEventListener('keydown', e => { if (e.key === 'Enter') { clearTimeout(srchT); doSearch(sIn.value.trim()); } });
document.addEventListener('click', e => {
    if (!e.target.closest('#srchIn') && !e.target.closest('#srchDrop')) sDrop.classList.remove('open');
});

function doSearch(q) {
    if (!q) return;
    fetch(`{{ route('pos.search') }}?q=${encodeURIComponent(q)}`, {
        headers: { 'Accept':'application/json', 'X-CSRF-TOKEN': CSRF }
    })
    .then(r => r.json())
    .then(items => {
        srchItems = items;
        if (!items.length) {
            sDrop.innerHTML = `<div class="s-row"><div class="s-row-nm" style="color:var(--text3)">No in-stock items found</div></div>`;
            sDrop.classList.add('open'); return;
        }
        if (items.length === 1 && q.startsWith('{')) {
            addToCart(items[0]); sIn.value = ''; sDrop.classList.remove('open'); return;
        }
        sDrop.innerHTML = items.map(item => {
            const calc = calcItemPrice(item);
            return `<div class="s-row" onclick="addFromS(${item.id})">
                <div>
                    <div class="s-row-nm">${item.product_type} — ${item.tag_no}</div>
                    <div class="s-row-meta">${item.metal_type} ${item.purity}${item.huid_number?' · HUID: '+item.huid_number:''} · ${parseFloat(item.gross_weight).toFixed(3)}g</div>
                    ${calc.isFromRate && calc.rateUsed > 0
                        ? `<div class="s-row-rate">📊 ₹${calc.rateUsed.toLocaleString('en-IN')}/g → Metal: ₹${calc.metalVal.toLocaleString('en-IN')}</div>`:''}
                </div>
                <div class="s-row-price">₹${calc.price.toLocaleString('en-IN')}</div>
            </div>`;
        }).join('');
        sDrop.classList.add('open');
    })
    .catch(() => showT('Search error','err'));
}
function addFromS(id) {
    const item = srchItems.find(x => x.id === id);
    if (item) { addToCart(item); sIn.value = ''; sDrop.classList.remove('open'); }
}

// Grid
function loadGrid(typeId = null) {
    const g = document.getElementById('pgrid');
    g.innerHTML = `<div class="grid-empty"><i class="feather-loader"></i><p>Loading…</p></div>`;
    let url = `{{ route('pos.byCategory') }}`;
    if (typeId) url += `?type_id=${typeId}`;
    fetch(url, { headers: { 'Accept':'application/json' } })
    .then(r => r.json())
    .then(items => {
        document.getElementById('sCount').textContent = items.length;
        const totWt = items.reduce((s,i) => s + (parseFloat(i.gross_weight)||0), 0);
        document.getElementById('sTotWt').textContent = totWt.toFixed(3);
        if (!items.length) {
            g.innerHTML = `<div class="grid-empty"><i class="feather-package"></i><p>No in-stock items</p></div>`;
            return;
        }
        const metalColor = {'gold':'#b45309','silver':'#475569','platinum':'#7c3aed','diamond':'#0891b2'};
        const metalBg    = {'gold':'#fef9c3','silver':'#f8fafc','platinum':'#ede9fe','diamond':'#cffafe'};
        g.innerHTML = items.map(item => {
            const calc = calcItemPrice(item);
            const color  = metalColor[(item.metal_type||'').toLowerCase()] || '#059669';
            const bg     = metalBg[(item.metal_type||'').toLowerCase()] || '#ecfdf5';
            const inCart = cart.some(c => c.id === item.id);
            const d = JSON.stringify(item).replace(/"/g,'&quot;');
            return `<div class="prod-card ${inCart?'in-cart':''}" onclick="addFromG('${d}')">
                ${inCart ? '<div class="pc-badge-cart">✓</div>' : ''}
                <div class="pc-icon" style="background:${bg};color:${color}">
                    <i class="feather-box"></i>
                </div>
                <div class="pc-name">${item.product_type}</div>
                <div class="pc-tag">${item.tag_no}</div>
                <div class="pc-wt">⚖️ ${parseFloat(item.gross_weight).toFixed(3)}g</div>
                ${item.huid_number ? `<div class="pc-huid">HUID: ${item.huid_number}</div>` : ''}
                ${calc.isFromRate && calc.rateUsed > 0
                    ? `<div class="pc-rph">₹${calc.rateUsed.toLocaleString('en-IN')}/g</div>` : ''}
                <div class="pc-price">₹${calc.price.toLocaleString('en-IN')}</div>
            </div>`;
        }).join('');
    })
    .catch(() => showT('Failed to load products','err'));
}

function filterGrid(typeId, btn) {
    document.querySelectorAll('.pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    loadGrid(typeId);
}
function swTab(tab) {
    document.getElementById('tabCat').classList.toggle('active', tab==='cat');
    document.getElementById('tabMetal').classList.toggle('active', tab==='metal');
    loadGrid();
}
function addFromG(js) {
    try { addToCart(JSON.parse(js.replace(/&quot;/g,'"'))); } catch(e){}
}

// Cart
function addToCart(item) {
    if (cart.find(c => c.id === item.id)) { showT(`"${item.product_type}" already in cart`, 'warn'); return; }
    if (item.status && item.status !== 'in_stock') { showT(`❌ "${item.tag_no}" not available`, 'err'); return; }
    const calc = calcItemPrice(item);
    cart.push({
        id: item.id, tag_no: item.tag_no,
        product_type: item.product_type,
        metal_type: item.metal_type, purity: item.purity,
        gross_weight: parseFloat(item.gross_weight) || 0,
        huid_number: item.huid_number,
        making_charge: parseFloat(item.making_charge) || 0,
        metal_value: calc.metalVal, rate_used: calc.rateUsed,
        is_from_rate: calc.isFromRate, sale_price: calc.price, discount: 0,
    });
    renderCart();
    showT(`✅ ${item.product_type} (${item.tag_no}) added — ₹${calc.price.toLocaleString('en-IN')}`, 'ok');
}

function renderCart() {
    const list  = document.getElementById('cartList');
    const empty = document.getElementById('cartEmpty');
    if (!cart.length) {
        list.innerHTML = '';
        list.appendChild(empty);
        empty.style.display = 'flex';
        recalc(); return;
    }
    if (empty.parentElement === list) list.removeChild(empty);
    list.innerHTML = cart.map((item, i) => {
        const netPrice = item.sale_price - (item.discount || 0);
        return `<div class="cart-item">
            <div>
                <div class="ci-name">${item.product_type}</div>
                <div class="ci-tag">${item.tag_no}${item.huid_number ? ' · HUID: ' + item.huid_number : ''}</div>
                <div class="ci-sub">${item.metal_type} ${item.purity}</div>
                <div class="ci-badges">
                    <span class="badge badge-wt">⚖️ ${item.gross_weight.toFixed(3)}g</span>
                    ${item.is_from_rate && item.rate_used > 0
                        ? `<span class="badge badge-rate">₹${item.rate_used.toLocaleString('en-IN')}/g</span>`:''}
                    ${item.making_charge > 0
                        ? `<span class="badge badge-mc">MC ₹${item.making_charge.toLocaleString('en-IN')}</span>`:''}
                </div>
            </div>
            <div>
                <div class="ci-qty">×1</div>
                ${item.is_from_rate && item.rate_used > 0
                    ? `<div class="ci-metal-val">Metal: ₹${item.metal_value.toLocaleString('en-IN')}</div>`:''}
            </div>
            <div>
                <div class="ci-price">₹${item.sale_price.toLocaleString('en-IN',{minimumFractionDigits:2})}</div>
                <div class="ci-price-sub">Base price</div>
                <div class="ci-disc-row">
                    <label>Disc:</label>
                    <input type="number" value="${item.discount||0}"
                           min="0" max="${item.sale_price}"
                           oninput="setDisc(${i},this.value)" placeholder="0">
                </div>
                ${item.discount > 0
                    ? `<div class="ci-net">Net: ₹${netPrice.toLocaleString('en-IN',{minimumFractionDigits:2})}</div>`:''}
            </div>
            <button class="btn-remove" onclick="rmItem(${i})" title="Remove">✕</button>
        </div>`;
    }).join('');
    if (!list.contains(empty)) list.appendChild(empty);
    recalc();
}

function setDisc(i, v) { cart[i].discount = Math.min(parseFloat(v)||0, cart[i].sale_price); recalc(); }
function rmItem(i)      { cart.splice(i,1); renderCart(); }
function clearCart() {
    if (cart.length && !confirm('Clear all items?')) return;
    cart = []; document.getElementById('discMain').value = '0'; renderCart();
}

function recalc() {
    let metalTotal=0, mcTotal=0, subTotal=0, wtTotal=0;
    cart.forEach(item => {
        subTotal   += item.sale_price - (item.discount || 0);
        metalTotal += item.metal_value || 0;
        mcTotal    += item.making_charge || 0;
        wtTotal    += item.gross_weight || 0;
    });
    const globalDisc = parseFloat(document.getElementById('discMain').value) || 0;
    const discounted = subTotal - globalDisc;
    const cgst  = parseFloat((discounted * 1.5 / 100).toFixed(2));
    const sgst  = parseFloat((discounted * 1.5 / 100).toFixed(2));
    const total = Math.max(0, discounted + cgst + sgst);
    const fmt = v => (v||0).toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('iCount').textContent  = cart.length;
    document.getElementById('totWt').textContent   = wtTotal.toFixed(3);
    document.getElementById('cfMetal').textContent = '₹' + fmt(metalTotal);
    document.getElementById('cfMC').textContent    = '₹' + fmt(mcTotal);
    document.getElementById('cfSub').textContent   = '₹' + fmt(subTotal);
    document.getElementById('cfGst').textContent   = '₹' + fmt(cgst + sgst);
    document.getElementById('cfTot').textContent   = '₹' + fmt(total);
    document.getElementById('botTot').textContent  = '₹' + fmt(total);
    document.getElementById('gt-meta').textContent = `${cart.length} item${cart.length!==1?'s':''} · ${wtTotal.toFixed(3)}g`;
    window._T = { metalTotal, mcTotal, subTotal, cgst, sgst, globalDisc, total, wtTotal };
}

// Payment
function openPay(type) {
    if (!cart.length) { showT('Add items to cart first!','warn'); return; }
    payType = type;
    const t = window._T || {};
    const fmt = v => (v||0).toLocaleString('en-IN',{minimumFractionDigits:2});
    const titles = {cash:'💵 Cash Payment',card:'💳 Card Payment',gpay:'📱 GPay / UPI',multiple:'🔀 Split Payment',credit:'📋 Credit Sale'};
    const colors = {cash:'var(--green)',card:'var(--purple)',gpay:'var(--blue)',multiple:'var(--blue)',credit:'var(--red)'};
    document.getElementById('payTit').textContent = titles[type];
    document.getElementById('mTot').textContent   = '₹' + fmt(t.total);
    document.getElementById('mItems').textContent = cart.length;
    document.getElementById('mWt').textContent    = (t.wtTotal||0).toFixed(3);
    document.getElementById('tcMetal').textContent = '₹' + fmt(t.metalTotal);
    document.getElementById('tcMC').textContent    = '₹' + fmt(t.mcTotal);
    document.getElementById('tcSub').textContent   = '₹' + fmt(t.subTotal);
    document.getElementById('tcCgst').textContent  = '₹' + fmt(t.cgst);
    document.getElementById('tcSgst').textContent  = '₹' + fmt(t.sgst);
    document.getElementById('tcDisc').textContent  = '−₹' + fmt(t.globalDisc);
    document.getElementById('tcTotal').textContent = '₹' + fmt(t.total);
    document.getElementById('confBtn').style.background = colors[type] || 'var(--green)';
    const isM = type === 'multiple';
    document.getElementById('spay').style.display = isM ? 'none' : '';
    document.getElementById('mpay').style.display = isM ? '' : 'none';
    if (!isM) { document.getElementById('pAmt').value = type==='cash'?(t.total||0).toFixed(2):''; calcChg(); }
    else { ['mpC','mpD','mpG'].forEach(id => document.getElementById(id).value=''); calcMult(); }
    document.getElementById('payOv').classList.add('open');
    setTimeout(() => { (isM ? document.getElementById('mpC') : document.getElementById('pAmt')).focus(); }, 120);
}
function closePay() { document.getElementById('payOv').classList.remove('open'); }

function calcChg() {
    const tot  = (window._T||{}).total || 0;
    const paid = parseFloat(document.getElementById('pAmt').value) || 0;
    const chg  = paid - tot;
    document.getElementById('chgAmt').textContent = '₹' + Math.abs(chg).toLocaleString('en-IN',{minimumFractionDigits:2});
    if (paid < tot && payType !== 'credit') {
        document.getElementById('chgLbl').textContent = '⚠️ Short by';
        const cc = document.getElementById('chgCard');
        cc.style.cssText = 'background:var(--red-lt);border-color:#fca5a5';
        cc.querySelector('span').style.color = 'var(--red)';
        cc.querySelector('strong').style.color = 'var(--red)';
    } else {
        document.getElementById('chgLbl').textContent = 'Change / Return';
        const cc = document.getElementById('chgCard');
        cc.style.cssText = 'background:var(--blue-lt);border-color:#bfdbfe';
        cc.querySelector('span').style.color = 'var(--blue)';
        cc.querySelector('strong').style.color = 'var(--blue)';
    }
}
function calcMult() {
    const tot = (window._T||{}).total || 0;
    const r = tot - (parseFloat(document.getElementById('mpC').value)||0)
                  - (parseFloat(document.getElementById('mpD').value)||0)
                  - (parseFloat(document.getElementById('mpG').value)||0);
    document.getElementById('mRLbl').textContent = r >= 0 ? 'Remaining' : 'Change';
    document.getElementById('mRem').textContent  = '₹' + Math.abs(r).toLocaleString('en-IN',{minimumFractionDigits:2});
}

function confPay() {
    const t = window._T || {}, tot = t.total || 0;
    const disc = parseFloat(document.getElementById('discMain').value) || 0;
    const cust = document.getElementById('custSel').value;
    let paid=0, cash=0, card=0, gpay=0;
    if (payType === 'multiple') {
        cash = parseFloat(document.getElementById('mpC').value)||0;
        card = parseFloat(document.getElementById('mpD').value)||0;
        gpay = parseFloat(document.getElementById('mpG').value)||0;
        paid = cash + card + gpay;
        if (Math.abs(paid - tot) > 1) { showT(`Split ₹${paid.toFixed(2)} ≠ ₹${tot.toFixed(2)}`, 'warn'); return; }
    } else {
        paid = parseFloat(document.getElementById('pAmt').value) || 0;
        if (paid < tot && payType !== 'credit')
            if (!confirm(`Paid ₹${paid.toFixed(2)} < ₹${tot.toFixed(2)}. Record as credit?`)) return;
        if (payType==='cash') cash=paid;
        if (payType==='card') card=paid;
        if (payType==='gpay') gpay=paid;
    }
    const payload = {
        contact_id: cust||null, payment_type: payType,
        discount_amount: disc, paid_amount: paid,
        cash_amount: cash, card_amount: card, gpay_amount: gpay,
        items: cart.map(i => ({
            stock_item_id: i.id, quantity: 1,
            unit_price: i.sale_price, discount: i.discount||0,
            making_charge: i.making_charge||0,
            rate_per_gram: i.rate_used||0, gross_weight: i.gross_weight,
        })),
    };
    const btn = document.getElementById('confBtn');
    btn.disabled = true; btn.textContent = '⏳ Processing…';
    fetch("{{ route('pos.store') }}", {
        method: 'POST',
        headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept':'application/json' },
        body: JSON.stringify(payload),
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false; btn.textContent = '✅ Confirm Payment';
        if (data.status === 'success') {
            lastInv = data; closePay();
            document.getElementById('sInv').textContent   = data.invoice_no;
            document.getElementById('sItems').textContent = cart.length + ' item(s)';
            document.getElementById('sPaid').textContent  = '₹' + paid.toLocaleString('en-IN',{minimumFractionDigits:2});
            document.getElementById('sChg').textContent   = '₹' + Math.max(0,paid-tot).toLocaleString('en-IN',{minimumFractionDigits:2});
            document.getElementById('sucTxt').textContent = `${cart.length} item(s) · ₹${tot.toLocaleString('en-IN',{minimumFractionDigits:2})}`;
            document.getElementById('sucOv').classList.add('open');
        } else showT(data.message || 'Payment failed!','err');
    })
    .catch(() => { btn.disabled=false; btn.textContent='✅ Confirm Payment'; showT('Network error','err'); });
}

function doPrint() { if (lastInv?.invoice_id) window.open(`/pos/${lastInv.invoice_id}`,'_blank'); }
function newSale() {
    document.getElementById('sucOv').classList.remove('open');
    cart = []; document.getElementById('discMain').value = '0';
    document.getElementById('custSel').value = '';
    renderCart(); loadGrid();
}
function holdSale() { if (!cart.length) return; if (confirm('Hold this sale?')) clearCart(); }

document.addEventListener('DOMContentLoaded', () => { renderCart(); loadGrid(); });
</script>
</body>
</html>