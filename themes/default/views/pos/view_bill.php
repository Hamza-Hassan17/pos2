<?php (defined('BASEPATH')) OR exit('No direct script access allowed'); ?><!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= lang('view_bill') . " | " . $Settings->site_name; ?></title>
    <base href="<?= base_url() ?>"/>
    <meta http-equiv="cache-control" content="max-age=0"/>
    <meta http-equiv="cache-control" content="no-cache"/>
    <meta http-equiv="expires" content="0"/>
    <meta http-equiv="pragma" content="no-cache"/>
    <link href="<?= $assets ?>dist/css/styles.css" rel="stylesheet" type="text/css" />
    <style type="text/css">
        * { box-sizing: border-box; }
        html, body {
            background: #F4F6F9;
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            min-width: 600px;
            color: #222;
            overflow: hidden;
        }
        a { outline: none; }
        .wrap {
            display: flex;
            width: 100%;
            height: 100vh;
            padding: 14px;
            gap: 14px;
        }
        .bill {
            flex: 0 0 68%;
            max-width: 68%;
            height: 100%;
            background: #FFF;
            display: flex;
            flex-direction: column;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        .message-panel {
            flex: 1 1 32%;
            max-width: 32%;
            height: 100%;
            background: #FFF;
            border: 1px solid #ddd;
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            padding: 18px 20px;
            position: relative;
        }
        .lang-switcher {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
            margin-bottom: 12px;
        }
        .lang-btn {
            border: 1px solid #ccc;
            background: #f5f5f5;
            color: #333;
            padding: 4px 12px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
        }
        .lang-btn.active {
            background: #222;
            color: #fff;
            border-color: #222;
        }
        .message-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 10px 8px;
        }
        .message-title {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #333;
            margin-bottom: 24px;
        }
        .message-heading {
            font-size: 26px;
            font-weight: 600;
            color: #111;
            margin: 0 0 14px 0;
            line-height: 1.3;
        }
        .message-body {
            font-size: 16px;
            color: #555;
            line-height: 1.6;
            white-space: pre-line;
            margin: 0;
        }
        td { vertical-align: middle !important; }
        #product-list {
            flex: 1 1 auto;
            display: block;
            overflow-y: auto;
            padding: 16px 18px 0 18px;
        }
        #billTable { font-size: 18px; }
        #billTable th { font-size: 16px; }
        #billTable tr.qty-multi > td { background-color: #fff3cd !important; font-weight: bold; }
        #totals {
            flex: 0 0 auto;
            border-top: 1px solid #ddd;
        }
        #totalTable td { font-size: 17px; padding-top: 9px; padding-bottom: 9px; }
        @media print {
            .wrap { display: block; padding: 0; height: auto; }
            .message-panel, .lang-switcher { display: none !important; }
            .bill { width: 95%; max-width: 100%; height: auto !important; border: none; }
            #product-list, #billTable { width: 100%; height: auto !important; overflow: visible; }
            #billTable td { border-bottom: 1px solid #CCC; }
            #totals td { border: 1px solid #CCC !important; border-color: #CCC !important; }
        }
    </style>
    <?php if ($Settings->rtl) {?>
    <style>
        body { direction: rtl; }
        #totalTable td {
            border: none !important;
            text-align: right !important;
            padding-right: 5px !important;
            padding-left: 0 !important;
        }
        #totalTable td:first-child {
            border-right: 1px solid #CCC !important;
        }
        #totalTable td:nth-child(2), #totalTable td:nth-child(4) {
            border-left: 1px solid #CCC !important;
        }
        #totalTable tr:last-child td {
            border: 1px solid #333 !important;
        }
    </style>
    <?php } ?>
</head>
<body>
<noscript>
    <div class="global-site-notice noscript">
        <div class="notice-inner">
            <p><strong>JavaScript seems to be disabled in your browser.</strong><br>You must have JavaScript enabled in
                your browser to utilize the functionality of this website.</p>
        </div>
    </div>
</noscript>

