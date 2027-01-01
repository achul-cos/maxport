<x-app-layout>
    <x-slot:title>Document Screening</x-slot:title>

    <div
        class="screening-upload"
        x-data="documentUpload(@js($selectedDocumentId))"
        x-on:keydown.window.escape="clearError()"
    >
        <section class="screening-card px-5 py-4 sm:px-6 sm:py-5">
            <div class="screening-heading">
                <div>
                    <h1>Upload Your Export Documents</h1>
                    <p>Add the documents prepared through Arc for screening.</p>
                </div>

                <div class="screening-tools" aria-label="Page tools">
                    <button type="button" title="Help" aria-label="Help">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M9.8 9.2a2.3 2.3 0 1 1 3.2 2.1c-.8.4-1 1-1 1.7"></path>
                            <path d="M12 16.7h.01"></path>
                        </svg>
                    </button>
                    <button type="button" title="Settings" aria-label="Settings">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path d="M19 12a7.5 7.5 0 0 0-.1-1l2-1.5-2-3.4-2.4 1a7 7 0 0 0-1.7-1L14.5 3h-5l-.3 3.1a7 7 0 0 0-1.7 1l-2.4-1-2 3.4 2 1.5a7.5 7.5 0 0 0 0 2l-2 1.5 2 3.4 2.4-1a7 7 0 0 0 1.7 1l.3 3.1h5l.3-3.1a7 7 0 0 0 1.7-1l2.4 1 2-3.4-2-1.5c.1-.3.1-.7.1-1Z"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <nav class="screening-stepper" aria-label="Document screening steps">
                <div class="screening-step done">
                    <span class="screening-step-circle">1</span>
                    <span>Dashboard</span>
                </div>
                <div class="screening-step done">
                    <span class="screening-step-circle">2</span>
                    <span>Upload</span>
                </div>
                @foreach(['OCR', 'Validation', 'Results', 'Improve', 'Summary'] as $index => $label)
                    <div class="screening-step">
                        <span class="screening-step-circle">{{ $index + 3 }}</span>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </nav>

            <div class="screening-grid">
                <section class="screening-card upload-card" aria-labelledby="upload-heading">
                    <h2 id="upload-heading">Upload documents</h2>

                    <div
                        class="dropzone"
                        :class="{ dragging: dragging }"
                        x-on:dragenter.prevent="dragging = true"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="handleDrop($event)"
                    >
                        <div class="dropzone-inner">
                            <svg class="upload-icon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">
                                <path d="M24 32V10"></path>
                                <path d="m14 20 10-10 10 10"></path>
                                <path d="M10 29v8h28v-8"></path>
                            </svg>
                            <strong>Drag and drop files here</strong>
                            <span>or browse your computer &bull; PDF, DOCX, JPG, JPEG, PNG, WebP</span>
                            <button type="button" class="browse-button" x-on:click="$refs.fileInput.click()">Browse Files</button>
                        </div>
                    </div>

                    <p class="upload-limit">Multiple files supported. Limits follow system configuration.</p>
                    <p class="mt-2 text-xs text-danger-600" x-show="error" x-text="error" x-cloak></p>
                    <p class="mt-2 text-xs text-success-700" x-show="statusMessage" x-text="statusMessage" x-cloak></p>
                    <input
                        x-ref="fileInput"
                        class="hidden"
                        type="file"
                        multiple
                        accept=".pdf,.docx,.jpg,.jpeg,.png,.webp,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png,image/webp"
                        x-on:change="handleFiles($event.target.files)"
                    >
                </section>

                <aside class="screening-card checklist-card" aria-labelledby="checklist-heading">
                    <h2 id="checklist-heading">Upload checklist</h2>

                    <div class="checklist">
                        <template x-for="item in checklist" x-bind:key="item.name">
                            <div class="checklist-row">
                                <span x-text="item.name"></span>
                                <span
                                    class="status-pill"
                                    :class="{
                                        'status-uploaded': item.status === 'Uploaded',
                                        'status-missing': item.status === 'Missing',
                                        'status-optional': item.status === 'Optional'
                                    }"
                                    x-text="item.status"
                                ></span>
                            </div>
                        </template>
                    </div>
                </aside>
            </div>

            <section class="screening-card files-card" aria-labelledby="files-heading">
                <h2 id="files-heading">Uploaded files</h2>

                <table class="files-table">
                    <thead>
                        <tr>
                            <th scope="col">File name</th>
                            <th scope="col">Document type</th>
                            <th scope="col">File size</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="files.length === 0">
                            <tr>
                                <td colspan="4" class="files-empty">No files uploaded yet</td>
                            </tr>
                        </template>
                        <template x-for="file in files" x-bind:key="file.id">
                            <tr>
                                <td x-text="file.name"></td>
                                <td x-text="file.type"></td>
                                <td x-text="file.size"></td>
                                <td>
                                    <span class="status-pill status-uploaded">Uploaded</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </section>

            <div class="screening-actions">
                <a class="screening-back" href="{{ route('screenings.index') }}">← Back</a>
                <button type="button" class="screening-start" :disabled="files.length === 0 || submitting" x-on:click="startScreening()" x-text="submitting ? 'Processing...' : 'Start Document Screening'"></button>
            </div>
        </section>
    </div>

</x-app-layout>
