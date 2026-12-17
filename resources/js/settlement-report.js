export default function settlementReport() {
    return {
        previewOpen: false,
        previewStatus: 'loading',
        printError: '',

        openReport(event) {
            if (!this.$refs.reportDialog.showModal) return;

            event.preventDefault();
            this.previewStatus = 'loading';
            this.printError = '';
            this.previewOpen = true;
            this.$refs.reportDialog.showModal();
        },

        previewLoaded(frame) {
            this.previewStatus = frame.contentDocument?.body?.hasAttribute('data-settlement-report') ? 'ready' : 'failed';
        },

        printReport() {
            if (this.previewStatus !== 'ready') return;

            try {
                this.$refs.reportFrame.contentWindow.print();
                this.printError = '';
            } catch {
                this.printError = 'No se pudo abrir la impresión. Puedes descargar el PDF.';
            }
        },

        closeReport() {
            this.previewOpen = false;
            this.$refs.reportLink.focus({ preventScroll: true });
        },
    };
}
