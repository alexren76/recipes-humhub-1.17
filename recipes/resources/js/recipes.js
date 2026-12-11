/* Modulo Ricette: scalatura dosi + righe dinamiche del form */
(function ($) {
    'use strict';
    if (window.rcpLoaded || !$) { return; }
    window.rcpLoaded = true;

    function fmt(n) {
        var d = n >= 100 ? 0 : (n >= 10 ? 1 : 2);
        var s = n.toFixed(d);
        if (s.indexOf('.') !== -1) { s = s.replace(/0+$/, '').replace(/\.$/, ''); }
        return s.replace('.', ',');
    }

    function convert(qty, unit) {
        var u = (unit || '').toLowerCase();
        if (u === 'g' && qty >= 1000) { return [qty / 1000, 'kg']; }
        if (u === 'ml' && qty >= 1000) { return [qty / 1000, 'l']; }
        if (u === 'kg' && qty < 1) { return [qty * 1000, 'g']; }
        if (u === 'l' && qty < 1) { return [qty * 1000, 'ml']; }
        return [qty, unit];
    }

    function current($root) {
        var v = parseInt($root.find('.rcp-servings-input').val(), 10);
        return isNaN(v) || v < 1 ? 1 : Math.min(v, 500);
    }

    function apply($root, servings) {
        var base = parseFloat($root.attr('data-base')) || 1;
        var factor = servings / base;

        $root.find('.rcp-ing[data-qty]').each(function () {
            var $li = $(this);
            var qty = parseFloat($li.attr('data-qty'));
            if (isNaN(qty)) { return; }
            var c = convert(qty * factor, $li.attr('data-unit') || '');
            $li.find('.rcp-qty').text(fmt(c[0]));
            $li.find('.rcp-unit').text(c[1]);
        });

        var $input = $root.find('.rcp-servings-input');
        if (parseInt($input.val(), 10) !== servings) { $input.val(servings); }
        $root.find('.rcp-servings-label').text(servings === 1 ? $root.attr('data-label-one') : $root.attr('data-label-many'));

        var $pdf = $root.find('.rcp-pdf-link');
        if ($pdf.length) {
            var href = $pdf.attr('data-href');
            $pdf.attr('href', href + (href.indexOf('?') > -1 ? '&' : '?') + 'servings=' + servings);
        }
    }

    $(document).on('click', '.rcp-servings-minus', function () {
        var $r = $(this).closest('.rcp-scalable');
        apply($r, Math.max(1, current($r) - 1));
    });
    $(document).on('click', '.rcp-servings-plus', function () {
        var $r = $(this).closest('.rcp-scalable');
        apply($r, Math.min(500, current($r) + 1));
    });
    $(document).on('click', '.rcp-servings-reset', function () {
        var $r = $(this).closest('.rcp-scalable');
        apply($r, parseInt($r.attr('data-base'), 10) || 1);
    });
    $(document).on('input', '.rcp-servings-input', function () {
        if ($(this).val() === '') { return; }
        var $r = $(this).closest('.rcp-scalable');
        apply($r, current($r));
    });
    $(document).on('change', '.rcp-servings-input', function () {
        var $r = $(this).closest('.rcp-scalable');
        apply($r, current($r));
    });

    /* Righe dinamiche nel form di modifica */
    $(document).on('click', '[data-rcp-add]', function (e) {
        e.preventDefault();
        var tpl = document.querySelector($(this).attr('data-rcp-add'));
        var $target = $($(this).attr('data-rcp-target'));
        if (!tpl || !$target.length) { return; }
        var idx = parseInt($target.attr('data-next') || '0', 10);
        $target.attr('data-next', idx + 1);
        $target.append(tpl.innerHTML.replace(/__i__/g, idx));
    });
    $(document).on('click', '[data-rcp-remove]', function (e) {
        e.preventDefault();
        $(this).closest('.rcp-row').remove();
    });
})(window.jQuery);
