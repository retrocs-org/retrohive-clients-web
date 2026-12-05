'use strict';

const printButton = document.querySelector('#print-labels');
const webShelfCodes = document.querySelector('#web-shelf-codes');
const labels = [...document.querySelectorAll('.label[data-code]')];

function renderCodes() {
  for (const label of labels) {
    const qr = qrcode(0, 'M');
    const address = webShelfCodes?.checked && label.dataset.web
        ? new URL(label.dataset.web, location.origin).href : label.dataset.code;
    qr.addData(address);
    qr.make();

    const canvas = label.querySelector('canvas');
    const size = qr.getModuleCount();
    const scale = 8;
    const quiet = 4;
    canvas.width = canvas.height = (size + quiet * 2) * scale;
    const context = canvas.getContext('2d');
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = '#000';
    for (let row = 0; row < size; row++) {
        for (let column = 0; column < size; column++) {
            if (qr.isDark(row, column)) {
                context.fillRect((column + quiet) * scale, (row + quiet) * scale, scale, scale);
            }
        }
    }
  }
}
webShelfCodes?.addEventListener('change', renderCodes);
renderCodes();

function updatePrintSelection() {
    for (const label of labels) {
        label.classList.toggle('is-selected', label.querySelector('.label-selected').checked);
    }
    printButton.disabled = !labels.some(label => label.classList.contains('is-selected'));
}

for (const label of labels) {
    label.querySelector('.label-selected').addEventListener('change', updatePrintSelection);
}
printButton.addEventListener('click', () => window.print());
updatePrintSelection();
