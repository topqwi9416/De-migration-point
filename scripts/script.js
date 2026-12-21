/* Общие скрипты сайта. Каждый блок включается только если нужный элемент есть на странице. */
document.addEventListener('DOMContentLoaded', function () {

    /* ---------- «Корочка»: листание фотографий ---------- */
    var booklet = document.getElementById('booklet');
    if (booklet) {
        var pages = booklet.querySelectorAll('.booklet-page');
        var counter = booklet.querySelector('.bk-n');
        var current = 0;
        function show(n) {
            current = (n + pages.length) % pages.length;
            pages.forEach(function (p, i) { p.classList.toggle('active', i === current); });
            if (counter) { counter.textContent = String(current + 1); }
        }
        var prev = booklet.querySelector('.bk-prev');
        var next = booklet.querySelector('.bk-next');
        if (prev) { prev.addEventListener('click', function () { show(current - 1); }); }
        if (next) { next.addEventListener('click', function () { show(current + 1); }); }
        booklet.querySelectorAll('img').forEach(function (img) {
            img.addEventListener('error', function () {
                var note = document.createElement('div');
                note.className = 'img-fail';
                note.textContent = 'Фото не загрузилось';
                img.replaceWith(note);
            });
        });
    }

    /* ---------- Форма заявления: поля выбранной услуги ---------- */
    var select = document.getElementById('serviceType');
    if (select) {
        var blocks = document.querySelectorAll('.service-fields');
        function toggle() {
            blocks.forEach(function (b) { b.hidden = b.dataset.service !== select.value; });
        }
        select.addEventListener('change', toggle);
        toggle();
    }

    /* ---------- Маска телефона +7 (XXX) XXX-XX-XX ---------- */
    document.querySelectorAll('[data-phone-mask]').forEach(function (input) {
        function format(value) {
            var d = value.replace(/\D/g, '');
            if (!d) { return ''; }
            if (d[0] === '8' || d[0] === '7') { d = d.slice(1); }
            d = d.slice(0, 10);
            var out = '+7';
            if (d.length > 0) { out += ' (' + d.slice(0, 3); }
            if (d.length >= 3) { out += ')'; }
            if (d.length > 3) { out += ' ' + d.slice(3, 6); }
            if (d.length > 6) { out += '-' + d.slice(6, 8); }
            if (d.length > 8) { out += '-' + d.slice(8, 10); }
            return out;
        }
        input.addEventListener('input', function (e) {
            if (e.inputType && e.inputType.indexOf('delete') === 0) { return; } // не мешаем стиранию
            input.value = format(input.value);
        });
        input.addEventListener('blur', function () { input.value = format(input.value); });
    });

    /* ---------- Подтверждение опасных действий ---------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.dataset.confirm)) { e.preventDefault(); }
        });
    });
});
