<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card</title>
</head>
<body>
    <h1>Dear <?php echo e($student->name); ?>,</h1>

    <p>Here is your report card for the month of <?php echo e(now()->format('F Y')); ?>:</p>

    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Subject</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $student->grades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $grade): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> <!-- Assuming a relationship 'grades' in your Student model -->
                <tr>
                    <td><?php echo e($grade->subject); ?></td>
                    <td><?php echo e($grade->grade); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

    <p>Best regards,</p>
    <p>Your School</p>
</body>
</html><?php /**PATH /var/www/staging-nep/resources/views/emails/student-report.blade.php ENDPATH**/ ?>