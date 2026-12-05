<?php
/* tabel nilai per materi (1 tabel = 1 matkul) buat satu mahasiswa.
   dipakai bareng sama aslab/nilai_detail.php (bisa input) dan admin/rekap_nilai_detail.php (cuma liat).
   variabel yg harus udah ada dari halaman yg include:
   - $detail    = hasil ambil_detail_nilai()
   - $bisa_edit = true = ada kolom Aksi (tambah/edit nilai), khusus aslab
   - $url_form  = (kalau $bisa_edit) link form input + ?npm=..&kelas=..
   aturan tampilan: "-" = nilai belum masuk (bukan 0), kotak abu-abu =
   ga dinilai di minggu itu, LP minggu 1 keisi otomatis dari latihan soal */
$judul_kolom = [
    'lp'    => 'Laporan Pendahuluan',
    'la'    => 'Laporan Akhir',
    'ujian' => 'Ujian',
];
?>
<?php foreach ($detail['materi'] as $nomor_materi => $materi): ?>
    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <p class="font-semibold text-gray-800 text-sm">
                Materi <?= $nomor_materi + 1 ?> - <?= htmlspecialchars($materi['matkul']['nama_matkul']) ?>
            </p>
            <p class="text-xs text-gray-400">Minggu ke-<?= $materi['rentang'][0] ?> sampai <?= $materi['rentang'][1] ?> semester</p>
            <?php if ($bisa_edit && !empty($materi['ada_latihan'])): ?>
                <form method="POST" action="reset_latihan.php" class="mt-2" onsubmit="return confirm('Reset latihan soal materi ini? Skor latihan dihapus dan mahasiswa bisa mengerjakannya lagi satu kali.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="npm" value="<?= htmlspecialchars($mahasiswa['npm']) ?>">
                    <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas_dipilih) ?>">
                    <input type="hidden" name="matkul" value="<?= htmlspecialchars($materi['matkul']['id']) ?>">
                    <button type="submit" class="text-xs font-semibold text-red-500">Reset Latihan</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[560px]">
                <thead>
                    <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                        <th class="px-5 py-3">Pertemuan</th>
                        <?php foreach ($judul_kolom as $judul): ?>
                            <th class="px-5 py-3"><?= $judul ?></th>
                        <?php endforeach; ?>
                        <?php if ($bisa_edit): ?>
                            <th class="px-5 py-3">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($materi['baris'] as $baris): ?>
                        <tr>
                            <td class="px-5 py-3 font-medium text-gray-700">Minggu <?= $baris['minggu'] ?></td>

                            <?php foreach (array_keys($judul_kolom) as $jenis): ?>
                                <?php $sel = $baris['sel'][$jenis]; ?>
                                <?php if (!$sel['berlaku']): ?>
                                    <td class="px-5 py-3 bg-gray-50"></td>
                                <?php elseif ($sel['nilai'] === null): ?>
                                    <td class="px-5 py-3 text-gray-400">-</td>
                                <?php else: ?>
                                    <td class="px-5 py-3 text-gray-600">
                                        <?= (int)$sel['nilai'] ?>
                                        <?php if (!empty($sel['otomatis'])): ?>
                                            <span class="badge badge-disetujui ml-1">Otomatis</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <?php if ($bisa_edit): ?>
                                <td class="px-5 py-3">
                                    <a href="<?= $url_form ?>&matkul=<?= urlencode($materi['matkul']['id']) ?>&minggu=<?= $baris['minggu'] ?>"
                                       class="text-xs font-semibold text-labsi-700">
                                        <?= $baris['sudah_diinput'] ? 'Edit Nilai' : 'Tambah Nilai' ?>
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="border-t border-gray-100 bg-labsi-50/50">
                        <td class="px-5 py-3 font-semibold text-gray-700" colspan="<?= count($judul_kolom) + 1 + ($bisa_edit ? 1 : 0) ?>">
                            Rata-rata materi:
                            <span class="text-labsi-700"><?= $materi['rata'] !== null ? $materi['rata'] : '-' ?></span>
                            <?php if ($materi['jumlah_nilai'] > 0): ?>
                                <span class="text-xs font-normal text-gray-400 ml-1">(dari <?= $materi['jumlah_nilai'] ?> nilai yang sudah masuk)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
<?php endforeach; ?>

<?php if (empty($detail['materi'])): ?>
    <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center text-sm text-gray-400">
        Belum ada mata kuliah untuk tingkat mahasiswa ini.
    </div>
<?php endif; ?>