# Prompt Templates Quick Launcher

Gunakan halaman ini sebagai titik masuk untuk memilih template prompt sesuai jenis task.

## Cara Pakai Singkat

1. Buka file target yang ingin dikerjakan.
2. Pilih template di bawah sesuai kebutuhan.
3. Copy isi bagian Prompt Siap Pakai dari file template.
4. Ganti placeholder seperti NAMA_MODUL atau DESKRIPSI_BUG.
5. Kirim ke chat Copilot.

## Daftar Template

1. Responsive UI lintas modul:
   - [.github/prompts/responsive-module.prompt.md](.github/prompts/responsive-module.prompt.md)
2. Refactor backend lintas modul:
   - [.github/prompts/refactor-backend-module.prompt.md](.github/prompts/refactor-backend-module.prompt.md)
3. Bugfix validasi/form lintas modul:
   - [.github/prompts/bugfix-validation-form.prompt.md](.github/prompts/bugfix-validation-form.prompt.md)
4. Optimasi query/performance lintas modul:
   - [.github/prompts/optimize-query-performance.prompt.md](.github/prompts/optimize-query-performance.prompt.md)

## Catatan Penting

1. Template-template ini sudah menekankan urutan instruksi dulu: global lalu scoped.
2. Jika ada overlap, gunakan aturan paling spesifik tanpa melanggar larangan global.
3. Tetap ikuti baseline proyek di [.github/copilot-instructions.md](.github/copilot-instructions.md) dan governance di [.github/AGENTS.md](.github/AGENTS.md).
