/* Desenha o QR do cartão de emergência no próprio navegador.
   O QR contém só o endereço do resumo com o código de identificação (nada clínico). */
(function () {
  var alvo = document.getElementById('qr-cartao');
  if (!alvo || typeof qrcode === 'undefined') { return; }
  var url = new URL('resumo.php?cod=' + encodeURIComponent(alvo.dataset.codigo), window.location.href).href;
  var qr = qrcode(0, 'M');
  qr.addData(url);
  qr.make();
  alvo.innerHTML = qr.createSvgTag(5, 2);
})();
