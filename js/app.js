// ============================================
// VOID Store — Shared JS Utilities
// ============================================

async function loadCartCount() {
  try {
    const res = await fetch('php/cart.php?action=get');
    const data = await res.json();
    updateCartCount(data.count || 0);
  } catch(e) {}
}

function updateCartCount(n) {
  const el = document.getElementById('cartCount');
  if (!el) return;
  el.textContent = n;
  if (n > 0) el.classList.add('visible');
  else el.classList.remove('visible');
}
