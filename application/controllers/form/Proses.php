<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Proses extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();

		$this->load->library('form_validation');
		$this->load->model('auth_model');
		$this->load->model('proses_model');
		$this->load->model('packing_model');
		$this->load->model('produk_model');
		$this->load->model('pegawai_model');
		$this->load->model('Master_formula_model', 'master_formula_model');
		if (!$this->auth_model->current_user()) {
			redirect('login');
		}
	}

	public function get_master_formula()
	{
		if ($this->input->method(TRUE) !== 'GET') {
			show_error('Method tidak diizinkan.', 405);
			return;
		}

		$produk_uuid = $this->input->get('produk_uuid', TRUE);
		$formula_uuid = $this->input->get('formula_uuid', TRUE);
		$plant = $this->session->userdata('plant');

		$response = [
			'success' => false,
			'message' => 'Produk atau plant tidak valid.'
		];

		if (empty($produk_uuid) || empty($plant)) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
		}

		// Validasi produk berdasarkan UUID dan plant aktif.
		$produk = $this->db
			->where('uuid', $produk_uuid)
			->where('plant', $plant)
			->get('produk')
			->row();

		if (!$produk) {
			$response['message'] = 'Produk tidak ditemukan.';

			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
		}

		// Jika formula_uuid belum dikirim, ambil daftar formulasi.
		if (empty($formula_uuid)) {
			$formulas = $this->master_formula_model
				->get_dropdown_by_produk($produk_uuid, $plant);

			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => true,
					'data' => $formulas
				]));
		}

		// Jika formula_uuid dikirim, ambil formulasi yang dipilih.
		$formula = $this->master_formula_model
			->get_by_uuid_produk($formula_uuid, $produk_uuid, $plant);

		if (!$formula) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Formulasi tidak ditemukan.'
				]));
		}

		// Ambil detail bahan formulasi.
		$detail = $this->master_formula_model
			->get_detail($formula_uuid);

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode([
				'success' => true,
				'data' => [
					'uuid' => $formula->uuid,
					'nama_formulasi' => $formula->nama_formulasi,
					'no_dokumen' => $formula->no_dokumen,
					'revisi' => $formula->revisi,
					'formula' => $formula->formula,
					'detail' => $detail
				]
			]));
	}

	public function index()
	{
		$this->load->library('pagination');

		$plant = $this->session->userdata('plant');
		$type_user = $this->session->userdata('tipe_user');

		$tanggal = trim($this->input->get('tanggal', TRUE) ?? '');
		$shift = trim($this->input->get('shift', TRUE) ?? '');

		$config['base_url'] = base_url('proses/index');
		$config['total_rows'] = $this->proses_model
			->count_proses_by_plant($tanggal, $shift);

		$config['per_page'] = 10;
		$config['uri_segment'] = 3;
		$config['reuse_query_string'] = TRUE;
		$config['use_page_numbers'] = FALSE;

		$per_page = (int) $config['per_page'];
		$total_rows = (int) $config['total_rows'];
		$page = max(1, (int) $this->input->get('page'));
		$total_pages = max(1, (int) ceil($total_rows / $per_page));
		$page = min($page, $total_pages);
		$start = ($page - 1) * $per_page;

		$start = ($page - 1) * $per_page;

		$data = [
			'proses' => $this->proses_model->get_data_by_plant(
				$config['per_page'],
				$start,
				$tanggal,
				$shift
			),
			'current_page' => $page,
			'per_page' => $per_page,
			'total_rows' => $total_rows,
			'total_pages' => $total_pages,
			'start' => $start,
			'filter_tanggal' => $tanggal,
			'filter_shift' => $shift
		];

		$this->active_nav = 'proses';
		$this->render('form/proses/proses', $data);
	}

	public function detail($uuid)
	{
		$proses = $this->proses_model->get_by_uuid($uuid);

		if (!$proses) {
			show_404();
			return;
		}

		if (isset($proses->proses_produksi)) {
			$proses->proses_produksi = json_decode($proses->proses_produksi, true);
		}

		$is_popup = $this->input->get('popup') == '1';

		$data = array(
			'proses' => $proses,
			'is_popup' => $is_popup
		);

		$this->active_nav = 'proses';

		if ($is_popup) {
			$this->load->view('form/proses/proses-detail', $data);
		} else {
			$this->render('form/proses/proses-detail', $data);
		}
	}

	public function tambah()
	{
		$rules = $this->proses_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$insert = $this->proses_model->insert();
			if ($insert) {
				$this->session->set_flashdata('success_msg', 'Data Verifikasi Proses Produksi berhasil di simpan');
				redirect('proses');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Verifikasi Proses Produksi gagal di simpan');
				redirect('proses');
			}
		}

		$kode_produksi_terakhir = $this->proses_model->getLastKodeproduksiHariIni();
		// $produk_list = $this->produk_model->get_all_produk();

		$plant = $this->session->userdata('plant');
		$produk_list = $this->produk_model->get_all_produk_by_plant($plant);

		$data = array(
			'kode_produksi_terakhir' => $kode_produksi_terakhir,
			'produk_list' => $produk_list
		);

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-tambah', $data);
	}

	public function edit($uuid)
	{
		$rules = $this->proses_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->proses_model->update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Verifikasi Proses Produksi berhasil di Update');
				redirect('proses');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Verifikasi Proses Produksi gagal di Update');
				redirect('proses');
			}
		}
		$plant = $this->session->userdata('plant');
		$produk_list = $this->produk_model->get_all_produk_by_plant($plant);

		$data = array(
			'proses' => $this->proses_model->get_by_uuid($uuid),
			'produk_list' => $produk_list
		);

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-edit', $data);
	}

	public function packing($uuid)
	{
		$rules = $this->proses_model->rules_packing();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() === TRUE) {
			$update = $this->proses_model->update_packing($uuid);

			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data berhasil diperbarui.');
			} else {
				$this->session->set_flashdata('error_msg', 'Gagal memperbarui data.');
			}

			return redirect('proses');
		}


		// === 2. AMBIL DATA PROSES MIXING ===
		$proses = $this->proses_model->get_by_uuid($uuid);

		// Stop if not found
		if (!$proses) {
			show_404();
		}


		// === 3. DECODE JSON FROM proses_produksi ===
		$data_produksi = [];
		if (!empty($proses->proses_produksi)) {
			$decoded = json_decode($proses->proses_produksi, true);
			if (is_array($decoded)) {
				$data_produksi = $decoded;
			}
		}

		// === 4. DECODE JSON FROM proses_packing ===
		$data_packing = [];
		if (!empty($proses->proses_packing)) {
			$decoded = json_decode($proses->proses_packing, true);
			if (is_array($decoded)) {
				$data_packing = $decoded;
			}
		}


		// === 5. AMBIL nama_produk (PAKING -> PROSES V1) ===
		// proses_packing[nama_produk][0] → proses->nama_produk → ""
		$nama_produk_index1 =
			$data_packing['nama_produk'][0]
			?? $data_packing['nama_produk']
			?? $proses->nama_produk
			?? '';


		// === 6. AMBIL kode_produksi (PACKING -> DOUGH MIXING INDEX 1) ===
		$kode_produksi_index1 =
			$data_packing['kode_produksi'][0]
			?? $data_packing['kode_produksi']
			?? ($data_produksi['dough_mixing']['kode_produksi'][1] ?? '')
			?? '';


		// === 7. LIST PRODUK ===
		$produk_list = $this->produk_model->get_all_produk();


		// === 8. KIRIM DATA KE VIEW ===
		$data = [
			'proses'                => $proses,
			'produk_list'           => $produk_list,
			'data_produksi'         => $data_produksi,
			'data_packing'          => $data_packing,
			'nama_produk_index1'    => $nama_produk_index1,
			'kode_produksi_index1'  => $kode_produksi_index1
		];

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-packing', $data);
	}

	public function delete($uuid)
	{
		if (!$uuid) {
			$this->session->set_flashdata('error_msg', 'ID tidak ditemukan.');
			redirect('proses');
		}

		$deleted = $this->proses_model->delete_by_uuid($uuid);

		if ($deleted) {
			$this->session->set_flashdata('success_msg', 'Data berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data.');
		}

		redirect('proses');
	}

	public function verifikasi()
	{
		$data = array(
			'proses' => $this->proses_model->get_data_by_plant()
		);

		$this->active_nav = 'proses';
		$this->render('form/proses/proses', $data);
	}

	public function verifikasi_produksi($uuid)
	{
		if ((int) $this->session->userdata('tipe_user') !== 3) {
			show_error('Anda tidak memiliki akses untuk melakukan approve produksi.', 403);
			return;
		}

		$update = $this->proses_model->verifikasi_produksi($uuid);

		if ($update) {
			$this->session->set_flashdata(
				'success_msg',
				'Data Verifikasi Proses berhasil di-approve oleh Produksi.'
			);
		} else {
			$this->session->set_flashdata(
				'error_msg',
				'Data Verifikasi Proses gagal di-approve atau sudah diproses.'
			);
		}

		redirect('proses');
	}

	public function verifikasi_massal()
	{
		if ($this->input->method(TRUE) !== 'POST') {
			show_error('Method tidak diizinkan.', 405);
			return;
		}

		$tipe_user = (int) $this->session->userdata('tipe_user');

		$tanggal = trim($this->input->post('tanggal', TRUE) ?? '');
		$shift   = trim($this->input->post('shift', TRUE) ?? '');
		$jenis_verifikasi = trim(
			$this->input->post('jenis_verifikasi', TRUE) ?? ''
		);

		/*
     * VALIDASI HAK AKSES
     */
		if (
			($jenis_verifikasi === 'spv' &&
				!in_array($tipe_user, [0, 1, 2, 9], true)) ||

			($jenis_verifikasi === 'produksi' &&
				!in_array($tipe_user, [0, 1, 3, 9], true)) ||

			!in_array($jenis_verifikasi, ['spv', 'produksi'], true)
		) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Anda tidak memiliki hak untuk melakukan verifikasi ini.'
				]));
		}

		/*
     * VALIDASI TANGGAL
     */
		$tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal);

		if (
			!$tanggal_obj ||
			$tanggal_obj->format('Y-m-d') !== $tanggal
		) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Tanggal tidak valid.'
				]));
		}

		/*
     * VALIDASI SHIFT
     */
		if (!in_array($shift, ['', 'semua', '1', '2', '3'], true)) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Shift tidak valid.'
				]));
		}

		$updated = $this->proses_model->verifikasi_massal(
			$tanggal,
			$shift,
			$jenis_verifikasi
		);

		if ($updated === false) {

			$response = [
				'success' => false,
				'message' => 'Verifikasi massal Proses gagal diproses.'
			];
		} elseif ($updated > 0) {

			$nama_verifikasi = $jenis_verifikasi === 'spv'
				? 'SPV'
				: 'Produksi';

			$response = [
				'success' => true,
				'updated' => $updated,
				'message' => 'Verifikasi massal Proses oleh ' .
					$nama_verifikasi . ' berhasil.'
			];
		} else {

			$response = [
				'success' => false,
				'updated' => 0,
				'message' => 'Tidak ada data yang memenuhi syarat verifikasi pada tanggal dan shift tersebut.'
			];
		}

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}

	public function status($uuid)
	{
		$rules = $this->proses_model->rules_verifikasi();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->proses_model->verifikasi_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Verifikasi proses berhasil di Update');
				redirect('proses/verifikasi');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Verifikasi proses gagal di Update');
				redirect('proses/verifikasi');
			}
		}

		$data = array(
			'proses' => $this->proses_model->get_by_uuid($uuid)
		);

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-status', $data);
	}

	public function audit()
	{
		$data = array(
			'proses' => $this->proses_model->get_audit_by_plant()
		);

		$this->active_nav = 'proses';

		$this->render(
			'form/proses/proses-audit',
			$data
		);
	}

	public function edit_audit($uuid)
	{
		$proses = $this->proses_model->get_audit_by_uuid($uuid);

		if (!$proses) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Proses Produksi tidak ditemukan.'
			);
			redirect('proses/audit');
			return;
		}

		$rules = $this->proses_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() === TRUE) {
			$update = $this->proses_model->update_audit($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit Proses Produksi berhasil diperbarui.'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Data Audit Proses Produksi gagal diperbarui.'
				);
			}

			redirect('proses/audit');
			return;
		}

		$plant = $this->session->userdata('plant');
		$produk_list = $this->produk_model->get_all_produk_by_plant($plant);

		$data = [
			'proses'     => $proses,
			'produk_list' => $produk_list,
			'mode'       => 'audit'
		];

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-edit', $data);
	}


	public function detail_audit($uuid)
	{
		$proses = $this->proses_model->get_audit_by_uuid($uuid);

		if (!$proses) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Proses Produksi tidak ditemukan.'
			);
			redirect('proses/audit');
			return;
		}

		// Decode JSON proses produksi agar sesuai dengan view detail.
		if (isset($proses->proses_produksi)) {
			$decoded = json_decode($proses->proses_produksi, true);
			$proses->proses_produksi = is_array($decoded) ? $decoded : [];
		}

		$data = [
			'proses' => $proses,
			'mode'   => 'audit'
		];

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-detail', $data);
	}

	public function audit_packing($uuid)
	{
		$rules = $this->proses_model->rules_packing();
		$this->form_validation->set_rules($rules);

		// Ambil snapshot Audit
		$proses = $this->proses_model->get_audit_by_uuid($uuid);

		if (!$proses) {
			show_404();
		}

		if ($this->form_validation->run() === TRUE) {
			$update = $this->proses_model->update_audit_packing($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit berhasil diperbarui.'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Gagal memperbarui data Audit.'
				);
			}

			return redirect('proses/audit');
		}

		// Decode proses produksi
		$data_produksi = [];

		if (!empty($proses->proses_produksi)) {
			$decoded = json_decode($proses->proses_produksi, true);

			if (is_array($decoded)) {
				$data_produksi = $decoded;
			}
		}

		// Decode proses packing
		$data_packing = [];

		if (!empty($proses->proses_packing)) {
			$decoded = json_decode($proses->proses_packing, true);

			if (is_array($decoded)) {
				$data_packing = $decoded;
			}
		}

		// Nama produk
		$nama_produk_index1 =
			$data_packing['nama_produk'][0]
			?? $data_packing['nama_produk']
			?? $proses->nama_produk
			?? '';

		// Kode produksi
		$kode_produksi_index1 =
			$data_packing['kode_produksi'][0]
			?? $data_packing['kode_produksi']
			?? ($data_produksi['dough_mixing']['kode_produksi'][1] ?? '');

		// List produk
		$produk_list = $this->produk_model->get_all_produk();

		// Data ke view
		$data = [
			'mode'                  => 'audit',
			'proses'                => $proses,
			'produk_list'           => $produk_list,
			'data_produksi'         => $data_produksi,
			'data_packing'          => $data_packing,
			'nama_produk_index1'    => $nama_produk_index1,
			'kode_produksi_index1'  => $kode_produksi_index1
		];

		$this->active_nav = 'proses';
		$this->render('form/proses/proses-packing', $data);
	}

	public function cetak_audit()
	{
		ob_start();

		error_reporting(0);

		$tanggal = $this->input->post('tanggal');

		if (empty($tanggal)) {
			redirect('proses?error=nodata');
			return;
		}

		$allData = [];

		foreach ([1, 2, 3] as $shift) {

			$detail = $this->proses_model->get_by_tanggal_shift($tanggal, $shift);
			$verif  = $this->proses_model->get_by_tanggal_shift_verif($tanggal, $shift);

			if (!empty($detail)) {

				$this->load->model('pegawai_model');

				if ($verif) {
					$verif->nama_lengkap_qc =
						$this->pegawai_model->get_nama_lengkap($verif->username);

					$verif->nama_lengkap_spv =
						$this->pegawai_model->get_nama_lengkap($verif->nama_spv);

					$verif->nama_lengkap_produksi =
						$verif->nama_produksi;
				}

				$allData[] = [
					'shift'  => $shift,
					'detail' => $detail,
					'verif'  => $verif
				];
			}
		}

		if (empty($allData)) {
			redirect('proses?error=notfound');
			return;
		}

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		$pdf = new TCPDF('L', PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->setPrintFooter(false);
		$pdf->SetMargins(9, 10, 8);

		foreach ($allData as $shiftData) {

			$data['proses'] = $shiftData['verif'];
			$proses_data    = $shiftData['detail'];

			$proses_packing_all = [];

			//========================
			// HALAMAN PRODUKSI
			//========================
			foreach ($proses_data as $pd) {

				$proses_produksi = json_decode($pd->proses_produksi ?? '[]', true);

				if (empty($proses_produksi)) {
					continue;
				}

				$pdf->AddPage();

				// nanti tambahkan tulisan SHIFT 1/2/3 di helper
				$this->_generate_halaman_produksi(
					$pdf,
					$data,
					[$pd],
					$proses_produksi,
					$shiftData['shift']
				);

				$packing = json_decode($pd->proses_packing ?? '{}', true);

				if (!empty($packing)) {
					foreach ($packing as $key => $item) {
						if (is_numeric($key)) {
							$proses_packing_all[] = $item;
						}
					}
				}
			}

			//========================
			// HALAMAN PACKING
			//========================
			$packing_chunks = array_chunk($proses_packing_all, 12);

			foreach ($packing_chunks as $chunk) {

				$pdf->AddPage();

				$this->_generate_halaman_packing(
					$pdf,
					$data,
					$chunk,
					$proses_data,
					$shiftData['shift']
				);
			}
		}

		$filename = 'Verifikasi_Proses_Produksi_' . $tanggal . '.pdf';

		// Bersihkan seluruh output buffer sebelum PDF dikirim
		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		// Kirim PDF ke browser
		header('Content-Type: application/pdf');
		header('Content-Disposition: inline; filename="' . $filename . '"');

		$pdf->Output($filename, 'I');
		exit;
	}

	public function cetak()
	{
		ob_start();

		error_reporting(0);

		$tanggal = $this->input->post('tanggal');

		if (empty($tanggal)) {
			redirect('proses?error=nodata');
			return;
		}

		$allData = [];

		foreach ([1, 2, 3] as $shift) {

			$detail = $this->proses_model->get_by_tanggal_shift($tanggal, $shift);
			$verif  = $this->proses_model->get_by_tanggal_shift_verif($tanggal, $shift);

			if (!empty($detail)) {

				$this->load->model('pegawai_model');

				if ($verif) {
					$verif->nama_lengkap_qc =
						$this->pegawai_model->get_nama_lengkap($verif->username);

					$verif->nama_lengkap_spv =
						$this->pegawai_model->get_nama_lengkap($verif->nama_spv);

					$verif->nama_lengkap_produksi =
						$verif->nama_produksi;
				}

				$allData[] = [
					'shift'  => $shift,
					'detail' => $detail,
					'verif'  => $verif
				];
			}
		}

		if (empty($allData)) {
			redirect('proses?error=notfound');
			return;
		}

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		// Ukuran halaman mengikuti formulir acuan:
		// US Letter - Portrait
		$pdf = new TCPDF('P', PDF_UNIT, 'LETTER', true, 'UTF-8', false);

		$pdf->setPrintHeader(false);
		$pdf->setPrintFooter(false);
		$pdf->SetMargins(9, 10, 8);
		$pdf->SetAutoPageBreak(true, 10);

		foreach ($allData as $shiftData) {

			$data['proses'] = $shiftData['verif'];
			$proses_data    = $shiftData['detail'];

			$data['proses_data'] = $proses_data;

			$proses_packing_all = [];

			// =========================================
			// HALAMAN PRODUKSI
			// =========================================
			foreach ($proses_data as $pd) {

				$proses_produksi = json_decode(
					$pd->proses_produksi ?? '[]',
					true
				);

				if (empty($proses_produksi)) {
					continue;
				}

				// Ambil jumlah kolom dari metadata JSON.
				$jumlah_kolom = isset($proses_produksi['_meta']['jumlah_kolom'])
					? (int) $proses_produksi['_meta']['jumlah_kolom']
					: 10;

				$jumlah_kolom = max(1, min(10, $jumlah_kolom));

				// Metadata tidak ikut dicetak.
				unset($proses_produksi['_meta']);

				$pdf->AddPage();

				$this->_generate_halaman_produksi(
					$pdf,
					$data,
					[$pd],
					$proses_produksi,
					$shiftData['shift'],
					$jumlah_kolom
				);

				// =====================================
				// KUMPULKAN DATA PACKING
				// =====================================
				$packing = json_decode(
					$pd->proses_packing ?? '{}',
					true
				);

				if (!empty($packing)) {
					foreach ($packing as $key => $item) {
						if (is_numeric($key)) {
							$proses_packing_all[] = $item;
						}
					}
				}
			}

			// =========================================
			// HALAMAN PACKING
			// =========================================
			$packing_chunks = array_chunk($proses_packing_all, 12);

			foreach ($packing_chunks as $chunk) {

				$pdf->AddPage();

				$this->_generate_halaman_packing(
					$pdf,
					$data,
					$chunk,
					$proses_data,
					$shiftData['shift']
				);
			}
		}

		$filename = 'Verifikasi_Proses_Produksi_' . $tanggal . '.pdf';

		// Bersihkan seluruh output buffer sebelum PDF dikirim
		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		// Kirim PDF ke browser
		header('Content-Type: application/pdf');
		header('Content-Disposition: inline; filename="' . $filename . '"');

		$pdf->Output($filename, 'I');
		exit;
	}

	private function _generate_halaman_produksi(
		$pdf,
		$data,
		$proses_data,
		$proses_produksi,
		$shift,
		$jumlah_kolom = 10
	) {
		// =====================================================
		// PENGATURAN HALAMAN PORTRAIT
		// =====================================================
		$jumlah_kolom = max(1, min(10, (int) $jumlah_kolom));

		$marginKiri = 9;
		$lebarHalaman = $pdf->getPageWidth() - 17;

		$lebarLabel = 48;
		$lebarStandar = 17;
		$lebarKodeBatch = 22;

		$lebarKolomInput = (
			$lebarHalaman -
			$lebarLabel -
			$lebarStandar -
			$lebarKodeBatch
		) / $jumlah_kolom;

		$pdf->SetTextColor(0, 0, 0);

		// =====================================================
		// HEADER
		// =====================================================
		$logo_path = FCPATH . 'assets/img/cpi-logo.png';

		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 10);
		}

		$pdf->SetFont('times', 'B', 7);

		$pdf->SetXY(23, 10);
		$pdf->Cell(0, 3, 'PT. CHAROEN POKPHAND INDONESIA', 0, 1);

		$pdf->SetXY(23, 13);
		$pdf->Cell(0, 3, 'FOOD DIVISION', 0, 1);

		$pdf->SetFont('times', 'B', 12);
		$pdf->SetXY(10, 19);
		$pdf->Cell(0, 6, 'VERIFIKASI PROSES PRODUKSI', 0, 1, 'C');

		// =====================================================
		// TANGGAL DAN SHIFT
		// =====================================================
		$tanggal = !empty($data['proses']->date)
			? $data['proses']->date
			: date('Y-m-d');

		$date = new DateTime($tanggal);

		$namaHari = [
			'Sunday' => 'Minggu',
			'Monday' => 'Senin',
			'Tuesday' => 'Selasa',
			'Wednesday' => 'Rabu',
			'Thursday' => 'Kamis',
			'Friday' => 'Jumat',
			'Saturday' => 'Sabtu'
		];

		$namaBulan = [
			'January' => 'Januari',
			'February' => 'Februari',
			'March' => 'Maret',
			'April' => 'April',
			'May' => 'Mei',
			'June' => 'Juni',
			'July' => 'Juli',
			'August' => 'Agustus',
			'September' => 'September',
			'October' => 'Oktober',
			'November' => 'November',
			'December' => 'Desember'
		];

		$formatted_date =
			$namaHari[$date->format('l')] . ', ' .
			$date->format('d') . ' ' .
			$namaBulan[$date->format('F')] . ' ' .
			$date->format('Y');

		$pdf->SetFont('times', '', 8);

		$pdf->SetXY(10, 29);
		$pdf->Cell(125, 5, 'Hari / Tanggal: ' . $formatted_date, 0, 0, 'L');

		$pdf->Cell(0, 5, 'Shift: ' . $shift, 0, 1, 'R');

		$pdf->Ln(2);

		// =====================================================
		// LABEL PARAMETER PRODUKSI
		// =====================================================
		$label_param_produksi = [
			'dough' => 'DOUGH MIXING',
			'nama_produk' => 'Nama Produk',
			'kode_produksi' => 'Kode Produksi',
			'no_dokumen' => 'Acuan Dokumen / Revisi / Formulasi',
			'jenis_produk' => 'Jenis Produk',
			'berat_rm' => 'Kondisi RM',

			'terigu' => 'Tepung Terigu',
			'tapioka' => 'Tepung Tapioka',
			'yeast' => 'Yeast',
			'bread_improver' => 'Bread Improver',
			'n55bc_a' => 'N55BC A',
			'n55bc_b' => 'N55BC B',
			'np55bcys' => 'NP55BCYS',
			'np55bcos' => 'NP55BCOS',
			'shortening' => 'Shortening',
			'chill_water' => 'Chill Water (14 - 16°C)',

			'mixing_place' => 'Waktu Mixing (menit speed 1/2)',
			'hasil_mixing' => 'Hasil Mixing',
			'sensor_mixing' => 'Sensori',
			'suhu_adonan' => 'Suhu Adonan (29–31°C)',
			'kecepatan_adonan' => 'Beat Adonan (630–670 g/pcs)',
			'proofing' => 'PROOFING',
			'jam_mulai_proofing' => 'Jam Mulai / Selesai',
			'suhu_setting_proofing' => 'Suhu Setting / Aktual (34–36°C)',
			'rh_setting_proofing' => 'RH Setting / Aktual (78–82%)',
			'durasi_waktu_proofing' => 'Durasi Waktu (60–70 menit)',
			'hasil_proofing' => 'Hasil Proofing',
			'electric_baking' => 'ELECTRIC BAKING',
			'baking_time' => 'Baking Time (menit High / Low)',
			'hasil_baking' => 'Hasil Baking',
			'suhu_produk' => 'Suhu Produk (kisaran 80–97°C)',
			'sensor_baking' => 'Sensori Produk',
		];

		// =====================================================
		// MAPPING DATA
		// =====================================================
		$mapping_field = [
			'nama_produk' => ['mixing', 'nama_produk'],
			'no_dokumen' => ['dough_mixing', 'dokumen'],
			'jenis_produk' => ['dough_mixing', 'nama_produk'],
			'kode_produksi' => ['dough_mixing', 'kode_produksi'],

			'terigu' => ['kondisi_rm', 'tepung_terigu'],
			'tapioka' => ['kondisi_rm', 'tepung_tapioka'],
			'yeast' => ['kondisi_rm', 'yeast'],
			'bread_improver' => ['kondisi_rm', 'bread_improver'],
			'n55bc_a' => ['kondisi_rm', 'n55bc_a'],
			'n55bc_b' => ['kondisi_rm', 'n55bc_b'],
			'np55bcys' => ['kondisi_rm', 'np55bcys'],
			'np55bcos' => ['kondisi_rm', 'np55bcos'],
			'shortening' => ['kondisi_rm', 'shortening'],
			'chill_water' => ['kondisi_rm', 'chill_water'],

			'sensor_mixing' => ['mixing', 'sensori'],
			'suhu_adonan' => ['mixing', 'suhu_adonan'],
			'kecepatan_adonan' => ['mixing', 'berat_adonan'],

			'jam_mulai_proofing' => ['proofing', 'jam_mulai'],
			'suhu_setting_proofing' => ['proofing', 'suhu_setting'],
			'rh_setting_proofing' => ['proofing', 'rh_setting'],
			'durasi_waktu_proofing' => ['proofing', 'durasi_waktu'],
			'hasil_proofing' => ['proofing', 'hasil_proofing'],

			'suhu_produk' => ['hasil_baking', 'suhu_produk'],
			'sensor_baking' => ['hasil_baking', 'sensori_produk'],
		];

		$mapping_kode_batch = [
			'terigu' => 'tepung_terigu',
			'tapioka' => 'tepung_tapioka',
			'yeast' => 'yeast',
			'bread_improver' => 'bread_improver',
			'n55bc_a' => 'n55bc_a',
			'n55bc_b' => 'n55bc_b',
			'np55bcys' => 'np55bcys',
			'np55bcos' => 'np55bcos',
			'shortening' => 'shortening',
			'chill_water' => 'chill_water',
		];

		// =====================================================
		// FUNGSI CETAK BARIS GABUNGAN
		// =====================================================
		$cetakBarisGabungan = function ($group, $fields) use (
			$pdf,
			$proses_produksi,
			$jumlah_kolom,
			$lebarStandar,
			$lebarKodeBatch,
			$lebarKolomInput
		) {
			$pdf->Cell($lebarStandar, 4, '', 1);
			$pdf->Cell($lebarKodeBatch, 4, '', 1);

			for ($i = 1; $i <= $jumlah_kolom; $i++) {
				$nilai = [];

				foreach ($fields as $field) {
					$value = $proses_produksi[$group][$field][$i] ?? '';

					if ($value !== '' && $value !== null) {
						$nilai[] = $value;
					}
				}

				$pdf->Cell(
					$lebarKolomInput,
					4,
					!empty($nilai) ? implode(' / ', $nilai) : '-',
					1,
					0,
					'C'
				);
			}

			$pdf->Ln();
		};

		// =====================================================
		// CETAK TABEL PRODUKSI
		// =====================================================
		$pdf->SetFont('times', '', 6.5);

		foreach ($label_param_produksi as $key => $label) {

			// -----------------------------------------
			// JUDUL BAGIAN: SATU BARIS PENUH
			// -----------------------------------------
			if (in_array($key, [
				'dough',
				'premix',
				'hasil_mixing',
				'electric_baking'
			])) {

				$pdf->SetFont('times', 'B', 7);
				$pdf->Cell(
					$lebarHalaman,
					5,
					strtoupper($label),
					1,
					1,
					'L'
				);
				$pdf->SetFont('times', '', 6.5);

				continue;
			}

			// -----------------------------------------
			// KONDISI RM: LABEL TEBAL + HEADER KOLOM
			// -----------------------------------------
			if ($key === 'berat_rm') {

				$pdf->SetFont('times', 'B', 6.5);

				$pdf->Cell(
					$lebarLabel,
					4,
					$label,
					1,
					0,
					'L'
				);

				$pdf->Cell(
					$lebarStandar,
					4,
					'Berat (Kg)',
					1,
					0,
					'C'
				);

				$pdf->Cell(
					$lebarKodeBatch,
					4,
					'Kode Batch',
					1,
					0,
					'C'
				);

				for ($i = 1; $i <= $jumlah_kolom; $i++) {
					$pdf->Cell($lebarKolomInput, 4, '', 1);
				}

				$pdf->Ln();
				$pdf->SetFont('times', '', 6.5);

				continue;
			}

			// -----------------------------------------
			// BARIS JUDUL YANG TETAP MENGIKUTI FORMAT TABEL
			// -----------------------------------------
			if (in_array($key, [
				'proofing',
				'hasil_baking'
			])) {

				$pdf->Cell(
					$lebarLabel,
					4,
					$label,
					1,
					0,
					'L'
				);

				$pdf->Cell($lebarStandar, 4, '', 1, 0, 'C');
				$pdf->Cell($lebarKodeBatch, 4, '', 1, 0, 'C');

				for ($i = 1; $i <= $jumlah_kolom; $i++) {
					$pdf->Cell($lebarKolomInput, 4, '', 1);
				}

				$pdf->Ln();
				continue;
			}

			// -----------------------------------------
			// LABEL BARIS DATA BIASA
			// -----------------------------------------
			$pdf->Cell(
				$lebarLabel,
				4,
				$label,
				1,
				0,
				'L'
			);

			// -----------------------------------------
			// ACUAN DOKUMEN / REVISI / FORMULASI
			// -----------------------------------------
			if ($key === 'no_dokumen') {

				$cetakBarisGabungan(
					'dough_mixing',
					['dokumen', 'revisi', 'no_formula']
				);

				continue;
			}

			// -----------------------------------------
			// JAM MULAI / SELESAI PROOFING
			// -----------------------------------------
			if ($key === 'jam_mulai_proofing') {

				$cetakBarisGabungan(
					'proofing',
					['jam_mulai', 'jam_selesai']
				);

				continue;
			}

			// -----------------------------------------
			// SUHU SETTING / AKTUAL PROOFING
			// -----------------------------------------
			if ($key === 'suhu_setting_proofing') {

				$cetakBarisGabungan(
					'proofing',
					['suhu_setting', 'suhu_aktual']
				);

				continue;
			}

			// -----------------------------------------
			// RH SETTING / AKTUAL PROOFING
			// -----------------------------------------
			if ($key === 'rh_setting_proofing') {

				$cetakBarisGabungan(
					'proofing',
					['rh_setting', 'rh_aktual']
				);

				continue;
			}

			// -----------------------------------------
			// WAKTU MIXING 1 / 2
			// -----------------------------------------
			if ($key === 'mixing_place') {

				$cetakBarisGabungan(
					'mixing',
					['waktu_mixing_1', 'waktu_mixing_2']
				);

				continue;
			}

			// -----------------------------------------
			// BAKING TIME HIGH / LOW
			// -----------------------------------------
			if ($key === 'baking_time') {

				$cetakBarisGabungan(
					'electric_baking',
					['baking_time_high', 'baking_time_low']
				);

				continue;
			}

			// -----------------------------------------
			// FIELD YANG MEMILIKI MAPPING
			// -----------------------------------------
			if (isset($mapping_field[$key])) {

				[$group, $field] = $mapping_field[$key];

				$std_value = $group === 'kondisi_rm'
					? ($proses_produksi[$group][$field][0] ?? '')
					: '';

				$pdf->Cell(
					$lebarStandar,
					4,
					$std_value,
					1,
					0,
					'C'
				);

				$kode_batch = '';

				if (isset($mapping_kode_batch[$key])) {

					$field_batch = $mapping_kode_batch[$key];

					$kode_batch =
						$proses_produksi['kondisi_rm']['kode_batch_' . $field_batch] ?? '';
				}

				$pdf->Cell(
					$lebarKodeBatch,
					4,
					$kode_batch,
					1,
					0,
					'C'
				);

				for ($i = 1; $i <= $jumlah_kolom; $i++) {

					$value = $proses_produksi[$group][$field][$i] ?? '';

					$checkmark_values = ['1', '✓', 'oke', 'ok', 'baik'];

					$is_checked = in_array(
						strtolower(trim((string) $value)),
						array_map('strtolower', $checkmark_values)
					);

					if (
						($group === 'kondisi_rm' && $is_checked) ||
						($group === 'mixing' && $field === 'sensori' && $is_checked) ||
						($group === 'hasil_baking' && $field === 'sensori_produk' && $is_checked)
					) {

						$pdf->SetFont('dejavusans', '', 7);
						$pdf->Cell($lebarKolomInput, 4, '✓', 1, 0, 'C');
						$pdf->SetFont('times', '', 6.5);
					} else {

						$pdf->Cell(
							$lebarKolomInput,
							4,
							$value,
							1,
							0,
							'C'
						);
					}
				}
			} else {

				$pdf->Cell($lebarStandar, 4, '', 1);
				$pdf->Cell($lebarKodeBatch, 4, '', 1);

				for ($i = 1; $i <= $jumlah_kolom; $i++) {
					$pdf->Cell($lebarKolomInput, 4, '', 1);
				}
			}

			$pdf->Ln();
		}

		// =====================================================
		// PEMERIKSAAN FINISHED PRODUCT
		// =====================================================
		$pdf->SetFont('times', 'B', 7);

		$pdf->Cell(
			$lebarHalaman,
			5,
			'PEMERIKSAAN FINISHED PRODUCT',
			1,
			1,
			'L'
		);

		$pdf->SetFont('times', '', 6.5);

		$label_packing = [
			'Kondisi Kemasan / Ketepatan Labelisasi',
			'Kode Supplier Kemasan',
			'Berat Produk (10,010 - 10,110 g/plastic bag)',
			'Dokumentasi'
		];

		foreach ($label_packing as $label) {

			$pdf->Cell($lebarLabel, 5, $label, 1);
			$pdf->Cell($lebarStandar, 5, '', 1);
			$pdf->Cell($lebarKodeBatch, 5, '', 1);

			for ($i = 1; $i <= $jumlah_kolom; $i++) {
				$pdf->Cell($lebarKolomInput, 5, '', 1);
			}

			$pdf->Ln();
		}

		// =====================================================
		// CATATAN
		// =====================================================
		$y_after_table = $pdf->GetY();

		$status_verifikasi = true;

		foreach ($proses_data as $item) {
			if (!isset($item->status_spv) || $item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 7);

		$pdf->Ln(2);
		$pdf->Cell(15, 3, 'Catatan :', 0, 1, 'L');

		foreach ($proses_data as $item) {
			if (!empty($item->catatan)) {
				$pdf->MultiCell(
					$lebarHalaman,
					4,
					' - ' . $item->catatan,
					0,
					'L'
				);
			}
		}

		$y_after_keterangan = $pdf->GetY() + 2;

		// =====================================================
		// AREA VERIFIKASI QR
		// =====================================================
		$pdf->SetFont('times', '', 7);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {

			$y_verifikasi = $y_after_keterangan;

			$blokLebar = 62;
			$posisiBlok = [10, 77, 144];

			// -----------------------------------------
			// DIBUAT OLEH QC
			// -----------------------------------------
			$pdf->SetXY($posisiBlok[0], $y_verifikasi);
			$pdf->Cell($blokLebar, 5, 'Dibuat Oleh,', 0, 1, 'C');

			if (!empty($data['proses']->nama_lengkap_qc)) {

				$update_tanggal_qc = !empty($data['proses']->created_at)
					? (new DateTime($data['proses']->created_at))->format('d-m-Y | H:i')
					: date('d-m-Y | H:i');

				$qr_text_qc =
					"Dibuat secara digital oleh,\n" .
					$data['proses']->nama_lengkap_qc .
					"\nQC Inspector\n" .
					$update_tanggal_qc;

				$pdf->write2DBarcode(
					$qr_text_qc,
					'QRCODE,L',
					$posisiBlok[0] + 23,
					$y_verifikasi + 6,
					15,
					15,
					null,
					'N'
				);

				$pdf->SetXY($posisiBlok[0], $y_verifikasi + 22);
				$pdf->Cell($blokLebar, 5, 'QC Inspector', 0, 0, 'C');
			} else {

				$pdf->SetXY($posisiBlok[0], $y_verifikasi + 10);
				$pdf->Cell($blokLebar, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// -----------------------------------------
			// DIKETAHUI OLEH PRODUKSI
			// -----------------------------------------
			$pdf->SetXY($posisiBlok[1], $y_verifikasi);
			$pdf->Cell($blokLebar, 5, 'Diketahui Oleh,', 0, 1, 'C');

			if (
				!empty($data['proses']->status_produksi) &&
				$data['proses']->status_produksi == 1 &&
				!empty($data['proses']->nama_produksi)
			) {

				$update_tanggal_produksi = !empty($data['proses']->tgl_update_prod)
					? (new DateTime($data['proses']->tgl_update_prod))->format('d-m-Y | H:i')
					: '';

				$qr_text_produksi =
					"Diketahui secara digital oleh,\n" .
					$data['proses']->nama_produksi .
					"\nForeman/Forelady Produksi\n" .
					$update_tanggal_produksi;

				$pdf->write2DBarcode(
					$qr_text_produksi,
					'QRCODE,L',
					$posisiBlok[1] + 23,
					$y_verifikasi + 6,
					15,
					15,
					null,
					'N'
				);

				$pdf->SetXY($posisiBlok[1], $y_verifikasi + 22);
				$pdf->Cell($blokLebar, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {

				$pdf->SetXY($posisiBlok[1], $y_verifikasi + 10);
				$pdf->Cell($blokLebar, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// -----------------------------------------
			// DISETUJUI OLEH SPV
			// -----------------------------------------
			$pdf->SetXY($posisiBlok[2], $y_verifikasi);
			$pdf->Cell($blokLebar, 5, 'Disetujui Oleh,', 0, 1, 'C');

			if (
				!empty($data['proses']->nama_lengkap_spv) &&
				!empty($data['proses']->tgl_update)
			) {

				$update_tanggal = (
					new DateTime($data['proses']->tgl_update)
				)->format('d-m-Y | H:i');

				$qr_text =
					"Diverifikasi secara digital oleh,\n" .
					$data['proses']->nama_lengkap_spv .
					"\nSPV QC Bread Crumb\n" .
					$update_tanggal;

				$pdf->write2DBarcode(
					$qr_text,
					'QRCODE,L',
					$posisiBlok[2] + 23,
					$y_verifikasi + 6,
					15,
					15,
					null,
					'N'
				);

				$pdf->SetXY($posisiBlok[2], $y_verifikasi + 22);
				$pdf->Cell($blokLebar, 5, 'Supervisor QC', 0, 0, 'C');
			} else {

				$pdf->SetXY($posisiBlok[2], $y_verifikasi + 10);
				$pdf->Cell($blokLebar, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}
		} else {

			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', 'B', 8);

			$pdf->SetXY(10, $y_after_keterangan);
			$pdf->Cell(
				$lebarHalaman,
				5,
				'Data Belum Diverifikasi',
				0,
				0,
				'C'
			);
		}
	}

	private function _generate_halaman_packing($pdf, $data, $proses_packing, $proses_data, $shift)
	{
		$pdf->SetFont('times', 'B', 13);
		$pdf->SetTextColor(0, 0, 0);

		$logo_path = FCPATH . 'assets/img/cpi-logo.png';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 10);
		}

		$pdf->SetFont('times', 'B', 7);

		$pdf->SetXY(25, 10);
		$pdf->Cell(0, 3, 'PT. CHAROEN POKPHAND INDONESIA', 0, 1);

		$pdf->SetXY(25, 13);
		$pdf->Cell(0, 3, 'FOOD DIVISION', 0, 1);

		$pdf->Ln(2);

		$pdf->SetFont('times', 'B', 13);
		$pdf->SetY(18); // ubah sesuai kebutuhan
		$pdf->MultiCell(0, 5, 'VERIFIKASI PROSES PRODUKSI', 0, 'C');
		$pdf->Ln(3);

		setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'indonesian');
		$tanggal = $data['proses']->date;
		$date = new DateTime($tanggal);
		$formatted_date = date('l, d F Y', $date->getTimestamp());

		$pdf->SetFont('times', '', 10);
		$pdf->SetX(10);
		$pdf->Write(0, 'Hari / Tanggal: ' . $formatted_date);
		$pdf->SetX($pdf->GetX() + 10);
		$pdf->Write(0, 'Shift: ' . $shift);
		$pdf->Ln(5);

		$pdf->SetFont('times', '', 9);

		// -----------------------
		// Fix jumlah batch selalu 12
		// -----------------------
		$max_batch = 12;
		$jumlah_batch = count($proses_packing);
		$proses_packing_fixed = [];

		for ($i = 0; $i < $max_batch; $i++) {
			if (isset($proses_packing[$i])) {
				$proses_packing_fixed[$i] = $proses_packing[$i];
			} else {
				// batch kosong jika data tidak ada
				$proses_packing_fixed[$i] = [
					'stalling_aging' => [],
					'grinding' => [],
					'drying' => [],
					'pemeriksaan_finished_product' => []
				];
			}
		}

		$proses_packing = $proses_packing_fixed;
		$jumlah_batch = $max_batch;

		// -----------------------
		// Parsing data
		// -----------------------
		$parsed_data = [
			'stalling_aging' => [],
			'grinding' => [],
			'drying' => [],
			'pemeriksaan_finished_product' => [],
		];

		for ($i = 0; $i < $jumlah_batch; $i++) {
			foreach (['stalling_aging', 'grinding', 'drying', 'pemeriksaan_finished_product'] as $section) {
				$section_data = $proses_packing[$i][$section] ?? [];
				if (!is_array($section_data)) {
					$section_data = [];
				}

				foreach ($section_data as $key => $value) {
					if (is_array($value)) {
						$parsed_data[$section][$key][$i] = $value[0] ?? '';
					} else {
						$parsed_data[$section][$key][$i] = '';
					}
				}
			}
		}

		// === STALLING / AGING ===
		$pdf->SetFont('times', ' ', 7);
		$pdf->Cell(40 + ($jumlah_batch * 25), 5, 'STALLING / AGING', 1, 1, 'L');
		$pdf->SetFont('times', '', 8);

		$params_stall = [
			'Jam Mulai / Jam Selesai' => ['jam_mulai', 'jam_selesai'],
			'Lama Aging (9 - 12 jam)' => ['lama_aging'],
			'Kadar Air Produk (32 - 34%)' => ['kadar_air'],
		];

		foreach ($params_stall as $label => $fields) {
			$pdf->Cell(40, 5, $label, 1);
			for ($i = 0; $i < $jumlah_batch; $i++) {
				$val = '';
				foreach ($fields as $idx => $field) {
					$val .= ($parsed_data['stalling_aging'][$field][$i] ?? '') . ($idx < count($fields) - 1 ? ' / ' : '');
				}
				$pdf->Cell(25, 5, $val, 1);
			}
			$pdf->Ln();
		}

		// === GRINDING ===
		$pdf->SetFont('times', ' ', 7);
		$pdf->Cell(40 + ($jumlah_batch * 25), 5, 'GRINDING', 1, 1, 'L');
		$pdf->SetFont('times', '', 8);
		$pdf->Cell(40, 5, 'Hasil Grinding', 1);
		for ($i = 0; $i < $jumlah_batch; $i++) {
			$val = $parsed_data['grinding']['hasil_grinding'][$i] ?? '';
			$pdf->SetFont('dejavusans', 'B', 9);
			if (strtolower(trim($val)) === 'oke') {
				$val = '✓';
			}
			$pdf->Cell(25, 5, $val, 1, 0, 'C');
		}
		$pdf->Ln();

		// === DRYING ===
		$pdf->SetFont('times', ' ', 7);
		$pdf->Cell(40 + ($jumlah_batch * 25), 5, 'DRYING', 1, 1, 'L');
		$pdf->SetFont('times', '', 8);

		$params_drying = [
			'Suhu Setting / Aktual (85°-90°C)' => ['suhu_setting', 'suhu_aktual'],
			'Dryer Speed (4 - 6 rpm)' => ['dryer_speed']
		];

		foreach ($params_drying as $label => $fields) {
			$pdf->Cell(40, 5, $label, 1);
			for ($i = 0; $i < $jumlah_batch; $i++) {
				$val = '';
				foreach ($fields as $idx => $field) {
					$val .= ($parsed_data['drying'][$field][$i] ?? '') . ($idx < count($fields) - 1 ? ' / ' : '');
				}
				$pdf->Cell(25, 5, $val, 1);
			}
			$pdf->Ln();
		}

		// === PEMERIKSAAN FINISHED PRODUCT ===
		$pdf->SetFont('times', ' ', 7);
		$pdf->Cell(40 + ($jumlah_batch * 25), 5, 'PEMERIKSAAN FINISHED PRODUCT', 1, 1, 'L');
		$pdf->SetFont('times', '', 7);

		$params_fp = [
			'Nama Produk' => 'nama_produk',
			'Kode Produksi' => 'kode_produksi',
			'Best Before' => 'best_before',
			"Suhu Produk Sebelum Packing\n(32 - 35°C)" => 'suhu_sebelum_packing',
			'Kadar Air Produk (4 - 8%)' => 'kadar_air_produk',
			'Bulk Density (225 - 325 g/l)' => 'bulk_density',
			'Sensori Produk' => 'sensori_produk',
			'Kondisi Kemasan/Ketepatan Labelisasi' => ['kondisi_kemasan', 'ketepatan_labelisasi'],
			'Kode Supplier' => 'kode_supplier',
			'Net Weight' => 'net_weight',
			'Bukti Labelisasi' => 'bukti_labelisasi',
		];

		$cell_width_default = 25;
		$cell_width_image = 25;
		$cell_height_image = 15;

		foreach ($params_fp as $label => $field) {
			$pdf->SetFont('times', '', 8);
			$cell_height = ($field === 'bukti_labelisasi') ? $cell_height_image : 5;
			$x = $pdf->GetX();
			$y = $pdf->GetY();

			if ($field === 'suhu_sebelum_packing') {

				$cell_height = 10;

				$pdf->Cell(40, 10, '', 1, 0);

				$pdf->SetXY($x + 1, $y + 1);
				$pdf->Cell(38, 4, 'Suhu Produk Sebelum Packing', 0, 2, 'L');
				$pdf->Cell(38, 4, '(32 - 35°C)', 0, 0, 'L');

				$pdf->SetXY($x + 40, $y);
			} elseif (is_array($field) && in_array('kondisi_kemasan', $field)) {

				$cell_height = 10;

				$pdf->Cell(40, 10, '', 1, 0);

				$pdf->SetXY($x + 1, $y + 1);
				$pdf->Cell(38, 4, 'Kondisi Kemasan', 0, 2, 'L');
				$pdf->Cell(38, 4, 'Ketepatan Labelisasi', 0, 0, 'L');

				$pdf->SetXY($x + 40, $y);
			} else {

				$pdf->Cell(40, $cell_height, $label, 1, 0, 'L');
			}

			for ($i = 0; $i < $jumlah_batch; $i++) {
				$val = '';

				if (is_array($field)) {
					$combined = [];
					foreach ($field as $f) {
						$data_val = $parsed_data['pemeriksaan_finished_product'][$f][$i] ?? '';
						if (in_array($f, ['kondisi_kemasan', 'ketepatan_labelisasi']) && trim($data_val) === 'Oke') {
							$data_val = '✓';
							$combined[] = ['text' => $data_val, 'font' => 'dejavusans'];
						} else {
							$combined[] = ['text' => $data_val, 'font' => 'times'];
						}
					}
					$val = implode(' / ', array_column($combined, 'text'));
					$font = end($combined)['font'];
					$pdf->SetFont($font, '', 8);
					$pdf->Cell($cell_width_default, $cell_height, $val, 1, 0, 'C');
					$pdf->SetFont('times', '', 8);
				} elseif ($field === 'sensori_produk') {
					$val = $parsed_data['pemeriksaan_finished_product'][$field][$i] ?? '';
					if (trim($val) === 'Oke') {
						$pdf->SetFont('dejavusans', '', 8);
						$val = '✓';
					} else {
						$pdf->SetFont('times', '', 8);
					}
					$pdf->Cell($cell_width_default, $cell_height, $val, 1, 0, 'C');
				} elseif ($field === 'bukti_labelisasi') {
					$image_path = $parsed_data['pemeriksaan_finished_product'][$field][$i] ?? '';
					$image_full_path = FCPATH . '/uploads/bukti_labelisasi/' . $image_path;

					if (!empty($image_path) && file_exists($image_full_path)) {
						$x = $pdf->GetX();
						$y = $pdf->GetY();

						$pdf->Cell($cell_width_image, $cell_height_image, '', 1, 0, 'C');
						$pdf->Image($image_full_path, $x + 1.5, $y + 1.5, $cell_width_image - 3, $cell_height_image - 3, '', '', '', false, 300);
					} else {
						$pdf->Cell($cell_width_image, $cell_height_image, '-', 1, 0, 'C');
					}
				} else {
					$val = $parsed_data['pemeriksaan_finished_product'][$field][$i] ?? '';
					$pdf->SetFont('times', '', 8);
					$pdf->Cell($cell_width_default, $cell_height, $val, 1, 0, 'C');
				}
			}
			$pdf->Ln();
		}

		$pdf->Ln(1);
		$pdf->Cell(10, 5, 'Catatan :', 0, 1);

		if (!empty($data['proses_data'])) {
			foreach ($data['proses_data'] as $item) {
				if (!empty($item->catatan)) {
					$pdf->Cell(50, 5, '- ' . $item->catatan, 0, 1);
				}
			}
		}

		$y_after_keterangan = $pdf->GetY() + 2;
		$status_verifikasi = true;
		foreach ($proses_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {
			$y_verifikasi = $y_after_keterangan;
			$pdf->SetXY(45, $y_verifikasi + 5);
			$pdf->Cell(55, 5, 'Dibuat Oleh,', 0, 0, 'C');
			if (!empty($data['proses']->nama_lengkap_qc)) {
				$update_tanggal_qc = !empty($data['proses']->created_at)
					? (new DateTime($data['proses']->created_at))->format('d-m-Y | H:i')
					: date('d-m-Y | H:i');

				$qr_text_qc = "Dibuat secara digital oleh,\n" .
					$data['proses']->nama_lengkap_qc . "\nQC Inspector\n" . $update_tanggal_qc;
				$pdf->write2DBarcode($qr_text_qc, 'QRCODE,L', 65, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(45, $y_verifikasi + 24);
				$pdf->Cell(55, 5, 'QC Inspector', 0, 0, 'C');
			} else {
				$pdf->SetXY(45, $y_verifikasi + 10);
				$pdf->Cell(55, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			$pdf->SetXY(130, $y_verifikasi + 5);
			$pdf->Cell(85, 5, 'Diketahui Oleh,', 0, 0, 'C');
			if ($data['proses']->status_produksi == 1 && !empty($data['proses']->nama_produksi)) {
				$update_tanggal_produksi = (new DateTime($data['proses']->tgl_update_prod))->format('d-m-Y | H:i');
				$qr_text_produksi = "Diketahui secara digital oleh,\n" . $data['proses']->nama_produksi . "\nForeman/Forelady Produksi\n" . $update_tanggal_produksi;
				$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 165, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(130, $y_verifikasi + 24);
				$pdf->Cell(85, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {
				$pdf->SetXY(130, $y_verifikasi + 10);
				$pdf->Cell(85, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			$pdf->SetXY(210, $y_verifikasi + 5);
			$pdf->Cell(119, 5, 'Disetujui Oleh,', 0, 0, 'C');
			$update_tanggal = (new DateTime($data['proses']->tgl_update))->format('d-m-Y | H:i');
			$qr_text = "Diverifikasi secara digital oleh,\n" . $data['proses']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
			$pdf->write2DBarcode($qr_text, 'QRCODE,L', 262, $y_verifikasi + 10, 15, 15, null, 'N');
			$pdf->SetXY(190, $y_verifikasi + 24);
			$pdf->Cell(159, 5, 'Supervisor QC', 0, 0, 'C');
		} else {
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(100, $y_after_keterangan);
			$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		}
	}

	public function export_excel()
	{
		ini_set('memory_limit', '1024M');
		set_time_limit(0);

		$tanggal = $this->input->post('tanggal');

		if (!$tanggal) {
			show_error('Tanggal belum dipilih', 400);
		}

		// Ambil data semua shift
		$rawData = [];

		foreach ([1, 2, 3] as $shift) {

			$dataShift = $this->proses_model
				->get_by_tanggal_shift_verif_excel($tanggal, $shift);

			if (!empty($dataShift)) {
				foreach ($dataShift as $row) {
					$row->shift_export = $shift;
					$rawData[] = $row;
				}
			}
		}

		if (empty($rawData)) {
			show_error('Data tidak ditemukan', 404);
		}

		/* ================= LOAD TEMPLATE ================= */

		$reader = IOFactory::createReader('Xlsx');
		$reader->setReadDataOnly(false);

		$spreadsheet = $reader->load(
			FCPATH . 'assets/excel/Verifikasi Proses Produksi.xlsx'
		);

		$sheetProduksi = $spreadsheet->getSheet(0);
		$sheetPacking  = $spreadsheet->getSheet(1);

		/* ================= FORMAT TANGGAL ================= */

		$hariIndonesia  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
		$bulanIndonesia = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

		$dt = new DateTime($tanggal);

		$tanggalFormatted =
			$hariIndonesia[(int)$dt->format('w')] . ', ' .
			$dt->format('d') . ' ' .
			$bulanIndonesia[(int)$dt->format('m')] . ' ' .
			$dt->format('Y');

		/* ==================================================
   =============== PRODUKSI =========================
   ================================================== */

		// ================= HEADER GLOBAL (HANYA SEKALI) =================
		$sheetProduksi->setCellValue('D8', $tanggalFormatted);
		$sheetProduksi->setCellValue('D10', ($rawData[0]->nama_produk ?? ''));

		// ================= TEMPLATE HANYA AREA TABEL =================
		$templateStartRow = 13;
		$templateEndRow   = 27;
		$templateHeight   = $templateEndRow - $templateStartRow + 1;

		$startCol = 'A';
		$endCol   = 'Z';

		$startColIndex = Coordinate::columnIndexFromString('H');

		foreach ($rawData as $i => $rowData) {

			$rowOffset = $i * $templateHeight;

			if ($i > 0) {

				$insertRow = $templateStartRow + $rowOffset;

				// Insert block kosong untuk tabel baru
				$sheetProduksi->insertNewRowBefore($insertRow, $templateHeight);

				// COPY VALUE + STYLE PER CELL (AGAR BORDER & WARNA IKUT)
				for ($r = 0; $r < $templateHeight; $r++) {

					for (
						$c = Coordinate::columnIndexFromString($startCol);
						$c <= Coordinate::columnIndexFromString($endCol);
						$c++
					) {

						$colLetter = Coordinate::stringFromColumnIndex($c);

						$sourceCell = $colLetter . ($templateStartRow + $r);
						$targetCell = $colLetter . ($insertRow + $r);

						// Copy value
						$sheetProduksi->setCellValue(
							$targetCell,
							$sheetProduksi->getCell($sourceCell)->getValue()
						);

						// Copy full style (border, fill, font, alignment)
						$sheetProduksi->duplicateStyle(
							$sheetProduksi->getStyle($sourceCell),
							$targetCell
						);
					}
				}

				// COPY MERGE DI AREA TABEL SAJA
				foreach ($sheetProduksi->getMergeCells() as $mergeRange) {

					if (preg_match('/([A-Z]+)(\d+):([A-Z]+)(\d+)/', $mergeRange, $match)) {

						$mergeStartRow = (int)$match[2];
						$mergeEndRow   = (int)$match[4];

						if (
							$mergeStartRow >= $templateStartRow &&
							$mergeEndRow   <= $templateEndRow
						) {

							$newRange = preg_replace_callback(
								'/\d+/',
								function ($m) use ($rowOffset) {
									return $m[0] + $rowOffset;
								},
								$mergeRange
							);

							$sheetProduksi->mergeCells($newRange);
						}
					}
				}
			}

			// ================= ISI DATA PRODUKSI =================

			$produksi = json_decode($rowData->proses_produksi, true);
			if (!is_array($produksi)) continue;

			$kodeProduksi = $produksi['dough_mixing']['kode_produksi'] ?? [];
			if (empty($kodeProduksi)) continue;

			$paramMap = [
				15 => ['kondisi_rm', 'chill_water'],
				16 => ['mixing', 'suhu_adonan'],
				19 => ['proofing', 'suhu_aktual'],
				20 => ['proofing', 'rh_aktual'],
				21 => ['proofing', 'durasi_waktu'],
				25 => ['hasil_baking', 'suhu_produk'],
			];

			$currentColIndex = $startColIndex;
			$filledCols = [];

			foreach ($kodeProduksi as $k => $kode) {

				if ($k == 0 || empty($kode)) continue;

				$colLetter = Coordinate::stringFromColumnIndex($currentColIndex);

				$sheetProduksi->setCellValueExplicit(
					$colLetter . (13 + $rowOffset),
					$kode,
					\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
				);

				foreach ($paramMap as $row => $map) {

					$value = $produksi[$map[0]][$map[1]][$k - 1] ?? null;

					if ($value !== null && $value !== '') {
						$sheetProduksi->setCellValue(
							$colLetter . ($row + $rowOffset),
							$value
						);
					}
				}

				$filledCols[] = $currentColIndex;
				$currentColIndex++;
			}

			if (empty($filledCols)) continue;

			$lastFilledCol = end($filledCols);

			$avgCol = Coordinate::stringFromColumnIndex($lastFilledCol + 1);
			$minCol = Coordinate::stringFromColumnIndex($lastFilledCol + 2);
			$maxCol = Coordinate::stringFromColumnIndex($lastFilledCol + 3);

			$startDataCol = Coordinate::stringFromColumnIndex($startColIndex);
			$endDataCol   = Coordinate::stringFromColumnIndex($lastFilledCol);

			foreach (array_keys($paramMap) as $row) {

				$range = "{$startDataCol}" . ($row + $rowOffset) .
					":{$endDataCol}" . ($row + $rowOffset);

				$sheetProduksi->setCellValue(
					$avgCol . ($row + $rowOffset),
					"=IFERROR(AVERAGE($range),\"\")"
				);
				$sheetProduksi->setCellValue(
					$minCol . ($row + $rowOffset),
					"=IFERROR(MIN($range),\"\")"
				);
				$sheetProduksi->setCellValue(
					$maxCol . ($row + $rowOffset),
					"=IFERROR(MAX($range),\"\")"
				);
			}
		}
		/* ==================================================
       =============== PACKING ==========================
       ================================================== */

		$sheetPacking->setCellValue('D8', $tanggalFormatted);
		$sheetPacking->setCellValue('D10', ($rawData[0]->nama_produk ?? ''));

		$startColIndex   = Coordinate::columnIndexFromString('H');
		$currentColIndex = $startColIndex;

		foreach ($rawData as $rowData) {

			$packing = json_decode($rowData->proses_packing, true);
			if (empty($packing[0])) continue;

			$p = $packing[0];
			$kode = $p['pemeriksaan_finished_product']['kode_produksi'][0] ?? '';

			if (empty($kode)) continue;

			$colLetter = Coordinate::stringFromColumnIndex($currentColIndex);

			$sheetPacking->setCellValueExplicit(
				$colLetter . '14',
				$kode,
				DataType::TYPE_STRING
			);

			$mapSheet2 = [
				16 => $p['stalling_aging']['lama_aging'][0] ?? '',
				19 => $p['stalling_aging']['kadar_air'][0] ?? '',
				20 => ($p['drying']['suhu_setting'][0] ?? '') . '/' .
					($p['drying']['suhu_aktual'][0] ?? ''),
				21 => $p['drying']['dryer_speed'][0] ?? '',
				24 => $p['pemeriksaan_finished_product']['suhu_sebelum_packing'][0] ?? '',
				25 => $p['pemeriksaan_finished_product']['kadar_air_produk'][0] ?? '',
				26 => $p['pemeriksaan_finished_product']['bulk_density'][0] ?? '',
				27 => $p['pemeriksaan_finished_product']['net_weight'][0] ?? '',
				29 => $p['pemeriksaan_finished_product']['kondisi_kemasan'][0] ?? '',
				30 => $p['pemeriksaan_finished_product']['ketepatan_labelisasi'][0] ?? '',
			];

			foreach ($mapSheet2 as $row => $value) {
				if ($value !== '') {
					$sheetPacking->setCellValue($colLetter . $row, $value);
				}
			}

			$currentColIndex++;
		}

		/* ================= OUTPUT ================= */

		gc_collect_cycles();

		// Nama file Excel
		$filename = "Verifikasi_Produksi_{$tanggal}_Shift{$shift}.xlsx";

		// Simpan workbook ke file sementara terlebih dahulu
		$tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR
			. uniqid('proses_', true) . '.xlsx';

		$writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
		$writer->setPreCalculateFormulas(false);
		$writer->save($tempFile);

		// Bersihkan output buffer agar tidak merusak struktur file Excel
		while (ob_get_level() > 0) {
			@ob_end_clean();
		}

		// Kirim file ke browser
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Content-Length: ' . filesize($tempFile));
		header('Cache-Control: max-age=0');
		header('Pragma: public');

		readfile($tempFile);

		// Hapus file sementara
		unlink($tempFile);

		exit;
	}
}
