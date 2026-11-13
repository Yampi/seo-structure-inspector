/**
 * SEO Structure Module - Frontend Reactivity, DOM Inspector & Stepper Workflow
 */
(function(window, document) {
  'use strict';

  window.BaloaSEOStructure = window.BaloaSEOStructure || {};

  // Default state for DOM Inspector and Stepper
  const state = {
    step: 1,
    isResolved: false,
    xpath: '/html/body/main/section[2]/h3[1]',
    cssSelector: 'body > main > section.hero > h3.subheading',
    breadcrumbs: ['body', 'main', 'section.hero', 'h3.subheading'],
    snippetHtml: '<h3 class="subheading">Soluciones de Inteligencia Artificial</h3>',
    originalTag: 'h3',
    targetTag: 'h2',
    lineNumber: 142
  };

  function copyToClipboard(text, label) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function() {
        showToast('✓ ' + label + ' copiado al portapapeles');
      });
    } else {
      const input = document.createElement('textarea');
      input.value = text;
      document.body.appendChild(input);
      input.select();
      document.execCommand('copy');
      document.body.removeChild(input);
      showToast('✓ ' + label + ' copiado al portapapeles');
    }
  }

  function showToast(msg) {
    let toast = document.getElementById('seostructure-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'seostructure-toast';
      toast.className = 'seostructure-toast';
      document.body.appendChild(toast);
    }
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(function() {
      toast.classList.remove('show');
    }, 2500);
  }

  function escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  window.BaloaSEOStructure.renderStepper = function(targetContainer, checkData) {
    if (!targetContainer) return;

    checkData = checkData || {};
    if (checkData.xpath) state.xpath = checkData.xpath;
    if (checkData.cssSelector) state.cssSelector = checkData.cssSelector;

    const stepperHtml = `
      <div class="baloa-stepper-card" id="baloa-stepper-interactive-root">
        <div class="baloa-stepper-header">
          <div style="display:flex; align-items:center; gap:10px;">
            <span class="stepper-badge-step" id="seostructure-step-badge">Paso 1 de 3</span>
            <strong style="color:#f8fafc; font-size:14px;" id="seostructure-step-title">1. Diagnóstico Estructural & Contexto Narrativo</strong>
          </div>
          <div class="baloa-stepper-nav">
            <button type="button" class="stepper-nav-btn" id="seostructure-btn-prev" disabled>⬅️ Atrás</button>
            <button type="button" class="stepper-nav-btn" id="seostructure-btn-next">Adelante ➡️</button>
          </div>
        </div>
        <div class="baloa-stepper-body">
          <div id="seostructure-content-area"></div>
        </div>
      </div>
    `;

    targetContainer.innerHTML = stepperHtml;

    const prevBtn = document.getElementById('seostructure-btn-prev');
    const nextBtn = document.getElementById('seostructure-btn-next');
    const badgeEl = document.getElementById('seostructure-step-badge');
    const titleEl = document.getElementById('seostructure-step-title');
    const contentArea = document.getElementById('seostructure-content-area');

    function updateView() {
      badgeEl.textContent = 'Paso ' + state.step + ' de 3';
      prevBtn.disabled = (state.step === 1);
      nextBtn.disabled = (state.step === 3);

      if (state.step === 1) {
        titleEl.textContent = '1. Diagnóstico Estructural & Jerarquía Tipo Libro';
        contentArea.innerHTML = `
          <div class="narrative-tree-container">
            <div style="font-size:12px; color:#94a3b8; margin-bottom:10px;">📖 Índice Narrativo de Lectura Detectado:</div>
            <div class="narrative-tree-node node-h1">📌 H1: Auditoría SEO de Estructura</div>
            <div class="narrative-tree-node ${state.isResolved ? 'node-success' : 'node-error'}">
              <span>${state.isResolved ? '✓ H2: Soluciones de Inteligencia Artificial' : '⚠️ [SALTO DETECTADO] Falta Subtítulo H2 antes de esta sección H3'}</span>
              <span style="font-size:11px; opacity:0.8;">${state.isResolved ? 'OK' : 'Falla de Jerarquía'}</span>
            </div>
            <div class="narrative-tree-node node-h3">📄 H3: Detalle o Subsección Secundaria</div>
          </div>
          <div style="margin-top:12px; font-size:13px; color:#cbd5e1; background:rgba(255,255,255,0.03); padding:10px; border-radius:6px;">
            💡 <strong>Diagnóstico de Contexto:</strong> ${escapeHtml(checkData.desc || 'El documento salta de jerarquía directa (H1 -> H3) sin introducir la sección H2 correspondiente.')}
          </div>
        `;
      } else if (state.step === 2) {
        titleEl.textContent = '2. Percepción IA & Respuesta Sintética (AEO/GEO)';
        contentArea.innerHTML = `
          <div class="ai-perception-box ${state.isResolved ? 'resolved' : ''}">
            <div style="display:flex; align-items:center; gap:8px; font-weight:700; margin-bottom:8px; font-size:14px;">
              <span>${state.isResolved ? '🟢 Visibilidad IA: 100% Legible' : '🔴 Visibilidad IA: Contexto Roto (AI Context Disrupted)'}</span>
            </div>
            <p style="margin:0;">
              ${state.isResolved 
                ? '¡Excelente! Los modelos de lenguaje (ChatGPT, Gemini, Perplexity) entienden la jerarquía continua de tu contenido y pueden extraer esta sección para Featured Snippets.'
                : 'Cuando un motor de IA procesa esta sección, no logra asociar el subtema H3 con la idea principal del H1. Esto provoca que la página sea omitida en las respuestas generativas de IA (AEO).'
              }
            </p>
          </div>
          <div style="margin-top:14px; font-size:12px; color:#94a3b8;">
            📌 Presiona <strong>Adelante ➡️</strong> para revisar la comparativa Diff Inline y aplicar la solución.
          </div>
        `;
      } else if (state.step === 3) {
        titleEl.textContent = '3. Previsualización Diff Inline, Fix & Reevaluación en Vivo';
        contentArea.innerHTML = `
          <div style="background:rgba(15, 23, 42, 0.6); border:1px solid rgba(255, 255, 255, 0.08); padding:16px; border-radius:8px; margin-bottom:16px;">
            <div style="font-weight:700; color:#10b981; margin-bottom:8px;">🛠️ Comparativa de Código (Diff Inline):</div>
            <div class="diff-inline-box">
              <div class="diff-line diff-removed">
                <span class="diff-sign">-</span>
                <code>&lt;h3 class="subheading"&gt;Soluciones de Inteligencia Artificial&lt;/h3&gt;</code>
              </div>
              <div class="diff-line diff-added">
                <span class="diff-sign">+</span>
                <code>&lt;h2 class="subheading"&gt;Soluciones de Inteligencia Artificial&lt;/h2&gt;</code>
              </div>
            </div>
            <div style="margin-top:14px;">
              <button type="button" class="btn-apply-fix-stepper" id="seostructure-btn-fix">
                ${state.isResolved ? '✓ Corrección Aplicada (Reevaluado)' : '✨ Aplicar Corrección Sugerida & Reevaluar en Vivo'}
              </button>
            </div>
          </div>
          <div style="font-size:12px; color:#94a3b8;">
            💡 Puedes usar la botonera <strong>⬅️ Atrás</strong> y <strong>Adelante ➡️</strong> libremente para verificar el estado de la estructura antes y después de aplicar el fix.
          </div>
        `;

        const fixBtn = document.getElementById('seostructure-btn-fix');
        if (fixBtn) {
          fixBtn.addEventListener('click', function() {
            state.isResolved = true;
            fixBtn.textContent = '✓ Corrección Aplicada (Reevaluado)';
            fixBtn.style.background = '#059669';
            updateView();
            showToast('✓ Estructura corregida y reevaluada correctamente');
          });
        }
      }
    }

    if (prevBtn && nextBtn) {
      prevBtn.addEventListener('click', function() {
        if (state.step > 1) { state.step--; updateView(); }
      });

      nextBtn.addEventListener('click', function() {
        if (state.step < 3) { state.step++; updateView(); }
      });
    }

    updateView();
  };

  document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('baloa-stepper-interactive-container');
    if (container) {
      window.BaloaSEOStructure.renderStepper(container);
    }

    // Attach copy button listeners
    const btnXPath = document.getElementById('btn-copy-xpath');
    if (btnXPath) {
      btnXPath.addEventListener('click', function() {
        copyToClipboard(state.xpath, 'XPath');
      });
    }

    const btnCSS = document.getElementById('btn-copy-css');
    if (btnCSS) {
      btnCSS.addEventListener('click', function() {
        copyToClipboard(state.cssSelector, 'Selector CSS');
      });
    }

    const btnSnippet = document.getElementById('btn-copy-snippet');
    if (btnSnippet) {
      btnSnippet.addEventListener('click', function() {
        copyToClipboard(state.snippetHtml, 'Snippet HTML');
      });
    }
  });

})(window, document);
