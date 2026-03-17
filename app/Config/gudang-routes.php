<?php
// ── GUDANG (Recycle Bin) — Admin Only ────────────────────────────────────────
Router::add('GET',    '/gudang',                    'GudangController', 'index',    ['auth', 'role:admin']);
Router::add('GET',    '/gudang/{tabel}',            'GudangController', 'byTabel',  ['auth', 'role:admin']);
Router::add('GET',    '/gudang/{tabel}/{id}',       'GudangController', 'show',     ['auth', 'role:admin']);
Router::add('POST',   '/gudang/{tabel}/{id}/restore', 'GudangController', 'restore', ['auth', 'role:admin']);
Router::add('POST',   '/gudang/{tabel}/{id}/purge',   'GudangController', 'purge',    ['auth', 'role:admin']);
?>