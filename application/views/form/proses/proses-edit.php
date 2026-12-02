<?php
defined('BASEPATH') or exit('No direct script access allowed');

$is_audit = isset($mode) && $mode === 'audit';

$back_url = $is_audit
	? 'proses/audit'
	: 'proses';

$form_url = $is_audit
	? 'proses/edit-audit/' . rawurlencode($proses->uuid)
	: 'proses/edit/' . rawurlencode($proses->uuid);

$tanggal_sess = set_value('date', $proses->date);
$shift_sess = set_value('shift', $proses->shift);
$nama_produk_sess = set_value('nama_produk', $proses->nama_produk);

$plant_sess = $this->session->userdata('plant');

$kode_plant = '';

if ($plant_sess === '651ac623-5e48-44cc-b2f6-5d622603f53c') {
	$kode_plant = '1'; // Cikande
} elseif ($plant_sess === '1eb341e0-1ec4-4484-ba8f-32d23352b84d') {
	$kode_plant = '3'; // Salatiga
}

$decoded_proses = json_decode($proses->proses_produksi ?? '', true);
$proses_data = is_array($decoded_proses) ? $decoded_proses : [];

$formula_uuid_sess = set_value(
	'formula_uuid',
	$proses_data['_meta']['formula_uuid'] ?? ''
);

// Ambil jumlah kolom dari metadata.
if (isset($proses_data['_meta']['jumlah_kolom'])) {
	$jumlah_kolom_awal = (int) $proses_data['_meta']['jumlah_kolom'];
	$jumlah_kolom_awal = max(1, min(10, $jumlah_kolom_awal));
} else {
	// Fallback untuk data lama yang belum memiliki metadata.
	$jumlah_kolom_awal = 1;

	for ($col = 1; $col <= 10; $col++) {
		$kolom_terisi = false;

		foreach ($proses_data as $kategori => $params) {
			if (!is_array($params)) {
				continue;
			}

			foreach ($params as $param => $values) {
				if (!is_array($values) || !array_key_exists($col, $values)) {
					continue;
				}

				$value = trim((string) ($values[$col] ?? ''));

				if ($value !== '' && $value !== '✗') {
					$kolom_terisi = true;
					break 2;
				}
			}
		}

		if ($kolom_terisi) {
			$jumlah_kolom_awal = $col;
		}
	}
}

// Jangan sampai metadata tampil sebagai kategori tabel.
unset($proses_data['_meta']);

$proses_produksi = [
	'dough_mixing' => [
		[
			'label' => 'Acuan No. Dokumen / Revisi / Formula',
			'params' => ['dokumen', 'revisi', 'no_formula']
		],
		'nama_produk',
		'kode_produksi'
	],
	'kondisi_rm' => [
		'tepung_terigu',
		'tepung_tapioka',
		'yeast',
		'bread_improver',
		'premix',
		'n55bc_a',
		'n55bc_b',
		'np55bcys',
		'np55bcos',
		'shortening',
		'chill_water'
	],
	'mixing' => [
		['label' => 'Waktu Mixing (menit speed 1 / speed 2)', 'params' => ['waktu_mixing_1', 'waktu_mixing_2']],
		'sensori',
		'suhu_adonan',
		'berat_adonan'
	],
	'proofing' => [
		['label' => 'Jam Mulai / Selesai', 'params' => ['jam_mulai', 'jam_selesai']],
		['label' => 'Suhu Setting / Aktual (34 - 36°C)', 'params' => ['suhu_setting', 'suhu_aktual']],
		['label' => 'RH Setting / Aktual (78 - 82%)', 'params' => ['rh_setting', 'rh_aktual']],
		'durasi_waktu',
		'hasil_proofing'
	],
	'electric_baking' => [
		['label' => 'Baking Time (High / Low)', 'params' => ['baking_time_high', 'baking_time_low']],
		'expand_roti',
	],
	'hasil_baking' => ['suhu_produk', 'sensori_produk']
];

