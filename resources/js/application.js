import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

// Render only the first page, with the original file available via the filename.
async function previewResume(container, url) {
    const message = document.createElement('span');
    message.textContent = 'Loading resume…';
    container.replaceChildren(message);
    let task;
    try {
        const pdf = await import('pdfjs-dist');
        pdf.GlobalWorkerOptions.workerSrc = workerUrl;
        task = pdf.getDocument({ url, maxImageSize: 16000000 });
        const documentPdf = await task.promise;
        const page = await documentPdf.getPage(1);
        const base = page.getViewport({ scale: 1 });
        const viewport = page.getViewport({ scale: Math.min(1000 / base.width, 1600 / base.height) });
        const canvas = document.createElement('canvas');
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', 'Resume preview, page 1 of ' + documentPdf.numPages);
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        await page.render({ canvas, viewport }).promise;
        // An earlier upload may finish after the candidate chooses another file.
        message.replaceWith(canvas);
    } catch {
        message.textContent = 'Open the file above to preview your resume.';
    } finally {
        await task?.destroy();
    }
}

(() => {
    const contact = document.getElementById('contact');
    const edit = document.getElementById('edit-contact');
    const fields = [...contact.querySelectorAll('input')];

    function setEditing(editing) {
        for (const field of fields) {
            const value = field.previousElementSibling;
            value.textContent = field.value.trim() || 'Not provided';
            value.hidden = editing;
            field.hidden = !editing;
        }
        document.getElementById('contact-hint').hidden = !editing;
        edit.textContent = editing ? 'Done' : 'Edit';
        edit.setAttribute('aria-expanded', String(editing));
    }

    edit.hidden = false;
    setEditing(!fields[0].value);
    edit.addEventListener('click', () => {
        if (fields[0].hidden) {
            setEditing(true);
            fields[0].focus();
        } else if (fields.every(field => field.reportValidity())) {
            setEditing(false);
        }
    });
    contact.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            edit.click();
            edit.focus();
        }
    });

    const input = document.getElementById('resume');
    const download = document.getElementById('download');
    const link = document.querySelector('.file-name');
    const preview = document.getElementById('resume-preview');
    const status = document.getElementById('file-status');
    const original = {
        url: download.href, name: download.download, link: link.href,
    };
    if (original.name) void previewResume(preview, original.link);
    let localUrl;
    input.addEventListener('change', () => {
        if (localUrl) URL.revokeObjectURL(localUrl);
        let file = input.files[0];
        const invalid = file && (file.size > 5 * 1024 * 1024 || !/\.pdf$/i.test(file.name)
            || (file.type && file.type !== 'application/pdf'));
        if (invalid) {
            input.value = '';
            file = null;
        }
        localUrl = file ? URL.createObjectURL(file.slice(0, file.size, 'application/pdf')) : null;
        download.href = localUrl || original.url;
        download.download = file ? file.name : original.name;
        link.href = localUrl || original.link;
        link.querySelector('span').textContent = download.download;
        const hasFile = Boolean(download.download);
        if (hasFile) void previewResume(preview, link.href);
        document.getElementById('resume-content').hidden = download.hidden = !hasFile;
        document.getElementById('resume-hint').hidden = hasFile;
        document.querySelector('.file-action').textContent = hasFile ? 'Edit' : 'Upload';
        status.textContent = invalid ? 'Choose a PDF up to 5 MB. Your resume was not changed.'
            : file ? 'This resume will be used only for this application.' : '';
    });
})();
