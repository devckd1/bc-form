<?php
$datetime = new DateTime($val->date);
$datetime = $datetime->format('d-m-Y');
?>
<tr>
    <td class="text-center">
        <input type="checkbox" name="checkbox[]" value="<?= html_escape($val->uuid); ?>" class="select_row">
    </td>
    <td class="text-center"><?= (int) $no; ?></td>
    <td><?= html_escape($datetime); ?></td>
    <td><?= html_escape($val->nama_plant); ?></td>
    <td><?= html_escape($val->sample_type); ?></td>
    <td class="text-center">
        <?php if ((int) $val->status_spv === 0): ?>
            <span style="color:#99a3a4;font-weight:bold;">Created</span>
        <?php elseif ((int) $val->status_spv === 1): ?>
            <span style="color:#28b463;font-weight:bold;">Verified</span>
        <?php elseif ((int) $val->status_spv === 2): ?>
            <span style="color:red;font-weight:bold;">Revision</span>
        <?php endif; ?>
    </td>
    <td class="text-center">
        <?php if (in_array($tipe_user, [0, 1, 2, 4, 9], true)): ?>
            <a href="<?= base_url('retain/edit/' . rawurlencode($val->uuid)); ?>" class="btn btn-warning btn-icon-split">
                <span class="text">Edit</span>
            </a>
        <?php endif; ?>
        <a href="<?= base_url('retain/detail/' . rawurlencode($val->uuid)); ?>"
            data-url="<?= base_url('retain/detail/' . rawurlencode($val->uuid) . '?popup=1'); ?>"
            class="btn btn-success btn-icon-split btn-detail-retain">
            <span class="text">Detail</span>
        </a>
        <?php if (in_array($tipe_user, [0, 1, 2, 9], true) && (int) $val->status_spv !== 1): ?>
            <a href="<?= base_url('retain/status/' . rawurlencode($val->uuid)); ?>" class="btn btn-info btn-icon-split">
                <span class="text">Verifikasi</span>
            </a>
        <?php endif; ?>
    </td>
</tr>
