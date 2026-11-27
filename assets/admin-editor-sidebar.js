/**
 * Baloa Structure Auditor SEO - Gutenberg Editor Sidebar
 * Citations & Bibliography AI Assistant
 *
 * @package BaloaStructureAuditorSEO
 * @since   4.0.0
 */

(function (wp) {
  'use strict';

  if (!wp || !wp.plugins || !wp.editPost || !wp.element || !wp.components || !wp.data) {
    return;
  }

  const { registerPlugin } = wp.plugins;
  const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editPost;
  const { createElement: el, useState, useEffect, useCallback, Fragment } = wp.element;
  const { Button, Spinner, Notice, TabPanel } = wp.components;
  const { useSelect, useDispatch } = wp.data;
  const { createBlock } = wp.blocks;

  const cfg = window.BALOA_EDITOR || {
    ajax_url: '/wp-admin/admin-ajax.php',
    nonce: '',
    post_id: 0,
    post_url: '',
    post_title: '',
    is_premium: false,
    ai_active: false,
    i18n: {}
  };

  const i18n = cfg.i18n || {};

  // Ícono SVG de Baloa (Estilo Búho Oficial de Baloa SEO - Alta Definición)
  const BaloaIcon = el(
    'svg',
    {
      width: 20,
      height: 20,
      viewBox: '0 0 24 24',
      fill: 'none',
      stroke: 'currentColor',
      strokeWidth: 2,
      strokeLinecap: 'round',
      strokeLinejoin: 'round',
      className: 'baloa-editor-icon-svg'
    },
    el('path', { d: 'M12 3c-4.97 0-9 4.03-9 9 0 2.12.74 4.07 1.97 5.61L4 21l3.5-.95A8.94 8.94 0 0 0 12 21c4.97 0 9-4.03 9-9s-4.03-9-9-9z' }),
    el('circle', { cx: '9', cy: '11', r: '2', fill: 'currentColor' }),
    el('circle', { cx: '15', cy: '11', r: '2', fill: 'currentColor' }),
    el('path', { d: 'M12 13l-1 2h2l-1-2z', fill: 'currentColor' })
  );

  /**
   * Aplana la estructura anidada de bloques de Gutenberg (Columnas, Grupos, Covers)
   */
  function flattenBlocks(blockList) {
    let result = [];
    if (!Array.isArray(blockList)) return result;
    for (let i = 0; i < blockList.length; i++) {
      const b = blockList[i];
      result.push(b);
      if (b.innerBlocks && b.innerBlocks.length > 0) {
        result = result.concat(flattenBlocks(b.innerBlocks));
      }
    }
    return result;
  }

  /**
   * Limpia etiquetas HTML de un string
   */
  function stripHtml(html) {
    if (!html) return '';
    return String(html).replace(/<[^>]+>/g, '').trim();
  }

  /**
   * Cuenta palabras de forma consistente
   */
  function countWords(text) {
    if (!text) return 0;
    const clean = stripHtml(text).replace(/[^\w\s\u00C0-\u017F]/gi, ' ').trim();
    if (!clean) return 0;
    return clean.split(/\s+/).filter(Boolean).length;
  }

  /**
   * Scroll y foco a un bloque del editor
   */
  function scrollToBlock(clientId, selectBlockFn) {
    if (!clientId) return;
    if (typeof selectBlockFn === 'function') {
      selectBlockFn(clientId);
    }
    setTimeout(() => {
      const domElem = document.getElementById(`block-${clientId}`);
      if (domElem && typeof domElem.scrollIntoView === 'function') {
        domElem.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, 50);
  }

  /* ── PESTAÑA 1: ESTRUCTURA & JERARQUÍA (OUTLINE EN VIVO) ── */
  function TabOutline({ blocks, selectBlock, updateBlockAttributes, showToast }) {
    const flat = flattenBlocks(blocks);
    const headings = flat.filter((b) => b.name === 'core/heading');

    // En WordPress el título superior ya es el <h1>; el primer encabezado del cuerpo debe ser H2.
    let h1InBodyCount = 0;
    let hasJumps = false;
    let prevLevel = 1;

    const analyzedHeadings = headings.map((h) => {
      const level = (h.attributes && h.attributes.level) || 2;
      const text = stripHtml((h.attributes && h.attributes.content) || '');
      if (level === 1) h1InBodyCount++;

      let jump = false;
      let jumpFrom = 0;
      if (level > prevLevel + 1) {
        jump = true;
        jumpFrom = prevLevel;
        hasJumps = true;
      }
      prevLevel = level === 1 ? 2 : level;

      return {
        clientId: h.clientId,
        level,
        text,
        jump,
        jumpFrom,
        isEmpty: text.length === 0,
        isLong: text.length > 70
      };
    });

    const normalizeLevels = () => {
      let currentExpected = 1;
      let fixedCount = 0;

      analyzedHeadings.forEach((h) => {
        if (h.level === 1) {
          updateBlockAttributes(h.clientId, { level: 2 });
          currentExpected = 2;
          fixedCount++;
          return;
        }
        if (h.level > currentExpected + 1) {
          const correctedLevel = Math.max(2, currentExpected + 1);
          updateBlockAttributes(h.clientId, { level: correctedLevel });
          currentExpected = correctedLevel;
          fixedCount++;
          return;
        }
        currentExpected = h.level;
      });

      showToast(i18n.hierarchy_normalized || `✓ ${fixedCount} encabezados normalizados con éxito.`);
    };

    return el(
      'div',
      { className: 'baloa-tab-content' },

      el(
        'div',
        { className: 'baloa-outline-summary-card' },
        el(
          'div',
          { className: 'baloa-outline-summary-row' },
          el('strong', {}, i18n.outline_title || 'Árbol de Encabezados'),
          el('span', {}, `${headings.length} encabezados`)
        ),

        el(
          'div',
          { className: 'baloa-outline-alerts' },
          h1InBodyCount > 0 &&
            el('div', { className: 'baloa-outline-alert-item' }, '⚠️ ' + (i18n.multiple_h1 || `Se detectaron ${h1InBodyCount} bloque(s) H1 dentro del cuerpo. El título del post ya es el H1; cámbialos a H2.`)),
          hasJumps &&
            el('div', { className: 'baloa-outline-alert-item' }, '⚠️ ' + (i18n.jump_detected || 'Existen saltos ilógicos de nivel (ej. H1 a H3 o H2 a H4).')),
          !hasJumps && h1InBodyCount === 0 && headings.length > 0 &&
            el('div', { className: 'baloa-outline-alert-item baloa-outline-alert-item--ok' }, i18n.hierarchy_ok || '✓ Jerarquía semántica sin saltos (Título = H1).')
        )
      ),

      (hasJumps || h1InBodyCount > 0) &&
        el(
          'button',
          {
            type: 'button',
            className: 'baloa-sidebar-action-btn',
            style: { margin: '4px 0 10px 0' },
            onClick: normalizeLevels
          },
          '⚡ ' + (i18n.normalize_hierarchy || 'Normalizar niveles de encabezado')
        ),

      headings.length === 0 &&
        el('div', { className: 'baloa-sidebar-empty' }, i18n.no_headings || 'Aún no se han insertado encabezados en este post.'),

      headings.length > 0 &&
        el(
          'div',
          { className: 'baloa-outline-tree' },
          analyzedHeadings.map((h, i) =>
            el(
              'button',
              {
                key: `heading-${h.clientId}-${i}`,
                type: 'button',
                className: `baloa-outline-item baloa-outline-item--h${h.level}`,
                onClick: () => {
                  scrollToBlock(h.clientId, selectBlock);
                  showToast('✓ ' + (i18n.locate_heading || 'Encabezado enfocado en el editor'));
                }
              },
              el('span', { className: `baloa-heading-badge baloa-heading-badge--h${h.level}` }, `H${h.level}`),
              el('span', { className: 'baloa-heading-text' }, h.isEmpty ? `(${i18n.empty_heading || 'vacío'})` : h.text),
              h.jump && el('span', { className: 'baloa-heading-warning-pill' }, `Salto: H${h.jumpFrom}→H${h.level}`),
              h.isLong && el('span', { className: 'baloa-heading-warning-pill' }, '>70 car.')
            )
          )
        )
    );
  }

  /* ── PESTAÑA 2: AUDITOR DE IMÁGENES & ALT TEXT ── */
  function TabMedia({ blocks, selectBlock, updateBlockAttributes, showToast }) {
    const flat = flattenBlocks(blocks);
    const images = flat.filter((b) => b.name === 'core/image' || b.name === 'core/media-text' || b.name === 'core/cover');

    const getImgUrl = (b) => (b.attributes && (b.attributes.url || b.attributes.mediaUrl)) || '';
    const getImgAlt = (b) => (b.attributes && (b.attributes.alt || b.attributes.mediaAlt)) || '';
    const getAltAttrKey = (b) => (b.name === 'core/media-text' ? 'mediaAlt' : 'alt');
    const isGenericAlt = (alt) => /^(imagen|foto|image|photo|img|dsc|screenshot|banner|logo)[\s_-]*\d*$/i.test(alt.trim());

    const missingAltCount = images.filter((b) => getImgAlt(b).trim().length === 0).length;

    return el(
      'div',
      { className: 'baloa-tab-content' },

      el(
        'div',
        { className: 'baloa-sidebar-stats-card' },
        el(
          'div',
          { className: 'baloa-sidebar-stats-row' },
          el('span', { className: 'baloa-sidebar-stats-title' }, i18n.total_images || 'Imágenes detectadas'),
          el('span', { className: 'baloa-sidebar-coverage-val' }, `${images.length}`)
        ),
        el(
          'div',
          { className: 'baloa-sidebar-stats-chips' },
          el('span', { className: 'baloa-stat-chip baloa-stat-chip--backed' }, `✓ ${images.length - missingAltCount} con ALT`),
          missingAltCount > 0 &&
            el('span', { className: 'baloa-stat-chip baloa-stat-chip--unbacked' }, `⚠️ ${missingAltCount} sin texto ALT`)
        )
      ),

      images.length === 0 &&
        el('div', { className: 'baloa-sidebar-empty' }, i18n.no_images || 'No se han insertado bloques de imagen.'),

      images.length > 0 &&
        el(
          'div',
          { className: 'baloa-sidebar-claims-list' },
          images.map((img, idx) => {
            const url = getImgUrl(img);
            const alt = getImgAlt(img);
            const hasAlt = alt.trim().length > 0;
            const altTooLong = hasAlt && countWords(alt) > 25;
            const altGeneric = hasAlt && isGenericAlt(alt);
            const filename = url.split('/').pop() || `Imagen #${idx + 1}`;
            const altKey = getAltAttrKey(img);

            return el(
              'div',
              { key: `img-${img.clientId}-${idx}`, className: 'baloa-media-card' },
              el(
                'div',
                { className: 'baloa-media-card-top' },
                el(
                  'div',
                  { className: 'baloa-media-thumb-wrap' },
                  url
                    ? el('img', { src: url, alt: alt, className: 'baloa-media-thumb' })
                    : el('span', { style: { fontSize: '20px' } }, '🖼️')
                ),
                el(
                  'div',
                  { className: 'baloa-media-meta' },
                  el('div', { className: 'baloa-media-filename', title: filename }, filename),
                  el(
                    'span',
                    {
                      className: `baloa-media-status-badge ${
                        hasAlt && !altGeneric && !altTooLong ? 'baloa-media-status-badge--ok' : 'baloa-media-status-badge--warn'
                      }`
                    },
                    !hasAlt
                      ? '⚠️ ' + (i18n.missing_alt || 'Falta ALT')
                      : (altGeneric ? '⚠️ ALT genérico' : (altTooLong ? '⚠️ ALT >25 pal.' : '✓ ' + (i18n.has_alt || 'Con ALT')))
                  )
                )
              ),

              el(
                'div',
                { className: 'baloa-media-input-group' },
                el('label', { className: 'baloa-media-input-label' }, 'Texto Alternativo (ALT):'),
                el('input', {
                  type: 'text',
                  className: 'baloa-media-alt-input',
                  placeholder: i18n.alt_placeholder || 'Describe la imagen para accesibilidad y SEO...',
                  value: alt,
                  onChange: (e) => {
                    updateBlockAttributes(img.clientId, { [altKey]: e.target.value });
                  }
                })
              ),

              el(
                'div',
                { className: 'baloa-claim-actions' },
                el(
                  'button',
                  {
                    type: 'button',
                    className: 'baloa-claim-btn',
                    onClick: () => {
                      scrollToBlock(img.clientId, selectBlock);
                      showToast('✓ ' + (i18n.locate_image || 'Imagen localizada en el editor'));
                    }
                  },
                  '🎯 ' + (i18n.locate_image || 'Localizar en editor')
                )
              )
            );
          })
        )
    );
  }

  /* ── PESTAÑA 3: AEO & SNIPPETS ── */
  /* ── PESTAÑA 3: AEO & SNIPPETS ── */
  function TabAEO({ blocks, selectBlock, insertBlocks, showToast }) {
    const [hasInsertedAeo, setHasInsertedAeo] = useState(false);
    const flat = flattenBlocks(blocks);

    const questions = [];
    for (let i = 0; i < flat.length; i++) {
      const b = flat[i];
      if (b.name === 'core/heading') {
        const text = stripHtml((b.attributes && b.attributes.content) || '');
        const isQuestion =
          /[?¿]/.test(text) ||
          /^(qué|cómo|cuándo|dónde|por qué|cuál|cuáles|quién|quiénes)\b/i.test(text.toLowerCase());

        if (isQuestion) {
          const nextBlock = flat[i + 1] || null;
          let answerSnippet = '';
          let words = 0;
          let isParagraph = false;

          if (nextBlock && nextBlock.name === 'core/paragraph') {
            isParagraph = true;
            answerSnippet = stripHtml((nextBlock.attributes && nextBlock.attributes.content) || '');
            words = countWords(answerSnippet);
          }

          questions.push({
            headingClientId: b.clientId,
            questionText: text,
            nextBlockClientId: nextBlock ? nextBlock.clientId : null,
            isParagraph,
            answerSnippet,
            words
          });
        }
      }
    }

    const topicKeyword = cfg.keyword || cfg.post_title || 'este tema';
    const topicTitle = cfg.post_title || cfg.keyword || 'este artículo';

    const handleAeoUndo = () => {
      const editor = wp.data.dispatch('core/editor');
      if (editor && typeof editor.undo === 'function') {
        editor.undo();
        setHasInsertedAeo(false);
        showToast(i18n.aeo_undo_toast || '✓ Inserción AEO deshecha.');
      } else {
        showToast('No se puede deshacer en este momento.');
      }
    };

    const insertKeyTakeaways = () => {
      const heading = createBlock('core/heading', {
        level: 2,
        content: `Puntos Clave: ${topicTitle}`
      });
      const list = createBlock('core/list', {
        ordered: false,
        values: `<li><strong>Concepto Principal:</strong> Síntesis directa sobre ${topicKeyword} en 1 frase clara.</li><li><strong>Impacto y Utilidad:</strong> Beneficio concreto o dato clave extraíble por motores de IA.</li><li><strong>Recomendación Clave:</strong> Acción sugerida para el lector o profesional.</li>`
      });
      // Insert at beginning: after the H1 if present, otherwise at index 0
      const insertIndex = (blocks.length > 0 && blocks[0].name === 'core/heading') ? 1 : 0;
      insertBlocks([heading, list], insertIndex);
      setHasInsertedAeo(true);
      showToast(i18n.takeaways_inserted || '✓ Bloque de Puntos Clave insertado al inicio.');
    };

    const insertQuickAnswer = () => {
      const heading = createBlock('core/heading', {
        level: 2,
        content: `¿Qué es ${topicKeyword} y cómo funciona?`
      });
      const answer = createBlock('core/paragraph', {
        content: `${topicKeyword} es un concepto clave que define... (Redacta aquí una respuesta directa en 40 a 60 palabras respondiendo inmediatamente la consulta principal para capturar el fragmento destacado de Google y los resúmenes de AI Overviews).`
      });
      insertBlocks([heading, answer]);
      setHasInsertedAeo(true);
      showToast(i18n.quick_answer_inserted || '✓ Bloque de Respuesta Rápida insertado en el cursor.');
    };

    const insertComparisonTable = () => {
      const heading = createBlock('core/heading', {
        level: 2,
        content: `Comparativa y Criterios Clave: ${topicKeyword}`
      });
      const table = createBlock('core/table', {
        head: [
          { cells: [{ content: 'Criterio / Factor' }, { content: 'Opción / Enfoque A' }, { content: 'Opción / Enfoque B' }] }
        ],
        body: [
          { cells: [{ content: 'Rendimiento y Eficacia' }, { content: 'Alto' }, { content: 'Moderado' }] },
          { cells: [{ content: 'Facilidad de Uso' }, { content: 'Inmediata' }, { content: 'Requiere Configuración' }] },
          { cells: [{ content: 'Nivel de Autoridad' }, { content: 'Primaria / Verificada' }, { content: 'Secundaria' }] }
        ]
      });
      insertBlocks([heading, table]);
      setHasInsertedAeo(true);
      showToast(i18n.table_inserted || '✓ Tabla comparativa insertada en el cursor.');
    };

    const insertFAQSection = () => {
      const faqHeading = createBlock('core/heading', {
        level: 2,
        content: `Preguntas Frecuentes sobre ${topicKeyword}`
      });

      const q1 = createBlock('core/heading', {
        level: 3,
        content: `¿Cuál es la duda más común acerca de ${topicKeyword}?`
      });

      const a1 = createBlock('core/paragraph', {
        content:
          'Aquí redactas la respuesta directa en 40 a 60 palabras, recomendada para artículos transaccionales o guías donde las dudas frecuentes aportan valor real y capturan búsquedas conversacionales.'
      });

      insertBlocks([faqHeading, q1, a1], blocks.length);
      setHasInsertedAeo(true);
      showToast(i18n.faq_inserted || '✓ Sección FAQ insertada al final del contenido.');
    };

    return el(
      'div',
      { className: 'baloa-tab-content' },

      /* Tarjeta Explicativa Pedagógica de AEO */
      el(
        'div',
        { className: 'baloa-aeo-guide-card' },
        el('h4', { className: 'baloa-aeo-guide-title' }, '💡 ' + (i18n.aeo_guide_title || '¿Cómo y cuándo aplicar AEO?')),
        el(
          'p',
          { className: 'baloa-aeo-guide-text' },
          i18n.aeo_desc || 'Adapta tu contenido para que las IAs (Google AI Overviews, Perplexity y ChatGPT) extraigan respuestas directas y te citen como fuente.'
        ),
        el(
          'div',
          { className: 'baloa-aeo-workflow-steps' },
          el(
            'div',
            { className: 'baloa-aeo-workflow-step' },
            el('span', { className: 'baloa-aeo-step-badge baloa-aeo-step-badge--start' }, i18n.aeo_timing_start || '🟢 Al iniciar'),
            el('span', {}, 'Inserta '),
            el('strong', {}, 'Puntos Clave'),
            el('span', {}, ' bajo el H1.')
          ),
          el(
            'div',
            { className: 'baloa-aeo-workflow-step' },
            el('span', { className: 'baloa-aeo-step-badge baloa-aeo-step-badge--draft' }, i18n.aeo_timing_draft || '🔵 Al redactar'),
            el('span', {}, 'Inserta '),
            el('strong', {}, 'Respuestas Directas'),
            el('span', {}, ' o '),
            el('strong', {}, 'Tablas'),
            el('span', {}, ' en el cursor.')
          ),
          el(
            'div',
            { className: 'baloa-aeo-workflow-step' },
            el('span', { className: 'baloa-aeo-step-badge baloa-aeo-step-badge--end' }, i18n.aeo_timing_end || '🟣 Al finalizar'),
            el('span', {}, 'Inserta '),
            el('strong', {}, 'FAQ'),
            el('span', {}, ' al pie para dudas long-tail.')
          )
        )
      ),

      /* Botón Deshacer Inserción AEO si hubo acción */
      hasInsertedAeo && el(
        'button',
        {
          type: 'button',
          className: 'baloa-btn-undo',
          style: { width: '100%', marginBottom: '12px' },
          onClick: handleAeoUndo
        },
        '↶ ' + (i18n.aeo_undo_btn || 'Deshacer Inserción AEO')
      ),

      /* Selector de Estructuras AEO */
      el(
        'div',
        { className: 'baloa-aeo-templates-wrap' },
        el('h4', { className: 'baloa-aeo-templates-title' }, '✨ ' + (i18n.aeo_templates_title || 'Estructuras AEO Disponibles')),
        el(
          'div',
          { className: 'baloa-aeo-template-buttons' },
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-aeo-template-btn',
              onClick: insertKeyTakeaways
            },
            el('span', { className: 'baloa-aeo-template-icon' }, '📌'),
            el(
              'div',
              { className: 'baloa-aeo-template-info' },
              el(
                'div',
                { className: 'baloa-aeo-badge-row' },
                el('span', { className: 'baloa-aeo-timing-badge baloa-aeo-timing-badge--start' }, '🟢 Inicio'),
                el('span', { className: 'baloa-aeo-location-pill' }, '📍 Bajo el H1')
              ),
              el('strong', {}, i18n.insert_key_takeaways || 'Puntos Clave (Key Takeaways)'),
              el('span', {}, i18n.key_takeaways_desc || 'Resumen ejecutivo inicial que alimenta los resúmenes automáticos de IA.')
            )
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-aeo-template-btn',
              onClick: insertQuickAnswer
            },
            el('span', { className: 'baloa-aeo-template-icon' }, '🎯'),
            el(
              'div',
              { className: 'baloa-aeo-template-info' },
              el(
                'div',
                { className: 'baloa-aeo-badge-row' },
                el('span', { className: 'baloa-aeo-timing-badge baloa-aeo-timing-badge--draft' }, '🔵 Al redactar'),
                el('span', { className: 'baloa-aeo-location-pill' }, '📍 En el cursor')
              ),
              el('strong', {}, i18n.insert_quick_answer || 'Respuesta Directa / Definición'),
              el('span', {}, i18n.quick_answer_desc || 'Párrafo conciso (40-60 palabras) respondiendo una duda exacta.')
            )
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-aeo-template-btn',
              onClick: insertComparisonTable
            },
            el('span', { className: 'baloa-aeo-template-icon' }, '📊'),
            el(
              'div',
              { className: 'baloa-aeo-template-info' },
              el(
                'div',
                { className: 'baloa-aeo-badge-row' },
                el('span', { className: 'baloa-aeo-timing-badge baloa-aeo-timing-badge--draft' }, '🟡 Al redactar'),
                el('span', { className: 'baloa-aeo-location-pill' }, '📍 En el cursor')
              ),
              el('strong', {}, i18n.insert_comparison_table || 'Tabla Comparativa o de Datos'),
              el('span', {}, i18n.comparison_table_desc || 'Estructura tabular de alta densidad factual valorada por LLMs.')
            )
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-aeo-template-btn baloa-aeo-template-btn--secondary',
              onClick: insertFAQSection
            },
            el('span', { className: 'baloa-aeo-template-icon' }, '❓'),
            el(
              'div',
              { className: 'baloa-aeo-template-info' },
              el(
                'div',
                { className: 'baloa-aeo-badge-row' },
                el('span', { className: 'baloa-aeo-timing-badge baloa-aeo-timing-badge--end' }, '🟣 Al finalizar'),
                el('span', { className: 'baloa-aeo-location-pill' }, '📍 Al pie del post')
              ),
              el('strong', {}, i18n.insert_faq_section || 'Sección FAQ (Opcional)'),
              el('span', {}, i18n.faq_desc || 'Preguntas frecuentes útiles para posts transaccionales o soporte.')
            )
          )
        )
      ),

      /* Auditoría de Respuestas a Preguntas */
      el(
        'div',
        { className: 'baloa-sidebar-stats-card', style: { marginTop: '14px', marginBottom: '8px' } },
        el(
          'div',
          { className: 'baloa-sidebar-stats-row' },
          el('span', { className: 'baloa-sidebar-stats-title' }, '🔍 Preguntas en Encabezados'),
          el('span', { className: 'baloa-sidebar-coverage-val' }, `${questions.length}`)
        ),
        el(
          'p',
          { className: 'baloa-sidebar-header-desc', style: { marginTop: '2px' } },
          questions.length > 0
            ? 'Las IAs premian párrafos directos de 40-60 palabras inmediatamente después de una pregunta.'
            : (i18n.no_questions || 'No se han detectado encabezados en forma de pregunta (¿Qué...?, ¿Cómo...?). Puedes añadir una respuesta directa o puntos clave con las plantillas superiores.')
        )
      ),

      questions.length > 0 &&
        el(
          'div',
          { className: 'baloa-sidebar-claims-list' },
          questions.map((q, idx) => {
            const isOptimal = q.words >= 35 && q.words <= 65;
            const isShort = q.words > 0 && q.words < 35;
            const isLong = q.words > 65;

            return el(
              'div',
              { key: `aeo-${q.headingClientId}-${idx}`, className: 'baloa-aeo-card' },
              el(
                'div',
                { className: 'baloa-aeo-card-top' },
                el('h4', { className: 'baloa-aeo-question' }, q.questionText)
              ),

              q.isParagraph && q.answerSnippet &&
                el('div', { className: 'baloa-aeo-answer-box' }, `“${q.answerSnippet.slice(0, 120)}${q.answerSnippet.length > 120 ? '...' : ''}”`),

              el(
                'div',
                { className: 'baloa-aeo-metric-row' },
                el('span', {}, 'Longitud de respuesta:'),
                el(
                  'span',
                  {
                    className: `baloa-aeo-count-chip ${
                      isOptimal ? 'baloa-aeo-count-chip--optimal' : 'baloa-aeo-count-chip--warn'
                    }`
                  },
                  `${q.words} ${i18n.words_label || 'palabras'}`
                )
              ),

              isOptimal && el('p', { className: 'baloa-aeo-advice', style: { color: '#1e4620' } }, i18n.answer_optimal || '✓ Longitud ideal para AI Overviews y Perplexity.'),
              isShort && el('p', { className: 'baloa-aeo-advice', style: { color: '#856404' } }, i18n.answer_short || '⚠️ Respuesta algo breve (<35 palabras). Amplía con detalles concisos.'),
              isLong && el('p', { className: 'baloa-aeo-advice', style: { color: '#856404' } }, i18n.answer_long || '⚠️ Respuesta extensa (>65 palabras). Procura ser más directo.'),
              !q.isParagraph && el('p', { className: 'baloa-aeo-advice', style: { color: '#856404' } }, i18n.no_answer_block || '⚠️ No hay un párrafo directamente bajo este encabezado.'),

              el(
                'div',
                { className: 'baloa-claim-actions' },
                el(
                  'button',
                  {
                    type: 'button',
                    className: 'baloa-claim-btn',
                    onClick: () => {
                      scrollToBlock(q.headingClientId, selectBlock);
                      showToast('✓ Pregunta localizada en el editor');
                    }
                  },
                  '🎯 Localizar pregunta'
                )
              )
            );
          })
        )
    );
  }

  /* ── PESTAÑA 4: AUTORIDAD TEMÁTICA & FUENTES RECONOCIDAS ── */
  /* ── PESTAÑA 4: AUTORIDAD TEMÁTICA & FUENTES RECONOCIDAS ── */
  function TabCitations({ liveContent, blocks, selectBlock, insertBlocks, updateBlockAttributes, showToast }) {
    const [loading, setLoading] = useState(false);
    const [sourcingData, setSourcingData] = useState(null);
    const [error, setError] = useState(null);
    const [hasUndo, setHasUndo] = useState(false);

    // On-demand search term state
    const [searchTerm, setSearchTerm] = useState('');
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupResult, setLookupResult] = useState(null);

    const handleUndo = () => {
      const editor = wp.data.dispatch('core/editor');
      if (editor && typeof editor.undo === 'function') {
        editor.undo();
        showToast(i18n.undo_success || '✓ Última acción deshecha con éxito.');
      } else {
        showToast('No se puede deshacer en este momento.');
      }
    };

    const analyzeClaims = useCallback((force = true) => {
      setLoading(true);
      setError(null);

      const postUrl = cfg.post_url || window.location.href;

      jQuery.ajax({
        url: cfg.ajax_url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'baloa_structure_auditor_seo_get_smart_sourcing',
          nonce: cfg.nonce,
          url: postUrl,
          html: liveContent,
          post_id: cfg.post_id,
          force_refresh: force ? 'true' : 'false'
        },
        success: (res) => {
          setLoading(false);
          if (res && res.success && res.data) {
            setSourcingData(res.data);
          } else {
            setError((res && res.data && res.data.message) || 'Error al analizar términos.');
          }
        },
        error: () => {
          setLoading(false);
          setError('Error de comunicación con el servidor al consultar el servicio de autoridad.');
        }
      });
    }, [liveContent]);

    const handleLookupTerm = (e) => {
      if (e) e.preventDefault();
      const term = searchTerm.trim();
      if (!term) return;

      setLookupLoading(true);
      setLookupResult(null);

      jQuery.ajax({
        url: cfg.ajax_url,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'baloa_structure_auditor_seo_lookup_term',
          nonce: cfg.nonce,
          term: term,
          post_id: cfg.post_id,
          url: cfg.post_url || window.location.href
        },
        success: (res) => {
          setLookupLoading(false);
          if (res && res.success && res.data && res.data.term) {
            setLookupResult(res.data);
          } else {
            showToast(i18n.term_not_found || 'No se encontraron definiciones para este término.');
          }
        },
        error: () => {
          setLookupLoading(false);
          showToast('Error de comunicación al consultar el término.');
        }
      });
    };

    const locateBlockForTerm = (termText) => {
      const phrase = (termText || '').toLowerCase().trim();
      if (!phrase) return;

      function searchBlock(blockList) {
        for (const b of blockList) {
          const text = (b.attributes && (b.attributes.content || b.attributes.value || '')) || '';
          if (typeof text === 'string' && text.toLowerCase().includes(phrase)) {
            return b;
          }
          if (b.innerBlocks && b.innerBlocks.length > 0) {
            const found = searchBlock(b.innerBlocks);
            if (found) return found;
          }
        }
        return null;
      }

      const match = searchBlock(blocks);
      if (match) {
        scrollToBlock(match.clientId, selectBlock);
        showToast(i18n.term_located || '✓ Término localizado en el editor.');
      } else {
        showToast('No se encontró el bloque exacto en pantalla.');
      }
    };

    const copyCitation = (termItem) => {
      const term = termItem.term || '';
      const def = termItem.definition || '';
      const srcName = termItem.source_name || 'Fuente Oficial';
      const srcUrl = termItem.source_url || '';
      const text = `${term}: ${def} [${srcName}] (${srcUrl}).`;

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
          showToast(i18n.citation_copied || '✓ Cita copiada al portapapeles.');
        });
      }
    };

    const insertDefinitionBlock = (termItem) => {
      const term = termItem.term || '';
      const def = termItem.definition || '';
      const srcName = termItem.source_name || 'Fuente Oficial';
      const srcUrl = termItem.source_url || '#';

      const defBlock = createBlock('core/paragraph', {
        content: `<strong>${term}:</strong> ${def} <em>— Fuente de referencia: <a href="${srcUrl}" target="_blank" rel="noopener noreferrer">${srcName}</a></em>`
      });

      insertBlocks([defBlock]);
      setHasUndo(true);
      showToast(i18n.def_inserted_toast || '✓ Bloque de definición insertado en el editor.');
    };

    const insertBibliographyBlock = () => {
      const termsList = (sourcingData && sourcingData.terms && sourcingData.terms.length > 0)
        ? sourcingData.terms
        : [];

      if (termsList.length === 0 && (!sourcingData || !sourcingData.sources || sourcingData.sources.length === 0)) {
        showToast('No hay términos ni fuentes para insertar.');
        return;
      }

      const headingBlock = createBlock('core/heading', {
        level: 3,
        content: i18n.biblio_heading || 'Glosario de Términos y Fuentes Consultadas'
      });

      let listItemsHtml = '';
      if (termsList.length > 0) {
        listItemsHtml = termsList
          .map((t) => {
            const extLink = t.source_url ? ` [<a href="${t.source_url}" target="_blank" rel="noopener noreferrer">${t.source_name || 'Fuente Oficial'}</a>]` : '';
            const intLink = (t.has_internal && t.internal_match && t.internal_match.permalink)
              ? ` (<em><a href="${t.internal_match.permalink}">Ver en Glosario Interno</a></em>)`
              : '';
            return `<li><strong>${t.term}:</strong> ${t.definition}${extLink}${intLink}</li>`;
          })
          .join('');
      } else {
        listItemsHtml = sourcingData.sources
          .map((src) => {
            const title = src.source_name || 'Fuente Oficial';
            const url = src.source_url || '#';
            const anchor = src.suggested_anchor ? ` - <em>${src.suggested_anchor}</em>` : '';
            const tier = src.tier_label ? ` [${src.tier_label}]` : '';
            return `<li><a href="${url}" target="_blank" rel="noopener noreferrer">${title}</a>${tier}${anchor}</li>`;
          })
          .join('');
      }

      const listBlock = createBlock('core/list', {
        ordered: true,
        values: `<ol>${listItemsHtml}</ol>`
      });

      insertBlocks([headingBlock, listBlock], blocks.length);
      setHasUndo(true);
      showToast(i18n.biblio_success || '✓ Glosario y fuentes insertados al pie del post.');
    };

    const linkAllTerms = () => {
      const termsList = (sourcingData && sourcingData.terms) || [];
      if (termsList.length === 0) {
        showToast(i18n.no_terms_to_link || 'No hay términos para enlazar.');
        return 0;
      }

      const escapeRegExp = (str) => str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      const flat = flattenBlocks(blocks);

      // Only terms with valid external or internal URLs
      const activeTerms = termsList.filter((t) => {
        const url = (t.has_internal && t.internal_match && t.internal_match.permalink) || t.source_url;
        return Boolean(url && t.term && t.term.trim().length >= 3);
      });

      if (activeTerms.length === 0) {
        showToast(i18n.no_terms_to_link || 'No hay términos con enlaces válidos.');
        return 0;
      }

      const linkedTerms = new Set();
      let totalCount = 0;

      flat.forEach((b) => {
        if (b.name === 'core/paragraph' || b.name === 'core/list-item') {
          let content = (b.attributes && b.attributes.content) || '';
          if (typeof content !== 'string' || !content.trim()) return;

          let modified = false;

          activeTerms.forEach((t) => {
            const termKey = t.term.toLowerCase().trim();
            if (linkedTerms.has(termKey)) return;

            const targetUrl = (t.has_internal && t.internal_match && t.internal_match.permalink) || t.source_url;
            const isExternal = !t.has_internal || !t.internal_match || !t.internal_match.permalink;
            const targetAttr = isExternal ? ' target="_blank"' : '';
            const relAttr = isExternal ? ' rel="noopener noreferrer"' : '';

            // Regex matching: existing link tag OR the target term with word boundaries
            const pattern = new RegExp('(<a[\\s\\S]*?<\\/a>)|(\\b' + escapeRegExp(t.term) + '\\b)', 'i');

            if (pattern.test(content)) {
              let replacedInThisBlock = false;
              content = content.replace(pattern, (match, g1, g2) => {
                if (g1) return g1; // Inside existing link
                if (!replacedInThisBlock) {
                  replacedInThisBlock = true;
                  linkedTerms.add(termKey);
                  totalCount++;
                  modified = true;
                  return `<a href="${targetUrl}"${targetAttr}${relAttr}>${g2}</a>`;
                }
                return match;
              });
            }
          });

          if (modified && typeof updateBlockAttributes === 'function') {
            updateBlockAttributes(b.clientId, { content: content });
          }
        }
      });

      if (totalCount > 0) {
        setHasUndo(true);
        showToast(`✓ Se enlazaron ${totalCount} términos clave con fuentes autorizadas.`);
      } else {
        showToast(i18n.no_terms_to_link || 'Los términos ya estaban enlazados o no se encontraron en párrafos.');
      }

      return totalCount;
    };

    const applyAllInOneClick = () => {
      linkAllTerms();
      insertBibliographyBlock();
      setHasUndo(true);
      showToast('✓ Términos enlazados en el texto y Glosario añadido al pie.');
    };

    const terms = (sourcingData && sourcingData.terms) || [];
    const backedCount = terms.filter((t) => t.status === 'backed').length;
    const pendingCount = terms.length - backedCount;
    const internalMatchCount = terms.filter((t) => t.has_internal).length;

    return el(
      'div',
      { className: 'baloa-tab-content' },

      el(
        'div',
        { className: 'baloa-sidebar-stats-card' },
        el(
          'div',
          { className: 'baloa-sidebar-stats-row' },
          el('span', { className: 'baloa-sidebar-stats-title' }, '📚 ' + (i18n.sidebar_title || 'Autoridad Temática & Fuentes Reconocidas'))
        ),
        el(
          'p',
          { className: 'baloa-sidebar-header-desc', style: { marginTop: '4px' } },
          i18n.sidebar_desc || 'Proporciona definiciones canónicas y referencias de fuentes reconocidas a los conceptos vertebrales, o vincúlalos con tu glosario interno.'
        )
      ),

      /* Buscador Interactivo de Términos / Palabras */
      el(
        'div',
        { className: 'baloa-term-search-wrap' },
        el('label', { className: 'baloa-term-search-label' }, '🔍 ' + (i18n.term_search_placeholder || 'Buscar término en Glosario o Fuentes...')),
        el(
          'form',
          { className: 'baloa-term-search-row', onSubmit: handleLookupTerm },
          el('input', {
            type: 'text',
            className: 'baloa-term-search-input',
            placeholder: 'ej. Canonical Tag, Schema...',
            value: searchTerm,
            onChange: (e) => setSearchTerm(e.target.value)
          }),
          el(
            'button',
            {
              type: 'submit',
              className: 'baloa-term-search-submit',
              disabled: lookupLoading || !searchTerm.trim()
            },
            lookupLoading ? el(Spinner, {}) : (i18n.term_search_btn || 'Consultar')
          )
        )
      ),

      /* Tarjeta de Resultado de Búsqueda Individual */
      lookupResult && el(
        'div',
        { className: 'baloa-term-card baloa-term-card--lookup' },
        el(
          'div',
          { className: 'baloa-term-card-header' },
          el('span', { className: 'baloa-term-title' }, lookupResult.term),
          el('span', { className: 'baloa-term-significance' }, 'Término Consultado')
        ),
        el('p', { className: 'baloa-term-def-box' }, `“${lookupResult.definition}”`),
        el(
          'div',
          { className: 'baloa-term-badges-row' },
          lookupResult.has_internal && lookupResult.internal_match && el(
            'a',
            {
              href: lookupResult.internal_match.permalink,
              target: '_blank',
              rel: 'noopener noreferrer',
              className: 'baloa-term-badge baloa-term-badge--internal'
            },
            '📖 ' + (i18n.internal_match_label || 'Glosario del Sitio: ') + lookupResult.internal_match.title + ' ↗'
          ),
          lookupResult.source_name && el(
            'a',
            {
              href: lookupResult.source_url || '#',
              target: '_blank',
              rel: 'noopener noreferrer',
              className: 'baloa-term-badge baloa-term-badge--external'
            },
            '🏛️ ' + (i18n.external_source_label || 'Fuente Reconocida: ') + lookupResult.source_name + (lookupResult.tier_label ? ` [${lookupResult.tier_label}]` : '') + ' ↗'
          )
        ),
        el(
          'div',
          { className: 'baloa-term-actions-row' },
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => locateBlockForTerm(lookupResult.term)
            },
            '🎯 Localizar'
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => copyCitation(lookupResult)
            },
            '📋 Copiar Cita'
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => insertDefinitionBlock(lookupResult)
            },
            '➕ ' + (i18n.insert_def_btn || 'Insertar Definición')
          )
        )
      ),

      /* Botón de Análisis Global del Post */
      el(
        'button',
        {
          type: 'button',
          className: 'baloa-sidebar-action-btn baloa-biblio-search-btn',
          disabled: loading,
          onClick: () => analyzeClaims(true)
        },
        loading
          ? el('span', { style: { display: 'inline-flex', alignItems: 'center', gap: '8px' } }, el(Spinner, {}), ' ' + (i18n.searching_biblio || 'Extrayendo conceptos significativos...'))
          : '🔍 ' + (sourcingData ? (i18n.reanalyze_btn || 'Actualizar Análisis de Términos') : (i18n.search_biblio_btn || 'Analizar Términos Clave del Post'))
      ),

      error && el(Notice, { status: 'error', isDismissible: true, onDismiss: () => setError(null) }, error),

      /* Resumen de Cobertura de Conceptos Clave */
      sourcingData && terms.length > 0 && el(
        'div',
        { className: 'baloa-sidebar-stats-card' },
        el(
          'div',
          { className: 'baloa-sidebar-stats-row' },
          el('span', { className: 'baloa-sidebar-stats-title' }, 'Conceptos Vertebrales'),
          el('span', { className: 'baloa-sidebar-coverage-val' }, `${terms.length}`)
        ),
        el(
          'div',
          { className: 'baloa-sidebar-stats-chips' },
          el('span', { className: 'baloa-stat-chip baloa-stat-chip--backed' }, `✓ ${backedCount} enlazados`),
          pendingCount > 0 && el('span', { className: 'baloa-stat-chip baloa-stat-chip--unbacked' }, `⚠️ ${pendingCount} sugeridos`),
          internalMatchCount > 0 && el('span', { className: 'baloa-stat-chip baloa-stat-chip--backed' }, `📖 ${internalMatchCount} en glosario interno`)
        )
      ),

      /* Panel de Acciones Masivas (1 Clic) y Deshacer */
      sourcingData && terms.length > 0 && el(
        'div',
        { className: 'baloa-bulk-actions-card' },
        el(
          'button',
          {
            type: 'button',
            className: 'baloa-btn-apply-all',
            onClick: applyAllInOneClick
          },
          '⚡ ' + (i18n.apply_all_btn || 'Aplicar Todo en 1 Clic (Enlazar + Glosario)')
        ),
        el(
          'div',
          { className: 'baloa-bulk-secondary-row' },
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-claim-btn baloa-claim-btn--secondary',
              onClick: linkAllTerms
            },
            '🔗 ' + (i18n.link_all_btn || 'Enlazar en texto')
          ),
          el(
            'button',
            {
              type: 'button',
              className: 'baloa-claim-btn baloa-claim-btn--secondary',
              onClick: insertBibliographyBlock
            },
            '📚 Glosario al pie'
          ),
          hasUndo && el(
            'button',
            {
              type: 'button',
              className: 'baloa-btn-undo',
              onClick: handleUndo
            },
            '↶ ' + (i18n.undo_btn || 'Deshacer')
          )
        )
      ),

      /* Lista de Conceptos Significativos */
      sourcingData && terms.length > 0 && el(
        'div',
        { className: 'baloa-sidebar-claims-list' },
        terms.map((item, idx) => {
          const isBacked = item.status === 'backed';

          return el(
            'div',
            { key: `term-item-${idx}`, className: 'baloa-term-card' },
            el(
              'div',
              { className: 'baloa-term-card-header' },
              el('span', { className: 'baloa-term-title' }, item.term),
              el(
                'span',
                { className: `baloa-claim-status-badge ${isBacked ? 'baloa-claim-status-badge--backed' : 'baloa-claim-status-badge--unbacked'}` },
                isBacked ? (i18n.backed_badge || 'Enlazado en Texto') : (i18n.unbacked_badge || 'Pendiente de Enlazar')
              )
            ),
            item.significance && el('div', { style: { marginBottom: '6px' } }, el('span', { className: 'baloa-term-significance' }, item.significance)),
            el('p', { className: 'baloa-term-def-box' }, `“${item.definition}”`),
            el(
              'div',
              { className: 'baloa-term-badges-row' },
              item.has_internal && item.internal_match && el(
                'a',
                {
                  href: item.internal_match.permalink,
                  target: '_blank',
                  rel: 'noopener noreferrer',
                  className: 'baloa-term-badge baloa-term-badge--internal'
                },
                '📖 ' + (i18n.internal_match_label || 'Glosario del Sitio: ') + item.internal_match.title + ' ↗'
              ),
              item.source_name && el(
                'a',
                {
                  href: item.source_url || '#',
                  target: '_blank',
                  rel: 'noopener noreferrer',
                  className: 'baloa-term-badge baloa-term-badge--external'
                },
                '🏛️ ' + (i18n.external_source_label || 'Fuente Reconocida: ') + item.source_name + (item.tier_label ? ` [${item.tier_label}]` : '') + ' ↗'
              )
            ),
            el(
              'div',
              { className: 'baloa-term-actions-row' },
              el(
                'button',
                {
                  type: 'button',
                  className: 'baloa-claim-btn',
                  onClick: () => locateBlockForTerm(item.term),
                  title: i18n.locate_block || 'Localizar término en el editor'
                },
                '🎯 Localizar'
              ),
              el(
                'button',
                {
                  type: 'button',
                  className: 'baloa-claim-btn',
                  onClick: () => copyCitation(item),
                  title: i18n.copy_citation || 'Copiar cita con referencia'
                },
                '📋 Copiar Cita'
              ),
              el(
                'button',
                {
                  type: 'button',
                  className: 'baloa-claim-btn',
                  onClick: () => insertDefinitionBlock(item),
                  title: i18n.insert_def_btn || 'Insertar Definición'
                },
                '➕ Definición'
              )
            )
          );
        })
      ),

      /* Botón inferior de Insertar Glosario / Bibliografía al final del post */
      sourcingData && (terms.length > 0 || (sourcingData.sources && sourcingData.sources.length > 0)) && el(
        'div',
        { style: { display: 'flex', gap: '8px', marginTop: '12px' } },
        el(
          'button',
          {
            type: 'button',
            className: 'baloa-sidebar-biblio-btn',
            style: { flex: 1 },
            onClick: insertBibliographyBlock
          },
          '📚 ' + (i18n.insert_biblio || 'Insertar Glosario / Bibliografía al pie del post')
        ),
        hasUndo && el(
          'button',
          {
            type: 'button',
            className: 'baloa-btn-undo',
            onClick: handleUndo
          },
          '↶ ' + (i18n.undo_btn || 'Deshacer')
        )
      ),

      !sourcingData && !loading && el(
        'div',
        { className: 'baloa-sidebar-empty' },
        el('p', {}, i18n.no_claims || 'Pulsa "Analizar Términos Clave del Post" o busca una palabra individual arriba para respaldar conceptos clave.')
      )
    );
  }

  /* ── PESTAÑA PULIDO EDITORIAL (BORRADORES HUMANOS Y DE IA — 100% LOCAL) ── */
  const AI_CLICHES_EDITOR = [
    'en el panorama actual', 'es importante destacar', 'cabe destacar', 'en el vertiginoso mundo',
    'en definitiva', 'es crucial', 'es fundamental recordar', 'en última instancia', 'a fin de cuentas',
    'sin lugar a dudas', 'como ya se ha mencionado', 'sumergirse en', 'piedra angular', 'en un mundo cada vez más',
    'delve into', "in today's fast-paced", "it's important to note", 'in the ever-evolving',
    'game-changer', 'in conclusion', 'cannot be overstated', 'navigating the complexities'
  ];

  function TabPolish({ blocks, keyword, selectBlock, showToast }) {
    const flat = flattenBlocks(blocks);
    const paragraphs = flat.filter((b) => b.name === 'core/paragraph');
    const clicheHits = [];
    const longParas = [];
    const unbackedStats = [];
    let totalWords = 0;
    let introFluff = null;

    paragraphs.forEach((p, idx) => {
      const rawHtml = (p.attributes && p.attributes.content) || '';
      const plain = stripHtml(rawHtml);
      const words = countWords(plain);
      totalWords += words;
      const lower = plain.toLowerCase();

      if (idx === 0 && words > 0) {
        const startsGeneric = /^(en un mundo|en la actualidad|hoy en d[ií]a|en el panorama|in today'?s|in the modern|in an era)/i.test(plain);
        if (startsGeneric || words > 85) {
          introFluff = {
            clientId: p.clientId,
            reason: startsGeneric
              ? 'El primer párrafo abre con una introducción genérica. Empieza directo con la respuesta o el tema.'
              : `El primer párrafo es muy largo (${words} pal.). Mantén la intro bajo 80 palabras.`
          };
        }
      }

      if (words > 120) {
        longParas.push({ clientId: p.clientId, words, snippet: plain.slice(0, 90) + '…' });
      }

      AI_CLICHES_EDITOR.forEach((phrase) => {
        if (lower.includes(phrase)) {
          clicheHits.push({ clientId: p.clientId, phrase, snippet: plain.slice(0, 80) + '…' });
        }
      });

      const hasStat = /(\b\d+[.,]?\d*\s*%|seg[uú]n\s+(estudios|datos|informes)|according\s+to\s+(studies|reports|data))/i.test(plain);
      const hasExternalLink = /<a\b[^>]*href=["']https?:\/\//i.test(rawHtml);
      if (hasStat && !hasExternalLink) {
        unbackedStats.push({ clientId: p.clientId, snippet: plain.slice(0, 95) + '…' });
      }
    });

    const clichesPer1k = totalWords > 0 ? Number(((clicheHits.length / Math.max(250, totalWords)) * 1000).toFixed(1)) : 0;

    return el(
      'div',
      { className: 'baloa-tab-content' },

      el(
        'div',
        { className: 'baloa-sidebar-stats-card' },
        el(
          'div',
          { className: 'baloa-sidebar-stats-row' },
          el('span', { className: 'baloa-sidebar-stats-title' }, 'Pulido Editorial (Humano / IA)'),
          el('span', { className: 'baloa-sidebar-coverage-val' }, `${totalWords} pal.`)
        ),
        el(
          'div',
          { className: 'baloa-sidebar-stats-chips' },
          el('span', { className: `baloa-stat-chip ${clicheHits.length <= 1 ? 'baloa-stat-chip--backed' : 'baloa-stat-chip--unbacked'}` }, `${clicheHits.length} muletillas (${clichesPer1k}/1k)`),
          el('span', { className: `baloa-stat-chip ${longParas.length === 0 ? 'baloa-stat-chip--backed' : 'baloa-stat-chip--unbacked'}` }, `${longParas.length} párr. >120 pal.`),
          el('span', { className: `baloa-stat-chip ${unbackedStats.length === 0 ? 'baloa-stat-chip--backed' : 'baloa-stat-chip--unbacked'}` }, `${unbackedStats.length} cifras sin fuente`)
        )
      ),

      introFluff && el(
        'div',
        { className: 'baloa-term-card' },
        el('strong', { style: { display: 'block', marginBottom: '4px' } }, '⚠️ Introducción mejorable'),
        el('p', { style: { margin: '0 0 8px 0', fontSize: '12px' } }, introFluff.reason),
        el('button', {
          type: 'button',
          className: 'baloa-claim-btn',
          onClick: () => { scrollToBlock(introFluff.clientId, selectBlock); showToast('✓ Intro localizada'); }
        }, '🎯 Localizar intro')
      ),

      clicheHits.length > 0 && el(
        'div',
        { className: 'baloa-term-card' },
        el('strong', { style: { display: 'block', marginBottom: '6px' } }, `✍️ Muletillas repetitivas (${clicheHits.length})`),
        clicheHits.slice(0, 6).map((hit, idx) =>
          el(
            'div',
            { key: `cliche-${idx}`, style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '6px', marginBottom: '6px', fontSize: '12px' } },
            el('span', {}, `“${hit.phrase}”`),
            el('button', {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => { scrollToBlock(hit.clientId, selectBlock); showToast(`✓ Bloque con "${hit.phrase}"`); }
            }, '🎯 Ir')
          )
        )
      ),

      unbackedStats.length > 0 && el(
        'div',
        { className: 'baloa-term-card' },
        el('strong', { style: { display: 'block', marginBottom: '6px' } }, `🔗 Cifras/datos sin enlace externo (${unbackedStats.length})`),
        el('p', { style: { margin: '0 0 6px 0', fontSize: '11.5px', opacity: 0.85 } }, 'Verifica que no sean datos inventados y enlaza la fuente primaria antes de publicar.'),
        unbackedStats.slice(0, 5).map((item, idx) =>
          el(
            'div',
            { key: `stat-${idx}`, style: { marginBottom: '6px', fontSize: '11.5px' } },
            el('div', { style: { marginBottom: '4px' } }, item.snippet),
            el('button', {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => { scrollToBlock(item.clientId, selectBlock); showToast('✓ Cifra localizada'); }
            }, '🎯 Localizar bloque')
          )
        )
      ),

      longParas.length > 0 && el(
        'div',
        { className: 'baloa-term-card' },
        el('strong', { style: { display: 'block', marginBottom: '6px' } }, `📄 Párrafos muy largos (${longParas.length})`),
        longParas.slice(0, 5).map((item, idx) =>
          el(
            'div',
            { key: `lp-${idx}`, style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '6px', marginBottom: '6px', fontSize: '12px' } },
            el('span', {}, `${item.words} pal. — ${item.snippet.slice(0, 45)}…`),
            el('button', {
              type: 'button',
              className: 'baloa-claim-btn',
              onClick: () => { scrollToBlock(item.clientId, selectBlock); showToast('✓ Párrafo localizado'); }
            }, '🎯 Ir')
          )
        )
      ),

      !introFluff && clicheHits.length === 0 && longParas.length === 0 && unbackedStats.length === 0 && el(
        'div',
        { className: 'baloa-outline-alert-item baloa-outline-alert-item--ok' },
        '✓ Texto limpio: sin muletillas repetitivas, sin muros de texto y sin cifras sueltas.'
      )
    );
  }

  /* ── SALUD ESTRUCTURAL EN VIVO (DLG-EXEC) ── */
  function LiveHealthScore({ blocks, keyword, postTitle }) {
    const flat = flattenBlocks(blocks);
    let h1InBodyCount = 0;
    let h2Count = 0;
    let headingLevels = [1]; // El título del post es el H1
    let headingTexts = [];
    let firstParagraph = '';
    let totalImages = 0;
    let missingAlt = 0;
    let totalWords = 0;

    for (let i = 0; i < flat.length; i++) {
      const b = flat[i];
      if (b.name === 'core/heading') {
        const level = (b.attributes && b.attributes.level) || 2;
        headingLevels.push(level);
        if (level === 1) h1InBodyCount++;
        if (level === 2) h2Count++;
        headingTexts.push(stripHtml((b.attributes && b.attributes.content) || ''));
      } else if (b.name === 'core/image' || b.name === 'core/media-text' || b.name === 'core/cover') {
        totalImages++;
        const alt = b.attributes && (b.attributes.alt || b.attributes.mediaAlt) ? String(b.attributes.alt || b.attributes.mediaAlt).trim() : '';
        if (!alt) missingAlt++;
      } else if (b.name === 'core/paragraph' && !firstParagraph) {
        const pText = stripHtml((b.attributes && b.attributes.content) || '');
        if (pText) firstParagraph = pText;
      }

      if (b.attributes) {
        if (b.attributes.content) totalWords += countWords(b.attributes.content);
        if (b.attributes.values) totalWords += countWords(b.attributes.values);
        if (b.attributes.citation) totalWords += countWords(b.attributes.citation);
        if (Array.isArray(b.attributes.body)) {
          b.attributes.body.forEach((row) => {
            if (row && Array.isArray(row.cells)) {
              row.cells.forEach((cell) => { if (cell && cell.content) totalWords += countWords(cell.content); });
            }
          });
        }
      }
    }

    let hasJumps = false;
    for (let j = 0; j < headingLevels.length - 1; j++) {
      if (headingLevels[j + 1] > headingLevels[j] + 1) {
        hasJumps = true;
        break;
      }
    }

    const hasTitle = Boolean(postTitle && String(postTitle).trim().length > 0);
    let score = 0;
    if (hasTitle && h1InBodyCount === 0) {
      score += 25;
    } else if (!hasTitle && h1InBodyCount === 1) {
      score += 20;
    } else {
      score += 5;
    }

    if (h2Count >= 1) {
      score += 25;
    }

    if (headingLevels.length > 1 && !hasJumps) {
      score += 20;
    } else if (headingLevels.length <= 1) {
      score += 10;
    }

    if (totalImages === 0 || missingAlt === 0) {
      score += 15;
    } else if (missingAlt < totalImages) {
      score += 7;
    }

    if (totalWords >= 300) {
      score += 15;
    } else if (totalWords >= 150) {
      score += 8;
    }

    score = Math.min(100, Math.max(0, score));

    const kwNorm = (keyword || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const normText = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const kwInTitle = kwNorm ? normText(postTitle).includes(kwNorm) : null;
    const kwInIntro = kwNorm ? normText(firstParagraph).includes(kwNorm) : null;
    const kwInH2 = kwNorm ? headingTexts.some((t) => normText(t).includes(kwNorm)) : null;

    let badgeClass = 'baloa-health-badge--poor';
    let barColor = '#d63638';
    if (score >= 80) {
      badgeClass = 'baloa-health-badge--good';
      barColor = '#00a32a';
    } else if (score >= 50) {
      badgeClass = 'baloa-health-badge--warning';
      barColor = '#dba617';
    }

    return el(
      'div',
      { className: 'baloa-health-card' },
      el(
        'div',
        { className: 'baloa-health-header' },
        el('span', { className: 'baloa-health-title' }, '🩺 ' + (i18n.score_health_label || 'Salud Estructural')),
        el('span', { className: 'baloa-health-badge ' + badgeClass }, `${score} / 100`)
      ),
      el(
        'div',
        { className: 'baloa-health-bar-track' },
        el('div', {
          className: 'baloa-health-bar-fill',
          style: { width: `${score}%`, backgroundColor: barColor }
        })
      ),
      el(
        'div',
        { className: 'baloa-health-chips' },
        hasTitle && h1InBodyCount === 0 && el('span', { className: 'baloa-health-chip baloa-health-chip--ok' }, '✓ ' + (i18n.score_h1_ok || 'H1 título OK')),
        !hasTitle && el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, '⚠️ ' + (i18n.score_h1_missing || 'Falta título')),
        h1InBodyCount > 0 && el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, '⚠️ ' + (i18n.score_h1_multiple || `${h1InBodyCount} H1 en cuerpo`)),
        h2Count >= 1
          ? el('span', { className: 'baloa-health-chip baloa-health-chip--ok' }, `✓ ${h2Count} H2`)
          : el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, '⚠️ ' + (i18n.score_h2_missing || 'Sin H2')),
        totalImages > 0 && missingAlt === 0 && el('span', { className: 'baloa-health-chip baloa-health-chip--ok' }, '✓ ' + (i18n.score_alt_ok || 'ALT OK')),
        totalImages > 0 && missingAlt > 0 && el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, `⚠️ ${missingAlt} sin ALT`),
        hasJumps
          ? el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, '⚠️ ' + (i18n.score_hierarchy_jump || 'Salto H'))
          : headingLevels.length > 1 && el('span', { className: 'baloa-health-chip baloa-health-chip--ok' }, '✓ ' + (i18n.score_hierarchy_ok || 'Jerarquía OK')),
        totalWords >= 300
          ? el('span', { className: 'baloa-health-chip baloa-health-chip--ok' }, `✓ ${totalWords} pal.`)
          : el('span', { className: 'baloa-health-chip baloa-health-chip--warn' }, `⚠️ ${totalWords} pal.`),
        kwNorm && el('span', { className: `baloa-health-chip ${kwInTitle ? 'baloa-health-chip--ok' : 'baloa-health-chip--warn'}` }, `${kwInTitle ? '✓' : '⚠️'} KW Título`),
        kwNorm && el('span', { className: `baloa-health-chip ${kwInIntro ? 'baloa-health-chip--ok' : 'baloa-health-chip--warn'}` }, `${kwInIntro ? '✓' : '⚠️'} KW Intro`),
        kwNorm && el('span', { className: `baloa-health-chip ${kwInH2 ? 'baloa-health-chip--ok' : 'baloa-health-chip--warn'}` }, `${kwInH2 ? '✓' : '⚠️'} KW H2`)
      )
    );
  }

  /* ── AUTOFIXES ACTIVOS EN FRONTEND ── */
  function ActiveFixesBox({ activeFixes }) {
    const [open, setOpen] = useState(false);
    if (!activeFixes || typeof activeFixes !== 'object') return null;
    const fixKeys = Object.keys(activeFixes);
    if (fixKeys.length === 0) return null;

    return el(
      'div',
      { className: 'baloa-active-fixes-box' },
      el(
        'div',
        {
          className: 'baloa-active-fixes-header',
          onClick: () => setOpen(!open),
          role: 'button',
          tabIndex: 0,
          onKeyDown: (e) => { if (e.key === 'Enter' || e.key === ' ') setOpen(!open); }
        },
        el('span', { className: 'baloa-active-fixes-title' }, '⚡ ' + (i18n.active_fixes_badge || 'AutoFixes Activos en Frontend')),
        el('span', { className: 'baloa-active-fixes-count' }, `${fixKeys.length} ${open ? '▲' : '▼'}`)
      ),
      open && el(
        'div',
        { className: 'baloa-active-fixes-list' },
        fixKeys.map((k) => el('span', { key: k, className: 'baloa-active-fix-tag' }, '✓ ' + (activeFixes[k] || k)))
      )
    );
  }

  /* ── COMPONENTE PRINCIPAL: BALOA EDITOR ASSISTANT ── */
  function BaloaAssistantSidebar() {
    const [toast, setToast] = useState(null);
    const [keyword, setKeyword] = useState(cfg.keyword || '');
    const [keywordSaved, setKeywordSaved] = useState(false);

    const liveContent = useSelect((select) => {
      const editor = select('core/editor');
      return editor ? editor.getEditedPostContent() : '';
    }, []);

    const liveTitle = useSelect((select) => {
      const editor = select('core/editor');
      return editor && typeof editor.getEditedPostAttribute === 'function'
        ? (editor.getEditedPostAttribute('title') || cfg.post_title || '')
        : (cfg.post_title || '');
    }, []);

    const blocks = useSelect((select) => {
      const blockEditor = select('core/block-editor');
      return blockEditor ? blockEditor.getBlocks() : [];
    }, []);

    const { selectBlock, insertBlocks, updateBlockAttributes } = useDispatch('core/block-editor');

    const showToast = (msg) => {
      setToast(msg);
      setTimeout(() => setToast(null), 3500);
    };

    const handleKeywordChange = (newVal) => {
      setKeyword(newVal);
      setKeywordSaved(false);

      const editPost = wp.data.dispatch('core/editor');
      if (editPost && typeof editPost.editPost === 'function') {
        editPost.editPost({ meta: { _baloa_keyword: newVal } });
      }

      if (window._baloaKwTimer) clearTimeout(window._baloaKwTimer);
      window._baloaKwTimer = setTimeout(() => {
        jQuery.ajax({
          url: cfg.ajax_url,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'baloa_structure_auditor_seo_save_keyword',
            nonce: cfg.nonce,
            post_id: cfg.post_id,
            keyword: newVal
          },
          success: (res) => {
            if (res && res.success) {
              setKeywordSaved(true);
              setTimeout(() => setKeywordSaved(false), 2500);
            }
          }
        });
      }, 600);
    };

    const tabs = [
      {
        name: 'outline',
        title: '📑 ' + (i18n.tab_outline || 'Jerarquía'),
        className: 'baloa-tab-btn-outline'
      },
      {
        name: 'media',
        title: '🖼️ ' + (i18n.tab_media || 'Medios'),
        className: 'baloa-tab-btn-media'
      },
      {
        name: 'aeo',
        title: '💡 ' + (i18n.tab_aeo || 'AEO'),
        className: 'baloa-tab-btn-aeo'
      },
      {
        name: 'polish',
        title: '✍️ ' + (i18n.tab_polish || 'Pulido'),
        className: 'baloa-tab-btn-polish'
      },
      {
        name: 'citations',
        title: '📚 ' + (i18n.tab_citations || 'Bibliografía'),
        className: 'baloa-tab-btn-citations'
      }
    ];

    const initialTab = window.location.hash.includes('baloa-sidebar=citations') ? 'citations' : 'outline';

    return el(
      'div',
      { className: 'baloa-editor-sidebar-wrap' },

      toast && el('div', { className: 'baloa-sidebar-toast' }, toast),

      el(
        'div',
        { className: 'baloa-sidebar-header' },
        el('h3', { className: 'baloa-sidebar-header-title' }, BaloaIcon, i18n.assistant_title || 'Baloa Editor Assistant'),
        el('p', { className: 'baloa-sidebar-header-desc' }, i18n.assistant_subtitle || 'Copiloto de estructura, medios, AEO y fuentes en tiempo real.')
      ),

      el(LiveHealthScore, { blocks, keyword, postTitle: liveTitle }),

      cfg.active_fixes && el(ActiveFixesBox, { activeFixes: cfg.active_fixes }),

      el(
        'div',
        { className: 'baloa-sidebar-keyword-box' },
        el(
          'div',
          { className: 'baloa-sidebar-keyword-label-row' },
          el('span', { className: 'baloa-sidebar-keyword-label' }, '🎯 ' + (i18n.keyword_label || 'Palabra clave objetivo')),
          keywordSaved && el('span', { className: 'baloa-keyword-saved-tag' }, i18n.keyword_saved || '✓ Guardada')
        ),
        el('input', {
          type: 'text',
          className: 'baloa-sidebar-keyword-input',
          placeholder: i18n.keyword_placeholder || 'ej. auditoría seo técnica',
          value: keyword,
          onChange: (e) => handleKeywordChange(e.target.value)
        })
      ),

      el(
        TabPanel,
        {
          className: 'baloa-tab-panel',
          activeClass: 'is-active',
          initialTabName: initialTab,
          tabs: tabs
        },
        (tab) => {
          if (tab.name === 'outline') {
            return el(TabOutline, {
              blocks,
              selectBlock,
              updateBlockAttributes,
              showToast
            });
          }
          if (tab.name === 'media') {
            return el(TabMedia, {
              blocks,
              selectBlock,
              updateBlockAttributes,
              showToast
            });
          }
          if (tab.name === 'aeo') {
            return el(TabAEO, {
              blocks,
              selectBlock,
              insertBlocks,
              showToast
            });
          }
          if (tab.name === 'polish') {
            return el(TabPolish, {
              blocks,
              keyword,
              selectBlock,
              showToast
            });
          }
          if (tab.name === 'citations') {
            return el(TabCitations, {
              liveContent,
              blocks,
              selectBlock,
              insertBlocks,
              updateBlockAttributes,
              showToast
            });
          }
          return null;
        }
      ),

      cfg.dashboard_url && el(
        'div',
        { className: 'baloa-sidebar-dashboard-box' },
        el(
          'a',
          {
            href: cfg.dashboard_url,
            target: '_blank',
            rel: 'noopener noreferrer',
            className: 'baloa-sidebar-dashboard-btn'
          },
          '📊 ' + (i18n.open_dashboard_btn || 'Abrir Auditoría Completa (14 Módulos) ↗')
        ),
        el(
          'p',
          { className: 'baloa-sidebar-dashboard-hint' },
          i18n.open_dashboard_tip || 'Escanea este post en el panel principal con análisis SEO, GEO, AEO, CWV y Schemas.'
        )
      )
    );
  }

  // Registro del plugin en Gutenberg con icono oficial y compatibilidad hacia atrás
  registerPlugin('baloa-citations-sidebar', {
    icon: BaloaIcon,
    render: function () {
      return el(
        Fragment,
        {},
        el(PluginSidebarMoreMenuItem, {
          target: 'baloa-citations',
          icon: BaloaIcon
        }, i18n.assistant_title || 'Baloa Editor Assistant'),
        el(PluginSidebar, {
          name: 'baloa-citations',
          title: i18n.assistant_title || 'Baloa Editor Assistant',
          icon: BaloaIcon
        }, el(BaloaAssistantSidebar, {}))
      );
    }
  });

  // Auto-apertura si se pasa #baloa-sidebar=citations en la URL
  window.addEventListener('load', () => {
    if (window.location.hash.includes('baloa-sidebar=citations')) {
      setTimeout(() => {
        const editPost = wp.data.dispatch('core/edit-post');
        if (editPost && typeof editPost.openGeneralSidebar === 'function') {
          editPost.openGeneralSidebar('baloa-citations-sidebar/baloa-citations');
        }
      }, 700);
    }
  });

})(window.wp);
