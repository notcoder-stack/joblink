const form = document.querySelector('main > form');
const payMode = form.elements.pay_mode;
function updatePay() {
    const paid = payMode.value !== 'Undisclosed';
    form.querySelector('[data-paid]').hidden = !paid;
    form.querySelector('[data-range]').hidden = payMode.value !== 'Range';
    form.elements.pay.required = paid;
    form.elements.maximum.required = payMode.value === 'Range';
    form.elements.maximum.disabled = !form.elements.maximum.required;
    form.elements.pay.disabled = !paid;
}
if (payMode) {
    payMode.addEventListener('change', updatePay);
    updatePay();
}
const method = form.elements.namedItem('method');
if (method) {
    const updateMethod = () => {
        const website = method.value === 'Website';
        form.querySelector('[data-website]').hidden = !website;
        form.elements.website.required = website;
        form.elements.website.disabled = !website;
    };
    method.addEventListener('change', updateMethod);
    updateMethod();
}
const editor = form.elements.description;
for (const button of form.querySelectorAll('[data-format]')) {
    button.addEventListener('click', () => {
        const selection = editor.value.slice(editor.selectionStart, editor.selectionEnd);
        const format = button.dataset.format;
        if (format === 'clear') {
            if (confirm('Clear the job description?')) editor.value = '';
        } else {
            const marker = format === 'bold' ? '**' : '*';
            const text = format === 'list' ? (selection || 'List item').replace(/^/gm,'- ') : marker + (selection || 'text') + marker;
            editor.setRangeText(text, editor.selectionStart, editor.selectionEnd, 'select');
        }
        editor.focus();
    });
}
const preview = document.querySelector('#preview');
preview?.addEventListener('click', async () => {
    const dialog = document.querySelector('dialog');
    const body = document.querySelector('#preview-body');
    body.textContent = 'Loading preview…';
    dialog.showModal();
    try {
        const response = await fetch(preview.dataset.url, {method:'POST', body:new FormData(form),headers:{Accept:'text/html'}});
        if (!response.ok || response.redirected) throw new Error();
        body.innerHTML = await response.text();
    } catch {
        body.textContent = 'Preview could not load. Close it and try again.';
    }
});
