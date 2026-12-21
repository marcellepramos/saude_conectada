/* Carrossel de informativos de saúde: troca sozinho a cada 8 s, pausa ao tocar/passar o mouse
   e não troca sozinho para quem pediu menos movimento no aparelho. Sem JavaScript, os 3 banners
   aparecem empilhados. Guarda qual banner estava aberto para não "voltar ao primeiro" quando a
   página da fila recarrega (a cada 20 s). */
(function () {
  var raiz = document.querySelector('.banners');
  if (!raiz) return;
  var slides = raiz.querySelectorAll('.banner');
  var pontos = raiz.querySelectorAll('.banners-ponto');
  var controles = raiz.querySelector('.banners-controles');
  if (slides.length < 2) return;

  raiz.classList.add('js');
  controles.hidden = false;

  var atual = 0;
  try { atual = parseInt(sessionStorage.getItem('banner') || '0', 10) || 0; } catch (e) {}
  if (atual < 0 || atual >= slides.length) atual = 0;

  function mostrar(i) {
    atual = (i + slides.length) % slides.length;
    for (var k = 0; k < slides.length; k++) {
      slides[k].classList.toggle('ativo', k === atual);
      pontos[k].classList.toggle('ativo', k === atual);
    }
    try { sessionStorage.setItem('banner', String(atual)); } catch (e) {}
  }

  var timer = null;
  var menosMovimento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function iniciar() { if (!menosMovimento && !timer) timer = setInterval(function () { mostrar(atual + 1); }, 8000); }
  function pausar() { if (timer) { clearInterval(timer); timer = null; } }

  raiz.addEventListener('click', function (ev) {
    var alvo = ev.target.closest('button');
    if (!alvo) return;
    if (alvo.hasAttribute('data-dir')) mostrar(atual + parseInt(alvo.getAttribute('data-dir'), 10));
    if (alvo.hasAttribute('data-ir')) mostrar(parseInt(alvo.getAttribute('data-ir'), 10));
  });

  raiz.addEventListener('mouseenter', pausar);
  raiz.addEventListener('mouseleave', iniciar);
  raiz.addEventListener('focusin', pausar);
  raiz.addEventListener('focusout', iniciar);

  /* deslizar o dedo para o lado troca de banner */
  var x0 = null;
  raiz.addEventListener('touchstart', function (ev) { x0 = ev.touches[0].clientX; pausar(); }, { passive: true });
  raiz.addEventListener('touchend', function (ev) {
    if (x0 !== null) {
      var dx = ev.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) mostrar(atual + (dx < 0 ? 1 : -1));
    }
    x0 = null; iniciar();
  }, { passive: true });

  mostrar(atual);
  iniciar();
})();
