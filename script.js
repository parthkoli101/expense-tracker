/**
 * SpendWise – script.js
 * Frontend interactions: sidebar, password toggle, form validation,
 * delete modal, flash auto-dismiss, password strength, filter persistence
 */

'use strict';

/* ── Sidebar (mobile) ────────────────────────────────────────── */
(function initSidebar() {
  const sidebar  = document.getElementById('sidebar');
  const toggle   = document.getElementById('sidebarToggle');
  const overlay  = document.getElementById('sidebarOverlay');
  if (!sidebar || !toggle) return;

  function open()  { sidebar.classList.add('open');  overlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
  function close() { sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.style.overflow = ''; }

  toggle.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
  overlay.addEventListener('click', close);

  // Swipe to close
  let startX = 0;
  sidebar.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
  sidebar.addEventListener('touchend',   e => { if (startX - e.changedTouches[0].clientX > 60) close(); }, { passive: true });
})();

/* ── Flash Message Auto-Dismiss ─────────────────────────────── */
(function initFlash() {
  const flash = document.getElementById('flash-msg');
  if (!flash) return;
  setTimeout(() => flash.style.opacity = '0', 3500);
  setTimeout(() => flash.remove(), 4000);
  flash.style.transition = 'opacity .5s ease';
})();

/* ── Password Toggle ─────────────────────────────────────────── */
document.querySelectorAll('.toggle-password').forEach(btn => {
  btn.addEventListener('click', () => {
    const target = document.getElementById(btn.dataset.target);
    if (!target) return;
    const isPass = target.type === 'password';
    target.type  = isPass ? 'text' : 'password';
    btn.textContent = isPass ? '🙈' : '👁';
  });
});

/* ── Password Strength Meter ─────────────────────────────────── */
(function initStrength() {
  const pwInput = document.getElementById('password');
  const fill    = document.getElementById('strengthFill');
  const text    = document.getElementById('strengthText');
  if (!pwInput || !fill || !text) return;

  const levels = [
    { min: 0,  pct:  0,  color: '#EF4444', label: ''         },
    { min: 1,  pct: 25,  color: '#EF4444', label: 'Weak'     },
    { min: 2,  pct: 50,  color: '#F59E0B', label: 'Fair'     },
    { min: 3,  pct: 75,  color: '#3B82F6', label: 'Good'     },
    { min: 4,  pct: 100, color: '#10B981', label: 'Strong'   },
  ];

  function score(pw) {
    let s = 0;
    if (pw.length >= 8)              s++;
    if (/[A-Z]/.test(pw))           s++;
    if (/[0-9]/.test(pw))           s++;
    if (/[^A-Za-z0-9]/.test(pw))    s++;
    return Math.min(s, 4);
  }

  pwInput.addEventListener('input', () => {
    const s = score(pwInput.value);
    const l = levels[s];
    fill.style.width      = l.pct + '%';
    fill.style.background = l.color;
    text.textContent      = l.label;
    text.style.color      = l.color;
  });
})();

/* ── Client-Side Form Validation ─────────────────────────────── */
function showFieldError(id, msg) {
  const el = document.getElementById(id);
  if (el) { el.textContent = msg; el.style.display = 'block'; }
}
function clearFieldErrors() {
  document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; });
}

// Register Form
const registerForm = document.getElementById('registerForm');
if (registerForm) {
  registerForm.addEventListener('submit', e => {
    clearFieldErrors();
    let valid = true;
    const name     = document.getElementById('full_name');
    const email    = document.getElementById('email');
    const password = document.getElementById('password');
    const confirm  = document.getElementById('confirm_password');

    if (!name.value.trim() || name.value.trim().length < 2) {
      showFieldError('err-name', 'Name must be at least 2 characters.'); valid = false;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
      showFieldError('err-email', 'Enter a valid email address.'); valid = false;
    }
    if (password.value.length < 8) {
      showFieldError('err-password', 'Password must be at least 8 characters.'); valid = false;
    }
    if (password.value !== confirm.value) {
      showFieldError('err-confirm', 'Passwords do not match.'); valid = false;
    }
    if (!valid) {
      e.preventDefault();
    } else {
      const btn = document.getElementById('registerBtn');
      if (btn) { btn.querySelector('.btn-text').style.display = 'none'; btn.querySelector('.btn-loader').style.display = 'inline'; btn.disabled = true; }
    }
  });
}

