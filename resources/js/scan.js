import jsQR from 'jsqr';

window.jsQR = jsQR;
window.dispatchEvent(new Event('presence:jsqr-ready'));
