import Alpine from 'alpinejs';
import registerChat from './chat';

window.Alpine = Alpine;

Alpine.data('documentUpload', (documentId = '') => ({
    documentId,
    dragging: false,
    error: '',
    submitting: false,
    statusMessage: '',
    files: [],
    browserFiles: [],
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
        const allowed = ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp'];

        Array.from(fileList).forEach((file) => {
            const extension = file.name.split('.').pop()?.toLowerCase();

            if (!allowed.includes(extension)) {
                this.error = 'Only PDF, DOCX, JPG, JPEG, PNG, and WebP files are supported.';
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
            this.browserFiles = this.browserFiles.filter((item) =>
                item.name !== file.name || item.size !== file.size
            );
            this.browserFiles.push(file);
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

    async startScreening() {
        if (this.files.length === 0 || this.submitting) return;

        this.submitting = true;
        this.error = '';
        this.statusMessage = 'Processing uploaded documents...';

        const formData = new FormData();
        this.browserFiles.forEach((file) => {
            formData.append('files[]', file);
        });
        if (this.documentId) formData.append('document_id', this.documentId);

        try {
            const response = await fetch('/screenings/upload', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: formData,
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.details?.detail ?? payload.details ?? payload.message ?? 'Screening could not start.');
            }

            this.statusMessage = `${payload.message} ${payload.results.length} document(s) processed.`;
            window.location.assign(payload.redirect);
        } catch (exception) {
            this.error = exception.message;
            this.statusMessage = '';
        } finally {
            this.submitting = false;
        }
    },
}));

registerChat(Alpine);
Alpine.start();
