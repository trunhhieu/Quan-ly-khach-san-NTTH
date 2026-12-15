(() => {
  const current = new URL(document.currentScript.src);
  const path = current.pathname.replace(/\/frontend(?=\/assets\/)/, '');
  const assetsIndex = path.indexOf('/assets/');
  const rootPath = assetsIndex >= 0 ? path.slice(0, assetsIndex + 1) : '/';
  const origin = current.origin === 'null' ? window.location.origin : current.origin;
  const root = new URL(rootPath, origin);
  window.HotelApp = {
    root,
    url(path) { return new URL(String(path).replace(/^\/+/, ''), root); }
  };
})();