/* ==========================================================================
   theme.js  -  Mode terang/gelap, lihat-sembunyi password, pencarian tabel
   dan kartu, serta hitung mundur deadline. Tidak mengubah logika server.
   ========================================================================== */
(function () {
    var KEY = 'cr-theme';
    var root = document.documentElement;

    function read()  { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
    function write(v){ try { localStorage.setItem(KEY, v); } catch (e) {} }

    // Terapkan tema sedini mungkin supaya tidak berkedip. Bawaan: gelap.
    root.setAttribute('data-bs-theme', read() === 'light' ? 'light' : 'dark');

    document.addEventListener('DOMContentLoaded', function () {

        /* 1. Tombol ganti tema */
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-bs-theme', next);
                write(next);
            });
        });

        /* 2. Lihat / sembunyikan password */
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.querySelector(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                var icon = btn.querySelector('i');
                if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });

        /* 3. Kotak cari otomatis di atas tabel [data-searchable] */
        document.querySelectorAll('table[data-searchable]').forEach(function (table) {
            var holder = table.closest('.table-responsive') || table;
            var wrap = document.createElement('div');
            wrap.className = 'cr-search mb-3';
            wrap.innerHTML = '<i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Cari di tabel ini..." aria-label="Cari di tabel">';
            holder.parentNode.insertBefore(wrap, holder);
            var input = wrap.querySelector('input');
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                table.querySelectorAll('tbody tr').forEach(function (tr) {
                    if (tr.querySelector('td[colspan]')) return;   // baris "belum ada data"
                    tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
                });
            });
        });

        /* 4. Cari kartu proyek di halaman utama */
        document.querySelectorAll('[data-filter-cards]').forEach(function (input) {
            var grid = document.querySelector(input.getAttribute('data-filter-cards'));
            var empty = document.querySelector('[data-filter-empty]');
            if (!grid) return;
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase(), shown = 0;
                grid.querySelectorAll('[data-card]').forEach(function (c) {
                    var ok = c.textContent.toLowerCase().indexOf(q) > -1;
                    c.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });
                if (empty) empty.classList.toggle('d-none', shown > 0);
            });
        });

        /* 5. Hitung mundur deadline */
        document.querySelectorAll('[data-deadline]').forEach(function (el) {
            var d = new Date(el.getAttribute('data-deadline') + 'T23:59:59');
            if (isNaN(d)) return;
            var days = Math.ceil((d - new Date()) / 86400000);
            var txt, cls;
            if (days < 0)        { txt = 'Berakhir';                  cls = 'is-late'; }
            else if (days === 0) { txt = 'Berakhir hari ini';         cls = 'is-soon'; }
            else if (days <= 7)  { txt = days + ' hari lagi';         cls = 'is-soon'; }
            else                 { txt = days + ' hari lagi';         cls = 'is-ok'; }
            el.textContent = txt;
            el.className = (el.className + ' cr-countdown ' + cls).trim();
        });
    });
})();
