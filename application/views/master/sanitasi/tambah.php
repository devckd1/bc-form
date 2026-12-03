<div class="container-fluid">

	<div class="d-sm-flex align-items-center justify-content-between mb-4">
		<h1 class="h3 mb-0 text-gray-800">
			Tambah Master Sanitasi
		</h1>
	</div>

	<nav aria-label="breadcrumb">
		<ol class="breadcrumb">
			<li class="breadcrumb-item">
				<a href="<?= base_url('master-sanitasi') ?>">
					<i class="fas fa-arrow-left">
					</i> Daftar Master Sanitasi</a>
			</li>
			<li class="breadcrumb-item active" aria-current="page">Tambah</li>
		</ol>
	</nav>

	<div class="card shadow mb-4">

		<div class="card-header py-3">
			<h6 class="m-0 font-weight-bold text-primary">
				Form Master Sanitasi
			</h6>
		</div>

		<div class="card-body">

			<form method="post"
				action="<?= base_url('master-sanitasi/tambah'); ?>">

				<div class="form-group">
					<label>
						Area
						<span class="text-danger">*</span>
					</label>

					<input type="text"
						name="area"
						class="form-control"
						placeholder="Contoh: Foot Basin"
						required>
				</div>

				<div class="form-group">
					<label>
						Standar PPM
						<span class="text-danger">*</span>
					</label>

					<input type="text"
						name="standar_ppm"
						class="form-control"
						placeholder="Contoh: 50 - 100"
						required>
				</div>

				<div class="form-group">
					<label>
						Standar Suhu
						<span class="text-danger">*</span>
					</label>

					<input type="text"
						name="standar_suhu"
						class="form-control"
						placeholder="Contoh: 25 - 30"
						required>
				</div>

				<div class="form-group">
					<label>Keterangan</label>

					<input type="text"
						class="form-control"
						value="OK"
						readonly>

					<small class="form-text text-muted">
						Keterangan otomatis ditetapkan sebagai OK.
					</small>
				</div>

				<div class="text-left">
					<button type="submit"
						class="btn btn-success">
						<i class="fas fa-save"></i>
						Simpan
					</button>

					<a href="<?= base_url('master-sanitasi'); ?>"
						class="btn btn-danger">
						Batal
					</a>

				</div>

			</form>

		</div>

	</div>

</div>
<style type="text/css">
	.breadcrumb {
		background-color: #2E86C1;
	}
</style>
