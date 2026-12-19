

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('documentUpload', () => ({
    dragging: false,
    error: '',
    files: [],
    checklist: [
        { name: 'Commercial Invoice', status: 'Missing' },
        { name: 'Packing List', status: 'Missing' },
        { name: 'Certificate of Origin', status: 'Missing' },
        { name: 'Bill of Lading', status: 'Missing' },
        { name: 'Other supporting doc', status: 'Optional' },
    ],

    handleDrop(event) {
        this.dragging = false;
        this.handleFiles(event.dataTransfer.files);
    },

    handleFiles(fileList) {
        this.error = '';
        const allowed = ['pdf', 'jpg', 'jpeg', 'png'];

        Array.from(fileList).forEach((file) => {
            const extension = file.name.split('.').pop()?.toLowerCase();

            if (!allowed.includes(extension)) {
                this.error = 'Only PDF, JPG, JPEG, and PNG files are supported.';
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                this.error = 'A file exceeds the 10 MB upload limit.';
                return;
            }

            const name = file.name.toLowerCase();
            let documentType = 'Supporting Document';

            if (name.includes('invoice')) documentType = 'Commercial Invoice';
            if (name.includes('packing') || name.includes('packlist')) documentType = 'Packing List';
            if (name.includes('origin') || name.includes('coo')) documentType = 'Certificate of Origin';
            if (name.includes('bill') || name.includes('lading') || name.includes('bl')) documentType = 'Bill of Lading';

            this.files = this.files.filter((item) => item.name !== file.name);
            this.files.push({
                id: `${file.name}-${file.size}-${file.lastModified}`,
                name: file.name,
                type: documentType,
                size: this.formatSize(file.size),
            });

            const matching = this.checklist.find((item) => item.name === documentType);
            if (matching) matching.status = 'Uploaded';
        });
    },

    formatSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    },

    clearError() {
        this.error = '';
    },

    startScreening() {
        if (this.files.length === 0) return;

        window.alert('Document screening is ready to start.');
    },
}));

Alpine.start();
