<?php (defined('BASEPATH')) OR exit('No direct script access allowed'); ?>

<div class="modal-dialog">
	<div class="modal-content">
		<div class="modal-header modal-primary no-print">
			<button type="button" class="close" data-dismiss="modal" aria-hidden="true"><i class="fa fa-times"></i></button>
			<button type="button" class="close mr10" onclick="window.print();"><i class="fa fa-print"></i></button>
			<h4 class="modal-title" id="myModalLabel">
				<?= $page_title; ?>
			</h4>
		</div>
		<div class="modal-body">
			<style>.barcode.no-price .price-line { display: none !important; } @media print { .no-print { display: none !important; } }</style>
			<div class="row">
				<div class="col-md-12">
					<p class="no-print"><?= lang('label_print_tip'); ?></p>
					<div class="checkbox no-print" style="margin-top:0;">
						<label>
							<input type="checkbox" class="hide-barcode-price" checked="checked">
							<?= lang('print_without_price'); ?>
						</label>
					</div>
					<div class="barcode no-price">

						<?=$html?>
						<div class="no-print text-center"><?= $links ? $links : ''; ?></div>

					</div>
					<script>(function(){var cbs=document.querySelectorAll('.hide-barcode-price');for(var i=0;i<cbs.length;i++){(function(cb){if(cb.dataset.bpBound)return;cb.dataset.bpBound='1';var bc=cb.closest('.modal-body').querySelector('.barcode');function sync(){if(bc)bc.classList.toggle('no-price',cb.checked);}cb.addEventListener('change',sync);if(window.jQuery){window.jQuery(cb).on('ifChanged',sync);}})(cbs[i]);}})();</script>
				</div>
			</div>
		</div>
		<div class="modal-footer no-print">
			<button type="button" class="btn btn-default pull-left" data-dismiss="modal"><?= lang('close'); ?></button>
			<button class="btn btn-primary" href="javascript:void();" onclick="window.print();"><i class="fa fa-print"></i> <?= lang('print'); ?></button>
		</div>
	</div>
</div>