// Login Form
const loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', e => {
    clearFieldErrors();
    let valid = true;
    const email    = document.getElementById('email');
    const password = document.getElementById('password');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
      showFieldError('err-email', 'Enter a valid email address.'); valid = false;
    }
    if (!password.value) {
      showFieldError('err-password', 'Password is required.'); valid = false;
    }
    if (!valid) {
      e.preventDefault();
    } else {
      const btn = document.getElementById('loginBtn');
      if (btn) { btn.querySelector('.btn-text').style.display = 'none'; btn.querySelector('.btn-loader').style.display = 'inline'; btn.disabled = true; }
    }
  });
}

// Expense Form
const expenseForm = document.getElementById('expenseForm');
if (expenseForm) {
  expenseForm.addEventListener('submit', e => {
    clearFieldErrors();
    let valid = true;
    const title   = document.getElementById('title');
    const amount  = document.getElementById('amount');
    const cat     = document.getElementById('category');
    const pm      = document.getElementById('payment_method');
    const date    = document.getElementById('expense_date');

    if (!title || !title.value.trim() || title.value.trim().length < 2) {
      showFieldError('err-title', 'Title must be at least 2 characters.'); valid = false;
    }
    if (!amount || isNaN(amount.value) || parseFloat(amount.value) <= 0) {
      showFieldError('err-amount', 'Enter a positive amount.'); valid = false;
    }
    if (cat && !cat.value) {
      showFieldError('err-category', 'Please select a category.'); valid = false;
    }
    if (pm && !pm.value) {
      showFieldError('err-payment', 'Please select a payment method.'); valid = false;
    }
    if (date && !date.value) {
      showFieldError('err-date', 'Please select a date.'); valid = false;
    }
    if (!valid) e.preventDefault();
  });
}

/* ── Delete Confirmation Modal ───────────────────────────────── */
function confirmDelete(id, title) {
  const modal    = document.getElementById('deleteModal');
  const textEl   = document.getElementById('deleteModalText');
  const confirmBtn = document.getElementById('deleteConfirmBtn');
  if (!modal) return;
  textEl.textContent = `Are you sure you want to delete "${title}"? This action cannot be undone.`;
  confirmBtn.href    = `/delete_expense.php?id=${id}`;
  modal.classList.add('active');
}

function closeModal() {
  const modal = document.getElementById('deleteModal');
  if (modal) modal.classList.remove('active');
}

// Close modal on overlay click
document.addEventListener('click', e => {
  const modal = document.getElementById('deleteModal');
  if (modal && e.target === modal) closeModal();
});

// Close modal on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeModal();
});

/* ── Category bar animation on scroll ───────────────────────── */
(function animateBars() {
  const bars = document.querySelectorAll('.cat-bar');
  if (!bars.length) return;
  // Store target widths then reset to 0
  bars.forEach(bar => {
    const target = bar.style.width;
    bar.dataset.target = target;
    bar.style.width = '0';
  });
  // Animate on intersection
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.width = entry.target.dataset.target;
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  bars.forEach(bar => observer.observe(bar));
})();

/* ── Stat card counter animation ────────────────────────────── */
(function animateCounters() {
  document.querySelectorAll('.stat-value').forEach(el => {
    const rawText = el.textContent.trim();
    const num = parseFloat(rawText.replace(/[₹,]/g, ''));
    if (isNaN(num)) return;
    const isAmount = rawText.startsWith('₹');
    const duration = 800;
    const start = performance.now();
    function frame(now) {
      const elapsed = now - start;
      const progress = Math.min(elapsed / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
      const current = num * eased;
      if (isAmount) {
        el.textContent = '₹' + current.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else {
        el.textContent = Math.round(current).toLocaleString('en-IN');
      }
      if (progress < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  });
})();

/* ── Amount field: highlight on focus ───────────────────────── */
const amountField = document.getElementById('amount');
if (amountField) {
  amountField.addEventListener('focus', function() { this.select(); });
}
