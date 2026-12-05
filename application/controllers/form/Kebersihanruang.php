<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once(APPPATH . '../vendor/autoload.php');
// require_once(APPPATH . 'libraries/phpqrcode.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Dompdf\Dompdf;

setlocale(LC_TIME, 'id_ID.UTF-8');

class Kebersihanruang extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();

		$this->load->library('form_validation');
		$this->load->library('session');
		$this->load->model('auth_model');
		$this->load->model('kebersihanruang_model');
		if (!$this->auth_model->current_user()) {
			redirect('login');
		}
	}


	public function index()
	{
		$this->load->library('pagination');

		$tanggal = trim(
			$this->input->get('tanggal', TRUE) ?? ''
		);

		$config['base_url'] = base_url('kebersihanruang/index');

		$config['total_rows'] =
			$this->kebersihanruang_model
			->count_kebersihanruang_by_plant($tanggal);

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
			'kebersihanruang' =>
			$this->kebersihanruang_model->get_data_by_plant(
				$config['per_page'],
				$start,
				$tanggal
			),

			'current_page' => $page,
			'per_page' => $per_page,
			'total_rows' => $total_rows,
			'total_pages' => $total_pages,
			'start' => $start,
			'filter_tanggal' => $tanggal
		];

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang',
			$data
		);
	}

	public function detail($uuid)
	{
		$kebersihanruang = $this->kebersihanruang_model->get_by_uuid($uuid);

		if (!$kebersihanruang) {
			show_404();
			return;
		}

		$data = array(
			'kebersihanruang' => $kebersihanruang,
			'is_popup' => $this->input->get('popup') == '1'
		);

		$this->active_nav = 'kebersihanruang';

		if ($data['is_popup']) {
			$this->load->view(
				'form/kebersihanruang/kebersihanruang-detail',
				$data
			);
		} else {
			$this->render(
				'form/kebersihanruang/kebersihanruang-detail',
				$data
			);
		}
	}

	public function get_bagian_ajax()
	{
		$area  = $this->input->post('area');
		$plant = $this->session->userdata('plant');

		if (!$area) {
			echo json_encode([]);
			return;
		}

		$row = $this->db
			->select('bagian')
			->from('list_kebersihan')
			->where('area', $area)
			->where('plant', $plant)
			->get()
			->row(); // ⚠️ pakai row karena cuma 1

		if (!$row) {
			echo json_encode([]);
			return;
		}

		// 🔥 decode JSON
		$bagian = json_decode($row->bagian, true);

		echo json_encode($bagian);
	}

	public function tambah()
	{
		$this->load->model('list_kebersihan_model');

		$rules = $this->kebersihanruang_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$foto1 = null;
			$foto2 = null;

			$config['upload_path']   = './uploads/kebersihan/';
			$config['allowed_types'] = 'jpg|jpeg|png';
			$config['encrypt_name']  = true;
			$config['max_size']      = 2048;

			$this->load->library('upload');
			$this->load->library('image_lib');

			// ================= FOTO 1 =================
			if (!empty($_FILES['foto1']['name'])) {

				$this->upload->initialize($config);

				if ($this->upload->do_upload('foto1')) {

					$upload_data = $this->upload->data();
					$foto1 = $upload_data['file_name'];

					$compress['image_library']  = 'gd2';
					$compress['source_image']   = $upload_data['full_path'];
					$compress['maintain_ratio'] = TRUE;
					$compress['quality']        = '70%';
					$compress['width']          = 800;
					$compress['height']         = 800;

					$this->image_lib->initialize($compress);
					$this->image_lib->resize();
					$this->image_lib->clear();
				} else {

					$this->session->set_flashdata(
						'error_msg',
						'Upload Foto 1 gagal : ' . $this->upload->display_errors('', '')
					);

					redirect('kebersihanruang/tambah');
				}
			}

			// ================= FOTO 2 =================
			if (!empty($_FILES['foto2']['name'])) {

				$this->upload->initialize($config);

				if ($this->upload->do_upload('foto2')) {

					$upload_data = $this->upload->data();
					$foto2 = $upload_data['file_name'];

					$compress['image_library']  = 'gd2';
					$compress['source_image']   = $upload_data['full_path'];
					$compress['maintain_ratio'] = TRUE;
					$compress['quality']        = '70%';
					$compress['width']          = 800;
					$compress['height']         = 800;

					$this->image_lib->initialize($compress);
					$this->image_lib->resize();
					$this->image_lib->clear();
				} else {

					$this->session->set_flashdata(
						'error_msg',
						'Upload Foto 2 gagal : ' . $this->upload->display_errors('', '')
					);

					redirect('kebersihanruang/tambah');
				}
			}

			// insert model
			$insert = $this->kebersihanruang_model->insert($foto1, $foto2);

			if ($insert) {

				$this->session->set_flashdata(
					'success_msg',
					'Data Kebersihan Ruang Produksi berhasil disimpan'
				);
			} else {

				$this->session->set_flashdata(
					'error_msg',
					'Data Kebersihan Ruang Produksi gagal disimpan'
				);
			}

			redirect('kebersihanruang');
		}

		$plant = $this->session->userdata('plant');

		$data['plant'] = $plant;

		$data['area_list'] = $this->db
			->select('area')
			->where('plant', $plant)
			->group_by('area')
			->order_by('area', 'ASC')
			->get('list_kebersihan')
			->result();

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang-tambah',
			$data
		);
	}

	public function edit($uuid)
	{
		$rules = $this->kebersihanruang_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			if ($this->kebersihanruang_model->update($uuid)) {

				$this->session->set_flashdata(
					'success_msg',
					'Data berhasil diupdate.'
				);
			} else {

				$this->session->set_flashdata(
					'error_msg',
					'Data tidak berubah atau gagal diupdate.'
				);
			}

			redirect('kebersihanruang');
		}

		$plant = $this->session->userdata('plant');

		$row = $this->kebersihanruang_model->get_by_uuid($uuid);

		if (!$row) {
			show_404();
		}

		$area_list = $this->db
			->select('area')
			->where('plant', $plant)
			->group_by('area')
			->order_by('area', 'ASC')
			->get('list_kebersihan')
			->result();

		$data = [
			'row'       => $row,
			'area_list' => $area_list,
			'plant'     => $plant
		];

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang-edit',
			$data
		);
	}


	public function delete($uuid)
	{
		if (!$uuid) {
			$this->session->set_flashdata('error_msg', 'ID tidak ditemukan.');
			redirect('kebersihanruang');
		}

		$deleted = $this->kebersihanruang_model->delete_by_uuid($uuid);

		if ($deleted) {
			$this->session->set_flashdata('success_msg', 'Data berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data.');
		}

		redirect('kebersihanruang');
	}

	public function verifikasi()
	{
		$data = array(
			'kebersihanruang' => $this->kebersihanruang_model->get_data_by_plant()
		);

		$this->active_nav = 'kebersihanruang';
		$this->render('form/kebersihanruang/kebersihanruang', $data);
	}


	public function status($uuid)
	{
		$rules = $this->kebersihanruang_model->rules_verifikasi();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->kebersihanruang_model->verifikasi_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Kebersihan Ruang Produksi berhasil di Update');
				redirect('kebersihanruang/verifikasi');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Kebersihan Ruang Produksi gagal di Update');
				redirect('kebersihanruang/verifikasi');
			}
		}

		$data = array(
			'kebersihanruang' => $this->kebersihanruang_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'kebersihanruang';
		$this->render('form/kebersihanruang/kebersihanruang-status', $data);
	}

	public function verifikasi_produksi($uuid)
	{
		if ((int) $this->session->userdata('tipe_user') !== 3) {
			show_error('Anda tidak memiliki akses untuk verifikasi Produksi.', 403);
			return;
		}

		$hasil = $this->kebersihanruang_model->verifikasi_produksi($uuid);

		if ($hasil) {
			$this->session->set_flashdata(
				'success_msg',
				'Data Kebersihan Ruang Produksi berhasil di-approve Produksi.'
			);
		} else {
			$this->session->set_flashdata(
				'error_msg',
				'Data gagal diverifikasi atau sudah diverifikasi sebelumnya.'
			);
		}

		redirect('kebersihanruang');
	}

	public function verifikasi_massal()
	{
		$tipe_user = (int) $this->session->userdata('tipe_user');

		if ($this->input->method(TRUE) !== 'POST') {
			return $this->output
				->set_status_header(405)
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Metode request tidak diizinkan.'
				]));
		}

		$tanggal = trim($this->input->post('tanggal', TRUE) ?? '');
		$jenis   = trim($this->input->post('jenis_verifikasi', TRUE) ?? '');

		// Hak akses
		$akses_spv      = [0, 1, 2, 9];
		$akses_produksi = [0, 1, 3, 9];

		if (
			!in_array($jenis, ['spv', 'produksi'], true) ||
			($jenis === 'spv' && !in_array($tipe_user, $akses_spv, true)) ||
			($jenis === 'produksi' && !in_array($tipe_user, $akses_produksi, true))
		) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode([
					'success' => false,
					'message' => 'Anda tidak memiliki akses untuk melakukan verifikasi ini.'
				]));
		}

		// Validasi tanggal
		$tanggal_obj = DateTime::createFromFormat('Y-m-d', $tanggal);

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

		$updated = $this->kebersihanruang_model
			->verifikasi_massal($tanggal, $jenis);

		if ($updated === false) {

			$response = [
				'success' => false,
				'message' => 'Verifikasi massal Kebersihan Ruang gagal diproses.'
			];
		} elseif ($updated > 0) {

			$nama_jenis = $jenis === 'spv' ? 'SPV' : 'Produksi';

			$response = [
				'success' => true,
				'updated' => $updated,
				'message' => 'Verifikasi massal ' . $nama_jenis . ' Kebersihan Ruang berhasil.'
			];
		} else {

			$response = [
				'success' => false,
				'updated' => 0,
				'message' => 'Tidak ada data Kebersihan Ruang yang memenuhi syarat verifikasi pada tanggal tersebut.'
			];
		}

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}

	public function audit()
	{
		$data = array(
			'kebersihanruang' =>
			$this->kebersihanruang_model->get_audit_by_plant()
		);

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang-audit',
			$data
		);
	}

	public function edit_audit($uuid)
	{
		$rules = $this->kebersihanruang_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->kebersihanruang_model->update_audit($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit Kebersihan Ruang Produksi berhasil diupdate'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Data Audit Kebersihan Ruang Produksi gagal diupdate'
				);
			}

			redirect('kebersihanruang/audit');
		}

		$kebersihanruang =
			$this->kebersihanruang_model->get_audit_by_uuid($uuid);

		if (!$kebersihanruang) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit tidak ditemukan.'
			);

			redirect('kebersihanruang/audit');
		}

		$data = [
			'kebersihanruang' => $kebersihanruang
		];

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang-edit-audit',
			$data
		);
	}


	public function detail_audit($uuid)
	{
		$kebersihanruang =
			$this->kebersihanruang_model->get_audit_by_uuid($uuid);

		if (!$kebersihanruang) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit tidak ditemukan.'
			);

			redirect('kebersihanruang/audit');
		}

		$data = [
			'kebersihanruang' => $kebersihanruang
		];

		$this->active_nav = 'kebersihanruang';

		$this->render(
			'form/kebersihanruang/kebersihanruang-detail-audit',
			$data
		);
	}

	public function cetak()
	{
		$tanggal = $this->input->post('tanggal');
		$shift   = $this->input->post('shift');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$kebersihanruang_data = $this->kebersihanruang_model->get_by_date($tanggal, $plant, $shift);
		$kebersihanruang_data_verif = $this->kebersihanruang_model->get_last_verif_by_date($tanggal, $plant, $shift);

		if (!$kebersihanruang_data || !$kebersihanruang_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['kebersihanruang'] = $kebersihanruang_data_verif;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 14, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 12);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 38);
		} else {
			$pdf->Write(7, "Logo tidak ditemukan\n");
		}

		$pdf->Write(7, "\n");
		$pdf->MultiCell(0, 5, 'KEBERSIHAN RUANG PRODUKSI', 0, 'C');
		$pdf->Ln(5);

		$tanggal = $data['kebersihanruang']->date;
		$dt = new DateTime($tanggal);

		$hari = [
			'Sunday'    => 'Minggu',
			'Monday'    => 'Senin',
			'Tuesday'   => 'Selasa',
			'Wednesday' => 'Rabu',
			'Thursday'  => 'Kamis',
			'Friday'    => 'Jumat',
			'Saturday'  => 'Sabtu',
		];

		$bulan = [
			1 => 'Januari',
			'Februari',
			'Maret',
			'April',
			'Mei',
			'Juni',
			'Juli',
			'Agustus',
			'September',
			'Oktober',
			'November',
			'Desember'
		];

		$nama_hari  = $hari[$dt->format('l')];
		$nama_bulan = $bulan[(int)$dt->format('m')];

		$formatted_date  = $nama_hari . ', ' . $dt->format('d') . ' ' . $nama_bulan . ' ' . $dt->format('Y');
		$formatted_date2 = $dt->format('d') . ' ' . $nama_bulan . ' ' . $dt->format('Y');

		$pdf->SetFont('times', '', 9);
		$pdf->SetX(10);
		$pdf->Write(0, 'Hari / Tanggal : ' . $formatted_date);
		$pdf->SetX($pdf->GetX() + 20);
		$pdf->Write(0, 'Shift: ' . $data['kebersihanruang']->shift);
		$pdf->Ln(5);

		$pdf->SetFont('times', '', 10);

		$pdf->Cell(55, 10, 'Lokasi', 1, 0, 'C');
		$pdf->Cell(30, 5, 'Kondisi', 1, 0, 'C');
		$pdf->Cell(55, 10, 'Problem', 1, 0, 'C');
		$pdf->Cell(55, 10, 'Tindakan Koreksi', 1, 0, 'C');
		$pdf->Cell(10, 5, '', 0, 1, 'C');
		// $pdf->Cell(30, 5, 'Paraf', 1, 1, 'C');

		$pdf->Cell(55, 10, '', 0, 0, 'L');
		$pdf->Cell(15, 5, 'Bersih', 1, 0, 'C');
		$pdf->Cell(15, 5, 'Kotor', 1, 0, 'C');
		$pdf->Cell(90, 5, '', 0, 1, 'C');
		// $pdf->Cell(15, 5, 'QC', 1, 0, 'C');
		// $pdf->Cell(15, 5, 'Prod', 1, 1, 'C');

		$no = 1;
		foreach ($kebersihanruang_data as $kebersihanruang) {
			$pdf->SetFont('times', '', 9);
			$pdf->Cell(5, 5, $no, 1, 0, 'L');
			$pdf->Cell(190, 5, $kebersihanruang->lokasi, 1, 1, 'L');

			$detail = json_decode($kebersihanruang->detail);

			if ($detail && is_array($detail)) {
				foreach ($detail as $detail) {
					$bagian = isset($detail->bagian) ? $detail->bagian : '-';
					$kondisi_raw = isset($detail->kondisi) ? strtolower(trim($detail->kondisi)) : '';
					$kondisi1 = '-';
					$kondisi2 = '-';

					if ($kondisi_raw === 'bersih' || $kondisi_raw === '0') {
						$kondisi1 = '✔';
					} elseif (in_array($kondisi_raw, ['1', '2', '3', '4', '5', '6'])) {
						$kondisi2 = $kondisi_raw;
					}
					$problem = isset($detail->problem) ? $detail->problem : '-';
					$tindakan = isset($detail->tindakan) ? $detail->tindakan : '-';

					$pdf->SetFont('times', '', 8);
					$pdf->Cell(55, 4, "$bagian", 1, 0, 'L');
					$pdf->SetFont('dejavusans', '', 8);
					$pdf->Cell(15, 4, "$kondisi1", 1, 0, 'C');
					$pdf->SetFont('times', '', 8);
					$pdf->Cell(15, 4, "$kondisi2", 1, 0, 'C');
					$pdf->Cell(55, 4, "$problem", 1, 0, 'L');
					$pdf->Cell(55, 4, "$tindakan", 1, 1, 'L');
					// $pdf->Cell(15, 4, $kebersihanruang->username, 1, 0, 'C');
					// $pdf->Cell(15, 4, $kebersihanruang->nama_produksi, 1, 1, 'C');
				}
			}

			$no++;
		}

		$pdf->SetFont('times', 'I', 7);
		$pdf->Cell(190, 5, 'QB 01/00', 0, 1, 'R');

		$nama_spv = $data['kebersihanruang']->nama_spv;
		$tanggal_update = $data['kebersihanruang']->tgl_update_spv;
		$update = new DateTime($tanggal_update);
		$update_tanggal = $update->format('d-m-Y | H:i');

		$status_verifikasi = true;

		foreach ($kebersihanruang_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$y_last = $pdf->GetY();
		$y_last += 5;

		$pdf->SetFont('times', '', 7);
		$pdf->SetY($pdf->GetY() + 3);
		$pdf->SetFont('dejavusans', '', 5);
		$kiri = "1 Berdebu\n2 Basah, ada genangan air\n3 Sisa produksi (remah-remah roti, tepung, sisa adonan)\n4 Noda (karat, cat, tinta)\n5 Pertumbuhan mikroorganisme (jamur, bau busuk, biofilm)\n6 Kontak / kontaminasi material non halal\n7 Higiene karyawan tidak sesuai GMP";
		$kanan = "✓ : Ok, sesuai SSOP, bersih, bebas najis / material non halal\n✗ : Tidak Ok, tidak sesuai SSOP\n-  : Tidak ada atau tidak digunakan";
		$posY = $pdf->GetY();
		$pdf->SetXY(10, $posY);
		$pdf->MultiCell(90, 4, $kiri, 0, 'L');
		$pdf->SetXY(105, $posY);
		$pdf->MultiCell(90, 4, $kanan, 0, 'L');

		$this->load->model('pegawai_model');
		$data['kebersihanruang']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['kebersihanruang']->username);
		$data['kebersihanruang']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['kebersihanruang']->nama_spv);
		//$data['kebersihanruang']->nama_lengkap_produksi = $data['kebersihanruang']->nama_produksi;

		$y_after_keterangan = $pdf->GetY() + 7;
		$status_verifikasi = true;
		foreach ($kebersihanruang_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		$y_ttd   = $pdf->GetY() + 10;
		$qr_size = 15;

		$qc_usernames  = [];
		$qc_created_at = null;

		foreach ($kebersihanruang_data as $item) {
			if (!empty($item->username)) {
				$qc_usernames[] = $item->username;
			}

			if (!$qc_created_at && !empty($item->created_at)) {
				$qc_created_at = $item->created_at;
			}
		}

		$qc_usernames = array_unique($qc_usernames);

		$qc_nama_lengkap = [];
		foreach ($qc_usernames as $username) {
			$nama = $this->pegawai_model->get_nama_lengkap($username);
			if (!empty($nama)) {
				$qc_nama_lengkap[] = $nama;
			}
		}

		$qc_nama_text = !empty($qc_nama_lengkap)
			? implode(', ', array_unique($qc_nama_lengkap))
			: '-';

		$qc_tanggal = $qc_created_at
			? (new DateTime($qc_created_at))->format('d-m-Y | H:i')
			: '-';

		$qr_qc_text = "Dibuat secara digital oleh,\n"
			. $qc_nama_text . "\n"
			. "QC Inspector\n"
			. $qc_tanggal;

		// QR Produksi tanpa nama
		$qr_produksi_text = null;

		if (
			(string) $data['kebersihanruang']->status_produksi === '1' &&
			!empty($data['kebersihanruang']->tgl_update_produksi)
		) {
			$prod_tanggal = (new DateTime(
				$data['kebersihanruang']->tgl_update_produksi
			))->format('d-m-Y | H:i');

			$qr_produksi_text = "Diketahui secara digital oleh,\n"
				. "Foreman/Forelady Produksi\n"
				. $prod_tanggal;
		}

		$spv_tanggal = !empty($data['kebersihanruang']->tgl_update_spv)
			? (new DateTime($data['kebersihanruang']->tgl_update_spv))->format('d-m-Y | H:i')
			: '-';

		$qr_spv_text = "Disetujui secara digital oleh,\n"
			. $data['kebersihanruang']->nama_lengkap_spv . "\n"
			. "Supervisor QC Bread Crumb\n"
			. $spv_tanggal;

		if ($status_verifikasi) {
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(20, $y_ttd);
			$pdf->Cell(45, 5, 'Dibuat Oleh,', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd);
			$pdf->Cell(45, 5, 'Disetujui Oleh,', 0, 1, 'C');
			$pdf->write2DBarcode($qr_qc_text, 'QRCODE,L', 35, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			if ($qr_produksi_text) {
				$pdf->write2DBarcode($qr_produksi_text, 'QRCODE,L', 100, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			}
			$pdf->write2DBarcode($qr_spv_text, 'QRCODE,L', 165, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			$pdf->SetXY(20, $y_ttd + 20);
			$pdf->Cell(45, 5, 'QC Inspector', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Supervisor QC', 0, 1, 'C');
		} else {
			$pdf->SetFont('times', '', 8);
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetXY(80, $y_ttd);
			$pdf->Cell(80, 6, 'Data Belum Diverifikasi', 0, 1, 'C');
			$pdf->SetTextColor(0, 0, 0);
		}

		$pdf->setPrintFooter(false);
		$filename = "Kebersihan Ruang_{$formatted_date2}.pdf";
		$pdf->Output($filename, 'I');
	}

	public function export_excel()
	{
		$tanggal = $this->input->post('tanggal');
		$shift   = $this->input->post('shift');

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$data = $this->kebersihanruang_model->get_by_date($tanggal, $plant, $shift);
		usort($data, function ($a, $b) {

			$areaA = (int) preg_replace('/[^0-9]/', '', $a->lokasi);
			$areaB = (int) preg_replace('/[^0-9]/', '', $b->lokasi);

			return $areaA <=> $areaB;
		});
		$verif = $this->kebersihanruang_model->get_last_verif_by_date($tanggal, $plant, $shift);

		if (!$data || !$verif) {
			show_error('Data tidak ditemukan', 404);
		}

		// 🔥 LOAD TEMPLATE
		$templatePath = FCPATH . 'assets/template/kebersihan_ruang1.xlsx';

		if (!file_exists($templatePath)) {
			show_error('Template tidak ditemukan', 500);
		}

		$spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath);
		$sheet = $spreadsheet->getActiveSheet();

		// 🔥 FORMAT TANGGAL
		$dt = new DateTime($verif->date);

		$hari = [
			'Sunday' => 'Minggu',
			'Monday' => 'Senin',
			'Tuesday' => 'Selasa',
			'Wednesday' => 'Rabu',
			'Thursday' => 'Kamis',
			'Friday' => 'Jumat',
			'Saturday' => 'Sabtu'
		];

		$bulan = [
			1 => 'Januari',
			'Februari',
			'Maret',
			'April',
			'Mei',
			'Juni',
			'Juli',
			'Agustus',
			'September',
			'Oktober',
			'November',
			'Desember'
		];

		$formatted_date = $hari[$dt->format('l')] . ', ' .
			$dt->format('d') . ' ' . $bulan[(int)$dt->format('m')] . ' ' . $dt->format('Y');

		// 🔥 HEADER (SESUAI TEMPLATE GAMBAR)
		$sheet->setCellValue('C9', $formatted_date);           // Hari, tanggal
		$sheet->setCellValue('F9', $dt->format('d-m-Y'));      // Tanggal angka
		$sheet->setCellValue('F10', 'Waktu ' . $verif->shift); // Waktu

		// 🔥 MULAI DATA (SESUAI TEMPLATE)
		$row = 13;
		$foto1 = null;
		$foto2 = null;


		foreach ($data as $d1) {

			if (!$foto1 && !empty($d1->foto1)) {
				$foto1 = $d1->foto1;
			}

			if (!$foto2 && !empty($d1->foto2)) {
				$foto2 = $d1->foto2;
			}

			// LOKASI
			$sheet->setCellValue("B{$row}", $d1->lokasi);
			$row++;

			$detail = json_decode($d1->detail);

			if ($detail && is_array($detail)) {
				foreach ($detail as $d) {

					$bersih = '';
					$kotor  = '';
					$tidak  = '';

					$v_bersih = '';
					$v_kotor  = '';

					$kondisi = strtolower(trim($d->kondisi ?? ''));
					$verifikasi = strtolower(trim($d->verifikasi ?? ''));

					// 🔥 KONDISI (V / X)
					if ($kondisi === 'bersih' || $kondisi === '0') {
						$bersih = 'V';
					} elseif (in_array($kondisi, ['1', '2', '3', '4', '5', '6'])) {
						$kotor = 'X';
					}

					// 🔥 (OPSIONAL) TIDAK CLEANING
					// kalau ada field khusus, bisa dipakai
					// if ($kondisi === 'tidak') {
					//     $tidak = 'X';
					// }

					// 🔥 VERIFIKASI ULANG
					if ($verifikasi === 'bersih') {
						$v_bersih = 'V';
					} elseif ($verifikasi === 'kotor') {
						$v_kotor = 'X';
					}

					// 🔥 SET KE EXCEL (SESUAI KOLOM TEMPLATE)
					$sheet->setCellValue("B{$row}", $d->bagian ?? '');
					$sheet->setCellValue("C{$row}", $bersih);
					$sheet->setCellValue("D{$row}", $kotor);
					$sheet->setCellValue("E{$row}", $tidak); // tidak cleaning (kalau dipakai)
					$sheet->setCellValue("F{$row}", $d->problem ?? '');
					$sheet->setCellValue("G{$row}", $d->tindakan ?? '');
					$sheet->setCellValue("H{$row}", $v_bersih);
					$sheet->setCellValue("I{$row}", $v_kotor);

					$row++;
				}
				// 🔥 BAGIAN BAWAH (TTD & TANGGAL)
				$this->load->model('pegawai_model');

				// format tanggal bawah
				$formatted_tanggal_bawah =
					$dt->format('d') . ' ' .
					$bulan[(int)$dt->format('m')] . ' ' .
					$dt->format('Y');

				// isi ke template
				$sheet->setCellValue('C261', $formatted_tanggal_bawah);
				$sheet->setCellValue(
					'C267',
					$this->pegawai_model->get_nama_lengkap($verif->username)
				);
				$sheet->setCellValue(
					'I267',
					$this->pegawai_model->get_nama_lengkap($verif->nama_spv)
				);
			}
		}
		// path folder foto
		$pathFoto = FCPATH . 'bc/uploads/kebersihan/';

		// FOTO 1
		if (!empty($foto1) && file_exists($pathFoto . $foto1)) {

			$drawing = new Drawing();
			$drawing->setName('Foto1');
			$drawing->setPath($pathFoto . $foto1);

			$drawing->setCoordinates('D276');
			$drawing->setResizeProportional(true);
			$drawing->setWidth(150);

			$drawing->setWorksheet($sheet);
		}

		// FOTO 2 (SEBELAHNYA)
		if (!empty($foto2) && file_exists($pathFoto . $foto2)) {

			$drawing2 = new Drawing();
			$drawing2->setName('Foto2');
			$drawing2->setPath($pathFoto . $foto2);

			$drawing2->setCoordinates('H276'); // 🔥 ini kuncinya
			$drawing2->setResizeProportional(true);
			$drawing2->setWidth(150);

			$drawing2->setWorksheet($sheet);
		}

		// 🔥 OUTPUT
		$filename = "Kebersihan_Ruang_" . $dt->format('d_m_Y') . ".xlsx";

		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header("Content-Disposition: attachment; filename=\"$filename\"");
		header('Cache-Control: max-age=0');

		$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
		$writer->save('php://output');
		exit;
	}

	public function cetak_audit()
	{
		$tanggal = $this->input->post('tanggal');
		$shift   = $this->input->post('shift');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$kebersihanruang_data = $this->kebersihanruang_model->get_audit_by_date($tanggal, $plant, $shift);
		$kebersihanruang_data_verif = $this->kebersihanruang_model->get_last_verif_by_date($tanggal, $plant, $shift);

		if (!$kebersihanruang_data || !$kebersihanruang_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['kebersihanruang'] = $kebersihanruang_data_verif;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 14, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 12);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 38);
		} else {
			$pdf->Write(7, "Logo tidak ditemukan\n");
		}

		$pdf->Write(7, "\n");
		$pdf->MultiCell(0, 5, 'KEBERSIHAN RUANG PRODUKSI', 0, 'C');
		$pdf->Ln(5);

		$tanggal = $data['kebersihanruang']->date;
		$dt = new DateTime($tanggal);

		$hari = [
			'Sunday'    => 'Minggu',
			'Monday'    => 'Senin',
			'Tuesday'   => 'Selasa',
			'Wednesday' => 'Rabu',
			'Thursday'  => 'Kamis',
			'Friday'    => 'Jumat',
			'Saturday'  => 'Sabtu',
		];

		$bulan = [
			1 => 'Januari',
			'Februari',
			'Maret',
			'April',
			'Mei',
			'Juni',
			'Juli',
			'Agustus',
			'September',
			'Oktober',
			'November',
			'Desember'
		];

		$nama_hari  = $hari[$dt->format('l')];
		$nama_bulan = $bulan[(int)$dt->format('m')];

		$formatted_date  = $nama_hari . ', ' . $dt->format('d') . ' ' . $nama_bulan . ' ' . $dt->format('Y');
		$formatted_date2 = $dt->format('d') . ' ' . $nama_bulan . ' ' . $dt->format('Y');

		$pdf->SetFont('times', '', 9);
		$pdf->SetX(10);
		$pdf->Write(0, 'Hari / Tanggal : ' . $formatted_date);
		$pdf->SetX($pdf->GetX() + 20);
		$pdf->Write(0, 'Shift: ' . $data['kebersihanruang']->shift);
		$pdf->Ln(5);

		$pdf->SetFont('times', '', 10);

		$pdf->Cell(55, 10, 'Lokasi', 1, 0, 'C');
		$pdf->Cell(30, 5, 'Kondisi', 1, 0, 'C');
		$pdf->Cell(55, 10, 'Problem', 1, 0, 'C');
		$pdf->Cell(55, 10, 'Tindakan Koreksi', 1, 0, 'C');
		$pdf->Cell(10, 5, '', 0, 1, 'C');
		// $pdf->Cell(30, 5, 'Paraf', 1, 1, 'C');

		$pdf->Cell(55, 10, '', 0, 0, 'L');
		$pdf->Cell(15, 5, 'Bersih', 1, 0, 'C');
		$pdf->Cell(15, 5, 'Kotor', 1, 0, 'C');
		$pdf->Cell(90, 5, '', 0, 1, 'C');
		// $pdf->Cell(15, 5, 'QC', 1, 0, 'C');
		// $pdf->Cell(15, 5, 'Prod', 1, 1, 'C');

		$no = 1;
		foreach ($kebersihanruang_data as $kebersihanruang) {
			$pdf->SetFont('times', '', 9);
			$pdf->Cell(5, 5, $no, 1, 0, 'L');
			$pdf->Cell(190, 5, $kebersihanruang->lokasi, 1, 1, 'L');

			$detail = json_decode($kebersihanruang->detail);

			if ($detail && is_array($detail)) {
				foreach ($detail as $detail) {
					$bagian = isset($detail->bagian) ? $detail->bagian : '-';
					$kondisi_raw = isset($detail->kondisi) ? strtolower(trim($detail->kondisi)) : '';
					$kondisi1 = '-';
					$kondisi2 = '-';

					if ($kondisi_raw === 'bersih' || $kondisi_raw === '0') {
						$kondisi1 = '✔';
					} elseif (in_array($kondisi_raw, ['1', '2', '3', '4', '5', '6'])) {
						$kondisi2 = $kondisi_raw;
					}
					$problem = isset($detail->problem) ? $detail->problem : '-';
					$tindakan = isset($detail->tindakan) ? $detail->tindakan : '-';

					$pdf->SetFont('times', '', 8);
					$pdf->Cell(55, 4, "$bagian", 1, 0, 'L');
					$pdf->SetFont('dejavusans', '', 8);
					$pdf->Cell(15, 4, "$kondisi1", 1, 0, 'C');
					$pdf->SetFont('times', '', 8);
					$pdf->Cell(15, 4, "$kondisi2", 1, 0, 'C');
					$pdf->Cell(55, 4, "$problem", 1, 0, 'L');
					$pdf->Cell(55, 4, "$tindakan", 1, 1, 'L');
					// $pdf->Cell(15, 4, $kebersihanruang->username, 1, 0, 'C');
					// $pdf->Cell(15, 4, $kebersihanruang->nama_produksi, 1, 1, 'C');
				}
			}

			$no++;
		}

		$pdf->SetFont('times', 'I', 7);
		$pdf->Cell(190, 5, 'QB 01/00', 0, 1, 'R');

		$nama_spv = $data['kebersihanruang']->nama_spv;
		$tanggal_update = $data['kebersihanruang']->tgl_update_spv;
		$update = new DateTime($tanggal_update);
		$update_tanggal = $update->format('d-m-Y | H:i');

		$status_verifikasi = true;

		foreach ($kebersihanruang_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$y_last = $pdf->GetY();
		$y_last += 5;

		$pdf->SetFont('times', '', 7);
		$pdf->SetY($pdf->GetY() + 3);
		$pdf->SetFont('dejavusans', '', 5);
		$kiri = "1 Berdebu\n2 Basah, ada genangan air\n3 Sisa produksi (remah-remah roti, tepung, sisa adonan)\n4 Noda (karat, cat, tinta)\n5 Pertumbuhan mikroorganisme (jamur, bau busuk, biofilm)\n6 Kontak / kontaminasi material non halal\n7 Higiene karyawan tidak sesuai GMP";
		$kanan = "✓ : Ok, sesuai SSOP, bersih, bebas najis / material non halal\n✗ : Tidak Ok, tidak sesuai SSOP\n-  : Tidak ada atau tidak digunakan";
		$posY = $pdf->GetY();
		$pdf->SetXY(10, $posY);
		$pdf->MultiCell(90, 4, $kiri, 0, 'L');
		$pdf->SetXY(105, $posY);
		$pdf->MultiCell(90, 4, $kanan, 0, 'L');

		$this->load->model('pegawai_model');
		$data['kebersihanruang']->nama_lengkap_qc = $this->pegawai_model->get_nama_lengkap($data['kebersihanruang']->username);
		$data['kebersihanruang']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['kebersihanruang']->nama_spv);
		$data['kebersihanruang']->nama_lengkap_produksi = $data['kebersihanruang']->nama_produksi;

		$y_after_keterangan = $pdf->GetY() + 7;
		$status_verifikasi = true;
		foreach ($kebersihanruang_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		$y_ttd   = $pdf->GetY() + 10;
		$qr_size = 15;

		$qc_usernames  = [];
		$qc_created_at = null;

		foreach ($kebersihanruang_data as $item) {
			if (!empty($item->username)) {
				$qc_usernames[] = $item->username;
			}

			if (!$qc_created_at && !empty($item->created_at)) {
				$qc_created_at = $item->created_at;
			}
		}

		$qc_usernames = array_unique($qc_usernames);

		$qc_nama_lengkap = [];
		foreach ($qc_usernames as $username) {
			$nama = $this->pegawai_model->get_nama_lengkap($username);
			if (!empty($nama)) {
				$qc_nama_lengkap[] = $nama;
			}
		}

		$qc_nama_text = !empty($qc_nama_lengkap)
			? implode(', ', array_unique($qc_nama_lengkap))
			: '-';

		$qc_tanggal = $qc_created_at
			? (new DateTime($qc_created_at))->format('d-m-Y | H:i')
			: '-';

		$qr_qc_text = "Dibuat secara digital oleh,\n"
			. $qc_nama_text . "\n"
			. "QC Inspector\n"
			. $qc_tanggal;

		$qr_produksi_text = null;

		if (!empty($data['kebersihanruang']->nama_lengkap_produksi) && !empty($data['kebersihanruang']->tgl_update_produksi)) {
			$prod_tanggal = (new DateTime($data['kebersihanruang']->tgl_update_produksi ?? $data['kebersihanruang']->tgl_update_produksi))
				->format('d-m-Y | H:i');

			$qr_produksi_text = "Diketahui secara digital oleh,\n"
				. $data['kebersihanruang']->nama_lengkap_produksi . "\n"
				. "Foreman/Forelady Produksi\n"
				. $prod_tanggal;
		}

		$spv_tanggal = !empty($data['kebersihanruang']->tgl_update_spv)
			? (new DateTime($data['kebersihanruang']->tgl_update_spv))->format('d-m-Y | H:i')
			: '-';

		$qr_spv_text = "Disetujui secara digital oleh,\n"
			. $data['kebersihanruang']->nama_lengkap_spv . "\n"
			. "Supervisor QC Bread Crumb\n"
			. $spv_tanggal;

		if ($status_verifikasi) {
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(20, $y_ttd);
			$pdf->Cell(45, 5, 'Dibuat Oleh,', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd);
			$pdf->Cell(45, 5, 'Disetujui Oleh,', 0, 1, 'C');
			$pdf->write2DBarcode($qr_qc_text, 'QRCODE,L', 35, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			if ($qr_produksi_text) {
				$pdf->write2DBarcode($qr_produksi_text, 'QRCODE,L', 100, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			}
			$pdf->write2DBarcode($qr_spv_text, 'QRCODE,L', 165, $y_ttd + 5, $qr_size, $qr_size, null, 'N');
			$pdf->SetXY(20, $y_ttd + 20);
			$pdf->Cell(45, 5, 'QC Inspector', 0, 0, 'C');
			$pdf->SetXY(85, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			$pdf->SetXY(150, $y_ttd + 20);
			$pdf->Cell(45, 5, 'Supervisor QC', 0, 1, 'C');
		} else {
			$pdf->SetFont('times', '', 8);
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetXY(80, $y_ttd);
			$pdf->Cell(80, 6, 'Data Belum Diverifikasi', 0, 1, 'C');
			$pdf->SetTextColor(0, 0, 0);
		}

		$pdf->setPrintFooter(false);
		$filename = "Kebersihan Ruang_{$formatted_date2}.pdf";
		$pdf->Output($filename, 'I');
	}
}
