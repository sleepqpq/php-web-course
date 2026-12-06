'use strict';

const MAX_BYTES = 5_000_000;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const input = document.querySelector('#image');
const preview = document.querySelector('#preview');
const fileMessage = document.querySelector('#file-message');
let previewUrl = null;

function checkFile(file) {
    if (file.size === 0) return 'Пустой файл.';
    if (file.size > MAX_BYTES) return 'Файл больше 5 000 000 байт.';
    if (!ALLOWED_TYPES.includes(file.type)) return 'Браузер не определил допустимый тип изображения.';
    return '';
}

function clearPreview() {
    preview.hidden = true;
    preview.removeAttribute('src');
    if (previewUrl !== null) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }
}

input.addEventListener('change', () => {
    clearPreview();
    const file = input.files[0];
    if (!file) {
        fileMessage.textContent = 'Файл не выбран.';
        return;
    }
    const error = checkFile(file);
    if (error !== '') {
        fileMessage.textContent = error;
        return;
    }
    fileMessage.textContent = `${file.name}: ${file.size} байт; ${file.type}`;
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
});

preview.addEventListener('load', () => {
    if (preview.naturalWidth > 6000 || preview.naturalHeight > 6000) {
        fileMessage.textContent = 'Размеры изображения больше 6000 пикселей по одной из сторон.';
        clearPreview();
        return;
    }
    preview.hidden = false;
    fileMessage.textContent += `; размеры: ${preview.naturalWidth} × ${preview.naturalHeight} пикс.`;
});

preview.addEventListener('error', () => {
    fileMessage.textContent = 'Браузер не смог прочитать изображение.';
    clearPreview();
});

document.querySelector('#clear').addEventListener('click', () => {
    input.value = '';
    clearPreview();
    fileMessage.textContent = 'Файл не выбран.';
});

const loadButton = document.querySelector('#load');
const apiMessage = document.querySelector('#api-message');
const productList = document.querySelector('#products');

loadButton.addEventListener('click', async () => {
    loadButton.disabled = true;
    productList.replaceChildren();
    apiMessage.textContent = 'Загрузка...';

    try {
        const response = await fetch('./products.json', {headers: {Accept: 'application/json'}});
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const result = await response.json();
        if (!Array.isArray(result.data)) throw new Error('Ожидался массив data.');

        for (const product of result.data) {
            const item = document.createElement('li');
            item.textContent = `${product.name}: ${product.priceCents} коп.`;
            productList.append(item);
        }
        apiMessage.textContent = `Список успешно обновлён. Получено товаров: ${result.data.length}.`;
    } catch (error) {
        apiMessage.textContent = error instanceof Error ? error.message : 'Ошибка запроса.';
    } finally {
        loadButton.disabled = false;
    }
});