$label_param = [
	'dokumen' => 'Acuan Dokumen',
	'revisi' => 'Revisi',
	'no_formula' => 'No. Formula',
	'nama_produk' => 'Jenis Produk',
	'kode_produksi' => 'Kode Produksi',
	'tepung_terigu' => 'Tepung Terigu',
	'tepung_tapioka' => 'Tepung Tapioka',
	'yeast' => 'Yeast',
	'bread_improver' => 'Bread Improver',
	'premix' => 'Premix',
	'n55bc_a' => 'N55BC A',
	'n55bc_b' => 'N55BC B',
	'np55bcys' => 'NP55BCYS',
	'np55bcos' => 'NP55BCOS',
	'shortening' => 'Shortening',
	'chill_water' => 'Chill Water (14 - 16°C)',
	'waktu_mixing_1' => 'Waktu Mixing 1',
	'waktu_mixing_2' => 'Waktu Mixing 2',
	'sensori' => 'Sensori',
	'suhu_adonan' => 'Suhu Adonan (29 - 31°C)',
	'berat_adonan' => 'Berat Adonan (630 - 670 g/pcs)',
	'jam_mulai' => 'Jam Mulai',
	'jam_selesai' => 'Jam Selesai',
	'suhu_setting' => 'Suhu Setting (34 - 36°C)',
	'suhu_aktual' => 'Suhu Aktual',
	'rh_setting' => 'RH Setting (78 - 82%)',
	'rh_aktual' => 'RH Aktual',
	'durasi_waktu' => 'Durasi Waktu (60 - 70 menit)',
	'hasil_proofing' => 'Hasil Proofing',
	'baking_time_high' => 'Baking Time High',
	'baking_time_low' => 'Baking Time Low',
	'expand_roti' => 'Expand Roti (%)',
	'suhu_produk' => 'Suhu Produk (80 - 97°C)',
	'sensori_produk' => 'Sensori Produk'
];

// Hubungan nama bahan Master Formula dengan key tabel proses.
$bahanFormula = [
	'tepung_terigu'  => 'Tepung Terigu',
	'tepung_tapioka' => 'Tepung Tapioka',
	'yeast'          => 'Yeast',
	'bread_improver' => 'Bread Improver',
	'n55bc_a'        => 'N55BC A',
	'n55bc_b'        => 'N55BC B',
	'np55bcys'       => 'NP55BCYS',
	'np55bcos'       => 'NP55BCOS',
	'shortening'     => 'Shortening',
	'chill_water'    => 'Air'
];

$standar_berat = [];

$default_mixing = [
	'waktu_mixing_1' => 3,
	'waktu_mixing_2' => 8
];

$default_baking = [
	'baking_time_high' => 5,
	'baking_time_low' => 7
];
?>

