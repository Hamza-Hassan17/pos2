<?php (defined('BASEPATH')) OR exit('No direct script access allowed'); ?>

<section class="content">
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header">
                    <h3 class="box-title"><?= lang('enter_info'); ?></h3>
                </div>
                <div class="box-body">

                    <div class="well well-sm">
                        <a href="<?= site_url('products/sample_csv'); ?>" class="btn btn-info btn-sm pull-right"><i class="fa fa-download"></i> <?= lang("download_sample_file"); ?></a>

                        <p><?= "<span class=\"text-info\">".lang("csv1")."</span><br /><span class=\"text-success\">". lang("csv2")." (<b>".lang("product_code").", ".lang("product_name").", ".lang("purchase_price").", ".lang("product_tax").", ".lang("product_price").", ".lang("category_code").", ".lang("store_id").", ".lang("quantity")."</b>)</span> <span class=\"text-primary\">".lang("csv3")."</span>"; ?></p>
                    </div>

                    <?= form_open_multipart("products/import", ['id' => 'product-import-form']);?>
                    <div class="form-group">
                        <?= lang("upload_file", 'csv_file'); ?>
                        <input type="file" name="userfile" id="csv_file" accept=".csv">
                        <div class="inline-help"><?= lang("csv_file_tip"); ?></div>
                    </div>

                    <div class="form-group">
                        <label for="import_customer_id"><?= lang('import_customer'); ?></label>
                        <?php
                        $cust_opts = ['0' => lang('import_customer_default')];
                        if (!empty($customers)) {
                            foreach ($customers as $c) {
                                $cust_opts[$c->id] = $c->name;
                            }
                        }
                        echo form_dropdown('customer_id', $cust_opts, set_value('customer_id', '0'), 'class="form-control select2" id="import_customer_id" style="width:100%; max-width:420px;"');
                        ?>
                        <div class="inline-help text-muted" style="font-size: 12px; margin-top: 4px;"><?= lang('import_customer_tip'); ?></div>
                    </div>

                    <div class="form-group">
                        <label><?= lang('import_mode'); ?></label>
                        <div class="panel panel-default" style="margin-bottom: 10px;">
                            <div class="panel-body" style="padding: 12px 15px;">
                                <div class="radio" style="margin-top: 0;">
                                    <label style="font-weight: 600;">
                                        <input type="radio" name="import_mode" value="skip" checked="checked">
                                        <?= lang('import_mode_skip'); ?>
                                    </label>
                                    <div class="text-muted" style="margin-left: 20px; font-size: 12px;"><?= lang('import_mode_skip_desc'); ?></div>
                                </div>

                                <div class="radio">
                                    <label style="font-weight: 600;">
                                        <input type="radio" name="import_mode" value="update">
                                        <?= lang('import_mode_update'); ?>
                                    </label>
                                    <div class="text-muted" style="margin-left: 20px; font-size: 12px;"><?= lang('import_mode_update_desc'); ?></div>

                                    <div id="qty-mode-wrap" style="display: none; margin: 8px 0 4px 20px; padding: 10px 12px; background: #f9f9f9; border-left: 3px solid #3c8dbc;">
                                        <div style="font-weight: 600; margin-bottom: 4px; font-size: 12px;"><?= lang('import_qty_mode'); ?></div>
                                        <label class="radio-inline" style="margin-right: 15px;">
                                            <input type="radio" name="qty_mode" value="replace" checked="checked"> <?= lang('import_qty_replace'); ?>
                                        </label>
                                        <label class="radio-inline" style="margin-right: 15px;">
                                            <input type="radio" name="qty_mode" value="add"> <?= lang('import_qty_add'); ?>
                                        </label>
                                        <label class="radio-inline">
                                            <input type="radio" name="qty_mode" value="keep"> <?= lang('import_qty_keep'); ?>
                                        </label>
                                    </div>
                                </div>

                                <div class="radio" style="margin-bottom: 0;">
                                    <label style="font-weight: 600; color: #dd4b39;">
                                        <input type="radio" name="import_mode" value="replace">
                                        <?= lang('import_mode_replace'); ?>
                                    </label>
                                    <div class="text-muted" style="margin-left: 20px; font-size: 12px;"><?= lang('import_mode_replace_desc'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div id="replace-warning" class="alert alert-danger" style="display: none; margin-bottom: 10px;">
                            <i class="fa fa-exclamation-triangle"></i> <?= lang('import_mode_replace_warning'); ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <?= form_submit('import', lang('import'), 'class="btn btn-primary"'); ?>
                    </div>
                    <?= form_close();?>

                    <div class="clearfix"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
$(document).ready(function () {
    function syncImportModeUI() {
        var mode = $('input[name="import_mode"]:checked').val();
        if (mode === 'update') {
            $('#qty-mode-wrap').slideDown(150);
        } else {
            $('#qty-mode-wrap').slideUp(150);
        }
        if (mode === 'replace') {
            $('#replace-warning').slideDown(150);
        } else {
            $('#replace-warning').slideUp(150);
        }
    }

    $('input[name="import_mode"]').on('change ifChecked', syncImportModeUI);
    syncImportModeUI();

    $('#product-import-form').on('submit', function (e) {
        var mode = $('input[name="import_mode"]:checked').val();
        if (mode === 'replace') {
            if (!window.confirm(<?= json_encode(lang('import_mode_replace_confirm')); ?>)) {
                e.preventDefault();
                return false;
            }
        }
        return true;
    });
});
</script>
