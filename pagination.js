(function () {
    var PER_HALAMAN = 10; // ubah sesuai kebutuhan

    var tabel = document.getElementById('tabel');
    if (!tabel) return;

    var semua = Array.prototype.filter.call(tabel.querySelectorAll('tbody tr'), function (tr) {
        return !tr.querySelector('.empty');
    });
    var cari = document.getElementById('cari');

    // Halaman terakhir diingat, supaya tidak balik ke 1 setelah halaman dimuat ulang
    var kunci = 'halaman:' + location.pathname + location.search;
    var halaman = Number(sessionStorage.getItem(kunci)) || 1;

    // Bootstrap dimuat di dalam shadow DOM, jadi tidak menabrak style.css
    var nav = document.createElement('div');
    tabel.parentElement.after(nav);
    var akar = nav.attachShadow({ mode: 'open' });
    akar.innerHTML =
        '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">' +
        '<nav data-bs-theme="light" class="py-3"><ul class="pagination pagination-sm justify-content-center flex-wrap m-0"></ul></nav>';
    var daftar = akar.querySelector('ul');

    function tambahTombol(teks, tujuan, mati, aktif) {
        var li = document.createElement('li');
        li.className = 'page-item' + (mati ? ' disabled' : '') + (aktif ? ' active' : '');
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'page-link';
        b.textContent = teks;
        b.disabled = mati;
        b.addEventListener('click', function () {
            halaman = tujuan;
            tampilkan();
        });
        li.appendChild(b);
        daftar.appendChild(li);
    }

    function tampilkan() {
        var kata = cari ? cari.value.toLowerCase().trim() : '';
        var cocok = semua.filter(function (tr) {
            var el = tr.querySelector('.nama-tampil');
            return !el || el.textContent.toLowerCase().indexOf(kata) > -1;
        });

        var total = Math.max(1, Math.ceil(cocok.length / PER_HALAMAN));
        halaman = Math.min(Math.max(halaman, 1), total);
        var awal = (halaman - 1) * PER_HALAMAN;
        var isi = cocok.slice(awal, awal + PER_HALAMAN);

        semua.forEach(function (tr) {
            tr.style.display = isi.indexOf(tr) > -1 ? '' : 'none';
        });

        nav.style.display = cocok.length > PER_HALAMAN ? '' : 'none';
        daftar.innerHTML = '';
        tambahTombol('«', halaman - 1, halaman === 1);
        for (var i = 1; i <= total; i++) {
            tambahTombol(i, i, false, i === halaman);
        }
        tambahTombol('»', halaman + 1, halaman === total);
        sessionStorage.setItem(kunci, halaman);
    }

    if (cari) {
        cari.addEventListener('input', function () {
            halaman = 1;
            tampilkan();
        });
    }

    tampilkan();
})();