<div class="container-fluid">

	<div class="d-sm-flex align-items-center justify-content-between mb-3">
		<h1 class="h3 mb-2 text-gray-800">
			<?= $is_audit ? 'Edit Audit Proses Produksi' : 'Edit Verifikasi Proses Produksi' ?>

			<?php if ($is_audit): ?>
				<span class="badge-mode-audit">MODE AUDIT</span>
			<?php endif; ?>
		</h1>
	</div>

	<nav aria-label="breadcrumb">
		<ol class="breadcrumb">
			<li class="breadcrumb-item">
				<a href="<?= base_url($back_url) ?>">
					<i class="fas fa-arrow-left"></i>
					<?= $is_audit ? 'Daftar Audit Proses Produksi' : 'Daftar Laporan Verifikasi Proses Produksi' ?>
				</a>
			</li>
			<li class="breadcrumb-item active" aria-current="page">Edit</li>
		</ol>
	</nav>

	<!-- Info Audit -->
	<?php if ($is_audit): ?>
		<div class="alert" style="background-color: #f3e8ff; border-left: 4px solid #6f42c1; color: #4b2a75;">
			<i class="fas fa-info-circle mr-1"></i>

			<strong>Informasi:</strong>

			Halaman ini merupakan menu Edit Proses Produksi.
			Perubahan data pada halaman ini tidak akan mengubah data aktual
			pada menu pemeriksaan.
		</div>
	<?php endif; ?>

	<div class="card shadow mb-4">
		<div class="card-body">

			<form class="user" method="post" action="<?= base_url($form_url) ?>">
				<input type="hidden" name="jumlah_kolom" id="jumlah_kolom" value="<?= (int) $jumlah_kolom_awal ?>">

				<div class="form-group row">
					<div class="col-md-3">
						<label class="font-weight-bold">Tanggal</label>
						<input
							type="date"
							name="date"
							id="tanggal_mixing"
							class="form-control"
							data-kode-plant="<?= $kode_plant ?>"
							value="<?= html_escape($tanggal_sess) ?>"
							required>
					</div>

					<div class="col-md-3">
						<label class="font-weight-bold">Shift</label>
						<select name="shift" class="form-control" required>
							<?php for ($s = 1; $s <= 3; $s++): ?>
								<option value="<?= $s ?>" <?= (string) $shift_sess === (string) $s ? 'selected' : '' ?>>
									Shift <?= $s ?>
								</option>
							<?php endfor; ?>
						</select>
					</div>

					<div class="col-md-3">
						<label class="font-weight-bold">Nama Produk</label>
						<select name="nama_produk" id="select_nama_produk" class="form-control" required>
							<option value="">-- Pilih Produk --</option>

							<?php foreach ($produk_list as $p): ?>
								<option
									value="<?= html_escape($p->nama_produk) ?>"
									data-uuid="<?= html_escape($p->uuid) ?>"
									<?= $nama_produk_sess == $p->nama_produk ? 'selected' : '' ?>>
									<?= html_escape($p->nama_produk) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="col-md-3">
						<label class="font-weight-bold">Nama Formulasi</label>
						<select
							name="formula_uuid"
							id="select_nama_formulasi"
							class="form-control"
							required
							disabled>
							<option value="">-- Pilih Formulasi --</option>
						</select>
					</div>
				</div>

				<div class="d-flex justify-content-end align-items-center mt-3 mb-2">
					<button type="button" id="btnTambahInput" class="btn btn-primary btn-sm mr-1">
						<i class="fas fa-plus"></i> Tambah
					</button>

					<button type="button" id="btnHapusInput" class="btn btn-outline-danger btn-sm" disabled>
						<i class="fas fa-minus"></i> Hapus
					</button>
				</div>

				<div class="table-responsive mt-4" style="overflow-x:auto;">
					<table id="tabelProsesProduksi" class="table table-bordered table-sm" style="width:100%; table-layout:fixed;">
						<thead class="thead-light">
							<tr>
								<th>Jenis Produksi</th>
								<th>Std. Berat</th>
								<th>Kode Batch</th>
								<?php for ($i = 1; $i <= 10; $i++): ?>
									<th class="text-center kolom-input kolom-input-<?= $i ?>">
										Input ke-<?= $i ?>
									</th>
								<?php endfor; ?>
							</tr>
						</thead>

						<tbody>
							<?php foreach ($proses_produksi as $kategori => $params): ?>
								<tr style="background:#f1f1f1;font-weight:bold;">
									<td class="baris-kategori" colspan="13">
										<?= ucwords(str_replace('_', ' ', $kategori)) ?>
									</td>
								</tr>

								<?php foreach ($params as $param): ?>
									<?php
									if (is_array($param)) {
										$label = $param['label'];
										$subParams = $param['params'];
									} else {
										$label = $label_param[$param] ?? ucwords(str_replace('_', ' ', $param));
										$subParams = [$param];
									}
									?>

									<tr>
										<td><?= html_escape($label) ?></td>

										<!-- Kolom Standar Berat -->
										<td class="text-center">
											<?php if ($kategori === 'kondisi_rm'): ?>

												<?php
												$stdParam = $subParams[0];

												if ($stdParam !== 'premix'):

													// Ambil Std. Berat yang tersimpan pada data proses.
													$stdVal = $proses_data[$kategori][$stdParam][0] ?? '';
												?>
													<input
														type="text"
														name="proses_produksi[<?= $kategori ?>][<?= $stdParam ?>][0]"
														class="form-control form-control-sm std-berat"
														data-bahan="<?= html_escape($bahanFormula[$stdParam] ?? '') ?>"
														value="<?= html_escape((string) $stdVal) ?>"
														readonly>
												<?php endif; ?>

											<?php endif; ?>
										</td>

										<!-- Kolom Kode Batch -->
										<td class="text-center">
											<?php
											if (
												$kategori === 'kondisi_rm' &&
												in_array($subParams[0], [
													'tepung_terigu',
													'tepung_tapioka',
													'yeast',
													'bread_improver',
													'n55bc_a',
													'n55bc_b',
													'np55bcys',
													'np55bcos',
													'shortening',
													'chill_water'
												], true)
											):
												$namaKodeBatch = 'kode_batch_' . $subParams[0];

												$nilaiKodeBatch = $proses_data['kondisi_rm'][$namaKodeBatch] ?? '';
											?>
												<input
													type="text"
													name="proses_produksi[<?= $kategori ?>][<?= $namaKodeBatch ?>]"
													class="form-control form-control-sm"
													placeholder="Kode Batch"
													value="<?= html_escape((string) $nilaiKodeBatch) ?>">
											<?php endif; ?>
										</td>

										<?php for ($col = 1; $col <= 10; $col++): ?>

											<td class="text-center kolom-input kolom-input-<?= $col ?>">

												<?php
												$isAcuanFormula = (
													$kategori === 'dough_mixing' &&
													$subParams === ['dokumen', 'revisi', 'no_formula']
												);

												if ($isAcuanFormula):
													$fieldAcuan = ['dokumen', 'revisi', 'no_formula'];
												?>

													<div class="d-flex align-items-center" style="gap: 4px;">
														<?php foreach ($fieldAcuan as $field): ?>

															<?php
															$classAcuan = '';

															if ($field === 'dokumen') {
																$classAcuan = 'acuan-dokumen';
															} elseif ($field === 'revisi') {
																$classAcuan = 'acuan-revisi';
															} elseif ($field === 'no_formula') {
																$classAcuan = 'acuan-formula';
															}
															?>

															<input
																type="text"
																name="proses_produksi[<?= $kategori ?>][<?= $field ?>][<?= $col ?>]"
																class="form-control form-control-sm <?= $classAcuan ?>"
																placeholder="<?= $label_param[$field] ?? $field ?>"
																value="<?= html_escape((string) ($proses_data[$kategori][$field][$col] ?? '')) ?>">

														<?php endforeach; ?>
													</div>

												<?php else: ?>

													<?php foreach ($subParams as $sub): ?>

														<?php
														$value = $proses_data[$kategori][$sub][$col] ?? '';

														if ($value === '' && isset($default_mixing[$sub])) {
															$value = $default_mixing[$sub];
														}

														if ($value === '' && isset($default_baking[$sub])) {
															$value = $default_baking[$sub];
														}

														$subLower = strtolower($sub);

														$isCheckbox = false;
														$isNumber = false;

														// Premix tetap kosong.
														if ($kategori === 'kondisi_rm' && $subLower === 'premix') {
															continue;
														}

														// Kondisi RM menggunakan checkbox kecuali Chill Water.
														if (
															$kategori === 'kondisi_rm' &&
															$subLower !== 'chill_water'
														) {
															$isCheckbox = true;
														}

														// Checkbox Sensori dan Hasil.
														elseif (in_array($subLower, [
															'sensori',
															'hasil_proofing',
															'sensori_produk'
														], true)) {
															$isCheckbox = true;
														}

														// Input angka.
														elseif (
															$subLower === 'chill_water' ||
															strpos($subLower, 'suhu') !== false ||
															$subLower === 'expand_roti'
														) {
															$isNumber = true;
														}

														$isKodeProduksi = (
															$kategori === 'dough_mixing' &&
															$sub === 'kode_produksi'
														);

														$checked = in_array((string) $value, ['✓', '1'], true);
														?>

														<?php if ($isCheckbox): ?>

															<div class="d-inline-flex flex-column align-items-center mx-2">
																<input
																	type="checkbox"
																	class="checkbox-lg toggle-check"
																	name="proses_produksi[<?= $kategori ?>][<?= $sub ?>][<?= $col ?>]"
																	value="✗"
																	<?= $checked ? 'checked' : '' ?>>
															</div>

														<?php elseif ($isNumber): ?>

															<input
																type="number"
																step="0.01"
																name="proses_produksi[<?= $kategori ?>][<?= $sub ?>][<?= $col ?>]"
																value="<?= html_escape((string) $value) ?>"
																class="form-control form-control-sm"
																placeholder="0.00">

														<?php else: ?>

															<input
																type="<?= in_array($sub, ['jam_mulai', 'jam_selesai'], true) ? 'time' : 'text' ?>"
																name="proses_produksi[<?= $kategori ?>][<?= $sub ?>][<?= $col ?>]"
																value="<?= html_escape((string) $value) ?>"
																class="form-control form-control-sm">

														<?php endif; ?>

													<?php endforeach; ?>

												<?php endif; ?>

											</td>

										<?php endfor; ?>
									</tr>
								<?php endforeach; ?>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="form-group row mt-3">
					<div class="col-sm-6">
						<label class="font-weight-bold">Catatan</label>
						<textarea class="form-control" name="catatan"><?= html_escape(set_value('catatan', $proses->catatan ?? '')) ?></textarea>
					</div>
				</div>

				<div class="row mt-3">
					<div class="col">
						<button type="submit" class="btn btn-success mr-2">
							<i class="fa fa-save"></i> Simpan
						</button>

						<a href="<?= base_url($back_url) ?>" class="btn btn-danger">
							<i class="fa fa-times"></i> Batal
						</a>
					</div>
				</div>

			</form>
		</div>
	</div>
