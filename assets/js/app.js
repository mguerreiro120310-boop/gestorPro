document.addEventListener('DOMContentLoaded', () => {
  const refreshIcons = () => {
    if (window.lucide) {
      window.lucide.createIcons();
    }
  };
  refreshIcons();

  // =========================================================================
  // 1. PWA: Registro do Service Worker & Botão "Instalar Aplicativo"
  // =========================================================================
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
  }

  let deferredInstallPrompt = null;
  const installBtns = document.querySelectorAll('[data-pwa-install]');
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    installBtns.forEach((btn) => { btn.hidden = false; });
  });

  installBtns.forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!deferredInstallPrompt) return;
      deferredInstallPrompt.prompt();
      await deferredInstallPrompt.userChoice.catch(() => {});
      deferredInstallPrompt = null;
      installBtns.forEach((b) => { b.hidden = true; });
    });
  });

  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    installBtns.forEach((b) => { b.hidden = true; });
  });

  // =========================================================================
  // 2. Navegação Mobile (Landing & Painel)
  // =========================================================================
  const navToggle = document.querySelector('[data-lp-toggle]');
  const navLinks = document.querySelector('[data-lp-links]');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
  }

  const sidebar = document.querySelector('[data-adm-sidebar]');
  const overlay = document.querySelector('[data-adm-overlay]');
  document.querySelectorAll('[data-adm-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (sidebar) sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('show');
    });
  });
  if (overlay) {
    overlay.addEventListener('click', () => {
      if (sidebar) sidebar.classList.remove('open');
      overlay.classList.remove('show');
    });
  }

  // =========================================================================
  // 3. Máscaras e Limites Estritos de Entrada (Telefone, CEP, Dígitos, UF, Código)
  // =========================================================================
  const formatBrPhone = (val) => {
    const d = val.replace(/\D/g, '').slice(0, 11);
    if (d.length === 0) return '';
    if (d.length <= 2) return `(${d}`;
    if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
    if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7, 11)}`;
  };

  const formatCep = (val) => {
    const d = val.replace(/\D/g, '').slice(0, 8);
    return d.length > 5 ? `${d.slice(0, 5)}-${d.slice(5)}` : d;
  };

  document.querySelectorAll('[data-mask]').forEach((input) => {
    const type = input.getAttribute('data-mask');
    const applyMask = () => {
      const maxDigits = parseInt(input.getAttribute('data-max-digits') || '15', 10);
      if (type === 'phone') {
        input.value = formatBrPhone(input.value);
      } else if (type === 'cep') {
        input.value = formatCep(input.value);
      } else if (type === 'digits') {
        input.value = input.value.replace(/\D/g, '').slice(0, maxDigits);
      } else if (type === 'uf') {
        input.value = input.value.replace(/[^a-zA-Z]/g, '').toUpperCase().slice(0, 2);
      } else if (type === 'code') {
        const max = parseInt(input.getAttribute('maxlength') || '40', 10);
        input.value = input.value.replace(/[^a-zA-Z0-9._\-/]/g, '').toUpperCase().slice(0, max);
      } else if (type === 'subdomain') {
        const max = parseInt(input.getAttribute('maxlength') || '40', 10);
        input.value = input.value.toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, max);
      }
    };
    input.addEventListener('input', applyMask);
    if (input.value) applyMask();
  });

  // Limita número de dígitos/valor máximo em campos numéricos (input[type="number"])
  document.querySelectorAll('input[type="number"][max]').forEach((numInput) => {
    numInput.addEventListener('input', () => {
      const max = parseFloat(numInput.getAttribute('max'));
      const min = parseFloat(numInput.getAttribute('min'));
      if (!Number.isNaN(max) && numInput.value !== '' && parseFloat(numInput.value) > max) {
        numInput.value = String(max);
      }
      if (!Number.isNaN(min) && min >= 0 && numInput.value.startsWith('-')) {
        numInput.value = numInput.value.replace('-', '');
      }
    });
  });

  // =========================================================================
  // 4. Contadores de Caracteres em Tempo Real (data-counter)
  // =========================================================================
  document.querySelectorAll('[data-counter][maxlength]').forEach((field) => {
    const max = parseInt(field.getAttribute('maxlength') || '0', 10);
    if (!max) return;
    const targetId = field.getAttribute('data-counter');
    let counterEl = targetId ? document.getElementById(targetId) : null;

    if (!counterEl) {
      counterEl = document.createElement('span');
      counterEl.className = 'char-counter';
      const group = field.closest('.form-group');
      const label = group ? group.querySelector('.form-label') : null;
      if (label && !label.parentElement.classList.contains('label-row')) {
        const row = document.createElement('div');
        row.className = 'label-row';
        label.parentNode.insertBefore(row, label);
        row.appendChild(label);
        row.appendChild(counterEl);
      } else {
        field.insertAdjacentElement('afterend', counterEl);
      }
    }

    const updateCount = () => {
      const len = field.value.length;
      counterEl.textContent = `${len}/${max}`;
      counterEl.classList.toggle('near-limit', len >= max * 0.85 && len < max);
      counterEl.classList.toggle('at-limit', len >= max);
    };
    field.addEventListener('input', updateCount);
    updateCount();
  });

  // =========================================================================
  // 5. Mostrar/Ocultar Senha & Medidor de Força de Senha
  // =========================================================================
  document.querySelectorAll('[data-pw-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const wrap = btn.closest('.pw-wrap');
      const input = wrap ? wrap.querySelector('input') : null;
      if (!input) return;
      const isPw = input.type === 'password';
      input.type = isPw ? 'text' : 'password';
      btn.setAttribute('aria-label', isPw ? 'Ocultar senha' : 'Mostrar senha');
      btn.innerHTML = isPw
        ? '<i data-lucide="eye-off" width="17" height="17"></i>'
        : '<i data-lucide="eye" width="17" height="17"></i>';
      refreshIcons();
    });
  });

  document.querySelectorAll('[data-pw-strength]').forEach((input) => {
    const meterWrap = document.getElementById(input.getAttribute('data-pw-strength'));
    if (!meterWrap) return;
    const fill = meterWrap.querySelector('.pw-meter-fill');
    const text = meterWrap.querySelector('.pw-meter-text');
    input.addEventListener('input', () => {
      const v = input.value;
      let score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v) || /[^A-Za-z0-9]/.test(v)) score++;

      const states = [
        { w: '0%', c: '#E2E8F0', t: 'Use de 8 a 72 caracteres (misture letras e números).' },
        { w: '28%', c: '#DC2626', t: 'Senha fraca — adicione mais caracteres ou números.' },
        { w: '55%', c: '#D97706', t: 'Senha razoável — adicione maiúsculas ou símbolos.' },
        { w: '80%', c: '#2563EB', t: 'Boa senha!' },
        { w: '100%', c: '#16A36A', t: 'Senha forte e segura!' }
      ];
      const st = v.length === 0 ? states[0] : (v.length < 8 ? states[1] : states[Math.max(2, score)]);
      if (fill) { fill.style.width = st.w; fill.style.backgroundColor = st.c; }
      if (text) { text.textContent = st.t; text.style.color = v.length === 0 ? 'var(--gp-muted)' : st.c; }
    });
  });

  // =========================================================================
  // 6. UX Intuitiva no Cadastro de Produtos (Prévia de Desconto & Fotos)
  // =========================================================================
  const priceInput = document.querySelector('[data-product-price]');
  const promoInput = document.querySelector('[data-product-promo]');
  const discountHint = document.getElementById('productDiscountPreview');
  if (priceInput && promoInput && discountHint) {
    const updatePromoPreview = () => {
      const p = parseFloat(priceInput.value || '0');
      const pr = parseFloat(promoInput.value || '0');
      if (p > 0 && pr > 0) {
        if (pr >= p) {
          discountHint.textContent = 'Atenção: o preço promocional precisa ser menor que o preço normal.';
          discountHint.style.color = 'var(--gp-danger)';
        } else {
          const pct = Math.round((1 - pr / p) * 100);
          const diff = (p - pr).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
          discountHint.textContent = `Vitrine exibirá selo -${pct}% (economia de ${diff} para o cliente).`;
          discountHint.style.color = 'var(--gp-success)';
        }
      } else {
        discountHint.textContent = 'Deixe em branco caso o produto não esteja em promoção.';
        discountHint.style.color = 'var(--gp-muted)';
      }
    };
    priceInput.addEventListener('input', updatePromoPreview);
    promoInput.addEventListener('input', updatePromoPreview);
    updatePromoPreview();
  }

  const filePreviewInput = document.querySelector('[data-image-preview]');
  if (filePreviewInput) {
    const container = document.getElementById(filePreviewInput.getAttribute('data-image-preview'));
    filePreviewInput.addEventListener('change', () => {
      if (!container) return;
      container.innerHTML = '';
      Array.from(filePreviewInput.files || []).slice(0, 8).forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        container.appendChild(img);
      });
    });
  }

  // =========================================================================
  // 7. UX Intuitiva em Estoque (Simulador de Novo Saldo em Tempo Real)
  // =========================================================================
  const invProduct = document.querySelector('[data-inv-product]');
  const invType = document.querySelector('[data-inv-type]');
  const invQty = document.querySelector('[data-inv-qty]');
  const invPreview = document.getElementById('inventoryBalancePreview');
  if (invProduct && invType && invQty && invPreview) {
    const calcBalance = () => {
      const opt = invProduct.options[invProduct.selectedIndex];
      const curr = opt && opt.dataset.stock !== undefined ? parseInt(opt.dataset.stock, 10) : null;
      const qty = parseInt(invQty.value || '0', 10);
      const t = invType.value;
      if (curr === null || Number.isNaN(curr)) {
        invPreview.textContent = 'Selecione um produto acima para visualizar o cálculo do saldo.';
        invPreview.style.color = 'var(--gp-muted)';
        return;
      }
      if (Number.isNaN(qty)) return;
      let next = curr;
      if (t === 'in') next = curr + qty;
      else if (t === 'out') next = curr - qty;
      else next = qty;

      if (next < 0) {
        invPreview.textContent = `Estoque insuficiente! Saldo atual: ${curr} un. (não é possível retirar ${qty} un.).`;
        invPreview.style.color = 'var(--gp-danger)';
      } else {
        invPreview.textContent = `Simulação: Saldo atual ${curr} un. → Novo saldo será ${next} un.`;
        invPreview.style.color = 'var(--gp-primary)';
      }
    };
    invProduct.addEventListener('change', calcBalance);
    invType.addEventListener('change', calcBalance);
    invQty.addEventListener('input', calcBalance);
    calcBalance();
  }

  // =========================================================================
  // 8. UX Intuitiva em Aparência (Pré-visualização ao Vivo do Banner e Cores)
  // =========================================================================
  const liveBanner = document.getElementById('appearanceLivePreview');
  if (liveBanner) {
    const pCol = document.querySelector('input[name="primary_color"]');
    const sCol = document.querySelector('input[name="secondary_color"]');
    const bTitle = document.querySelector('input[name="banner_title"]');
    const bSub = document.querySelector('textarea[name="banner_subtitle"]');
    const bCta = document.querySelector('input[name="banner_cta_text"]');
    const syncAppearance = () => {
      const pc = pCol ? pCol.value : '#2563EB';
      const sc = sCol ? sCol.value : '#14233B';
      liveBanner.style.background = `linear-gradient(135deg, ${sc} 0%, ${pc} 100%)`;
      const tEl = liveBanner.querySelector('[data-prev-title]');
      const sEl = liveBanner.querySelector('[data-prev-sub]');
      const cEl = liveBanner.querySelector('[data-prev-cta]');
      if (tEl && bTitle) tEl.textContent = bTitle.value.trim() || 'Bem-vindo à sua loja';
      if (sEl && bSub) sEl.textContent = bSub.value.trim() || 'Produtos selecionados com compra segura.';
      if (cEl && bCta) {
        cEl.textContent = bCta.value.trim() || 'Ver produtos';
        cEl.style.color = sc;
      }
    };
    [pCol, sCol, bTitle, bSub, bCta].forEach((el) => el && el.addEventListener('input', syncAppearance));
    syncAppearance();
  }

  // =========================================================================
  // 9. Checkout: Cálculo Dinâmico de Frete/Total & Busca Automática de CEP
  // =========================================================================
  const checkoutRoot = document.querySelector('[data-checkout-subtotal]');
  if (checkoutRoot) {
    const baseNet = parseFloat(checkoutRoot.getAttribute('data-checkout-subtotal') || '0');
    const shipDisplay = document.getElementById('checkoutShippingValue');
    const totalDisplay = document.getElementById('checkoutGrandTotal');
    const addressBox = document.getElementById('checkoutAddressSection');
    const requiredWhenDelivery = addressBox ? addressBox.querySelectorAll('[data-delivery-required]') : [];

    const formatBRL = (n) => n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    const updateCheckoutTotals = () => {
      const checked = document.querySelector('input[name="shipping_method_id"]:checked');
      if (!checked) return;
      const cost = parseFloat(checked.getAttribute('data-shipping-cost') || '0');
      const isPickup = checked.getAttribute('data-shipping-type') === 'pickup';

      if (shipDisplay) {
        shipDisplay.textContent = cost <= 0 ? 'Grátis' : formatBRL(cost);
        shipDisplay.classList.toggle('text-success', cost <= 0);
      }
      if (totalDisplay) {
        totalDisplay.textContent = formatBRL(Math.max(0, baseNet + cost));
      }
      if (addressBox) {
        addressBox.style.display = isPickup ? 'none' : 'block';
        requiredWhenDelivery.forEach((inp) => { inp.required = !isPickup; });
      }
    };

    document.querySelectorAll('input[name="shipping_method_id"]').forEach((r) => {
      r.addEventListener('change', updateCheckoutTotals);
    });
    updateCheckoutTotals();

    // Auto-preenchimento de endereço via ViaCEP
    const cepInput = document.querySelector('input[name="zip_code"]');
    const cepStatus = document.getElementById('cepLookupStatus');
    if (cepInput) {
      let lastLookedUp = '';
      cepInput.addEventListener('input', async () => {
        const digits = cepInput.value.replace(/\D/g, '');
        if (digits.length !== 8 || digits === lastLookedUp) return;
        lastLookedUp = digits;
        if (cepStatus) {
          cepStatus.textContent = 'Buscando endereço pelo CEP...';
          cepStatus.style.color = 'var(--gp-primary)';
        }
        try {
          const resp = await fetch(`https://viacep.com.br/ws/${digits}/json/`);
          const data = await resp.json();
          if (data && !data.erro) {
            const setVal = (name, val) => {
              const el = document.querySelector(`[name="${name}"]`);
              if (el && val) el.value = val;
            };
            setVal('street', data.logradouro);
            setVal('neighborhood', data.bairro);
            setVal('city', data.localidade);
            setVal('state', data.uf);
            if (cepStatus) {
              cepStatus.textContent = 'Endereço encontrado! Confira e informe o número.';
              cepStatus.style.color = 'var(--gp-success)';
            }
            const numEl = document.querySelector('input[name="number"]');
            if (numEl) numEl.focus();
          } else if (cepStatus) {
            cepStatus.textContent = 'CEP não localizado automaticamente. Preencha os campos abaixo.';
            cepStatus.style.color = 'var(--gp-warning)';
          }
        } catch (_) {
          if (cepStatus) cepStatus.textContent = '';
        }
      });
    }
  }

  // =========================================================================
  // 10. Confirmações, Loading, Galeria e Copiar para Área de Transferência
  // =========================================================================
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Deseja confirmar esta ação?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('form:not([data-no-loading])').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.classList.contains('is-loading')) {
        btn.classList.add('is-loading');
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = 'Processando...';
      }
    });
  });

  const mainImg = document.querySelector('[data-gallery-main]');
  document.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const src = btn.getAttribute('data-gallery-thumb');
      if (mainImg && src) {
        mainImg.src = src;
        document.querySelectorAll('[data-gallery-thumb]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
      }
    });
  });

  document.querySelectorAll('[data-copy-text]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const text = btn.getAttribute('data-copy-text') || '';
      const fullText = text.startsWith('/') ? (window.location.origin + text) : text;
      try {
        await navigator.clipboard.writeText(fullText);
        const orig = btn.innerHTML;
        btn.textContent = 'Copiado!';
        setTimeout(() => { btn.innerHTML = orig; refreshIcons(); }, 1800);
      } catch (_) {}
    });
  });
});
