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
        html, body {
            background: #F9F9F9;
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            min-width: 400px;
            color: #333;
        }
        a { outline: none; }
        h2 { margin: 20px 0; }
        .bill {
            min-height: 600px;
            background: #FFF;
            margin: 15px auto 0 auto;
            max-width: 960px;
            width: calc(100% - 30px);
        }
        td { vertical-align: middle !important; }
        #product-list {
            display: block;
            overflow-y: auto;
            min-height: 440px;
            border: 1px solid #ddd;
            padding: 20px 20px 0 20px;
        }
        #billTable { font-size: 16px; }
        #billTable tr.qty-multi > td { background-color: #fff3cd !important; font-weight: bold; }
        #totals { border-top: 1px solid #ddd; }
        #totalTable td { font-size: 16px; padding-top: 8px; padding-bottom: 8px; }
        @media print {
            .wrap { padding: 0; width: 100%; }
            .bill { width: 95%; margin-left: auto; margin-right: auto; height: auto !important; }
            .bill, #product-list, #billTable { width: 100%; height: auto !important; min-height: 200px; }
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
                    <th width="50%" class="text-center"><?= lang('product'); ?></th>
                    <th width="15%" class="text-center"><?= lang('price'); ?></th>
                    <th width="15%" class="text-center"><?= lang('qty'); ?></th>
                    <th width="20%" class="text-center"><?= lang('subtotal'); ?></th>
                </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div id="totals">
            <table style="width:100%; float:right; padding:5px; color:#000; background: #FFF;" id="totalTable">
                <tbody>
                <tr>
                    <td style="border-left: 1px solid #ddd; padding-left:10px; text-align:left; font-weight:normal;">
                        <?= lang('total_items'); ?>
                    </td>
                    <td style="text-align:right; padding-right:10px; font-weight:bold;"><span id="count">0</span></td>
                    <td style="padding-left:10px; text-align:left;"><?= lang('total_bill'); ?></td>
                    <td style="border-right: 1px solid #ddd; text-align:right; padding-right:10px; font-weight:bold;">
                        <span id="total">0.00</span></td>
                </tr>
                <tr>
                    <td style="border-left: 1px solid #ddd; padding-left:10px; text-align:left; font-weight:normal;">
                        <?= lang('customer_paid'); ?>
                    </td>
                    <td style="text-align:right; padding-right:10px; font-weight:bold;">
                        <span id="customer-paid">0.00</span></td>
                    <td style="padding-left:10px; text-align:left; font-weight:normal;">
                        <?= lang('return_change'); ?>
                    </td>
                    <td style="border-right: 1px solid #ddd; text-align:right; padding-right:10px; font-weight:bold;">
                        <span id="return-change">0.00</span></td>
                </tr>
                <tr>
                    <td colspan="2"
                        style="padding: 8px 0px 8px 10px; text-align:left; font-size: 1.5em; border: 1px solid #333; font-weight:bold; background:#333; color:#FFF;">
                        <?= lang('total_payable'); ?>
                    </td>
                    <td colspan="2"
                        style="text-align:right; padding:8px 10px 8px 0px; font-size: 1.5em; border: 1px solid #333; font-weight:bold; background:#333; color:#FFF;">
                        <span id="total-payable">0.00</span></td>
                </tr>
                </tbody>
            </table>
            <div class="clearfix"></div>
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
</script>

<script type="text/javascript">
    var count = 1, an = 1, product_tax = 0, invoice_tax = 0, total_discount = 0, total = 0;

    function widthFunctions(e) {
        var wh = $(window).height(),
            tT = $('#totalTable').outerHeight(true);
        $('#bill').css("height", (wh - 30));
        $('#product-list').css("height", (wh - tT - 30));
    }
    $(window).bind("resize", widthFunctions);
    $(window).bind("load", widthFunctions);
    $(window).on("storage", function () {
        loadItems();
    });
    $(document).ready(function () {
        loadItems();
        window.setInterval(function () {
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

        $.each(sortable, function () {
            var item = this[1];
            var item_tax_method = parseFloat(item.row.tax_method),
                item_qty = parseFloat(item.row.qty),
                item_ds = item.row.discount,
                item_code = item.row.code,
                item_name = item.row.name.replace(/"/g, "&#034;").replace(/'/g, "&#039;");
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