</div>

<style>
	#tabelProsesProduksi {
		width: 100% !important;
		table-layout: fixed;
	}

	#tabelProsesProduksi th:first-child,
	#tabelProsesProduksi td:first-child {
		width: 220px;
	}

	#tabelProsesProduksi th:nth-child(2),
	#tabelProsesProduksi td:nth-child(2) {
		width: 100px;
	}

	#tabelProsesProduksi th.kolom-input,
	#tabelProsesProduksi td.kolom-input {
		width: 120px;
	}

	#tabelProsesProduksi .kolom-input {
		display: none;
	}

	#tabelProsesProduksi .kolom-input.aktif {
		display: table-cell;
	}

	#tabelProsesProduksi td input.form-control {
		width: 100%;
		min-width: 0;
		box-sizing: border-box;
	}

	#tabelProsesProduksi .checkbox-lg {
		transform: scale(1.5);
		display: block;
		margin: 0 auto;
	}

	.breadcrumb {
		background-color: #2E86C1;
	}

	.badge-mode-audit {
		display: inline-block;
		background: #5a3298;
		color: #fff;
		font-size: 12px;
		font-weight: 600;
		padding: 6px 10px;
		border-radius: 4px;
		vertical-align: middle;
		margin-left: 6px;
	}

	#tabelProsesProduksi th:nth-child(3),
	#tabelProsesProduksi td:nth-child(3) {
		width: 120px;
	}
