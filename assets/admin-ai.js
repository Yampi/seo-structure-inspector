/* global BALOA, jQuery */
jQuery(function ($) {
  if (typeof window.BALOA_Admin === 'undefined') return;

  const admin = window.BALOA_Admin;

  admin.initAIRecommendations = function () {

    $(document).on('click', '#baloa-ai-filter-chips .filter-chip', function(e) {
      e.preventDefault();
      $('#baloa-ai-filter-chips .filter-chip').removeClass('active');
      $(this).addClass('active');
      
      const role = $(this).data('role');
      admin.renderAIRecommendations(role);
    });

    $(document).on('click', '.ai-rec-card', function(e) {
      if ($(e.target).closest('button, select, input, textarea, pre').length) return;

      const $drawer = $(this).find('.ai-rec-details-drawer');
      const $arrow = $(this).find('.ai-rec-toggle-arrow');
      
      if ($drawer.is(':visible')) {
        $drawer.slideUp('fast');
        $arrow.css('transform', 'rotate(0deg)');
      } else {
        $drawer.slideDown('fast');
        $arrow.css('transform', 'rotate(180deg)');
      }
    });

    $(document).on('click', '.btn-copy-code', function(e) {
      e.preventDefault();
      const $btn = $(this);
      const code = $btn.data('code');
      
      if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(function() {
          const oldText = $btn.text();
          $btn.text('¡Copiado!').css('color', '#10b981');
          setTimeout(() => {
            $btn.text(oldText).css('color', '#3b82f6');
          }, 2000);
        });
      } else {
        const $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(code).select();
        document.execCommand('copy');
        $temp.remove();
        const oldText = $btn.text();
        $btn.text('¡Copiado!').css('color', '#10b981');
        setTimeout(() => {
          $btn.text(oldText).css('color', '#3b82f6');
        }, 2000);
      }
    });

    $(document).on('change', '#baloa-ai-provider-select', function() {
      const selectedProvider = $(this).val();
      
      $.ajax({
        url: BALOA.ajax_url,
        method: 'POST',
        data: {
          action: 'baloa_structure_auditor_seo_save_ai_provider',
          nonce: BALOA.nonce,
          provider: selectedProvider
        }
      });

      const analyzedUrl = ($('#baloa-url-input').val() || BALOA.post_url || '').replace(/\/$/, '');
      if (analyzedUrl) {
        const cacheKey = 'baloa_structure_auditor_seo_ai_cache_' + encodeURIComponent(analyzedUrl);
        localStorage.removeItem(cacheKey);
      }
      
      admin.loadAIRecommendations();
    });

    $(document).on('click', '.btn-copy-prompt', function(e) {
      e.preventDefault();
      const $btn = $(this);
      const prompt = $btn.data('prompt');
      
      if (navigator.clipboard) {
        navigator.clipboard.writeText(prompt).then(function() {
          const oldHtml = $btn.html();
          $btn.html('💬 ¡Copiado!').css('color', '#10b981');
          setTimeout(() => {
            $btn.html(oldHtml).css('color', 'var(--text-primary)');
          }, 2000);
        });
      } else {
        const $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(prompt).select();
        document.execCommand('copy');
        $temp.remove();
        const oldHtml = $btn.html();
        $btn.html('💬 ¡Copiado!').css('color', '#10b981');
        setTimeout(() => {
          $btn.html(oldHtml).css('color', 'var(--text-primary)');
        }, 2000);
      }
    });
  };

  admin.loadAIRecommendations = function () {
    const analyzedUrl = ($('#baloa-url-input').val() || BALOA.post_url || '').replace(/\/$/, '');
    const $list = $('#baloa-ai-rec-list');

    if (!analyzedUrl) {
      $list.html(
        '<div style="text-align:center; color:var(--text-muted); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">' +
          '<span style="font-size:32px; display:block; margin-bottom:12px;">🔍</span>' +
          'Ingresa una URL en el panel superior y presiona analizar para que el grupo de expertos genere sugerencias detalladas.' +
        '</div>'
      );
      $('#baloa-ai-crit-count').text('—');
      $('#baloa-ai-count-all').text('0');
      $('#baloa-ai-count-uiux').text('0');
      $('#baloa-ai-count-seogeoaeo').text('0');
      $('#baloa-ai-count-wparch').text('0');
      return;
    }

    const cacheKey = 'baloa_structure_auditor_seo_ai_cache_' + encodeURIComponent(analyzedUrl);
    const cachedData = localStorage.getItem(cacheKey);
    if (cachedData) {
      try {
        const data = JSON.parse(cachedData);
        if (data && (Date.now() - data.timestamp) < 600000) { // 10 minutes cache
          admin.state.lastAIRecommendations = data.results;
          admin.processAIRecommendationsResults(admin.state.lastAIRecommendations);
          return;
        }
      } catch(e) {}
    }

    $list.html(
      '<div style="text-align:center; padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">' +
        '<div class="ai-skeleton-loader" style="margin: 0 auto 16px auto; width: 48px; height: 48px; border: 4px solid var(--border); border-top-color: var(--accent-purple); border-radius: 50%; animation: spin 1s linear infinite;"></div>' +
        '<p style="color:var(--text-secondary); font-size:14px; font-weight:700; margin:0 0 4px 0;">Reuniendo al Grupo de Trabajo...</p>' +
        '<p style="color:var(--text-muted); font-size:12px; margin:0;">El Consultor UI-UX, Especialista SEO-GEO-AEO y el Arquitecto de WordPress están evaluando ' + admin.escHtml(analyzedUrl) + '...</p>' +
      '</div>'
    );

    let analysisScore = '0';
    try {
      const lastResult = localStorage.getItem('baloa_structure_auditor_seo_last_result');
      if (lastResult) {
        analysisScore = JSON.parse(lastResult).global_score || '0';
      }
    } catch(e) {}

    $.ajax({
      url: BALOA.ajax_url,
      method: 'POST',
      data: {
        action: 'baloa_structure_auditor_seo_get_ai_recommendations',
        nonce: BALOA.nonce,
        url: analyzedUrl,
        analysis_hash: analysisScore
      },
      success: function(res) {
        if (res.success && res.data) {
          admin.state.lastAIRecommendations = res.data;
          
          try {
            localStorage.setItem(cacheKey, JSON.stringify({
              timestamp: Date.now(),
              results: res.data
            }));
          } catch(e) {}
          
          admin.processAIRecommendationsResults(admin.state.lastAIRecommendations);
        } else {
          $list.html(
            '<div style="text-align:center; color:var(--red); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">' +
              '✗ Error al obtener recomendaciones: ' + admin.escHtml(res.data?.message || 'Error desconocido') +
            '</div>'
          );
        }
      },
      error: function() {
        $list.html(
          '<div style="text-align:center; color:var(--red); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">' +
            '✗ Error de conexión con el motor de IA.' +
          '</div>'
        );
      }
    });
  };

  admin.processAIRecommendationsResults = function (data) {
    const total = data.recommendations.length;
    const uiux = data.recommendations.filter(r => r.role === 'ui_ux').length;
    const seo = data.recommendations.filter(r => r.role === 'seo_geo_aeo').length;
    const wparch = data.recommendations.filter(r => r.role === 'wp_architect').length;

    if (data.meta && data.meta.provider) {
      $('#baloa-ai-engine-status').html('<span>✓</span> <span>' + data.meta.provider + '</span>');
    }
    $('#baloa-ai-crit-count').text(total);

    $('#baloa-ai-count-all').text(total);
    $('#baloa-ai-count-uiux').text(uiux);
    $('#baloa-ai-count-seogeoaeo').text(seo);
    $('#baloa-ai-count-wparch').text(wparch);

    // Show/hide contextual badge based on provider
    if (data.meta && data.meta.provider && data.meta.provider.indexOf('Dinámico') !== -1) {
      $('#baloa-ai-dynamic-badge').show();
    } else {
      $('#baloa-ai-dynamic-badge').hide();
    }

    const activeRole = $('#baloa-ai-filter-chips .filter-chip.active').data('role') || 'all';
    admin.renderAIRecommendations(activeRole);
  };

  admin.renderDiagnosisBlocks = function (item) {
    let html = '';

    if (item.problema && (item.problema.causa_dom || item.problema.impacto_rastreador)) {
      html += '<div style="margin-bottom:12px;">' +
        '<strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">🧩 Diagnóstico técnico</strong>' +
        (item.problema.causa_dom ? '<p style="font-size:13px; color:var(--text-secondary); margin:0 0 4px 0;">' + admin.escHtml(item.problema.causa_dom) + '</p>' : '') +
        (item.problema.impacto_rastreador ? '<p style="font-size:12px; color:var(--text-muted); margin:0;">Impacto en rastreadores/IA: ' + admin.escHtml(item.problema.impacto_rastreador) + '</p>' : '') +
        '</div>';
    }

    if (item.ubicacion && (item.ubicacion.seccion || item.ubicacion.extracto_html)) {
      html += '<div style="margin-bottom:12px;">' +
        '<strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">📍 Ubicación en la página</strong>' +
        (item.ubicacion.seccion ? '<p style="font-size:12px; color:var(--text-secondary); margin:0 0 6px 0;">' + admin.escHtml(item.ubicacion.seccion) + (item.ubicacion.selector ? ' · <code>' + admin.escHtml(item.ubicacion.selector) + '</code>' : '') + '</p>' : '') +
        (item.ubicacion.extracto_html ? '<pre style="margin:0; padding:10px; overflow-x:auto; background:#1e293b; color:#f8fafc; border:1px solid #334155; border-radius:6px; font-family:Consolas,Monaco,monospace; font-size:12px; white-space:pre-wrap;"><code>' + admin.escHtml(item.ubicacion.extracto_html) + '</code></pre>' : '') +
        '</div>';
    }

    if (Array.isArray(item.guia_manual) && item.guia_manual.length) {
      html += '<div style="margin-bottom:12px;">' +
        '<strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">🛠️ Guía paso a paso</strong>' +
        '<ol style="margin:6px 0 0 18px; padding:0;">' +
        item.guia_manual.map(function (s) {
          return '<li style="font-size:12px; color:var(--text-secondary); margin-bottom:4px; line-height:1.5;">' + admin.escHtml(s) + '</li>';
        }).join('') +
        '</ol></div>';
    }

    if (item.autofix && item.autofix.aplica) {
      html += '<div style="margin-bottom:12px;">' +
        '<strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">✨ AutoFix (antes → después)</strong>' +
        '<pre style="margin:0 0 6px 0; padding:10px; overflow-x:auto; background:#450a0a; color:#fecaca; border:1px solid #7f1d1d; border-radius:6px; font-family:Consolas,Monaco,monospace; font-size:12px; white-space:pre-wrap;"><code>' + admin.escHtml(item.autofix.antes || '') + '</code></pre>' +
        '<pre style="margin:0; padding:10px; overflow-x:auto; background:#052e1a; color:#bbf7d0; border:1px solid #166534; border-radius:6px; font-family:Consolas,Monaco,monospace; font-size:12px; white-space:pre-wrap;"><code>' + admin.escHtml(item.autofix.despues || '') + '</code></pre>' +
        (item.autofix.preservado ? '<p style="font-size:11px; color:var(--text-muted); margin:6px 0 0 0;">' + admin.escHtml(item.autofix.preservado) + '</p>' : '') +
        '</div>';
    }

    return html;
  };

  admin.renderAIRecommendations = function (roleFilter) {
    const $list = $('#baloa-ai-rec-list');
    $list.empty();

    if (!admin.state.lastAIRecommendations || !admin.state.lastAIRecommendations.recommendations || admin.state.lastAIRecommendations.recommendations.length === 0) {
      $list.html('<div style="text-align:center; color:var(--text-muted); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">Sin recomendaciones de IA.</div>');
      return;
    }

    let listHtml = '';
    const filtered = roleFilter === 'all' 
      ? admin.state.lastAIRecommendations.recommendations 
      : admin.state.lastAIRecommendations.recommendations.filter(r => r.role === roleFilter);

    if (filtered.length === 0) {
      $list.html('<div style="text-align:center; color:var(--text-muted); padding:48px; background:var(--bg-card); border-radius:var(--radius); border:1px solid var(--border);">No hay recomendaciones para este experto.</div>');
      return;
    }

    filtered.forEach(item => {
      const isCrit = item.severity === 'critical';
      const sevLabel = isCrit ? 'Crítico' : 'Advertencia';
      const sevClass = isCrit ? 'crit' : 'warn';
      
      let roleBorderColor = '#3b82f6';
      if (item.role === 'seo_geo_aeo') roleBorderColor = '#10b981';
      if (item.role === 'wp_architect') roleBorderColor = '#8b5cf6';

      const diagHtml = admin.renderDiagnosisBlocks(item);

      listHtml += `
        <div class="ai-rec-card" data-role="${item.role}" style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; transition:all 0.3s ease; box-shadow:var(--shadow-sm); cursor:pointer; margin-bottom:16px;">
          <div class="ai-rec-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:8px;">
            <div>
              <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                <span class="sitemap-issue-indicator ${sevClass}">${sevLabel}</span>
                <span style="font-size:11px; font-weight:700; color:var(--text-muted); background:var(--bg-secondary); padding:2px 8px; border-radius:4px; border:1px solid var(--border); text-transform:uppercase;">
                  ${admin.escHtml(item.role_label)}
                </span>
              </div>
              <h3 style="font-size:16px; font-weight:800; color:var(--text-primary); margin:0 0 6px 0;">${admin.escHtml(item.title)}</h3>
            </div>
            <span class="ai-rec-toggle-arrow" style="font-size:14px; color:var(--text-muted); transition:transform 0.2s ease; display:inline-block;">▼</span>
          </div>
          
          <p style="color:var(--text-secondary); font-size:13px; line-height:1.5; margin:8px 0 0 0;">
            ${admin.escHtml(item.friction)}
          </p>

          <div class="ai-rec-details-drawer" style="display:none; margin-top:16px; border-top:1px dashed var(--border); padding-top:16px;">
            ${diagHtml}
            <div style="margin-bottom:12px;">
              <strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">💡 Solución Recomendada:</strong>
              <p style="font-size:13px; color:var(--text-secondary); margin:0 0 4px 0; font-weight:700;">${admin.escHtml(item.solution_title)}</p>
              <p style="font-size:13px; color:var(--text-secondary); margin:0;">${admin.escHtml(item.solution_desc)}</p>
            </div>

            <div style="margin-bottom:12px;">
              <strong style="font-size:12px; color:var(--text-primary); display:block; margin-bottom:4px;">📊 Justificación y Estándar:</strong>
              <p style="font-size:12px; color:var(--text-muted); margin:0; line-height:1.4;">${admin.escHtml(item.justification)}</p>
            </div>

            <div class="ai-rec-code-box-wrap" style="position:relative; margin-top:12px; border-radius:var(--radius-sm); overflow:hidden; background:#1e293b; border:1px solid #334155;">
              <div style="background:#0f172a; color:#94a3b8; font-size:11px; font-weight:700; padding:6px 12px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #334155;">
                <span>CÓDIGO SUGERIDO (${item.code_lang.toUpperCase()})</span>
                <button type="button" class="btn-copy-code" data-code="${admin.escAttr(item.code_content)}" style="background:transparent; border:none; color:#3b82f6; cursor:pointer; font-weight:bold; font-size:11px; padding:2px 6px; border-radius:3px; transition:all 0.2s;">Copiar</button>
              </div>
              <pre style="margin:0; padding:12px; overflow-x:auto; font-family:Consolas, Monaco, 'Courier New', monospace; font-size:12px; color:#f8fafc; line-height:1.5;"><code>${admin.escHtml(item.code_content)}</code></pre>
            </div>

            <div style="margin-top:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
              <span style="font-size:12px; color:var(--green); font-weight:700; display:flex; align-items:center; gap:4px;">
                <span>📈</span> Impacto Técnico: ${admin.escHtml(item.impact)}
              </span>
              <div style="display:flex; gap:8px;">
                <button type="button" class="btn-copy-prompt" data-prompt="${admin.escAttr(item.ai_prompt)}" style="background:var(--bg-secondary); color:var(--text-primary); border:1px solid var(--border); padding:6px 14px; border-radius:4px; font-size:12px; font-weight:700; cursor:pointer; transition:all 0.2s;">
                  💬 Copiar Prompt
                </button>
                ${item.autofix && item.autofix.aplica && item.autofix.check_id ? `
                <button type="button" class="btn-autofix" data-id="${admin.escAttr(item.autofix.check_id)}" data-module="${admin.escAttr(item.module || 'general')}" data-url="${admin.escAttr(($('#baloa-url-input').val() || BALOA.post_url || ''))}" style="background:linear-gradient(135deg, var(--accent-purple), #9b72e8); color:#fff; border:none; padding:6px 14px; border-radius:4px; font-size:12px; font-weight:700; cursor:pointer;">
                  ✨ Aplicar AutoFix
                </button>` : ''}
              </div>
            </div>
          </div>
        </div>
      `;
    });

    $list.html(listHtml);
  };

  admin.initAIRecommendations();
});
