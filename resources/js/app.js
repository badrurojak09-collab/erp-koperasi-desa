// ERP Koperasi Desa - skrip kecil tanpa pustaka tambahan.
(function () {
    'use strict';

    // Buka/tutup sidebar di layar HP
    var body = document.body;
    var tombolMenu = document.querySelectorAll('[data-sidebar-toggle]');

    function tutupSidebar() {
        body.classList.remove('sidebar-open');
    }

    tombolMenu.forEach(function (el) {
        el.addEventListener('click', function () {
            body.classList.toggle('sidebar-open');
        });
    });

    var overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', tutupSidebar);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupSidebar();
        }
    });

    // Konfirmasi sebelum menghapus / keluar
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // Sembunyikan notifikasi sukses setelah beberapa detik
    document.querySelectorAll('.alert.is-dismissible').forEach(function (el) {
        setTimeout(function () {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-4px)';
            setTimeout(function () {
                el.remove();
            }, 320);
        }, 6000);
    });

    // Pratinjau nama berkas pada form impor
    document.querySelectorAll('input[type="file"][data-file-label]').forEach(function (input) {
        input.addEventListener('change', function () {
            var target = document.querySelector(input.getAttribute('data-file-label'));
            if (target) {
                target.textContent = input.files && input.files[0] ? input.files[0].name : '';
            }
        });
    });

    // Pratinjau tema & aksen di halaman Pengaturan
    var preview = document.getElementById('preview-tampilan');
    var dataTampilan = document.getElementById('data-tampilan');
    if (preview && dataTampilan) {
        var temaList, aksenList;
        try {
            var data = JSON.parse(dataTampilan.textContent || '{}');
            temaList = data.tema || {};
            aksenList = data.aksen || {};
        } catch (err) {
            temaList = {};
            aksenList = {};
        }

        var perbarui = function () {
            var tema = document.querySelector('input[name="tema"]:checked');
            var aksen = document.querySelector('input[name="warna_aksen"]:checked');
            var t = (tema && temaList[tema.value]) || null;
            var a = (aksen && aksenList[aksen.value]) || null;

            if (t) {
                preview.style.setProperty('--pv-bg', t['--bg']);
                preview.style.setProperty('--pv-surface', t['--surface']);
                preview.style.setProperty('--pv-ink', t['--ink']);
                preview.style.setProperty('--pv-muted', t['--muted']);
                preview.style.setProperty('--pv-line', t['--line']);
            }
            if (a) {
                preview.style.setProperty('--pv-accent', a.primary);
            }
        };

        document.querySelectorAll('input[name="tema"], input[name="warna_aksen"]').forEach(function (input) {
            input.addEventListener('change', perbarui);
        });

        perbarui();
    }
})();