</style>

<script>
	$(document).ready(function() {

		// =========================================
		// MASTER FORMULA
		// =========================================

		let formulaRequest = null;
		let detailFormulaRequest = null;

		const urlMasterFormula = '<?= site_url("form/proses/get_master_formula") ?>';

		const formulaTersimpan = <?= json_encode($formula_uuid_sess) ?>;

		const $selectProduk = $('#select_nama_produk');
		const $selectFormulasi = $('#select_nama_formulasi');

		function kosongkanAcuanFormula() {
			$('.acuan-dokumen').val('');
			$('.acuan-revisi').val('');
			$('.acuan-formula').val('');
		}

		function kosongkanStdBerat() {
			$('.std-berat').val('');
		}

		function formatStandarBerat(value) {

			if (value === null || value === undefined || value === '') {
				return '';
			}

			let angka = String(value).trim();

			if (angka.includes('.')) {
				angka = angka
					.replace(/0+$/, '')
					.replace(/\.$/, '');
			}

			return angka;
		}

		function normalisasiBahan(nama) {

			let hasil = String(nama || '')
				.trim()
				.toLowerCase()
				.replace(/[^a-z0-9]/g, '');

			const alias = {
				'breadimprove': 'breadimprover',
				'breadimprover': 'breadimprover'
			};

			return alias[hasil] || hasil;
		}

		function isiDetailFormula(formulaUuid, produkUuid) {

			if (detailFormulaRequest && detailFormulaRequest.readyState !== 4) {
				detailFormulaRequest.abort();
			}

			detailFormulaRequest = $.ajax({
				url: urlMasterFormula,
				type: 'GET',
				dataType: 'json',
				data: {
					produk_uuid: produkUuid,
					formula_uuid: formulaUuid
				},

				success: function(response) {

					if (!response.success) {
						console.warn(response.message);
						return;
					}

					const data = response.data;

					// Isi Acuan Dokumen.
					$('.acuan-dokumen').val(data.no_dokumen || '');

					// Isi Revisi.
					$('.acuan-revisi').val(data.revisi || '');

					// Isi No. Formula.
					$('.acuan-formula').val(data.formula || '');

					// Kosongkan Std. Berat sebelum mengisi formulasi baru.
					kosongkanStdBerat();

					// Isi Std. Berat dari Master Formula.
					if (Array.isArray(data.detail)) {

						data.detail.forEach(function(item) {

							const namaBahan = normalisasiBahan(item.nama_bahan);
							const standarBerat = formatStandarBerat(item.standar_berat);

							$('.std-berat').each(function() {

								const namaTarget = normalisasiBahan(
									$(this).data('bahan')
								);

								if (namaBahan === namaTarget) {
									$(this).val(standarBerat);
								}

							});

						});

					}
				},

				error: function(xhr, status) {

					if (status !== 'abort') {
						console.error(
							'Gagal mengambil detail formulasi:',
							xhr.responseText
						);
					}
				}
			});
		}

		function muatDaftarFormulasi(formulaTerpilih = '') {

			const produkUuid = $selectProduk.find(':selected').data('uuid');

			if (formulaRequest && formulaRequest.readyState !== 4) {
				formulaRequest.abort();
			}

			if (!produkUuid) {

				$selectFormulasi
					.empty()
					.append('<option value="">-- Pilih Formulasi --</option>')
					.prop('disabled', true);

				return;
			}

			$selectFormulasi
				.empty()
				.append('<option value="">Memuat formulasi...</option>')
				.prop('disabled', true);

			formulaRequest = $.ajax({
				url: urlMasterFormula,
				type: 'GET',
				dataType: 'json',
				data: {
					produk_uuid: produkUuid
				},

				success: function(response) {

					$selectFormulasi.empty();

					if (
						!response.success ||
						!Array.isArray(response.data) ||
						response.data.length === 0
					) {

						$selectFormulasi
							.append('<option value="">Formulasi belum tersedia</option>')
							.prop('disabled', true);

						return;
					}

					const formulaUuidTerpilih = '<?= html_escape($formula_uuid_sess) ?>';

					response.data.forEach(function(formula) {
						const selected = formula.uuid == formulaUuidTerpilih ? 'selected' : '';

						$('#select_nama_formulasi').append(
							`<option value="${formula.uuid}" ${selected}>
								${formula.nama_formulasi}
							</option>`
						);
					});

					$selectFormulasi.prop('disabled', false);

					// Pilih formulasi lama ketika halaman Edit dibuka.
					if (formulaTerpilih) {

						$selectFormulasi.val(formulaTerpilih);

						if ($selectFormulasi.val()) {
							isiDetailFormula(formulaTerpilih, produkUuid);
						}
					}
				},

				error: function(xhr, status) {

					if (status !== 'abort') {

						console.error(
							'Gagal mengambil daftar formulasi:',
							xhr.responseText
						);

						$selectFormulasi
							.empty()
							.append('<option value="">Gagal memuat formulasi</option>')
							.prop('disabled', true);
					}
				}
			});
		}

		// Ketika produk diganti.
		$selectProduk.on('change', function() {

			if (detailFormulaRequest && detailFormulaRequest.readyState !== 4) {
				detailFormulaRequest.abort();
			}

			kosongkanAcuanFormula();
			kosongkanStdBerat();

			muatDaftarFormulasi();
		});

		// Ketika formulasi diganti.
		$selectFormulasi.on('change', function() {

			const formulaUuid = $(this).val();
			const produkUuid = $selectProduk.find(':selected').data('uuid');

			if (!formulaUuid || !produkUuid) {

				kosongkanAcuanFormula();
				kosongkanStdBerat();

				return;
			}

			isiDetailFormula(formulaUuid, produkUuid);
		});

		// Jika produk sudah terpilih ketika halaman Edit dibuka.
		if ($selectProduk.val()) {
			muatDaftarFormulasi(formulaTersimpan);
		}


		// =========================================
		// KOLOM INPUT DINAMIS
		// =========================================

		let jumlahKolomAktif = <?= (int) $jumlah_kolom_awal ?>;
		jumlahKolomAktif = Math.max(1, Math.min(10, jumlahKolomAktif));

		const maksimalKolom = 10;

		function perbaruiKolomInput() {

			for (let i = 1; i <= maksimalKolom; i++) {
				$('.kolom-input-' + i).toggleClass(
					'aktif',
					i <= jumlahKolomAktif
				);
			}

			$('.baris-kategori').attr(
				'colspan',
				3 + jumlahKolomAktif
			);

			// Simpan jumlah kolom yang aktif untuk dikirim saat Edit.
			$('#jumlah_kolom').val(jumlahKolomAktif);

			$('#btnTambahInput').prop(
				'disabled',
				jumlahKolomAktif >= maksimalKolom
			);

			$('#btnHapusInput').prop(
				'disabled',
				jumlahKolomAktif <= 1
			);
		}

		$('#btnTambahInput').on('click', function() {

			if (jumlahKolomAktif < maksimalKolom) {
				jumlahKolomAktif++;
				perbaruiKolomInput();
			}
		});

		$('#btnHapusInput').on('click', function() {

			if (jumlahKolomAktif <= 1) {
				return;
			}

			const kolomDihapus = jumlahKolomAktif;

			if (!confirm(
					'Hapus Input ke-' + kolomDihapus +
					'? Data pada kolom ini akan dikosongkan.'
				)) {
				return;
			}

			$('.kolom-input-' + kolomDihapus)
				.find('input')
				.each(function() {

					if ($(this).is(':checkbox')) {
						$(this).prop('checked', false).val('');
					} else {
						$(this).val('');
					}
				});

			jumlahKolomAktif--;
			perbaruiKolomInput();
		});


		// =========================================
		// AUTOFILL PREFIX KODE PRODUKSI
		// =========================================

		let prefixKodeProduksi = '';

		function buatPrefixKodeProduksi() {

			const tanggal = $('#tanggal_mixing').val();
			const kodePlant = $('#tanggal_mixing').data('kode-plant');

			if (!tanggal || !kodePlant) {
				return '';
			}

			const [tahun, bulan, hari] = tanggal.split('-').map(Number);

			const kodeTahun = String.fromCharCode(65 + (tahun - 2010));
			const kodeBulan = String.fromCharCode(64 + bulan);

			return kodeTahun + kodeBulan +
				String(hari).padStart(2, '0') +
				kodePlant;
		}

		function perbaruiPrefixKodeProduksi() {

			const prefixBaru = buatPrefixKodeProduksi();

			if (!prefixBaru) {
				return;
			}

			$('.kode_produksi_field').each(function() {

				let nilai = $(this).val().trim();

				if (prefixKodeProduksi && nilai.startsWith(prefixKodeProduksi)) {
					nilai = nilai.substring(prefixKodeProduksi.length);
				} else if (nilai.startsWith(prefixBaru)) {
					nilai = nilai.substring(prefixBaru.length);
				}

				$(this).val(prefixBaru + nilai);
			});

			prefixKodeProduksi = prefixBaru;
		}

		$('#tanggal_mixing').on('change', function() {
			perbaruiPrefixKodeProduksi();
		});

		// Jalankan ketika Edit dibuka.
		perbaruiPrefixKodeProduksi();


		// =========================================
		// CHECKBOX
		// =========================================

		$('input[type="checkbox"]').each(function() {
			$(this).val($(this).is(':checked') ? '✓' : '');
		});

		$(document).on('change', 'input[type="checkbox"]', function() {
			$(this).val($(this).is(':checked') ? '✓' : '');
		});


		// =========================================
		// PERHITUNGAN DURASI PROOFING
		// =========================================

		function parseIndexFromName(name) {

			if (!name) return null;

			const match = name.match(/\[(\d+)\]$/);

			return match ? parseInt(match[1], 10) : null;
		}

		function calcDurationByIndex(idx) {

			if (!idx || isNaN(idx)) return;

			const jamMulaiSel = $(
				`input[name="proses_produksi[proofing][jam_mulai][${idx}]"]`
			);

			const jamSelesaiSel = $(
				`input[name="proses_produksi[proofing][jam_selesai][${idx}]"]`
			);

			const durasiSel = $(
				`input[name="proses_produksi[proofing][durasi_waktu][${idx}]"]`
			);

			if (!durasiSel.length) return;

			const jamMulai = jamMulaiSel.val();
			const jamSelesai = jamSelesaiSel.val();

			if (!jamMulai || !jamSelesai) {
				durasiSel.val('');
				return;
			}

			const sParts = jamMulai.split(':').map(Number);
			const eParts = jamSelesai.split(':').map(Number);

			if (
				sParts.length !== 2 ||
				eParts.length !== 2 ||
				sParts.some(isNaN) ||
				eParts.some(isNaN)
			) {
				durasiSel.val('');
				return;
			}

			const start = sParts[0] * 60 + sParts[1];
			let end = eParts[0] * 60 + eParts[1];

			if (end < start) {
				end += 24 * 60;
			}

			durasiSel.val(end - start);
		}

		$(document).on(
			'change',
			'input[name*="[jam_mulai]"], input[name*="[jam_selesai]"]',
			function() {

				const idx = parseIndexFromName($(this).attr('name') || '');

				if (idx) {
					calcDurationByIndex(idx);
				}
			}
		);

		$('input[name*="[jam_mulai]"]').each(function() {

			const idx = parseIndexFromName($(this).attr('name') || '');

			if (idx) {
				calcDurationByIndex(idx);
			}
		});

		perbaruiKolomInput();

	});
</script>
