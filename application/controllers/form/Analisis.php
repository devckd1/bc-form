<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Dompdf\Dompdf;

setlocale(LC_TIME, 'id_ID.UTF-8');

class Analisis extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();

		$this->load->library('form_validation');
		$this->load->library('session');
		$this->load->model('auth_model');
		$this->load->model('analisis_model');
		if (!$this->auth_model->current_user()) {
			redirect('login');
		}
	}

	public function index()
	{
		$this->load->library('pagination');

		$filter_tanggal = $this->input->get('tanggal', true);

		$config['base_url'] = base_url('analisis/index');
		$config['total_rows'] = $this->analisis_model
			->count_analisis_by_plant($filter_tanggal);
		$config['per_page'] = 10;
		$config['uri_segment'] = 3;
		$config['use_page_numbers'] = false;
		$config['reuse_query_string'] = true;

		$config['full_tag_open'] = '<ul class="pagination justify-content-center">';
		$config['full_tag_close'] = '</ul>';
		$config['first_link'] = 'First';
		$config['last_link'] = 'Last';
		$config['first_tag_open'] = '<li class="page-item">';
		$config['first_tag_close'] = '</li>';
		$config['last_tag_open'] = '<li class="page-item">';
		$config['last_tag_close'] = '</li>';
		$config['next_link'] = '&raquo;';
		$config['next_tag_open'] = '<li class="page-item">';
		$config['next_tag_close'] = '</li>';
		$config['prev_link'] = '&laquo;';
		$config['prev_tag_open'] = '<li class="page-item">';
		$config['prev_tag_close'] = '</li>';
		$config['cur_tag_open'] = '<li class="page-item active"><a class="page-link" href="#">';
		$config['cur_tag_close'] = '</a></li>';
		$config['num_tag_open'] = '<li class="page-item">';
		$config['num_tag_close'] = '</li>';
		$config['attributes'] = ['class' => 'page-link'];

		$per_page = (int) $config['per_page'];
		$total_rows = (int) $config['total_rows'];
		$page = max(1, (int) $this->input->get('page'));
		$total_pages = max(1, (int) ceil($total_rows / $per_page));
		$page = min($page, $total_pages);
		$start = ($page - 1) * $per_page;

		$start = ($page - 1) * $per_page;

		$data = [
			'analisis' => $this->analisis_model->get_data_by_plant_pagination(
				$config['per_page'],
				$start,
				$filter_tanggal
			),
			'current_page' => $page,
			'per_page' => $per_page,
			'total_rows' => $total_rows,
			'total_pages' => $total_pages,
			'start' => $start,
			'filter_tanggal' => $filter_tanggal
		];

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis', $data);
	}

	public function detail($uuid)
	{
		$analisis = $this->analisis_model->get_by_uuid($uuid);

		if (!$analisis) {
			show_404();
			return;
		}

		$is_popup = $this->input->get('popup') == '1';

		$data = [
			'analisis' => $analisis,
			'is_popup' => $is_popup
		];

		$this->active_nav = 'analisis';

		if ($is_popup) {
			$this->load->view('form/analisis/analisis-detail', $data);
		} else {
			$this->render('form/analisis/analisis-detail', $data);
		}
	}

	public function tambah()
	{

		$rules = $this->analisis_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$insert = $this->analisis_model->insert();
			if ($insert) {
				$this->session->set_flashdata('success_msg', 'Data Laporan analisis Finish Good berhasil di simpan');
				redirect('analisis');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Laporan analisis Finish Good gagal di simpan');
				redirect('analisis');
			}
		}

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis-tambah');
	}


	public function edit($uuid)
	{
		$rules = $this->analisis_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$update = $this->analisis_model->update($uuid);

			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Permohonan Analisis Sampel Laboratorium berhasil diupdate.');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Permohonan Analisis Sampel Laboratorium gagal diupdate.');
			}

			redirect('analisis');
		}

		$data = [
			'analisis' => $this->analisis_model->get_by_uuid($uuid),
			'bagian_list' => $this->analisis_model->get_bagian_by_uuid($uuid)
		];

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis-edit', $data);
	}

	public function delete($uuid)
	{
		if (!$uuid) {
			$this->session->set_flashdata('error_msg', 'ID tidak ditemukan.');
			redirect('analisis');
		}

		$deleted = $this->analisis_model->delete_by_uuid($uuid);

		if ($deleted) {
			$this->session->set_flashdata('success_msg', 'Data berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error_msg', 'Gagal menghapus data.');
		}

		redirect('analisis');
	}

	public function analis($uuid)
	{
		// Validasi hanya untuk field lain, misal catatan saja
		$this->form_validation->set_rules('catatan', 'Catatan', 'trim');

		if ($this->form_validation->run() == TRUE) {
			$update = $this->analisis_model->analysis($uuid);

			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data berhasil diupdate');
				redirect('analisis');
			} else {
				$this->session->set_flashdata('error_msg', 'Data gagal diupdate');
				redirect('analisis');
			}
		}

		$data = [
			'analisis' => $this->analisis_model->get_by_uuid($uuid),
			'larutan' => $this->analisis_model->get_by_uuid($uuid)
		];

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis-analis', $data);
	}

	public function check_analisis($analisis)
	{
		if (!is_array($analisis)) {
			$this->form_validation->set_message('check_analisis', 'Pilih minimal satu analisis atau isi bagian lainnya.');
			return false;
		}

		foreach ($analisis as $value) {
			if (trim($value) !== '') {
				return true;
			}
		}

		$this->form_validation->set_message('check_analisis', 'Pilih minimal satu analisis atau isi bagian lainnya.');
		return false;
	}

	public function ajax_detail($uuid)
	{
		$data['analisis'] = $this->analisis_model->get_by_uuid($uuid);

		if (!$data['analisis']) {
			show_404();
		}

		$data['mode'] = 'qc';

		$this->load->view('form/analisis/ajax-detail', $data);
	}

	public function verifikasi()
	{
		$data = array(
			'analisis' => $this->analisis_model->get_data_by_plant()
		);

		$this->active_nav = 'verifikasi';
		$this->render('form/analisis/analisis', $data);
	}

	public function verifikasi_produksi($uuid)
	{
		if ((int) $this->session->userdata('tipe_user') !== 3) {
			show_error('Anda tidak memiliki akses untuk melakukan approve produksi.', 403);
			return;
		}

		$update = $this->analisis_model->verifikasi_produksi($uuid);

		if ($update) {
			$this->session->set_flashdata(
				'success_msg',
				'Data Permohonan Analisis Sampel Laboratorium berhasil di-approve oleh Produksi.'
			);
		} else {
			$this->session->set_flashdata(
				'error_msg',
				'Data Permohonan Analisis Sampel Laboratorium gagal di-approve atau sudah diproses.'
			);
		}

		redirect('analisis');
	}

	public function verifikasi_massal($tanggal, $jenis = 'spv')
	{
		$plant     = $this->session->userdata('plant');
		$type_user = (int) $this->session->userdata('tipe_user');
		$nama_spv  = $this->session->userdata('username');

		if (!in_array($jenis, ['spv', 'produksi'], true)) {
			return false;
		}

		$this->db->trans_begin();

		// Filter dasar
		$this->db->where('is_audit', 0);
		$this->db->where('DATE(date)', $tanggal);

		// Role 1 dan 9 dapat memproses lintas plant
		if (!in_array($type_user, [1, 9], true)) {
			$this->db->where('plant', $plant);
		}

		if ($jenis === 'produksi') {

			// Produksi: Created menjadi Verified
			$this->db->where('status_produksi', '0');

			$this->db->update('analisis_lab', [
				'status_produksi' => '1'
			]);
		} else {

			// LAB harus Accepted
			$this->db->where('status_lab', '1');

			// SPV hanya memproses Created atau Revision
			$this->db->where_in('status_spv', ['0', '2']);

			$this->db->update('analisis_lab', [
				'nama_spv'       => $nama_spv,
				'status_spv'     => '1',
				'tgl_update_spv' => date('Y-m-d H:i:s')
			]);
		}

		$jumlah = $this->db->affected_rows();

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
			return false;
		}

		$this->db->trans_commit();

		return $jumlah;
	}

	public function status($uuid)
	{
		$rules = $this->analisis_model->rules_verifikasi();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->analisis_model->verifikasi_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data Permohonan Analisis Sampel Laboratorium berhasil di Update');
				redirect('analisis/verifikasi');
			} else {
				$this->session->set_flashdata('error_msg', 'Data Permohonan Analisis Sampel Laboratorium gagal di Update');
				redirect('analisis/verifikasi');
			}
		}

		$data = array(
			'analisis' => $this->analisis_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis-status', $data);
	}

	public function audit()
	{
		$data = array(
			'data' => $this->analisis_model->get_audit_by_plant()
		);

		$this->active_nav = 'analisis';

		$this->render(
			'form/analisis/analisis-audit',
			$data
		);
	}

	public function edit_audit($uuid)
	{
		$analisis = $this->analisis_model->get_audit_by_uuid($uuid);

		if (!$analisis) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Analisis Laboratorium tidak ditemukan.'
			);
			redirect('analisis/audit');
			return;
		}

		$rules = $this->analisis_model->rules();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {
			$update = $this->analisis_model->update_audit($uuid);

			if ($update) {
				$this->session->set_flashdata(
					'success_msg',
					'Data Audit Analisis Laboratorium berhasil diupdate.'
				);
			} else {
				$this->session->set_flashdata(
					'error_msg',
					'Data Audit Analisis Laboratorium gagal diupdate.'
				);
			}

			redirect('analisis/audit');
			return;
		}

		$data = [
			'analisis' => $analisis,
			'bagian_list' => $this->analisis_model->get_bagian_by_uuid($uuid),
			'mode' => 'audit'
		];

		$this->active_nav = 'analisis';

		$this->render('form/analisis/analisis-edit', $data);
	}

	public function detail_audit($uuid)
	{
		$analisis = $this->analisis_model->get_audit_by_uuid($uuid);

		if (!$analisis) {
			$this->session->set_flashdata(
				'error_msg',
				'Data Audit Analisis Laboratorium tidak ditemukan.'
			);
			redirect('analisis/audit');
			return;
		}

		$data = [
			'analisis' => $analisis,
			'mode' => 'audit'
		];

		$this->active_nav = 'analisis';

		$this->render('form/analisis/analisis-detail', $data);
	}

	public function analis_audit($uuid)
	{
		$this->form_validation->set_rules('catatan', 'Catatan', 'trim');

		// Ambil snapshot Audit dari plant aktif.
		$analisis = $this->analisis_model->get_audit_by_uuid($uuid);

		if (!$analisis) {
			show_404();
			return;
		}

		if ($this->form_validation->run() === TRUE && $this->input->method() === 'post') {
			$update = $this->analisis_model->analysis_audit($uuid);

			if ($update) {
				$this->session->set_flashdata('success_msg', 'Data analisis Audit berhasil diupdate');
			} else {
				$this->session->set_flashdata('error_msg', 'Data analisis Audit gagal diupdate');
			}

			redirect('analisis/audit');
			return;
		}

		$data = [
			'analisis' => $analisis,
			'larutan'  => $analisis,
			'mode'     => 'audit'
		];

		$this->active_nav = 'analisis';
		$this->render('form/analisis/analisis-analis', $data);
	}

	public function ajax_detail_audit($uuid)
	{
		$data['analisis'] = $this->analisis_model->get_audit_by_uuid($uuid);

		if (!$data['analisis']) {
			show_404();
			return;
		}

		$data['mode'] = 'audit';

		$this->load->view('form/analisis/ajax-detail', $data);
	}

	// public function diketahui()
	// {
	// 	$data = array(
	// 		'analisis' => $this->analisis_model->get_data_by_plant(),
	// 		'active_nav' => 'diketahui-analisis', 
	// 	);

	// 	$this->load->view('partials/head', $data);
	// 	$this->load->view('form/analisis/analisis-diketahui', $data);
	// 	$this->load->view('partials/footer');
	// }


	// public function statusprod($uuid)
	// {
	// 	$rules = $this->analisis_model->rules_diketahui();
	// 	$this->form_validation->set_rules($rules);

	// 	if ($this->form_validation->run() == TRUE) {

	// 		$update = $this->analisis_model->diketahui_update($uuid);
	// 		if ($update) {
	// 			$this->session->set_flashdata('success_msg', 'Status Permohonan Analisis Sampel Laboratorium berhasil di Update');
	// 			redirect('analisis/diketahui');
	// 		}else {
	// 			$this->session->set_flashdata('error_msg', 'Status Permohonan Analisis Sampel Laboratorium gagal di Update');
	// 			redirect('analisis/diketahui');
	// 		}
	// 	}

	// 	$data = array(
	// 		'analisis' => $this->analisis_model->get_by_uuid($uuid),
	// 		'active_nav' => 'diketahui-analisis');

	// 	$this->load->view('partials/head', $data);
	// 	$this->load->view('form/analisis/analisis-statusprod', $data);
	// 	$this->load->view('partials/footer');
	// }

	public function diterima()
	{
		$data = array(
			'analisis' => $this->analisis_model->get_data_by_plant(),
		);

		$this->active_nav = 'diterima-analisis';
		$this->render('form/analisis/analisis-diterima', $data);
	}


	public function statuslab($uuid)
	{
		$rules = $this->analisis_model->rules_diterima();
		$this->form_validation->set_rules($rules);

		if ($this->form_validation->run() == TRUE) {

			$update = $this->analisis_model->diterima_update($uuid);
			if ($update) {
				$this->session->set_flashdata('success_msg', 'Status Permohonan Analisis Sampel Laboratorium berhasil di Update');
				redirect('analisis/diterima');
			} else {
				$this->session->set_flashdata('error_msg', 'Status Permohonan Analisis Sampel Laboratorium gagal di Update');
				redirect('analisis/diterima');
			}
		}

		$data = array(
			'analisis' => $this->analisis_model->get_by_uuid($uuid),
		);

		$this->active_nav = 'diterima-analisis';
		$this->render('form/analisis/analisis-statuslab', $data);
	}

	public function cetak()
	{
		$tanggal = $this->input->post('tanggal');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$analisis_data = $this->analisis_model->get_by_date($tanggal, $plant);
		$analisis_data_verif = $this->analisis_model->get_last_verif_by_date($tanggal, $plant);

		if (!$analisis_data || !$analisis_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['analisis'] = $analisis_data_verif;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 14, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 10);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 38);
		} else {
			$pdf->Write(7, "Logo tidak ditemukan\n");
		}

		$pdf->Write(7, "\n");
		$pdf->MultiCell(0, 5, 'PERMOHONAN ANALISIS SAMPEL LABORATORIUM', 0, 'C');
		$pdf->Ln(5);

		setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'indonesian');
		$tanggal = $data['analisis']->date;
		$date = new DateTime($tanggal);
		$formatted_date = $date->format('l, d F Y');

		$formatted_date2 = $date->format('d F Y');

		$pdf->SetFont('times', '', 8);
		$pdf->SetX(10);

		$label_width = 35;
		$value_width = 80;

		$pdf->Cell($label_width, 4, 'Tanggal Sampling', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $formatted_date, 0, 1);
		$pdf->Cell($label_width, 4, 'Tipe Sampel', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $data['analisis']->tipe_sampel, 0, 1);
		$pdf->Cell($label_width, 4, 'Penyimpanan', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $data['analisis']->penyimpanan, 0, 1);
		$pdf->Ln(1);
		$pdf->SetFont('times', '', 9);

		$pdf->Cell(10, 10, 'No.', 1, 0, 'C');
		$pdf->Cell(25, 10, 'Nama Produk', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Kode Produksi', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Best Before', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Jumlah', 1, 0, 'C');
		$pdf->Cell(20, 10, 'QC', 1, 0, 'C');
		$pdf->Cell(75, 5, 'Permintaan Analisis', 1, 0, 'C');
		$pdf->Cell(5, 5, '', 0, 1, 'C');

		$pdf->Cell(75, 10, '', 0, 0, 'L');
		$pdf->Cell(20, 5, 'Sampel (g)', 0, 0, 'C');
		$pdf->Cell(20, 5, '', 0, 0, 'C');
		$pdf->Cell(25, 5, 'Kimia', 1, 0, 'C');
		$pdf->Cell(25, 5, 'Mikrobiologi', 1, 0, 'C');
		$pdf->Cell(25, 5, 'Lainnya', 1, 0, 'C');
		$pdf->Cell(5, 0, '', 0, 0, 'C');
		$pdf->Cell(5, 5, '', 0, 1, 'C');

		$no = 1;
		$pdf->SetFont('times', '', 7);
		foreach ($analisis_data as $analisis) {
			$created_date = (new DateTime($analisis->date))->format('d m Y');
			$bb = (new DateTime($analisis->best_before))->format('d m Y');
			$pdf->Cell(10, 5, $no++, 1, 0, 'C');
			$pdf->Cell(25, 5, $analisis->nama_produk, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->kode_produksi, 1, 0, 'C');
			$pdf->Cell(20, 5, $bb, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->jumlah_sampel, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->username, 1, 0, 'C');

			// $mapping = [
			// 	'1' => 'Moisture',
			// 	'2' => 'Salinity',
			// 	'3' => 'pH',
			// 	'4' => 'Bulk Density',
			// 	'5' => 'TPC',
			// 	'6' => 'Enterobacter',
			// 	'7' => 'Salmonella',
			// 	'8' => 'Yeast and Mold',
			// ];
			$analisis1 = [];
			$analisis2 = [];
			$analisis3 = [];
			$nilai_analisis = explode(',', $analisis->analisis?? '');

			foreach ($nilai_analisis as $nilai) {
				$nilai = trim($nilai);
				if (is_numeric($nilai)) {
					if ($nilai >= 1 && $nilai <= 4) {
						$analisis1[] = $nilai;
					} elseif ($nilai >= 5 && $nilai <= 8) {
						$analisis2[] = $nilai;
					} else {
						$analisis3[] = $nilai;
					}
				} else {
					$analisis3[] = $nilai;
				}
			}

			$pdf->Cell(25, 5, implode(', ', $analisis1), 1, 0, 'C');
			$pdf->Cell(25, 5, implode(', ', $analisis2), 1, 0, 'C');
			$pdf->Cell(25, 5, implode(', ', $analisis3), 1, 0, 'C');
			$pdf->Ln();
		}

		// $pdf->SetFont('times', 'I', 7);
		// $pdf->Cell(190, 5, 'QW 18/00', 0, 1, 'R'); 

		$pdf->SetY($pdf->GetY() + 3);
		$pdf->SetFont('dejavusans', '', 6);
		$pdf->MultiCell(0, 10, "Keterangan :\nKimia: 1. Moisture 2. Salinity 3. pH 4. Bulk Density\nMikrobiologi: 5. TPC 6. Enterobacter 7. Salmonella 8. Yeast & Mold", 0, 'L');

		$this->load->model('pegawai_model');
		$data['analisis']->nama_lengkap_lab = $this->pegawai_model->get_nama_lengkap($data['analisis']->nama_lab);
		$data['analisis']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['analisis']->nama_spv);
		$data['analisis']->nama_lengkap_produksi = $data['analisis']->nama_produksi;

		$pdf->SetY($pdf->GetY());
		$pdf->SetFont('times', '', 7);
		$pdf->Cell(5, 3, 'Catatan : ', 0, 1, 'L');
		foreach ($analisis_data as $item) {
			if (!empty($item->catatan)) {
				$pdf->Cell(10, 0, '', 0, 0, 'L');
				$pdf->Cell(200, 0, ' - ' . $item->catatan, 0, 1, 'L');
			}
		}

		$y_after_keterangan = $pdf->GetY();
		$status_verifikasi = true;
		foreach ($analisis_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {
			$y_verifikasi = $y_after_keterangan;

			// Diketahui oleh (Produksi)
			$pdf->SetXY(30, $y_verifikasi + 5);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			if ($data['analisis']->status_produksi == 1 && !empty($data['analisis']->nama_produksi)) {
				$update_tanggal_produksi = (new DateTime($data['analisis']->tgl_update_produksi))->format('d-m-Y | H:i');
				$qr_text_produksi = "Diketahui secara digital oleh,\n" . $data['analisis']->nama_produksi . "\nForeman/Forelady Produksi\n" . $update_tanggal_produksi;
				$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 45, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(30, $y_verifikasi + 25);
				$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {
				$pdf->SetXY(30, $y_verifikasi + 10);
				$pdf->Cell(45, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// Disetujui oleh (SPV)
			$pdf->SetXY(95, $y_verifikasi + 5);
			$pdf->Cell(40, 5, 'Disetujui Oleh,', 0, 0, 'C');
			$update_tanggal = (new DateTime($data['analisis']->tgl_update_spv))->format('d-m-Y | H:i');
			$qr_text_spv = "Diverifikasi secara digital oleh,\n" . $data['analisis']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
			$pdf->write2DBarcode($qr_text_spv, 'QRCODE,L', 107, $y_verifikasi + 10, 15, 15, null, 'N');
			$pdf->SetXY(95, $y_verifikasi + 25);
			$pdf->Cell(40, 5, 'Supervisor QC', 0, 0, 'C');

			// Dibuat oleh (Lab) jika catatan_lab == "Sesuai"
			if (strtolower(trim($data['analisis']->catatan_lab)) == 'sesuai') {
				$pdf->SetXY(160, $y_verifikasi + 5);
				$pdf->Cell(30, 5, 'Diterima Oleh,', 0, 0, 'C');
				$update_tanggal_lab = (new DateTime($data['analisis']->tgl_update_lab))->format('d-m-Y | H:i');
				$qr_text_lab = "Diterima secara digital oleh,\n" . $data['analisis']->nama_lengkap_lab . "\nAnalis Laboratorium\n" . $update_tanggal_lab;
				$pdf->write2DBarcode($qr_text_lab, 'QRCODE,L', 168, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(160, $y_verifikasi + 25);
				$pdf->Cell(30, 5, 'Analis Laboratorium', 0, 0, 'C');
			}
		} else {
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(100, $y_after_keterangan);
			$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		}

		$pdf->setPrintFooter(false);
		$filename = "Permohonan Analisis Sampel Laboratorium_{$formatted_date2}.pdf";
		$pdf->Output($filename, 'I');
	}

	public function cetak_audit()
	{
		$tanggal = $this->input->post('tanggal');

		log_message('debug', 'Tanggal yang dipilih: ' . print_r($tanggal, true));

		if (empty($tanggal)) {
			show_error('Tidak ada tanggal yang dipilih', 404);
		}

		$plant = $this->session->userdata('plant');

		$analisis_data = $this->analisis_model->get_audit_by_date($tanggal, $plant);
		$analisis_data_verif = $this->analisis_model->get_last_audit_verif_by_date($tanggal, $plant);

		if (!$analisis_data || !$analisis_data_verif) {
			show_error('Data tidak ditemukan, Pilih tanggal yang ingin dicetak', 404);
		}

		$data['analisis'] = $analisis_data_verif;

		require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

		$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'LEGAL', true, 'UTF-8', false);
		$pdf->setPrintHeader(false);
		$pdf->SetMargins(10, 14, 10);
		$pdf->AddPage();
		$pdf->SetFont('times', 'B', 10);

		$logo_path = FCPATH . 'assets/img/logo.jpg';
		if (file_exists($logo_path)) {
			$pdf->Image($logo_path, 10, 10, 38);
		} else {
			$pdf->Write(7, "Logo tidak ditemukan\n");
		}

		$pdf->Write(7, "\n");
		$pdf->MultiCell(0, 5, 'PERMOHONAN ANALISIS SAMPEL LABORATORIUM', 0, 'C');
		$pdf->Ln(5);

		setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'indonesian');
		$tanggal = $data['analisis']->date;
		$date = new DateTime($tanggal);
		$timestamp = strtotime($tanggal);

		$bulan = [
			1 => 'Januari',
			2 => 'Februari',
			3 => 'Maret',
			4 => 'April',
			5 => 'Mei',
			6 => 'Juni',
			7 => 'Juli',
			8 => 'Agustus',
			9 => 'September',
			10 => 'Oktober',
			11 => 'November',
			12 => 'Desember'
		];

		$formatted_date = date('d', $timestamp) . ' ' .
			$bulan[(int) date('n', $timestamp)] . ' ' .
			date('Y', $timestamp);

		$formatted_date2 = date('d-m-Y', $timestamp);

		$pdf->SetFont('times', '', 8);
		$pdf->SetX(10);

		$label_width = 35;
		$value_width = 80;

		$pdf->Cell($label_width, 4, 'Tanggal Sampling', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $formatted_date, 0, 1);
		$pdf->Cell($label_width, 4, 'Tipe Sampel', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $data['analisis']->tipe_sampel, 0, 1);
		$pdf->Cell($label_width, 4, 'Penyimpanan', 0, 0);
		$pdf->Cell(2, 4, ':', 0, 0);
		$pdf->Cell($value_width, 4, $data['analisis']->penyimpanan, 0, 1);
		$pdf->Ln(1);
		$pdf->SetFont('times', '', 9);

		$pdf->Cell(10, 10, 'No.', 1, 0, 'C');
		$pdf->Cell(25, 10, 'Nama Produk', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Kode Produksi', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Best Before', 1, 0, 'C');
		$pdf->Cell(20, 10, 'Jumlah', 1, 0, 'C');
		$pdf->Cell(20, 10, 'QC', 1, 0, 'C');
		$pdf->Cell(75, 5, 'Permintaan Analisis', 1, 0, 'C');
		$pdf->Cell(5, 5, '', 0, 1, 'C');

		$pdf->Cell(75, 10, '', 0, 0, 'L');
		$pdf->Cell(20, 5, 'Sampel (g)', 0, 0, 'C');
		$pdf->Cell(20, 5, '', 0, 0, 'C');
		$pdf->Cell(25, 5, 'Kimia', 1, 0, 'C');
		$pdf->Cell(25, 5, 'Mikrobiologi', 1, 0, 'C');
		$pdf->Cell(25, 5, 'Lainnya', 1, 0, 'C');
		$pdf->Cell(5, 0, '', 0, 0, 'C');
		$pdf->Cell(5, 5, '', 0, 1, 'C');

		$no = 1;
		$pdf->SetFont('times', '', 7);
		foreach ($analisis_data as $analisis) {
			$created_date = (new DateTime($analisis->date))->format('d m Y');
			$bb = (new DateTime($analisis->best_before))->format('d m Y');
			$pdf->Cell(10, 5, $no++, 1, 0, 'C');
			$pdf->Cell(25, 5, $analisis->nama_produk, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->kode_produksi, 1, 0, 'C');
			$pdf->Cell(20, 5, $bb, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->jumlah_sampel, 1, 0, 'C');
			$pdf->Cell(20, 5, $analisis->username, 1, 0, 'C');

			// $mapping = [
			// 	'1' => 'Moisture',
			// 	'2' => 'Salinity',
			// 	'3' => 'pH',
			// 	'4' => 'Bulk Density',
			// 	'5' => 'TPC',
			// 	'6' => 'Enterobacter',
			// 	'7' => 'Salmonella',
			// 	'8' => 'Yeast and Mold',
			// ];
			$analisis1 = [];
			$analisis2 = [];
			$analisis3 = [];
			$nilai_analisis = explode(',', $analisis->analisis);

			foreach ($nilai_analisis as $nilai) {
				$nilai = trim($nilai);
				if (is_numeric($nilai)) {
					if ($nilai >= 1 && $nilai <= 4) {
						$analisis1[] = $nilai;
					} elseif ($nilai >= 5 && $nilai <= 8) {
						$analisis2[] = $nilai;
					} else {
						$analisis3[] = $nilai;
					}
				} else {
					$analisis3[] = $nilai;
				}
			}

			$pdf->Cell(25, 5, implode(', ', $analisis1), 1, 0, 'C');
			$pdf->Cell(25, 5, implode(', ', $analisis2), 1, 0, 'C');
			$pdf->Cell(25, 5, implode(', ', $analisis3), 1, 0, 'C');
			$pdf->Ln();
		}

		// $pdf->SetFont('times', 'I', 7);
		// $pdf->Cell(190, 5, 'QW 18/00', 0, 1, 'R'); 

		$pdf->SetY($pdf->GetY() + 3);
		$pdf->SetFont('dejavusans', '', 6);
		$pdf->MultiCell(0, 10, "Keterangan :\nKimia: 1. Moisture 2. Salinity 3. pH 4. Bulk Density\nMikrobiologi: 5. TPC 6. Enterobacter 7. Salmonella 8. Yeast & Mold", 0, 'L');

		$this->load->model('pegawai_model');
		$data['analisis']->nama_lengkap_lab = $this->pegawai_model->get_nama_lengkap($data['analisis']->nama_lab);
		$data['analisis']->nama_lengkap_spv = $this->pegawai_model->get_nama_lengkap($data['analisis']->nama_spv);
		$data['analisis']->nama_lengkap_produksi = $data['analisis']->nama_produksi;

		$pdf->SetY($pdf->GetY());
		$pdf->SetFont('times', '', 7);
		$pdf->Cell(5, 3, 'Catatan : ', 0, 1, 'L');
		foreach ($analisis_data as $item) {
			if (!empty($item->catatan)) {
				$pdf->Cell(10, 0, '', 0, 0, 'L');
				$pdf->Cell(200, 0, ' - ' . $item->catatan, 0, 1, 'L');
			}
		}

		$y_after_keterangan = $pdf->GetY();
		$status_verifikasi = true;
		foreach ($analisis_data as $item) {
			if ($item->status_spv != '1') {
				$status_verifikasi = false;
				break;
			}
		}

		$pdf->SetFont('times', '', 8);
		$pdf->SetTextColor(0, 0, 0);

		if ($status_verifikasi) {
			$y_verifikasi = $y_after_keterangan;

			// Diketahui oleh (Produksi)
			$pdf->SetXY(30, $y_verifikasi + 5);
			$pdf->Cell(45, 5, 'Diketahui Oleh,', 0, 0, 'C');
			if ($data['analisis']->status_produksi == 1 && !empty($data['analisis']->nama_produksi)) {
				$update_tanggal_produksi = (new DateTime($data['analisis']->tgl_update_produksi))->format('d-m-Y | H:i');
				$qr_text_produksi = "Diketahui secara digital oleh,\n" . $data['analisis']->nama_produksi . "\nForeman/Forelady Produksi\n" . $update_tanggal_produksi;
				$pdf->write2DBarcode($qr_text_produksi, 'QRCODE,L', 45, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(30, $y_verifikasi + 25);
				$pdf->Cell(45, 5, 'Foreman/Forelady Produksi', 0, 0, 'C');
			} else {
				$pdf->SetXY(30, $y_verifikasi + 10);
				$pdf->Cell(45, 5, 'Belum Diverifikasi', 0, 0, 'C');
			}

			// Disetujui oleh (SPV)
			$pdf->SetXY(95, $y_verifikasi + 5);
			$pdf->Cell(40, 5, 'Disetujui Oleh,', 0, 0, 'C');
			$update_tanggal = (new DateTime($data['analisis']->tgl_update_spv))->format('d-m-Y | H:i');
			$qr_text_spv = "Diverifikasi secara digital oleh,\n" . $data['analisis']->nama_lengkap_spv . "\nSPV QC Bread Crumb\n" . $update_tanggal;
			$pdf->write2DBarcode($qr_text_spv, 'QRCODE,L', 107, $y_verifikasi + 10, 15, 15, null, 'N');
			$pdf->SetXY(95, $y_verifikasi + 25);
			$pdf->Cell(40, 5, 'Supervisor QC', 0, 0, 'C');

			// Dibuat oleh (Lab) jika catatan_lab == "Sesuai"
			if (strtolower(trim($data['analisis']->catatan_lab)) == 'sesuai') {
				$pdf->SetXY(160, $y_verifikasi + 5);
				$pdf->Cell(30, 5, 'Diterima Oleh,', 0, 0, 'C');
				$update_tanggal_lab = (new DateTime($data['analisis']->tgl_update_lab))->format('d-m-Y | H:i');
				$qr_text_lab = "Diterima secara digital oleh,\n" . $data['analisis']->nama_lengkap_lab . "\nAnalis Laboratorium\n" . $update_tanggal_lab;
				$pdf->write2DBarcode($qr_text_lab, 'QRCODE,L', 168, $y_verifikasi + 10, 15, 15, null, 'N');
				$pdf->SetXY(160, $y_verifikasi + 25);
				$pdf->Cell(30, 5, 'Analis Laboratorium', 0, 0, 'C');
			}
		} else {
			$pdf->SetTextColor(255, 0, 0);
			$pdf->SetFont('times', '', 8);
			$pdf->SetXY(100, $y_after_keterangan);
			$pdf->Cell(80, 5, 'Data Belum Diverifikasi', 0, 0, 'C');
		}

		$pdf->setPrintFooter(false);
		$filename = "Permohonan Analisis Sampel Laboratorium_{$formatted_date2}.pdf";
		$pdf->Output($filename, 'I');
	}
}
