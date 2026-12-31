// ERP Koperasi Desa - skrip kecil tanpa pustaka tambahan.
(function () {
    'use strict';

    // Buka/tutup sidebar di layar HP
    var body = document.body;
    var tombolMenu = document.querySelectorAll('[data-sidebar-toggle]');

    function perbaruiAria() {
        var terbuka = body.classList.contains('sidebar-open');
        tombolMenu.forEach(function (el) {
            el.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    }

    function tutupSidebar() {
        body.classList.remove('sidebar-open');
        perbaruiAria();
    }

    tombolMenu.forEach(function (el) {
        el.addEventListener('click', function () {
            body.classList.toggle('sidebar-open');
            perbaruiAria();
        });
    });

    document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
        el.addEventListener('click', tutupSidebar);
    });

    document.querySelectorAll('.sidebar__nav .nav-link').forEach(function (el) {
        el.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 960px)').matches) {
                tutupSidebar();
            }
        });
    });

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

    // Isi otomatis nominal simpanan pokok/wajib dari Pengaturan
    document.querySelectorAll('select[data-nominal-map]').forEach(function (select) {
        var target = document.querySelector(select.getAttribute('data-nominal-target') || '');
        var peta = {};
        try {
            peta = JSON.parse(select.getAttribute('data-nominal-map') || '{}');
        } catch (err) {
            peta = {};
        }
        var isi = function () {
            if (target && Object.prototype.hasOwnProperty.call(peta, select.value)) {
                target.value = peta[select.value];
            }
        };
        select.addEventListener('change', isi);
        if (!target || !target.value) {
            isi();
        }
    });

    // Tampilkan/sembunyikan baris form sesuai pilihan (koreksi data)
    document.querySelectorAll('select[data-toggle-target]').forEach(function (select) {
        var target = document.querySelectorAll(select.getAttribute('data-toggle-target'));
        var nilaiTampil = (select.getAttribute('data-show-values') || '').split(',');
        var perbarui = function () {
            var tampil = nilaiTampil.indexOf(select.value) !== -1;
            target.forEach(function (el) {
                el.classList.toggle('is-hidden', !tampil);
            });
        };
        select.addEventListener('change', perbarui);
        perbarui();
    });

    // Form simpanan wajib massal: pilihan anggota & estimasi
    var formWajib = document.querySelector('[data-wajib-form]');
    if (formWajib) {
        var picker = formWajib.querySelector('[data-picker]');
        var nominal = parseFloat(formWajib.getAttribute('data-nominal') || '0');
        var jumlahAktif = parseInt(formWajib.getAttribute('data-jumlah-aktif') || '0', 10);
        var estimasi = formWajib.querySelector('[data-wajib-estimasi]');
        var jumlahBulan = formWajib.querySelector('select[name="jumlah_bulan"]');
        var pilihSemua = formWajib.querySelector('[data-picker-all]');
        var cari = formWajib.querySelector('[data-picker-search]');

        var modeTerpilih = function () {
            var radio = formWajib.querySelector('input[name="pilihan"]:checked');
            return radio && radio.value === 'terpilih';
        };

        var anggotaTercentang = function () {
            return Array.prototype.filter.call(
                formWajib.querySelectorAll('[data-picker-check]'),
                function (c) { return c.checked; }
            ).length;
        };

        var formatRupiah = function (angka) {
            return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        var perbarui = function () {
            if (picker) {
                picker.classList.toggle('is-hidden', !modeTerpilih());
            }
            if (!estimasi) {
                return;
            }
            var jumlahAnggota = modeTerpilih() ? anggotaTercentang() : jumlahAktif;
            var bulan = parseInt(jumlahBulan ? jumlahBulan.value : '1', 10) || 1;
            var transaksi = jumlahAnggota * bulan;
            estimasi.textContent = transaksi > 0
                ? formatRupiah(transaksi * nominal) + ' (' + jumlahAnggota + ' anggota × ' + bulan + ' bulan × ' + formatRupiah(nominal) + ')'
                : 'Belum ada anggota yang dipilih.';
        };

        formWajib.querySelectorAll('input[name="pilihan"]').forEach(function (radio) {
            radio.addEventListener('change', perbarui);
        });
        formWajib.querySelectorAll('[data-picker-check]').forEach(function (c) {
            c.addEventListener('change', perbarui);
        });
        if (jumlahBulan) {
            jumlahBulan.addEventListener('change', perbarui);
        }
        if (pilihSemua) {
            pilihSemua.addEventListener('change', function () {
                formWajib.querySelectorAll('[data-picker-item]').forEach(function (item) {
                    if (item.classList.contains('is-hidden')) {
                        return;
                    }
                    var cek = item.querySelector('[data-picker-check]');
                    if (cek) {
                        cek.checked = pilihSemua.checked;
                    }
                });
                perbarui();
            });
        }
        if (cari) {
            cari.addEventListener('input', function () {
                var kata = cari.value.trim().toLowerCase();
                formWajib.querySelectorAll('[data-picker-item]').forEach(function (item) {
                    var teks = item.getAttribute('data-teks') || '';
                    item.classList.toggle('is-hidden', kata !== '' && teks.indexOf(kata) === -1);
                });
            });
        }
        perbarui();
    }

    // Tombol dengan konfirmasi khusus (mis. tolak koreksi)
    document.querySelectorAll('button[data-confirm-button]').forEach(function (tombol) {
        tombol.addEventListener('click', function (e) {
            if (!window.confirm(tombol.getAttribute('data-confirm-button'))) {
                e.preventDefault();
            }
        });
    });
})();
