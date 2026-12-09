<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="box box-danger">
    <div class="box-header with-border">
        <h3 class="box-title"><?= lang('reset_data'); ?></h3>
    </div>
    <div class="box-body">
        <p class="text-danger"><?= lang('reset_data_warning'); ?></p>
        <?= form_open('settings/reset_data'); ?>
            <fieldset class="form-group">
                <legend><?= lang('reset_data_scope'); ?></legend>
                <?php foreach (['products', 'invoices', 'both'] as $scope) { ?>
                    <div class="radio">
                        <label>
                            <input type="radio" name="scope" value="<?= $scope; ?>" required>
                            <strong><?= lang('reset_data_' . $scope); ?></strong>
                            <span class="help-block"><?= lang('reset_data_detail_' . $scope); ?></span>
                        </label>
                    </div>
                <?php } ?>
            </fieldset>
            <div class="form-group">
                <?= lang('reset_data_confirm', 'reset_confirmation'); ?>
                <input class="form-control" type="text" id="reset_confirmation" name="confirmation" pattern="DELETE" autocomplete="off" required>
            </div>
            <button type="submit" class="btn btn-danger"><?= lang('reset_data_submit'); ?></button>
        <?= form_close(); ?>
    </div>
</div>
