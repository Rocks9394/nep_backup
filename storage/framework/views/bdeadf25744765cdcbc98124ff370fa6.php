<script>
    (() => {
        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.Default.backdrop = 'static';
            window.bootstrap.Modal.Default.keyboard = false;
        }

        const modalPlugin = window.jQuery?.fn?.modal;

        if (modalPlugin?.Constructor?.Default) {
            modalPlugin.Constructor.Default.backdrop = 'static';
            modalPlugin.Constructor.Default.keyboard = false;
        }
    })();
</script>
<?php /**PATH C:\xampp\htdocs\nep_backup\resources\views/layouts/modal-behavior.blade.php ENDPATH**/ ?>