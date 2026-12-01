const productForm = document.querySelector('.product-add-form');
const fileInput = productForm.elements.image;
const preview = productForm.querySelector('[data-image-preview]');
const placeholder = productForm.querySelector('[data-image-placeholder]');
const stockInput = productForm.elements.stock;
const statusOutput = productForm.querySelector('#product-stock-status');
let previewUrl;

function updatePreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const image = fileInput.files[0];
    previewUrl = image ? URL.createObjectURL(image) : null;
    if (previewUrl) {
        preview.src = previewUrl;
        preview.hidden = false;
        placeholder.hidden = true;
    } else {
        preview.removeAttribute('src');
        preview.hidden = true;
        placeholder.hidden = false;
    }
}

function updateStatus() {
    statusOutput.value = stockInput.valueAsNumber > 0 ? 'Đang bán' : 'Hết hàng';
}

fileInput.addEventListener('change', updatePreview);
preview.addEventListener('error', () => {
    preview.hidden = true;
    placeholder.hidden = false;
});
stockInput.addEventListener('input', updateStatus);
updatePreview();
updateStatus();