<div class="wrap">
    <div class="bill" id="bill">
        <div id="product-list">
            <table style="margin-bottom: 0;" id="billTable" class="table table-striped table-condensed">
                <thead>
                <tr>
                    <th width="50%" class="text-center" id="lbl-product">Produkt</th>
                    <th width="15%" class="text-center" id="lbl-price">Preis</th>
                    <th width="15%" class="text-center" id="lbl-qty">Menge</th>
                    <th width="20%" class="text-center" id="lbl-subtotal">Zwischensumme</th>
                </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div id="totals">
            <table style="width:100%; color:#000; background: #FFF; margin: 0;" id="totalTable">
                <tbody>
                <tr>
                    <td style="padding-left:14px; text-align:left; font-weight:normal;" id="lbl-total-items">
                        Artikel gesamt
                    </td>
                    <td style="text-align:right; padding-right:14px; font-weight:bold;"><span id="count">0</span></td>
                    <td style="padding-left:14px; text-align:left;" id="lbl-total-bill">Gesamtbetrag</td>
                    <td style="text-align:right; padding-right:14px; font-weight:bold;">
                        <span id="total">0.00</span></td>
                </tr>
                <tr>
                    <td style="padding-left:14px; text-align:left; font-weight:normal;" id="lbl-customer-paid">
                        Bezahlt
                    </td>
                    <td style="text-align:right; padding-right:14px; font-weight:bold;">
                        <span id="customer-paid">0.00</span></td>
                    <td style="padding-left:14px; text-align:left; font-weight:normal;" id="lbl-return-change">
                        Rückgeld
                    </td>
                    <td style="text-align:right; padding-right:14px; font-weight:bold;">
                        <span id="return-change">0.00</span></td>
                </tr>
                <tr>
                    <td colspan="2"
                        style="padding: 10px 0px 10px 14px; text-align:left; font-size: 1.5em; border-top: 1px solid #333; font-weight:bold; background:#333; color:#FFF;" id="lbl-total-payable">
                        Zu zahlen
                    </td>
                    <td colspan="2"
                        style="text-align:right; padding:10px 14px 10px 0px; font-size: 1.5em; border-top: 1px solid #333; font-weight:bold; background:#333; color:#FFF;">
                        <span id="total-payable">0.00</span></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="message-panel">
        <div class="lang-switcher">
            <button type="button" class="lang-btn" id="bill-lang-de" data-lang="de">DE</button>
            <button type="button" class="lang-btn" id="bill-lang-en" data-lang="en">EN</button>
        </div>
        <div class="message-content">
            <div class="message-title" id="cd-title"><?= html_escape($customer_display->title); ?></div>
            <h2 class="message-heading" id="cd-heading"></h2>
            <p class="message-body" id="cd-message"></p>
        </div>
    </div>
</div>
<script src="<?= $assets ?>plugins/jQuery/jQuery-2.1.4.min.js"<?= ($this->db->dbdriver == 'sqlite3') ? ' onload="window.$ = window.jQuery = module.exports;"' : ''; ?>></script>

<?php unset($Settings->setting_id, $Settings->smtp_user, $Settings->smtp_pass, $Settings->smtp_port, $Settings->update, $Settings->reg_ver, $Settings->allow_reg, $Settings->default_email, $Settings->mmode, $Settings->timezone, $Settings->restrict_calendar, $Settings->restrict_user, $Settings->auto_reg, $Settings->reg_notification); ?>
<script type="text/javascript">
    var base_url = '<?=base_url();?>';
    var dateformat = '<?=$Settings->dateformat;?>', timeformat = '<?= $Settings->timeformat ?>';
    <?php unset($Settings->protocol, $Settings->smtp_host, $Settings->smtp_user, $Settings->smtp_pass, $Settings->smtp_port, $Settings->smtp_crypto, $Settings->mailpath, $Settings->timezone, $Settings->setting_id, $Settings->default_email, $Settings->version, $Settings->stripe, $Settings->stripe_secret_key, $Settings->stripe_publishable_key); ?>
    var Settings = <?= json_encode($Settings); ?>;
    var CustomerDisplay = <?= json_encode($customer_display); ?>;
    var BillTranslations = {
        de: {
            product: 'Produkt',
            price: 'Preis',
            qty: 'Menge',
            subtotal: 'Zwischensumme',
            total_items: 'Artikel gesamt',
            total_bill: 'Gesamtbetrag',
            customer_paid: 'Bezahlt',
            return_change: 'Rückgeld',
            total_payable: 'Zu zahlen'
        },
        en: {
            product: 'Product',
            price: 'Price',
            qty: 'Qty',
            subtotal: 'Subtotal',
            total_items: 'Total Items',
            total_bill: 'Total Bill',
            customer_paid: 'Customer Paid',
            return_change: 'Return (Change)',
            total_payable: 'Total Payable'
        }
    };
