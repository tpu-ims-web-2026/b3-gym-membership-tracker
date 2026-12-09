// 1) Istemci tarafi form dogrulama (.js-validate formlari)
document.querySelectorAll('form.js-validate').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
        var errs = [];
        form.querySelectorAll('[data-min]').forEach(function (input) {
            if (input.value.trim().length < Number(input.dataset.min)) {
                errs.push(input.dataset.label + ' en az ' + input.dataset.min + ' karakter olmalı.');
            }
        });
        var p = form.querySelector('[name=password]');
        var c = form.querySelector('[name=confirm]');
        if (p && c && p.value !== c.value) { errs.push('Şifreler aynı değil.'); }

        var box = form.querySelector('.js-errors');
        if (errs.length > 0) {
            ev.preventDefault();
            box.innerHTML = '';
            errs.forEach(function (t) {
                var li = document.createElement('li');
                li.textContent = t;
                box.appendChild(li);
            });
        }
    });
});

// 2) DOM etkilesimi: tabloda aninda filtre
var filter = document.getElementById('filter');
if (filter) {
    filter.addEventListener('input', function () {
        var text = filter.value.toLowerCase();
        document.querySelectorAll('#list tbody tr').forEach(function (tr) {
            tr.style.display = tr.textContent.toLowerCase().indexOf(text) === -1 ? 'none' : '';
        });
    });
}

// 3) DOM etkilesimi: fotograf onizleme
var photo = document.getElementById('photo');
var preview = document.getElementById('preview');
if (photo && preview) {
    photo.addEventListener('change', function () {
        if (photo.files && photo.files[0]) {
            preview.src = URL.createObjectURL(photo.files[0]);
            preview.hidden = false;
        }
    });
}
