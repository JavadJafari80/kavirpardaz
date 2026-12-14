(function (root) {
    function div(a, b) { return ~~(a / b); }
    function mod(a, b) { return a - ~~(a / b) * b; }

    var breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

    function jalCal(jy) {
        var bl = breaks.length;
        var gy = jy + 621;
        var leapJ = -14;
        var jp = breaks[0];
        var jm, jump = 0, i, n, leap;

        if (jy < jp || jy >= breaks[bl - 1]) {
            throw new Error('Invalid Jalaali year ' + jy);
        }

        for (i = 1; i < bl; i += 1) {
            jm = breaks[i];
            jump = jm - jp;
            if (jy < jm) break;
            leapJ = leapJ + div(jump, 33) * 8 + div(mod(jump, 33), 4);
            jp = jm;
        }

        n = jy - jp;
        leapJ = leapJ + div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
        if (mod(jump, 33) === 4 && jump - n === 4) leapJ += 1;

        var leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
        var march = 20 + leapJ - leapG;

        if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
        leap = mod(mod(n + 1, 33) - 1, 4);
        if (leap === -1) leap = 4;

        return { leap: leap, gy: gy, march: march };
    }

    function g2d(gy, gm, gd) {
        var d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4)
            + div(153 * mod(gm + 9, 12) + 2, 5)
            + gd - 34840408;
        d = d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
        return d;
    }

    function d2g(jdn) {
        var j = 4 * jdn + 139361631;
        j = j + div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        var i = div(mod(j, 1461), 4) * 5 + 308;
        var gd = div(mod(i, 153), 5) + 1;
        var gm = mod(div(i, 153), 12) + 1;
        var gy = div(j, 1461) - 100100 + div(8 - gm, 6);
        return { gy: gy, gm: gm, gd: gd };
    }

    function j2d(jy, jm, jd) {
        var r = jalCal(jy);
        return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1;
    }

    function d2j(jdn) {
        var gy = d2g(jdn).gy;
        var jy = gy - 621;
        var r = jalCal(jy);
        var jdn1f = g2d(gy, 3, r.march);
        var k = jdn - jdn1f;
        var jm, jd;

        if (k >= 0) {
            if (k <= 185) {
                jm = 1 + div(k, 31);
                jd = mod(k, 31) + 1;
                return { jy: jy, jm: jm, jd: jd };
            }
            k -= 186;
        } else {
            jy -= 1;
            k += 179;
            if (r.leap === 1) k += 1;
        }

        jm = 7 + div(k, 30);
        jd = mod(k, 30) + 1;
        return { jy: jy, jm: jm, jd: jd };
    }

    function toJalali(gy, gm, gd) {
        return d2j(g2d(gy, gm, gd));
    }

    function toGregorian(jy, jm, jd) {
        return d2g(j2d(jy, jm, jd));
    }

    function isLeap(jy) {
        return jalCal(jy).leap === 0;
    }

    function monthLength(jy, jm) {
        if (jm <= 6) return 31;
        if (jm <= 11) return 30;
        return isLeap(jy) ? 30 : 29;
    }

    var MONTHS = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    var FA = '۰۱۲۳۴۵۶۷۸۹';

    function fa(value) {
        return String(value).replace(/\d/g, function (d) { return FA[d]; });
    }

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function todayParts() {
        var now = new Date();
        return toJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
    }

    function label(j, hour, minute, withTime) {
        var text = fa(j.jy) + '/' + fa(pad(j.jm)) + '/' + fa(pad(j.jd));
        if (withTime) text += ' ' + fa(pad(hour)) + ':' + fa(pad(minute));
        return text;
    }

    function parseWire(raw, withTime) {
        var today = todayParts();
        var empty = {
            label: '',
            hour: 0,
            minute: 0,
            cursor: { jy: today.jy, jm: today.jm },
            selected: null
        };
        if (!raw) return empty;

        var match = String(raw).match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2}))?/);
        if (!match) return empty;

        var j = toJalali(+match[1], +match[2], +match[3]);
        var hour = match[4] ? +match[4] : 0;
        var minute = match[5] ? +match[5] : 0;

        return {
            label: label(j, hour, minute, withTime),
            hour: hour,
            minute: minute,
            cursor: { jy: j.jy, jm: j.jm },
            selected: j
        };
    }

    function toWire(jy, jm, jd, hour, minute, withTime) {
        var g = toGregorian(jy, jm, jd);
        var date = g.gy + '-' + pad(g.gm) + '-' + pad(g.gd);
        if (!withTime) return date;
        return date + 'T' + pad(hour) + ':' + pad(minute);
    }

    function monthGrid(jy, jm) {
        var len = monthLength(jy, jm);
        var g = toGregorian(jy, jm, 1);
        var jsDay = new Date(g.gy, g.gm - 1, g.gd).getDay();
        var offset = (jsDay + 1) % 7;
        var cells = [];
        var i;
        for (i = 0; i < offset; i += 1) cells.push(null);
        for (i = 1; i <= len; i += 1) cells.push(i);
        return cells;
    }

    function addMonths(jy, jm, delta) {
        var m = jm + delta;
        var y = jy;
        while (m > 12) { m -= 12; y += 1; }
        while (m < 1) { m += 12; y -= 1; }
        return { jy: y, jm: m };
    }

    root.KpJalali = {
        toJalali: toJalali,
        toGregorian: toGregorian,
        fa: fa,
        pad: pad,
        today: todayParts,
        parseWire: parseWire,
        toWire: toWire,
        monthGrid: monthGrid,
        addMonths: addMonths,
        monthTitle: function (jy, jm) { return MONTHS[jm] + ' ' + fa(jy); },
        weekdays: ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']
    };
})(typeof window !== 'undefined' ? window : globalThis);
