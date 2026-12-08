// LIKING home: scrolling changes the foodteller; the photo or "스토리 읽기" opens that person's story.
// Without JavaScript the five foodtellers are a plain list and every link opens /foodteller.html?id=N.
(() => {
  'use strict';
  const stage = document.querySelector('[data-tellers]');
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const dialogs = [...document.querySelectorAll('.teller-dialog')];

  function stageScroll() {
    if (!stage) return;
    const slides = [...stage.querySelectorAll('.teller-slide')];
    const steps = [...stage.querySelectorAll('.teller-step')];
    const jumps = [...stage.querySelectorAll('[data-teller-jump]')];
    if (!slides.length || !('IntersectionObserver' in window)) return;
    stage.classList.add('is-enhanced');
    let active = 0;
    function show(index) {
      if (index === active) return;
      active = index;
      slides.forEach((slide, i) => {
        slide.classList.toggle('is-active', i === index);
        slide.classList.toggle('is-before', i < index);
        slide.inert = i !== index;
      });
      jumps.forEach((jump, i) => { if (i === index) jump.setAttribute('aria-current', 'true'); else jump.removeAttribute('aria-current'); });
      stage.style.setProperty('--teller-progress', String(index / Math.max(1, slides.length - 1)));
    }
    slides.forEach((slide, i) => { slide.inert = i !== 0; });
    // The step whose middle band holds the viewport centre is the active foodteller.
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => { if (entry.isIntersecting) show(steps.indexOf(entry.target)); });
    }, { rootMargin: '-50% 0px -50% 0px', threshold: 0 });
    steps.forEach(step => observer.observe(step));
    const goTo = i => steps[i].scrollIntoView({ behavior: reduce.matches ? 'auto' : 'smooth', block: 'center' });
    jumps.forEach((jump, i) => jump.addEventListener('click', event => { event.preventDefault(); goTo(i); }));
    // Face cards on the intro jump to that foodteller's place in the scroll.
    document.querySelectorAll('[data-teller-goto]').forEach(link => link.addEventListener('click', event => {
      const i = Number(link.dataset.tellerGoto) - 1;
      if (!steps[i]) return;
      event.preventDefault(); goTo(i);
    }));
  }

  function storyDialogs() {
    if (!dialogs.length || typeof HTMLDialogElement !== 'function') return;
    let opener = null;
    const byId = id => document.getElementById(`teller-${id}`);
    function open(id, push = true) {
      const dialog = byId(id);
      if (!dialog) return false;
      dialogs.forEach(d => { if (d.open && d !== dialog) d.close(); });
      if (!dialog.open) dialog.showModal();
      dialog.scrollTop = 0;
      document.documentElement.classList.add('has-teller-dialog');
      if (push && location.hash !== `#teller-${id}`) history.pushState({ teller: id }, '', `#teller-${id}`);
      return true;
    }
    function closeAll(pop = false) {
      dialogs.forEach(d => { if (d.open) d.close(); });
      document.documentElement.classList.remove('has-teller-dialog');
      if (!pop && /^#teller-\d+$/.test(location.hash)) history.pushState(null, '', location.pathname + location.search + '#tellers');
      if (opener && document.contains(opener)) opener.focus({ preventScroll: true });
    }
    document.addEventListener('click', event => {
      const link = event.target.closest('[data-open-teller]');
      if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey && event.button === 0) {
        if (!link.closest('.teller-dialog')) opener = link;
        if (open(link.dataset.openTeller)) event.preventDefault();
        return;
      }
      if (event.target.closest('[data-close-teller]')) { closeAll(); return; }
      // A click on the dim area outside the story closes it.
      if (event.target.classList?.contains('teller-dialog')) closeAll();
    });
    dialogs.forEach(dialog => dialog.addEventListener('cancel', event => { event.preventDefault(); closeAll(); }));
    window.addEventListener('popstate', () => {
      const m = location.hash.match(/^#teller-(\d+)$/);
      if (m) open(m[1], false); else closeAll(true);
    });
    const m = location.hash.match(/^#teller-(\d+)$/);
    if (m) open(m[1], false);
  }

  function init() { stageScroll(); storyDialogs(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
