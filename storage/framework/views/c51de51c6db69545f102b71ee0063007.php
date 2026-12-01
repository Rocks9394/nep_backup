<div id="bmiModal" class="modal" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-content">
        <button type="button" class="btn-close" aria-label="Close"></button>
        <table border="1" cellpadding="0" cellspacing="0" style="width: 100%; margin-top:30px; border: 0px; font-size: 14px; border-collapse: collapse; color:#333; text-align:left;">
            <tr style="background-color: #ccc;">
                <td style="padding: 5px 10px; font-weight: bold; color:#000; font-size: 16px;" colspan="8">BMI Benchmarks for <?php echo e($studentAge); ?> years <?php echo e($studentData->gender); ?></td>
            </tr>
            <tr style="font-weight: bold; text-align: center; background-color: #eee; font-size: 12px; color: #000;">
                <td>UW</td>
                <td>N</td>
                <td>OW</td>
                <td>OB</td>
            </tr>
                    
            <?php if(is_array($getBmiBenchmark) && count($getBmiBenchmark) > 0): ?>
            <tr>
                <td class="text-center" style="padding: 5px 10px; color: #000;"><?php echo e($getBmiBenchmark['UW'] ?? 'N/A'); ?></td>
                <td class="text-center" style="padding: 5px 10px; color: #000;"><?php echo e($getBmiBenchmark['N'] ?? 'N/A'); ?></td>
                <td class="text-center" style="padding: 5px 10px; color: #000;"><?php echo e($getBmiBenchmark['OW'] ?? 'N/A'); ?></td>
                <td class="text-center" style="padding: 5px 10px; color: #000;"><?php echo e($getBmiBenchmark['OB'] ?? 'N/A'); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div><?php /**PATH /var/www/nep/resources/views/modals/bmi-benchmarks-modal.blade.php ENDPATH**/ ?>