</script>

<script type="text/javascript">
    var count = 1, an = 1, product_tax = 0, invoice_tax = 0, total_discount = 0, total = 0;
    var trCache = { de: {}, en: {} };
    var trPending = {};
    var trFailedAt = {};

    (function initTranslationCache() {
        try {
            var raw = localStorage.getItem('spos_bill_tr_cache');
            if (raw) {
                var parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    if (parsed.de && typeof parsed.de === 'object') trCache.de = parsed.de;
                    if (parsed.en && typeof parsed.en === 'object') trCache.en = parsed.en;
                }
            }
        } catch (e) {}
    })();

    function saveTranslationCache() {
        try {
            localStorage.setItem('spos_bill_tr_cache', JSON.stringify(trCache));
        } catch (e) {}
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&#034;')
            .replace(/'/g, '&#039;');
    }

    function getCachedTranslation(langCode, rawName) {
        if (!rawName || !trCache[langCode]) return null;
        return Object.prototype.hasOwnProperty.call(trCache[langCode], rawName) ? trCache[langCode][rawName] : null;
    }

    function requestTranslations(langCode, names) {
        var now = Date.now();
        var toFetch = [];
        var seen = {};
        for (var i = 0; i < names.length; i++) {
            var n = names[i];
            if (!n || seen[n]) continue;
            seen[n] = true;
            if (getCachedTranslation(langCode, n) !== null) continue;
            var key = langCode + '::' + n;
            if (trPending[key]) continue;
            if (trFailedAt[key] && (now - trFailedAt[key]) < 60000) continue;
            trPending[key] = true;
            toFetch.push(n);
            if (toFetch.length >= 15) break;
        }
        if (toFetch.length === 0) return;

        $.ajax({
            type: 'GET',
            url: base_url + 'pos/translate_items',
            data: { target: langCode, texts: JSON.stringify(toFetch) },
            dataType: 'json',
            timeout: 8000,
            success: function (res) {
                var map = (res && res.translations && typeof res.translations === 'object') ? res.translations : {};
                var updated = false;
                for (var j = 0; j < toFetch.length; j++) {
                    var orig = toFetch[j];
                    var key = langCode + '::' + orig;
                    delete trPending[key];
                    if (Object.prototype.hasOwnProperty.call(map, orig) && map[orig]) {
                        trCache[langCode][orig] = String(map[orig]);
                        delete trFailedAt[key];
                        updated = true;
                    } else {
                        trFailedAt[key] = Date.now();
                    }
                }
                if (updated) {
                    saveTranslationCache();
                    loadItems();
                }
            },
            error: function () {
                var failTime = Date.now();
                for (var j = 0; j < toFetch.length; j++) {
                    var key = langCode + '::' + toFetch[j];
                    delete trPending[key];
                    trFailedAt[key] = failTime;
                }
            }
        });
    }

    function getBillLang() {
        var saved = get('spos_bill_lang');
        if (saved === 'de' || saved === 'en') {
            return saved;
        }
        return (CustomerDisplay && CustomerDisplay.lang === 'en') ? 'en' : 'de';
    }

    function applyBillLanguage() {
        var langCode = getBillLang();
        var t = BillTranslations[langCode] || BillTranslations.de;
        $('#lbl-product').text(t.product);
        $('#lbl-price').text(t.price);
        $('#lbl-qty').text(t.qty);
        $('#lbl-subtotal').text(t.subtotal);
        $('#lbl-total-items').text(t.total_items);
        $('#lbl-total-bill').text(t.total_bill);
        $('#lbl-customer-paid').text(t.customer_paid);
        $('#lbl-return-change').text(t.return_change);
        $('#lbl-total-payable').text(t.total_payable);

        $('#cd-title').text(CustomerDisplay.title || 'FLW');
        if (langCode === 'en') {
            $('#cd-heading').text(CustomerDisplay.heading_en || '');
            $('#cd-message').text(CustomerDisplay.message_en || '');
        } else {
            $('#cd-heading').text(CustomerDisplay.heading_de || '');
            $('#cd-message').text(CustomerDisplay.message_de || '');
        }
        $('.lang-btn').removeClass('active');
        $('#bill-lang-' + langCode).addClass('active');
    }

    $(window).on("storage", function () {
        applyBillLanguage();
        loadItems();
    });
    $(document).ready(function () {
        $('.lang-btn').click(function () {
            var nextLang = $(this).data('lang');
            if (typeof Storage !== 'undefined') {
                localStorage.setItem('spos_bill_lang', nextLang);
            }
            applyBillLanguage();
            loadItems();
        });
        applyBillLanguage();
        loadItems();
        window.setInterval(function () {
            applyBillLanguage();
            loadItems();
        }, 500);
    });
    function formatDecimal(x, d) {
        var prec = d !== undefined ? d : Settings.decimals;
        return parseFloat(parseFloat(x).toFixed(prec));
    }
    function roundNumber(number, toref) {
        switch (toref) {
            case 1:
                return formatDecimal(Math.round(number * 20) / 20);
            case 2:
                return formatDecimal(Math.round(number * 2) / 2);
            case 3:
                return formatDecimal(Math.round(number));
            case 4:
                return formatDecimal(Math.ceil(number));
            default:
                return number;
        }
    }
    function loadItems() {
        var rawItems = get('spositems');
        var parsedItems = null;
        if (rawItems) {
            try {
                parsedItems = JSON.parse(rawItems);
            } catch (e) {
                parsedItems = null;
            }
        }
        var keys = parsedItems ? Object.keys(parsedItems) : [];

        $("#billTable tbody").empty();
        if (!parsedItems || keys.length === 0) {
            total = 0;
            count = 1;
            an = 1;
            $("#count").text('0');
            $("#total").text(formatMoney(0));
            $("#total-payable").text(formatMoney(0));
            $("#customer-paid").text(formatMoney(0));
            $("#return-change").text(formatMoney(0));
            return;
        }

        total = 0;
        count = 1;
        an = 1;
        product_tax = 0;
        invoice_tax = 0;
        product_discount = 0;
        order_discount = 0;
        total_discount = 0;

        var sortable = [];
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i];
            if (parsedItems[k] && parsedItems[k].row) {
                sortable.push([parsedItems[k].id || k, parsedItems[k]]);
            }
        }
        sortable.sort(function (a, b) {
            return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0;
        });

        var langCode = getBillLang();
        var missingNames = [];

        $.each(sortable, function () {
            var item = this[1];
            var item_tax_method = parseFloat(item.row.tax_method),
                item_qty = parseFloat(item.row.qty),
                item_ds = item.row.discount,
                item_code = item.row.code,
                raw_name = String(item.row.name || '').trim();
            var translated_name = getCachedTranslation(langCode, raw_name);
            if (translated_name === null && raw_name !== '') {
                missingNames.push(raw_name);
            }
            var item_name = escapeHtml(translated_name !== null ? translated_name : raw_name);
            var unit_price = parseFloat(item.row.real_unit_price);

            var ds = item_ds ? String(item_ds) : '0';
            var item_discount = formatDecimal(ds, 4);
            if (ds.indexOf("%") !== -1) {
                var pds = ds.split("%");
                if (!isNaN(pds[0])) {
                    item_discount = formatDecimal(parseFloat((unit_price * parseFloat(pds[0])) / 100), 4);
                }
            }

            product_discount += formatDecimal(item_discount * item_qty, 4);
            unit_price = formatDecimal(unit_price - item_discount, 4);
            var item_price = unit_price;
            var pr_tax = parseFloat(item.row.tax), pr_tax_val = 0;

            if (pr_tax && !isNaN(pr_tax) && pr_tax != 0) {
                if (item_tax_method == 0) {
                    pr_tax_val = formatDecimal((unit_price * pr_tax) / (100 + pr_tax), 4);
                    item_price -= pr_tax_val;
                } else {
                    pr_tax_val = formatDecimal((unit_price * pr_tax) / 100, 4);
                }
            }
            product_tax += formatDecimal(pr_tax_val * item_qty, 4);

            var display_unit = parseFloat(item_price) + parseFloat(pr_tax_val);
            var line_subtotal = formatDecimal(display_unit * item_qty, 4);
            var newTr = $('<tr></tr>');
            if (item_qty > 1) {
                newTr.addClass('qty-multi');
            }
            tr_html = '<td>' + item_name + ' (' + item_code + ')</td>';
            tr_html += '<td class="text-right">' + formatMoney(display_unit) + '</td>';
            tr_html += '<td class="text-center">' + formatDecimal(item_qty) + '</td>';
            tr_html += '<td class="text-right">' + formatMoney(line_subtotal) + '</td>';
            newTr.html(tr_html);
            newTr.prependTo("#billTable");
            total += line_subtotal;
            count += item_qty;
            an++;
        });

        var ds = get('spos_discount') ? String(get('spos_discount')) : '0';
        if (ds.indexOf("%") !== -1) {
            var pds = ds.split("%");
            order_discount = (total * parseFloat(pds[0])) / 100;
        } else {
            order_discount = parseFloat(ds) || 0;
        }

        var ts = get('spos_tax') ? String(get('spos_tax')) : '0';
        var order_tax = 0;
        if (ts.indexOf("%") !== -1) {
            var pts = ts.split("%");
            order_tax = ((total - order_discount) * parseFloat(pts[0])) / 100;
        } else {
            order_tax = parseFloat(ts) || 0;
        }

        var g_total = total - parseFloat(order_discount) + parseFloat(order_tax);
        var bill_total = g_total;
        if (Settings.rounding != 0) {
            bill_total = roundNumber(g_total, parseInt(Settings.rounding, 10));
        }

        var customer_paid = 0;
        var return_change = 0;
        var rawPay = get('spos_payment');
        if (rawPay) {
            try {
                var payState = JSON.parse(rawPay);
                if (payState && typeof payState === 'object') {
                    customer_paid = parseFloat(payState.paid) || 0;
                    if (payState.has_input) {
                        return_change = formatDecimal(customer_paid - bill_total, 4);
                    }
                }
            } catch (e) {}
        }

        $("#total-payable").text(formatMoney(bill_total));
        $("#total").text(formatMoney(bill_total));
        $("#count").text((an - 1) + ' (' + formatMoney(count - 1) + ')');
        $("#customer-paid").text(formatMoney(customer_paid));
        $("#return-change").text(formatMoney(return_change));
        if (missingNames.length > 0) {
            requestTranslations(langCode, missingNames);
        }
    }
    function formatMoney(x, symbol) {
        if (!symbol) {
            symbol = "";
        }
        return accounting.formatMoney(x, symbol, Settings.decimals, Settings.thousands_sep == 0 ? ' ' : Settings.thousands_sep, Settings.decimals_sep, "%s%v");
    }

    function get(name) {
        if (typeof (Storage) !== "undefined") {
            return localStorage.getItem(name);
        } else {
            alert('Please use a modern browser as this site needs localstroage!');
        }
    }

    (function (p, z) {
        function q(a) {
            return !!("" === a || a && a.charCodeAt && a.substr)
        }

        function m(a) {
            return u ? u(a) : "[object Array]" === v.call(a)
        }

        function r(a) {
            return "[object Object]" === v.call(a)
        }

        function s(a, b) {
            var d, a = a || {}, b = b || {};
            for (d in b)b.hasOwnProperty(d) && null == a[d] && (a[d] = b[d]);
            return a
        }

        function j(a, b, d) {
            var c = [], e, h;
            if (!a)return c;
            if (w && a.map === w)return a.map(b, d);
            for (e = 0, h = a.length; e < h; e++)c[e] = b.call(d, a[e], e, a);
            return c
        }

        function n(a, b) {
            a = Math.round(Math.abs(a));
            return isNaN(a) ? b : a
        }

        function x(a) {
            var b = c.settings.currency.format;
            "function" === typeof a && (a = a());
            return q(a) && a.match("%v") ? {
                pos: a,
                neg: a.replace("-", "").replace("%v", "-%v"),
                zero: a
            } : !a || !a.pos || !a.pos.match("%v") ? !q(b) ? b : c.settings.currency.format = {
                pos: b,
                neg: b.replace("%v", "-%v"),
                zero: b
            } : a
        }

        var c = {
            version: "0.4.1",
            settings: {
                currency: {symbol: "$", format: "%s%v", decimal: ".", thousand: ",", precision: 2, grouping: 3},
                number: {precision: 0, grouping: 3, thousand: ",", decimal: "."}
            }
        }, w = Array.prototype.map, u = Array.isArray, v = Object.prototype.toString, o = c.unformat = c.parse = function (a, b) {
            if (m(a))return j(a, function (a) {
                return o(a, b)
            });
            a = a || 0;
            if ("number" === typeof a)return a;
            var b = b || ".", c = RegExp("[^0-9-" + b + "]", ["g"]), c = parseFloat(("" + a).replace(/\((.*)\)/, "-$1").replace(c, "").replace(b, "."));
            return !isNaN(c) ? c : 0
        }, y = c.toFixed = function (a, b) {
            var b = n(b, c.settings.number.precision), d = Math.pow(10, b);
            return (Math.round(c.unformat(a) * d) / d).toFixed(b)
        }, t = c.formatNumber = c.format = function (a, b, d, i) {
            if (m(a))return j(a, function (a) {
                return t(a, b, d, i)
            });
            var a = o(a), e = s(r(b) ? b : {
                precision: b,
                thousand: d,
                decimal: i
            }, c.settings.number), h = n(e.precision), f = 0 > a ? "-" : "", g = parseInt(y(Math.abs(a || 0), h), 10) + "", l = 3 < g.length ? g.length % 3 : 0;
            return f + (l ? g.substr(0, l) + e.thousand : "") + g.substr(l).replace(/(\d{3})(?=\d)/g, "$1" + e.thousand) + (h ? e.decimal + y(Math.abs(a), h).split(".")[1] : "")
        }, A = c.formatMoney = function (a, b, d, i, e, h) {
            if (m(a))return j(a, function (a) {
                return A(a, b, d, i, e, h)
            });
            var a = o(a), f = s(r(b) ? b : {
                symbol: b,
                precision: d,
                thousand: i,
                decimal: e,
                format: h
            }, c.settings.currency), g = x(f.format);
            return (0 < a ? g.pos : 0 > a ? g.neg : g.zero).replace("%s", f.symbol).replace("%v", t(Math.abs(a), n(f.precision), f.thousand, f.decimal))
        };
        c.formatColumn = function (a, b, d, i, e, h) {
            if (!a)return [];
            var f = s(r(b) ? b : {
                symbol: b,
                precision: d,
                thousand: i,
                decimal: e,
                format: h
            }, c.settings.currency), g = x(f.format), l = g.pos.indexOf("%s") < g.pos.indexOf("%v") ? !0 : !1, k = 0, a = j(a, function (a) {
                if (m(a))return c.formatColumn(a, f);
                a = o(a);
                a = (0 < a ? g.pos : 0 > a ? g.neg : g.zero).replace("%s", f.symbol).replace("%v", t(Math.abs(a), n(f.precision), f.thousand, f.decimal));
                if (a.length > k)k = a.length;
                return a
            });
            return j(a, function (a) {
                return q(a) && a.length < k ? l ? a.replace(f.symbol, f.symbol + Array(k - a.length + 1).join(" ")) : Array(k - a.length + 1).join(" ") + a : a
            })
        };
        if ("undefined" !== typeof exports) {
            if ("undefined" !== typeof module && module.exports)exports = module.exports = c;
            exports.accounting = c
        } else"function" === typeof define && define.amd ? define([], function () {
            return c
        }) : (c.noConflict = function (a) {
            return function () {
                p.accounting = a;
                c.noConflict = z;
                return c
            }
        }(p.accounting), p.accounting = c)
    })(this);
</script>
</body>
</html>