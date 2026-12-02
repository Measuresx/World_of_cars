(() => {
  const fallback = document.body.dataset.carPlaceholder || 'assets/sedan-161d25b26b91/car-placeholder.png';
  function replaceBroken(img) {
    if (img.getAttribute('src') === fallback) return;
    img.src = fallback;
    img.alt = 'Generic vehicle illustration, not listing photo';
    const caption = img.closest('.detail-art')?.nextElementSibling;
    if (caption?.hasAttribute('data-photo-caption')) caption.textContent = 'Illustration only · photo unavailable';
  }
  document.querySelectorAll('img[data-listing-photo]').forEach(img => {
    img.addEventListener('error', () => replaceBroken(img));
    if (img.complete && img.naturalWidth === 0) replaceBroken(img);
  });
})();
