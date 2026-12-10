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
<?php /**PATH /var/www/nep/resources/views/layouts/modal-behavior.blade.php ENDPATH**/ ?>