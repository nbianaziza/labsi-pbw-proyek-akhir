<?php
/* tabel daftar mahasiswa satu kelas + rata-rata & status nilainya. dipakai bareng sama aslab/nilai.php dan admin/rekap_nilai.php.
   variabel yg harus udah ada dari halaman yg include:
   - $daftar_mahasiswa   -> mahasiswa satu kelas (npm, nama)
   - $tingkat_terdeteksi -> tingkat kelas
   - $kelas_dipilih      -> nama kelas yg dipilih
   - $url_detail         -> link halaman selengkapnya
   rata-rata dihitung otomatis dari semua materi di tingkat itu
   (liat ambil_detail_nilai()) */
?>
<div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm min-w-[650px]">
        <thead>
            <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                <th class="px-5 py-3">NPM</th>
                <th class="px-5 py-3">Nama</th>
                <th class="px-5 py-3">Rata-rata</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Selengkapnya</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            <?php foreach ($daftar_mahasiswa as $item_mahasiswa): ?>
                <?php $ringkasan_nilai = ambil_detail_nilai($pdo, $item_mahasiswa['npm'], $tingkat_terdeteksi); ?>
                <tr>
                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_mahasiswa['npm']) ?></td>
                    <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_mahasiswa['nama']) ?></td>
                    <td class="px-5 py-3 font-semibold text-gray-700">
                        <?= $ringkasan_nilai['rata_semua'] !== null ? $ringkasan_nilai['rata_semua'] : '-' ?>
                    </td>
                    <td class="px-5 py-3">
                        <?php if ($ringkasan_nilai['status']): ?>
                            <span class="badge <?= $ringkasan_nilai['status']['lulus'] ? 'badge-lulus' : 'badge-tidak-lulus' ?>">
                                <?= $ringkasan_nilai['status']['label'] ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3">
                        <a href="<?= $url_detail ?>?npm=<?= urlencode($item_mahasiswa['npm']) ?>&kelas=<?= urlencode($kelas_dipilih) ?>"
                           class="text-xs font-semibold text-labsi-700">Selengkapnya →</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>