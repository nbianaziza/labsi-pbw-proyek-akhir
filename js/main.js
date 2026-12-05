/* interaktivitas sisi client: buka/tutup sidebar mobile, show/hide password, dropdown notif & profil, tab sederhana buat pengumuman, preview jadwal kelas di Kelola Pengulangan admin, dan cek soal yg belum dijawab di halaman Latihan Soal */

document.addEventListener('DOMContentLoaded', function () {

    /* toggle sidebar (mobile) */
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('hidden');
        });
    }
    if (sidebarOverlay && sidebar) {
        sidebarOverlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.add('hidden');
        });
    }

    /* tombol mata (SVG) buat nampilin/sembunyiin password. cara pakai: <button data-toggle-password="idInput"> berisi 2 svg: .ikon-mata-buka & .ikon-mata-coret */
    document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
        const target = document.getElementById(tombol.getAttribute('data-toggle-password'));
        if (!target) return;
        const buka = tombol.querySelector('.ikon-mata-buka');
        const coret = tombol.querySelector('.ikon-mata-coret');
        /* password terlihat = mata terbuka, password tersembunyi = mata dicoret */
        function tampilkanIkon() {
            const terlihat = target.type !== 'password';
            if (buka) buka.classList.toggle('hidden', !terlihat);
            if (coret) coret.classList.toggle('hidden', terlihat);
        }
        tampilkanIkon();
        tombol.addEventListener('click', function () {
            const sedangDisembunyikan = target.type === 'password';
            target.type = sedangDisembunyikan ? 'text' : 'password';
            tampilkanIkon();
        });
    });

    /* field yang diberi data-no-autofill dikunci (readonly) sampai di-klik/fokus, supaya password manager browser tidak mengisinya otomatis saat halaman dibuka */
    document.querySelectorAll('input[data-no-autofill]').forEach(function (input) {
        input.setAttribute('readonly', 'readonly');
        const buka = function () { input.removeAttribute('readonly'); };
        input.addEventListener('focus', buka);
        input.addEventListener('pointerdown', buka);
    });

    /* dropdown profil */
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
        const targetId = btn.getAttribute('data-dropdown-toggle');
        const menu = document.getElementById(targetId);
        if (!menu) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            document.querySelectorAll('.dropdown-menu').forEach(function (m) {
                if (m !== menu) m.classList.add('hidden');
            });
            menu.classList.toggle('hidden');
        });
    });
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.dropdown-menu').forEach(function (m) {
            /* jangan tutup kalau yg diklik ada di dalam menu/form itu sendiri (misal ngisi form pengulangan), tutup cuma pas klik di luar */
            if (!m.contains(e.target)) {
                m.classList.add('hidden');
            }
        });
    });

    const tabButtons = document.querySelectorAll('[data-tab]');
    if (tabButtons.length) {
        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tabName = btn.getAttribute('data-tab');

                tabButtons.forEach(function (b) {
                    b.classList.remove('bg-labsi-700', 'text-white');
                    b.classList.add('bg-labsi-50', 'text-labsi-700');
                });
                btn.classList.add('bg-labsi-700', 'text-white');
                btn.classList.remove('bg-labsi-50', 'text-labsi-700');

                document.querySelectorAll('[data-tab-panel]').forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== tabName);
                });
            });
        });
    }

    /* preview jadwal kelas (halaman Kelola Pengulangan admin). pas admin milih kelas pengulangan, hari/waktu/lab langsung muncul di kotak preview. */
    document.querySelectorAll('select[data-preview-jadwal]').forEach(function (pilihan) {
        const kotak = document.getElementById(pilihan.getAttribute('data-preview-jadwal'));
        if (!kotak) return;

        const tampilkanPreview = function () {
            const opsi = pilihan.options[pilihan.selectedIndex];
            if (!opsi || !opsi.value) {
                kotak.classList.add('hidden');
                return;
            }
            ['hari', 'waktu', 'lab'].forEach(function (kolom) {
                const teks = kotak.querySelector('[data-preview="' + kolom + '"]');
                if (teks) teks.textContent = opsi.getAttribute('data-' + kolom) || '-';
            });
            kotak.classList.remove('hidden');
        };

        pilihan.addEventListener('change', tampilkanPreview);
        tampilkanPreview();
    });

    /* Latihan Soal: cek soal yg belum dijawab. pas "Kumpulkan Jawaban" ditekan dan masih ada soal kosong, form ga dikirim. halaman otomatis loncat ke soal pertama        yg kosong, semua soal kosong ditandai merah. */
    document.querySelectorAll('form[data-latihan-form]').forEach(function (formLatihan) {
        const pesanRingkasan = formLatihan.querySelector('[data-latihan-pesan]');

        const tandaiKartu = function (kartu, belumDijawab) {
            kartu.classList.toggle('soal-belum-dijawab', belumDijawab);
            const peringatan = kartu.querySelector('[data-soal-peringatan]');
            if (peringatan) peringatan.classList.toggle('hidden', !belumDijawab);
        };

        formLatihan.addEventListener('submit', function (event) {
            let soalPertamaKosong = null;
            let jumlahKosong = 0;

            formLatihan.querySelectorAll('[data-soal-card]').forEach(function (kartu) {
                const sudahDijawab = kartu.querySelector('input[type="radio"]:checked') !== null;
                tandaiKartu(kartu, !sudahDijawab);
                if (!sudahDijawab) {
                    jumlahKosong++;
                    if (soalPertamaKosong === null) soalPertamaKosong = kartu;
                }
            });

            if (soalPertamaKosong !== null) {
                event.preventDefault();
                if (pesanRingkasan) {
                    pesanRingkasan.textContent = 'Masih ada ' + jumlahKosong + ' soal yang belum dijawab.';
                    pesanRingkasan.classList.remove('hidden');
                }
                soalPertamaKosong.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        /* begitu soal dijawab, tanda merahnya langsung hilang */
        formLatihan.addEventListener('change', function (event) {
            const kartu = event.target.closest('[data-soal-card]');
            if (kartu) tandaiKartu(kartu, false);

            if (pesanRingkasan && !pesanRingkasan.classList.contains('hidden')) {
                const sisa = formLatihan.querySelectorAll('.soal-belum-dijawab').length;
                if (sisa === 0) {
                    pesanRingkasan.classList.add('hidden');
                } else {
                    pesanRingkasan.textContent = 'Masih ada ' + sisa + ' soal yang belum dijawab.';
                }
            }
        });
    });

    /* filter tab di halaman Pengumuman */
    const filterButtons = document.querySelectorAll('[data-filter]');
    const announcementItems = document.querySelectorAll('[data-kategori]');
    if (filterButtons.length && announcementItems.length) {
        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const filter = btn.getAttribute('data-filter');

                filterButtons.forEach(function (b) {
                    b.classList.remove('bg-labsi-700', 'text-white');
                    b.classList.add('bg-labsi-50', 'text-labsi-700');
                });
                btn.classList.add('bg-labsi-700', 'text-white');
                btn.classList.remove('bg-labsi-50', 'text-labsi-700');

                announcementItems.forEach(function (item) {
                    const kategori = item.getAttribute('data-kategori');
                    item.style.display = (filter === 'semua' || filter === kategori) ? '' : 'none';
                });
            });
        });
    }

    /* menu mobile di navbar publik (index.php) */
    const navPublikToggle = document.getElementById('navPublikToggle');
    const navPublikMobile = document.getElementById('navPublikMobile');
    if (navPublikToggle && navPublikMobile) {
        navPublikToggle.addEventListener('click', function () {
            navPublikMobile.classList.toggle('hidden');
            navPublikMobile.classList.toggle('flex');
        });
        navPublikMobile.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navPublikMobile.classList.add('hidden');
                navPublikMobile.classList.remove('flex');
            });
        });
    }

    /* nav publik "nyambung" ke section + warna ungu pas aktif. menu yg diklik user langsung ditandai aktif dan tetap aktif sampai user klik menu lain, ga dilacak          otomatis lewat posisi scroll biar ga "salah tunjuk" pas ada beberapa sectionsejajar (misal kartu Pengumuman & Info Lab yg bersebelahan) */
    const navPublikLinks = document.querySelectorAll('[data-nav-publik]');
    if (navPublikLinks.length) {
        const tandaiAktif = function (hash) {
            navPublikLinks.forEach(function (link) {
                link.classList.toggle('active', link.getAttribute('href') === hash);
            });
        };

        navPublikLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                tandaiAktif(link.getAttribute('href'));
            });
        });

        tandaiAktif('#beranda');
    }

    /* konfirmasi sebelum logout */
    const logoutLink = document.getElementById('logoutLink');
    if (logoutLink) {
        logoutLink.addEventListener('click', function (e) {
            if (!confirm('Yakin ingin keluar dari akun LabSI?')) {
                e.preventDefault();
            }
        });
    }
});