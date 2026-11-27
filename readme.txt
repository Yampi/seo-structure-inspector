=== Baloa Structure Auditor for SEO ===
Contributors:      bbaloa
Donate link:       https://paypal.me/brianbaloa
Tags:              seo, schema, structured-data, technical-seo, core-web-vitals
Requires at least: 6.0
Tested up to:      7.1
Requires PHP:      8.0
Stable tag:        5.4.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Advanced SEO analysis: HTML structure, schema validation, AEO/GEO optimization,
Core Web Vitals, and AI visibility checks for modern search engines.

== Description ==

Baloa Structure Auditor for SEO is a technical SEO audit tool built for developers,
agencies, and advanced WordPress users who need more than basic meta tag checks.

= Core Features (Free Version) =

* **HTML Structure Analysis** — Heading hierarchy, semantic issues, and content structure.
* **Schema.org Inspector** — Basic JSON-LD structure audits and metadata checks.
* **Meta Tags Inspector** — Title, description, OG, Twitter Cards, canonical, and robots tags.
* **Links & Image Alt Analyzer** — Internal/external links, broken link detection, and alt tags.
* **Readability Analysis** — Content readability scoring adapted for SEO context.
* **Keyword Analyzer** — Keyword presence, density, and positioning checks.
* **Local Expert Recommendations** — Smart local diagnostic checks computed entirely on your server.
* **Basic AEO Analyzer** — Detects question headings, FAQ Schema, and basic Q&A structure.
* **Basic GEO Analyzer** — Checks geographical metadata, LocalBusiness NAP consistency, and local E-E-A-T trust signals.
* **Basic LLM Checker** — Validates the presence of llms.txt/llms-full.txt and basic robots.txt AI user-agent rules.
* **Basic Core Web Vitals** — Measures mobile performance using Google PageSpeed API (caches query results for 24 hours).
* **Auditing History** — Track and compare technical SEO score evolution over time.
* **Schema Builder (JSON-LD)** — Manual JSON-LD editor with validation, saving, and frontend injection.

= Premium Features (Available in PRO) =

* **One-Click Auto-Fixes** — Instant automatic fixing of structural and metadata issues.
* **AI Recommendations Panel ("TIP IA")** — Advanced integration with OpenAI, Claude, and Gemini APIs.
* **Advanced GEO & LLM Optimization** — Simulates generative engine search visibility and dynamically generates llms.txt contents.
* **Advanced AEO Analyzer** — Deep scoring and AI-driven question-and-answer rewriting recommendations.
* **Advanced Core Web Vitals** — Simultaneous, unlimited mobile and desktop audits with metric history and no 24-hour rate limit.
* **Semantic Schema Graphing** — Dynamic Schema.org JSON-LD generation with entity networks.
* **Sitemap Batch Analyzer** — Audit multiple URLs at once from your XML sitemaps in the background.
* **Scheduled Re-Analysis** — Periodic automatic auditing of your content with email alerts.
* **Changes & Reversion Control** — Single-click rollback of all applied optimizations.
* **PDF Report Exports** — High-quality, client-ready PDF reporting.

= Why Baloa Structure Auditor for SEO? =

Most SEO plugins focus on content. Baloa Structure Auditor for SEO focuses on technical
structure — the layer that determines how search engines and AI systems parse,
understand, and rank your content.

Particularly relevant for:
- Sites targeting AI-powered search (Perplexity, ChatGPT, Gemini)
- Technical SEO audits
- Schema and structured data validation
- Agencies managing multiple sites

= Privacy, Local Execution & External Connections =

We highly value your data privacy. The Free version operates 100% locally on your WordPress server. All local diagnostic tips from our local rules database are processed locally without sending any data to external servers.

In the PRO version, optional integration with cloud AI services (OpenAI, Anthropic Claude, and Google Gemini) is available. If configured with your own API keys, only the plain-text content of the post or page being analyzed is transmitted to these APIs for analysis. No database credentials, admin details, passwords, or personal user data are ever sent.

To provide its complete auditing capabilities, the plugin may perform outgoing HTTP requests to the following external services:
1. **Google PageSpeed Insights API**: Used (optionally, only if PageSpeed API key is set or requested) to query Core Web Vitals performance scores.
2. **OpenAI API**: Used optionally if OpenAI API key is configured by the admin to fetch premium AI recommendations. (Privacy Policy: https://openai.com/policies/privacy-policy)
3. **Anthropic Claude API**: Used optionally if Claude API key is configured by the admin to fetch premium AI recommendations. (Privacy Policy: https://www.anthropic.com/legal/privacy)
4. **Google Gemini API**: Used optionally if Gemini API key is configured by the admin to fetch premium AI recommendations. (Privacy Policy: https://policies.google.com/privacy)

All operations are transparent, public, and do not require third-party registration or accounts.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/`
2. Activate through the Plugins menu
3. Go to SEO Inspector in the admin menu
4. Optionally add a Google PageSpeed API key in Settings for Core Web Vitals

== Frequently Asked Questions ==

= Do I need an API key? =
No. All structural audits work without an API key. Core Web Vitals use the public
Google PageSpeed API, which works without a key but has a low shared quota; adding
your own free PageSpeed API key in Settings avoids rate-limit errors.

= Does it work with any theme? =
Yes. Baloa Structure Auditor for SEO analyzes the rendered HTML of any URL, regardless
of theme or page builder.

= Is it compatible with Yoast, RankMath, or other SEO plugins? =
Yes. It complements existing SEO plugins by providing structural analysis
that meta-focused plugins do not cover.

= Can I analyze URLs outside my WordPress site? =
Yes. You can analyze any public URL from the admin dashboard, making it useful
for competitor analysis and client audits.

= What data does the plugin store? =
The plugin stores analysis results in WordPress transients (temporary cache) and optionally in post meta for history tracking. No personal user data, admin credentials, or API keys are ever transmitted externally.

= Does the plugin make external API connections? =
Yes, but only for specific, transparent operations:
1. Google PageSpeed API: When Core Web Vitals analysis is enabled, the target URL is sent to Google's public API to retrieve performance scores.
2. Local AI Recommendations (TIP IA): By default, all recommendations from our three virtual experts (UI/UX, SEO-GEO-AEO, and WordPress Architect) are computed 100% LOCALLY on your server.
3. Optional Cloud AI Services: Baloa acts as an advanced orchestrator. It extracts, parses, and structures your site's DOM context. If configured by the administrator with a custom API key (BYOK - Bring Your Own Key), Baloa sends this highly contextualized prompt directly to OpenAI, Anthropic Claude, or Google Gemini. This ensures highest-quality semantic analysis while guaranteeing 100% privacy, as your data and keys never pass through our servers.
4. Target URL Fetching: The plugin fetches the HTML of target URLs (using standard WordPress HTTP APIs) to audit and evaluate their structures locally.

== Changelog ==

= 5.4.0 =
* Agent Readiness (estándares Cloudflare 2026) en Free y Pro: nuevos endpoints virtuales activables en Ajustes para `/.well-known/api-catalog` (RFC 9727 JSON Linkset) y `/.well-known/search` (Search for Agents en Markdown vía GET/QUERY/POST).
* Nuevos controles en Configuración > Opciones de Análisis (Free y Pro): Content Signals (`search`, `ai-input`, `ai-train`), cabeceras HTTP Link (RFC 8288), negociación de Markdown (`Accept: text/markdown`) y endpoints `/.well-known/`.
* Auditoría ampliada en el módulo LLMs: comprobación informativa de `/.well-known/` (`api-catalog`, `search`, `mcp.json`), detección de Pay Per Crawl (`HTTP 402`), y 7 nuevos bots de búsqueda y acción en tiempo real (`OAI-SearchBot`, `ChatGPT-User`, `Claude-SearchBot`, `Claude-User`, `Perplexity-User`, `Meta-ExternalAgent`, `DuckAssistBot`) separados de los bots de entrenamiento.
* Mejoras de precisión: cabecera HTTP Link anuncia la URL real del sitemap activo (Yoast, Rank Math, AIOSEO o WordPress Core) y `rel="api-catalog"` cuando está habilitado; sincronizada la reactivación de Auto-Fix tras revertir cabeceras Link o negociación Markdown.
* Internacionalización (fase 1): texto base del plugin en inglés con traducción completa a español (`es_ES` y respaldo automático para `es_MX`, `es_AR`, `es_CO`, etc.), informes y prompts de IA en el idioma del usuario, y clasificación de esfuerzo por ID independiente del idioma.

= 5.3.0 =
* Cada problema muestra lo que la prueba encontró en tu página (elementos, textos, valores o lo que falta), y el panel, el plan de acción, el informe y la IA usan los mismos datos.
* Imágenes: lista completa de las afectadas, con scroll; si hay Auto-Fix, un resumen de 5.
* 10 pruebas más con ejemplo de cómo debería quedar y enlace a su fuente oficial (Google, web.dev, Chrome for Developers, W3C, Digital.gov).
* Pasan a informativas, sin restar nota, porque Google no las considera un problema: muchos enlaces externos, entidades del Schema sin @id y pocas listas o tablas.
* Quitada la prueba de Schema FAQ, HowTo y Speakable «para IA», con su casilla y su recuadro en el módulo Schema: Google retiró esos resultados enriquecidos y no pide marcado especial para AI Overviews.
* Corregidos textos que contradecían a Google («fuga de autoridad», nofollow en enlaces salientes, Penguin, «LSI keywords»).
* Informe: al auditar una web que no es la tuya ya no se mezclan datos de tu sitio. Los datos de Google (errores 404, clics) solo salen si la página es de tu propio dominio, y el Schema sugerido usa el dominio auditado.

= 5.2.0 =
* llms.txt y llms-full.txt los gestiona el plugin: se generan en cada visita con tus páginas publicadas y se mantienen al día solos. Sus Auto-Fix ya no piden texto y descongelan una copia guardada antes.
* Nuevo: se comprueba que el sitio tenga sitemap XML y que robots.txt indique dónde está. Auto-Fix para volver a activar el sitemap de WordPress y para añadir la línea «Sitemap:» a robots.txt.
* llms.txt enlaza el sitemap real del sitio.
* Quitado el aviso «Generador llms.txt dinámico», que no medía nada.

= 5.1.5 =
* Un problema con Auto-Fix aplicado vuelve a darse por solucionado: desaparece de la lista y no reaparece al volver a analizar.
* Al aplicar un Auto-Fix, la nota, los módulos y el informe se actualizan al momento, sin volver a analizar; ninguna nota baja al aplicarlo.
* Corregido: siete puntos cuyo Auto-Fix reutiliza el de otro volvían a salir al analizar de nuevo.
* Imágenes: con la carga diferida ya aplicada, la pestaña deja de marcar «Sin lazy» y el resumen nombra solo lo que falta.

= 5.1.4 =
* Auditoría más fiable: un Auto-Fix aplicado ya no da un punto por resuelto si la página publicada sigue igual; el aviso se mantiene y explica por qué (caché o tema).
* Menos falsos positivos (probado con 29 webs reales con Yoast, Rank Math, All in One SEO y sin plugin SEO): autoría reconocida en temas habituales y solo exigida en artículos; en la portada, FAQ, definiciones y fecha son una oportunidad; preguntas de llamada a la acción no cuentan como FAQ; WhatsApp cuenta como teléfono visible; Twitter usa las etiquetas og: de respaldo; los rastreadores bloqueados desde Baloa son una decisión, no un fallo.
* Imágenes: alt vacío es informativo (imagen decorativa); no se cuentan copias en noscript, imágenes con carga diferida por JavaScript ni SVG; recursos bloqueantes e imágenes sin tamaño son advertencias y el crítico lo pone la medición real de Google.
* Schema: avisos agrupados con el dato concreto que falta; detecta fichas de negocio duplicadas y dice cómo quitar la de Baloa; con Rank Math o Yoast sin configurar, Baloa imprime su Schema para no perderlo.
* Search Console: los 404 de bots (wp-login, *.php…) ya no aparecen como direcciones rotas aunque no haya datos de Google.
* Corregido: el análisis de Schema fallaba con algunos grafos; la caché de PageSpeed no se guardaba en servidores con límite de tamaño; geo.position se guarda e imprime en formato latitud;longitud.

= 5.1.3 =
* Informe: cada tarea tiene su propio título y todas las revisiones se nombran en español; las cifras del resumen, la lista y el checklist coinciden; si la nota cambia porque hay revisiones nuevas, el informe lo explica.
* Informe: etiqueta «Trabajo de redacción» en las tareas de texto, tarjeta del tema principal en gris cuando no hay palabra clave, tabla de prioridades alineada en el PDF, sin JSON-LD sugerido que duplique lo que ya publica tu web y ejemplos con los datos reales de la página.
* Auditoría: en la portada, FAQ y las revisiones de preguntas y respuestas son una oportunidad y no restan nota; un solo aviso de citas, sin contar redes sociales ni enlaces de WhatsApp o Maps.
* Auditoría: el NAP avisa si el nombre del negocio no es idéntico en todas las fuentes; geo.position propone el formato correcto; las redirecciones de acortadores, WhatsApp y Maps ya no cuentan como problema; WebP no cuenta iconos pequeños.
* Panel: los módulos que terminan en diferido se actualizan sin recargar y los contadores salen siempre iguales; aviso previo si falta la clave de PageSpeed y la cuota agotada se explica en español.
* Corregido: el módulo de llms.txt fallaba con sitios que envían varias cabeceras Link.

= 5.1.2 =
* Auditoría: corregidos falsos positivos. Los enlaces con aria-label o con imagen con alt ya cuentan como enlaces con texto; los enlaces que rechazan comprobaciones automáticas (LinkedIn, Instagram) se marcan como «no verificables» en vez de rotos; los mensajes dicen qué enlace y qué código.
* Auditoría: la consistencia NAP compara todas las fichas del negocio (JSON-LD y microdata), con teléfonos y nombres normalizados, y avisa cuando hay versiones distintas.
* Auditoría: legibilidad con la fórmula Fernández-Huerta, sílabas en español y frases cortadas por bloque; Gunning Fog solo en inglés; el nicho se deduce del Schema y del texto, sin leer código.
* Auditoría: E-E-A-T reconoce «Acerca de», todos los tipos de Organization y credenciales regulatorias; umbrales de DOM de Lighthouse; un único CSS ya no se marca como bloqueante; alt demasiado largo separado de relleno de palabras clave.
* Nuevas revisiones: entidades Schema duplicadas, enlaces tel: mal formados, geo.region inválido o de otro país y selectores de Speakable que no existen.
* Schema (Pro): con Rank Math o Yoast, el Speakable y el LocalBusiness se añaden a su grafo en lugar de imprimirse sueltos; sin plugin SEO, el WebPage lleva @id y url. El código geo.region se valida al guardarlo.

= 5.1.1 =
* Search Console (Pro): el panel sigue el diseño aprobado: señales con icono, cifras en tarjetas, gráfica con selector de 28 o 90 días junto al análisis con IA, y cajas de errores con color.
* Search Console (Pro): los 404 se muestran en filas con el motivo y el destino de la redirección al lado; el registro completo de 404 se abre con «Ver lista».
* Corregido: la barra de pestañas de Search Console ya no se desplaza al cambiar de pestaña.

= 5.1.0 =
* Search Console (Pro): nueva pestaña Resumen con señales de un vistazo, cifras explicadas, gráfica de 90 días con tus publicaciones y redirecciones, lo que mejor funciona y hacia dónde se mueve el tráfico.
* Search Console (Pro): los 404 se separan en los que cuestan visitas y el ruido de bots; nueva sección para URLs con 403 o errores del servidor.
* Search Console (Pro): informe de IA con un marco de acción fijo, nivel de confianza en cada conclusión y botones solo para acciones que se pueden ejecutar.

= 5.0.1 =
* Corregido: el informe de auditoría y su PDF no se generaban con el add-on PRO instalado («No se pudo generar el reporte»).

= 5.0.0 =
* Módulo Google Search Console (Pro): conexión con una cuenta de servicio propia del usuario. El JSON se guarda cifrado y las peticiones van directas a Google, sin servidores intermedios.
* Redirecciones 301 y registro de errores 404. Las redirecciones aprobadas siguen activas aunque caduque la licencia.
* Botón «Pedir indexación», que abre la inspección de la URL en Search Console, y envío opcional a IndexNow.
* Informes revisados: sin notas inventadas, estado «sin datos» cuando falta información y lenguaje llano.
* Los problemas de indexación que confirma Google (404, noindex, canónica distinta) cuentan en el score.
* Corregido el nicho por defecto en el análisis de entidades.

= 4.3.0 =
* Marco Pedagógico de Resolución 4D: Reingeniería completa de las soluciones del auditor (SolutionBuilder y SolutionService) respondiendo a 4 preguntas esenciales: ¿Por qué se necesita?, ¿Cómo te ayuda?, ¿Cómo te afecta no tenerlo?, y ¿De dónde sacar los datos reales en WordPress?
* Erradicación de Respuestas y Snippets Genéricos: Eliminación de fragmentos HTML planos huérfanos. Se sustituyeron por guías en 3 niveles (pasos en Gutenberg sin código, hooks PHP para functions.php, y aplicación directa vía AutoFix).
* Generador de Schema Dinámico: Sustitución de stubs vacíos de JSON-LD por esquemas poblados dinámicamente con la entidad del sitio, jerarquía canónica y datos de autor.
* Salud Estructural en Tiempo Real en Gutenberg: Nuevo indicador de salud interactivo (0-100) en el panel lateral del editor con micro-etiquetas instantáneas de H1, H2, atributos ALT, jerarquía continua y conteo de palabras.
* Píldora de AutoFixes Activos en Frontend: Desplegable en el editor de bloques que detalla los parches activos aplicados por el plugin en tiempo de ejecución para la entrada actual.
* Acceso Rápido al Dashboard de 14 Módulos: Botón directo en la barra lateral del editor para abrir la auditoría integral precargando la URL del post en análisis.
* Nuevos AutoFixes Deterministas: Corrección automática de dimensiones de imagen (width y height) para prevenir CLS, inyección de Schema BreadcrumbList jerárquico y dimensiones en Open Graph.
* Modernización del Módulo GEO: Separación inteligente de intención local vs global (sin penalizaciones injustas para SaaS o blogs) y nuevas auditorías generativas en PRO (densidad de datos factuales, citas de autoridad en blockquote, tablas estructuradas y frescura semántica).
* Optimización de Core Web Vitals (LCP): Exclusión de la imagen Hero/LCP del lazy loading y asignación automática de fetchpriority="high".
* Actualización de Modelos de IA: Sustitución de modelos retirados (Claude 3.5 Sonnet y Gemini 1.5 Pro) por versiones vigentes (Gemini usa gemini-3.5-flash, disponible en el plan gratuito), con el ID de cada modelo centralizado en su proveedor y sobrescribible mediante filtros (`baloa_structure_auditor_seo_claude_model`, `_gemini_model`, `_openai_model`). La clave de Gemini viaja en cabecera y no en la URL.
* Endurecimiento SSRF en el Verificador LLMs: Las descargas de llms.txt, robots.txt y la negociación Markdown usan `wp_safe_remote_get`, que valida también cada redirección.
* Blindaje de Seguridad en Negociación Markdown y Telemetría: Protección de contenidos no publicados o con contraseña, validación de host seguro en telemetría y mitigación SSRF en peticiones remotas.

= 4.2.1 =
* Blindaje del Mecanismo de Actualizaciones PRO: Incorporación de filtro dinámico en `site_transient_update_plugins` para interceptar y descartar notificaciones anómalas de versión (0.0.0 o inferiores/iguales a la instalada).
* Detección Dinámica de Slug del Add-on PRO: Introducción de la constante `BALOA_PRO_PLUGIN_BASENAME` para desacoplar el comprobador de actualizaciones del nombre de carpeta de instalación.
* Depuración y Limpieza Reactiva de Caché: Invalidación y reseteo inmediato de transitorios de actualización en base de datos al realizar comprobaciones y pruebas de conectividad de licencias.

= 4.2.0 =
* Rediseño Integral del Informe Ejecutivo (Auditoría de Salud y Gestión de Riesgos Digitales): Transformación completa del reporte directivo hacia un enfoque de ingeniería y salud del activo digital, eliminando todo lenguaje publicitario, sesgos comerciales y alarmismos apocalípticos.
* Panel Modular con Donut y 9 Pilares: Incorporación de gráfico circular Donut con el porcentaje de Salud Global y matriz visual de barras de progreso con las notas de los 9 pilares de auditoría (HTML, Core Web Vitals, Schema.org, Metatags, EEAT, Motores IA/GEO, AEO, Legibilidad, Enlaces e Imágenes).
* Criterio Pedagógico de Evaluación de Riesgos: Nueva nota directiva que contextualiza serenamente que las alertas y factores de alta atención señalan cuellos de botella para maximizar probabilidades de éxito, no penalizaciones inmediatas.
* Plan de Acción Priorizado: Desglose estructurado por impacto y recomendación de ataque en tres fases (Fase 1: Prioridad Inmediata, Fase 2: Optimización Estratégica, Fase 3: Mantenimiento Estructural).
* Refactorización de Prompts y Heurísticas: Actualización del prompt de IA y del generador heurístico local para producir dictámenes objetivos orientados a la toma de decisiones directivas.

= 4.1.0 =
* Botón de Acceso Rápido Baloa SEO: Integración de imagotipo oficial del búho y distintivo visual en la barra superior de Gutenberg ([ 🦉 BALOA SEO ]) bajo estándares DLG-EXEC, garantizando visibilidad inmediata y contraste accesible.
* Suite AEO & Snippets Modular: Reemplazo del bloque único de FAQ por un catálogo versátil de patrones de respuesta para IA (Puntos Clave para AI Overviews, Respuesta Directa/Definición para Featured Snippets, Tabla Comparativa de Atributos y FAQ opcional).
* Búsqueda Manual de Bibliografía y Fuentes E-E-A-T: Nuevo flujo de trabajo bajo demanda para examinar afirmaciones y descubrir referencias primarias oficiales (organismos reguladores, estándares ISO, W3C, leyes, etc.) con inserción formateada al pie del artículo en un clic.
* Centralización de Palabra Clave: Migración del campo "Palabra Clave Objetivo" directamente al asistente lateral de Gutenberg con sincronización automática de metadatos.
* Modernización del Editor de Entradas: Desactivación limpia del antiguo metabox inferior y su textarea manual de JSON-LD al editar con Gutenberg, delegando la generación semántica al motor automático del plugin.

= 4.0.0 =
* Baloa Editor Assistant (Suite Integral en Panel Lateral de Gutenberg): Evolución completa del panel lateral hacia una suite de 4 pestañas interactivas (Estructura, Imágenes, AEO, Citas) gobernada por la directriz DLG-EXEC y contrastes WCAG AA.
* Árbol de Encabezados Interactivo (Outline en Vivo): Auditoría en tiempo real de jerarquía H1-H6, detección instantánea de H1 ausente o duplicado, alerta de saltos ilegales de nivel, desplazamiento suave al bloque y botón de normalización automática de niveles en un solo clic.
* Auditor de Imágenes y Accesibilidad: Escaneo reactivo de bloques de imagen, detección de atributos ALT faltantes con alertas visuales y campo interactivo para redactar y guardar el texto alternativo directamente desde el panel lateral.
* Asistente AEO & Snippets: Detección de encabezados interrogativos, verificación de longitud óptima de párrafos de respuesta directa (40-60 palabras) para AI Overviews y Perplexity, y generador rápido de secciones FAQ estructuradas.
* Citas & Smart Sourcing IA: Integración como pestaña dedicada para la auditoría semántica de afirmaciones, recomendación de fuentes primarias de alta autoridad y generación de bibliografía al pie del contenido.

= 3.1.2 =
* Panel Lateral en Gutenberg (Citas & Bibliografía con IA): Asistente en tiempo real para el editor de bloques de WordPress que audita afirmaciones factuales en vivo, sugiere fuentes primarias de alta autoridad (PubMed, leyes oficiales, estándares ISO, bancos centrales) y permite localizar bloques o insertar bibliografías formateadas al pie del artículo en 1 clic.
* Navegación Directa al Editor desde el Escáner: Botón "Abrir en el Editor de WordPress ↗" en el detalle de problemas y tarjetas de diagnóstico, con enfoque automático en el panel lateral de citas mediante hash `#baloa-sidebar=citations`.
* Compatibilidad y Flujo Editorial Asistido: Integración nativa con `PluginSidebar` respetando la línea corporativa DLG-EXEC y accesibilidad WCAG AA.

= 3.1.1 =
* AutoFix Engine & Diagnóstico Visual: Mejoras en la suite de autofixes estructurales y de contenido, reversión segura, y afinamiento de reglas de validación en tiempo de ejecución.
* Optimizaciones E-E-A-T y AEO: Refuerzo en la detección de fuentes de autoridad y enriquecimiento de directivas de indexación.

= 3.1.0 =
* Cloudflare AI Readiness & Token Efficiency: Análisis de eficiencia de tokens (`ai_token_efficiency`) para alertar sobre sobrecarga de HTML/CSS frente a contenido sustantivo, y desambiguación de entidades en Knowledge Graphs (`ai_entity_grounding`) mediante marcado Schema con `@id` y `sameAs`.
* Entrega Limpia de Markdown para IAs: Negociación de contenido con entrega directa de Markdown puro desprovisto de HTML/CSS/scripts para rastreadores de IA mediante cabecera HTTP `Accept: text/markdown` o parámetros URL (`?format=markdown`, `?format=md`, `?ai=1`), con frontmatter YAML estructurado y cabecera de tokens.
* Gobernanza UI/UX DLG-EXEC y Accesibilidad Universal WCAG AA: Cumplimiento estricto con directiva global `prefers-reduced-motion: reduce`, indicador de foco de teclado `:focus-visible` de alto contraste, componentes Skeleton Loader para transiciones sin saltos CLS, y erradicación total de emojis en insignias y controles UI en favor de iconografía vectorial Lucide SVG.
* Extracto Real en Soluciones y Diagnóstico: La caja "Código o contenido detectado en tu página" muestra el fragmento real del DOM analizado con normalización de IDs dinámicos. El check de jerarquía de encabezados (H1 -> H3) muestra encabezados reales y selectores exactos con contexto de riesgo, dónde editar y cómo revertir.
* Panel de IA y AutoFix con Visual Diff: Recomendaciones enriquecidas con extracto real, ubicación, guía paso a paso y previsualización interactiva "Antes vs Propuesta (Después)" en drawer guiado de 4 fases (Detectar → Revisar → Solucionar → Verificar).
* Blindaje de Calidad y Arquitectura DACS: Suite de 172 tests unitarios (613 aserciones, 100% éxito), protección anti-SSRF en redirecciones remotas, cumplimiento de directrices BAGP y sincronización del mapa DACS (3.548 nodos indexados, 0 inconsistencias).

= 3.0.9 =
* Automatización del Pipeline de Release: Incorporación de banderas de ejecución en consola (`--skip-svn`, `--no-svn`, `-y`, `--yes`) en el script de compilación para permitir builds desatendidos, integración continua y empaquetado directo a la carpeta de releases.
* Manejo No Interactivo de Confirmaciones: Tratamiento seguro de STDIN en entornos automatizados para evitar bloqueos durante la comprobación de estado de Git y registro de tags en el manifiesto.
* Consistencia de Versión: Actualización integral de metadatos de producción y paridad estricta para el empaquetado de las versiones Free y PRO.

= 3.0.8 =
* Análisis Modular Desacoplado: Separación de la auditoría técnica en evaluaciones independientes por módulo para evitar bloqueos globales ante fallos o demoras individuales.
* Reanálisis Aislado por Módulo: Al realizar cambios o solicitar un nuevo escaneo desde cualquier módulo, la reevaluación se ejecuta exclusivamente para ese componente sin recargar los demás ni alterar la vista activa.
* Modal Corporativo Minimalista: Rediseño del modal de progreso con desenfoque de fondo (backdrop blur), matriz compacta de 2 columnas para supervisar los 10 módulos sin scroll, adaptación automática a temas claro/oscuro y animaciones fluidas con curvas cúbicas.
* Tolerancia a Fallos y Procesamiento en Diferido: Aislamiento automático de módulos lentos o con timeout mediante AbortController para garantizar que el análisis alcance el 100% sin atascos, con icono animado de sincronización en modal, barra lateral y tarjetas de resumen.
* Notificaciones Globales Toast: Notificación flotante automática de confirmación al completarse en segundo plano la evaluación de todos los módulos diferidos.

= 3.0.7 =
* Navegación y Marca Baloa SEO: Reorganización del menú principal en WordPress bajo la marca "Baloa SEO" y ordenamiento limpio de submenús (Glosario, Control de Cambios y Configuración) eliminando ítems redundantes.
* Sidebar Unificado Multi-Pantalla: Creación de componente aside estandarizado con todos los módulos y grupos de auditoría activos tanto en el Dashboard como en Configuración y Control de Cambios, unificando la etiqueta "Resumen".
* Enlace Interactivo en Logo: La mascota del búho en la cabecera del menú lateral ahora enlaza directamente al Resumen del auditor en todas las pantallas.
* Optimización de Interfaz: Eliminación del selector de alcance inactivo ("Esta página") y desactivación del botón de comparación de competidores para simplificar y enfocar la experiencia de uso.

= 3.0.6 =
* Licensing Fault Tolerance: Incorporación de reintentos automáticos ante timeouts o respuestas 502/503/504 del servidor, optimización de peticiones REST internas y compatibilidad con entornos de desarrollo locales.
* Licensing Diagnostics & Telemetry: Registro y visualización detallada del estado de red, código de error HTTP, medio de transporte y prueba de conexión en tiempo real con latencia en la pestaña de Licencia.
* Grace Period Improvements: Avisos interactivos de período de gracia con diagnóstico en línea, opción de descarte temporal por 24 horas y reintento directo por AJAX.
* Auto-Fix & Reversion Refactoring: Mejoras en la arquitectura modular de soluciones automáticas (RobotsFixes, StructuralFixes, MetaFixes y ContentFixes) con gestión robusta de reversiones.

= 3.0.5 =
* Overview Dashboard Redesign: Rediseño visual del Hero de estado con widget hexagonal compacto para la puntuación SEO, panel central de estado general y tarjetas métricas críticas/advertencias en columna lateral.
* Component Refactoring & Modular Views: Refactorización y desacoplamiento de vistas y controladores JavaScript para los módulos de AEO, SEO Structure, MetaTags, Schema, Readability, Images y Links.
* UI/UX Enhancements: Mejoras de diseño responsivo, estandarización de componentes de tarjetas y optimización de flujos interactivos.

= 3.0.4 =
* Evaluation & Test Release: Intermediate build consolidating modular asset splitting and deep AEO diagnostic capabilities.
* Modular Architecture: Separated UI handlers into dedicated standalone modules (admin-aeo.js, admin-images.js, admin-links.js, admin-metatags.js, admin-readability.js, admin-schema.js, admin-seostructure.js).
* AEO & Grounding Engine: Integrated advanced claim extraction, evidence verification, and source grounding services into the PRO suite.
* Stepper Diagnostic Flow: Restructured admin dashboard template with enhanced responsive stepper controls, dynamic check catalogs, and icon rendering.
* Hardening & Security: Refined input sanitization, nonces, and DOM utility parsers across all analysis endpoints.

= 3.0.3 =
* Stepper Diagnostic Workflow: Integrated the Single Dynamic Screen Stepper Workflow with dedicated module screens (Metatags, SEO Structure, DOM Analysis, Content Architecture).
* Owl Mascot Reactive Animations: Added multi-frame animated owl reaction sets reflecting real-time audit health and status.
* Narrative Context Engine: Enhanced HTMLInspector and Bookman architecture to analyze intro framing, domain context, and core answer AEO blocks.
* Smart Sourcing & AI Recommendations: Added SmartSourcingService and multi-provider contextual prompts for OpenAI, Claude, and Gemini.
* UI/UX Enhancements: Refined problem cards, auto-fix action buttons, responsive stepper navigation, and component styling.
* Performance & Stability: Enhanced type safety and null handling across AnalysisContext, DOMUtils, and Pro analyzers.

= 3.0.0 =
* UI/UX Redesign: Introduced the Single Dynamic Screen Stepper Workflow for structural SEO audits with interactive forward/backward step controls.
* Book Architecture Analysis: Upgraded HTMLInspector with the Semantic Narrative Structure engine (checking Intro Framing, Domain Context, and Core Answer AEO Blocks).
* Interactive Re-evaluation: Live simulation of AI Perception and structure status upon applying fixes.

= 2.9.0 =
* Major Refactoring: Redesigned underlying architecture to be fully object-oriented and non-static (`AnalyzerInterface`).
* Performance: Replaced synchronous analysis with full async background processing (`Action Scheduler` ready) using a rapid polling system.
* Fetcher Optimization: Deprecated file_get_contents and curl fallbacks; all requests now exclusively use native, secure `wp_remote_get`.
* Smart Caching: Added Transients-based caching layer for Auto-Fix checking, reducing DB footprint for optimized sites to zero.
* Privacy & BYOK: Enhanced PRO settings UI to transparently highlight Bring-Your-Own-Key benefits and data safety during semantic audits.

= 2.8.0 =
* Completed the PRO analyzers suite: 100% of all analysis modules now have a Premium version.
* Added PRO HTMLInspector: Advanced DOM depth analysis and Text-to-HTML ratio calculations.
* Added PRO SchemaChecker: Semantic Entity Graph validation and AEO Conversational Schema detection.
* Added PRO LinksAnalyzer: Link Equity loss detection and exact-match Anchor Text over-optimization checks.
* Added PRO ImageAnalyzer: CLS (Cumulative Layout Shift) prevention checks and Semantic ALT Keyword Stuffing detection.
* Added PRO MetaTagsAnalyzer: Predictive CTR analysis (Power Words & CTAs) and Intent Synchronization scoring.
* Added PRO ReadabilityAnalyzer: Gunning Fog Index calculation and AI Chunking structurization checks.
* All PRO features are seamlessly injected via Clean Architecture (HookRegistry) with zero impact on Free users.
* Completely removed legacy locked visual UI components from the Free version to comply strictly with WordPress.org guidelines.

= 2.7.2 =
* Fixed WordPress Coding Standards (PHPCS) unescaped output errors for SVG elements generated by Icon::render().
* Normalized mixed line endings in admin-page.php.
* Ignored non-prefixed global variable warnings in partial templates logo.php and mascot.php.
* Added strict types declaration to Icon.php class.

= 2.7.1 =
* Replaced animated owl mascot (admin-mascot.js) with static idle pose image in the admin header.
* Removed the blink state machine and JS frame-swapper; the mascot partial now renders a static PNG.
* Cleaned up orphan JS runtime that was not used by any admin callers.

= 2.6.0 =
* Replaced local mock licensing system with real remote license validation via License Manager for WooCommerce.
* Added FreeLicenseProvider as default provider in the base plugin (no constant-based bypass).
* Added `baloa_structure_auditor_seo_license_provider` filter for PRO add-on to override the license provider.
* Moved license settings UI from base plugin to PRO add-on (Configuracion > Licencia).
* Removed deprecated `LocalLicenseProvider` and `BALOA_STRUCTURE_AUDITOR_SEO_PRO_ENABLED` constant check.
* PRO add-on now validates licenses against a remote Baloa License Server Proxy with HMAC-signed build tokens.
* Added daily cron revalidation with 30-day mandatory revalidation window and 7-day grace period for network failures.
* Added site binding (1 license = 1 domain) with automatic site_mismatch detection.
* Added auto-update mechanism for the PRO add-on via the license server proxy.
* Updated uninstall.php to clean up all PRO license options on plugin removal.

= 2.5.0 =
* Opened AEO/GEO/LLMs/CWV dedicated module views to Free users (navigation tabs + JS gate removed).
* Opened Auditing History to Free: snapshots saved on every manual analysis with score trend tracking.
* Opened Schema Builder (JSON-LD manual editor + validation + frontend injection) to Free.
* Moved SchemaGeneratorService and HistoryService from Pro namespace to shared src/Services/.
* Added PDF Report Exports to Premium features list in readme (previously only in PRO readme).
* Gated Reversion submenu to premium-only (meaningless without Auto-Fix).
* Added get_history AJAX endpoint in Free Handlers for history retrieval.
* Updated readme-pro.txt with Competitor Gap Analysis entry.

= 2.3.0 =
* Fixed ArgumentCountError in CoreWebVitals: use ModuleResult::error() and ::skipped() for missing required args.
* Added declare(strict_types=1) to all PHP source files.
* Wrapped admin strings with esc_html__()/esc_attr__() for proper i18n escaping.
* Removed unsafe phpcs:ignore directives from templates.
* Refactored functions exceeding 20-line target for better maintainability.
* Added defensive type checks in AnalysisService and ScoringEngine.
* Enhanced error logging in AnalysisHandlers.
* Added agent tools: Architecture Scanner, Release Readiness Checker, Debug Detective, and Orchestrator.
* Added pre-commit git hook for BAGP compliance.

= 2.2.0 =
* Decoupled PRO and Free features, moving all proprietary PRO code into src/Pro.
* Added ContentQualityAnalyzer for content quality and readability checks.
* Modularized AJAX handlers and removed licensing configuration from the Free core plugin.
* Centralized Baloa assets and established cleaner folder structures.

= 2.1.2 =
* Centralized licensing configuration and verification into the PRO version.
* Removed license settings fields from the Free version admin interface.

= 2.1.1 =
* Removed local test keys and constants, enforcing secure license verification.
* Refactored dashboard navigation layout using dynamic WordPress filters, improving separation between Free and PRO modules.

= 2.1.0 =
* Completed migration from jQuery DOM manipulation to Alpine.js state-driven rendering for Baloa SEO Auditor dashboard.
* Resolved Alpine.js dashboard initialization reference errors and script enqueuing race conditions.

= 2.0.0 =
* Restructured codebase using Clean Architecture & Domain-Driven Design (DDD) patterns for better maintainability and decoupled layers.
* Introduced GEO Analyzer to audit and optimize visibility for Generative Engine Optimization (GEO/LLM).
* Modularized AJAX handlers into granular specialized components for improved security and performance.
* Added telemetry monitoring and dynamic Schema.org (JSON-LD) generation capabilities.
* Hardened security across all administration screens, forms, and AJAX endpoints via strict sanitization, output escaping, and nonces.
* Expanded unit tests and integration tests to verify new architectural components.

= 1.9.0 =
* Renamed main plugin file to baloa-structure-auditor-seo.php for WordPress.org compliance.
* Extracted inline JavaScript and CSS from Settings, Glossary, and Reversion panels into separate enqueued asset files.
* Externalized action plan styles (action-plan.css/js) and PDF report styles (pdf-report.css) to optimize asset loading.
* Standardized text-domain translations to 'baloa-structure-auditor-seo' globally across all classes, AJAX endpoints, and templates.
* Hardened nonces, request validation, and localized parameters inside admin panels.

= 1.8.0 =
* Compliance updates for WordPress Plugin Check standards.
* Sanitized input variables using filter_input() across all AJAX handlers.
* Hardened data escaping, output sanitization, and DB queries across administrative panels.
* Refactored system error logs to use a secure, centralized logging infrastructure.
* Improved cleanup during plugin uninstallation.

= 1.7.0 =
* Standardized text domain from 'seo-si' to 'baloa-structure-auditor-seo' for full compatibility.
* Implemented transient caching for scheduled posts in SchedulerService to boost performance.
* Strengthened Ajax Handlers security, nonces, and capability checks.
* Added translators notes and positional parameter support for i18n translations.
* Added strict output escaping and sanitization in administration templates and setup/teardown hooks.
* Ensured secure option and transient cleaning on uninstall.php.

= 1.6.0 =
* Introduced a dedicated AI Recommendations Panel ("TIP IA") showing smart, actionable technical tips.
* Implemented an extensible AIManager and AIProviderInterface architecture to support custom and external AI engines in the future.
* Designed a premium, modern, and interactive glassmorphic UI for recommendations.
* Added AJAX handler to fetch recommendations asynchronously.

= 1.5.0 =
* Introduced a dedicated Reversion Engine allowing granular or bulk rolls-back of applied SEO metadata, custom URL overrides, and structural fixes.
* Implemented Single-Click Bulk Auto-Fixes to automatically resolve multiple issues simultaneously from the central post/page list.
* Solved CSS alignment issues in the admin panel by widening the diagnostic problem container layout and fixing inline display of action triggers.

= 1.4.0 =
* Implemented dynamic Auto-Fix visibility, displaying the "Auto-fix" button only when an automated solution is available.
* Integrated WordPress Post Quick Wins to execute multiple SEO optimizations on native posts and pages directly from the central dashboard.
* Added real-time problem search and priority filter chips (All, Critical, Warnings) to the dashboard for faster diagnostics.
* Polished overall dark theme layouts, CSS variables, and alignment across the admin dashboard.

= 1.3.0 =
* Completely redesigned the exported SEO report with a premium, enterprise-grade visual identity.
* Added radial SVG gauge for global score and mini-gauge indicators for each analysis category.
* Implemented dual-theme system (Dark/Light) with interactive toggle button and system preference detection.
* Replaced text emojis with clean SVG vector icons for pass, warning, and fail states.
* Added horizontal performance bars to Core Web Vitals metrics table.
* Redesigned badges as pill-shaped elements with semantic color borders.
* Upgraded typography to Outfit (headings) + Inter (body) for a modern, premium feel.
* Optimized print/PDF output with dedicated light-theme, high-contrast @media print styles and page-break control.

= 1.2.0 =
* Added Sitemap Explorer & Batch Analyzer to scan wp-sitemap.xml and process URLs sequentially in the background.
* Implemented SPA-style view routing and localStorage double-state caching for persistent navigation.
* Added "Detail & Fix" hot restoration to deep-analyze discovered pages with one click.

= 1.1.0 =
* Added dynamic structural fixer engine (Output Buffering & DOM Rewriting) with wrap and replace strategies.
* Implemented Global Theme System (Light, Dark, Auto-System) with CSS variables.
* Completely removed inline styles from Glossary page and refactored Settings to premium glassmorphic theme.

= 1.0.0 =
* Initial public release
* HTML structure, schema, meta tags, CWV, AEO, GEO, links analysis
* Score history per post
* Batch analysis dashboard
* REST API endpoint
* Scheduled analysis with email alerts

== Upgrade Notice ==

= 4.2.0 =
Rediseño integral del Informe Ejecutivo en PDF: auditoría técnica de salud del activo digital con panel donut de salud global, desglose porcentual de los 9 pilares, criterio pedagógico de riesgos y plan de acción priorizado por impacto.

= 4.1.0 =
Mejoras integrales en la edición de artículos: nuevo acceso rápido con botón e icono oficial BALOA SEO en Gutenberg, catálogo modular AEO para AI Overviews y Featured Snippets, búsqueda manual de bibliografía E-E-A-T con 1 clic y centralización de la palabra clave en el panel lateral.

= 2.3.0 =
Security hardening, strict types enforcement, i18n escaping fixes, and new agent tooling for automated release pipelines.

= 2.2.0 =
Physical separation of Free and PRO code, optimized AJAX endpoints, and added content quality checks.

= 2.1.2 =
Centralized licensing configuration and settings into the PRO version.

= 2.1.1 =
Enforced secure license checks and decoupled dashboard navigation via dynamic hook filters.

= 2.1.0 =
Complete migration to Alpine.js state-driven rendering and initialization race condition fixes.

= 2.0.0 =
Major upgrade implementing Clean Architecture, GEO analysis, modular AJAX handlers, and enhanced security hardening.

= 1.9.0 =
WordPress.org standards compliance: main file renaming, extraction of inline assets to separate files, global text-domain standardization, and improved script security.

= 1.8.0 =
WordPress Plugin Check standards compliance, enhanced input sanitization, and administrative panel security hardening.

= 1.7.0 =
Security hardening, text domain standardization, translation improvements, and transient query caching in the scheduling engine.

= 1.6.0 =
Dedicated AI Recommendations Panel ("TIP IA") with an extensible AI provider architecture, real-time AJAX fetching, and premium UI/UX.

= 1.5.0 =
Granular rollback reversion engine, single-click bulk auto-fixes, and refined CSS responsive button layouts.

= 1.4.0 =
Premium UX updates, dynamic Auto-Fix visibility, instant problem filtering/search, and post quick-wins integration.

= 1.3.0 =
Premium redesign of the exported SEO report with SVG gauges, dual-theme toggle, vector icons, and optimized PDF output.

= 1.2.0 =
Added Sitemap Explorer & Batch Analyzer with persistent localStorage caching.

= 1.1.0 =
Added structural auto-fixer and global dark/light/system theme options.

= 1.0.0 =
Initial release.

== Screenshots ==

1. Main Dashboard / General Overview: A comprehensive diagnostic panel displaying the global SEO score, readability analysis, AI/LLM visibility checks, and a real-time list of prioritized issues with single-click auto-fixes.
2. Sitemap Explorer & Batch Analyzer: A bulk diagnostic interface that discovers pages via the wp-sitemap.xml, performs sequential background analyses with an interactive progress bar, and exports results to CSV.
3. AI Recommendations Panel ("TIP IA"): Displays collaborative, actionable technical recommendations from a virtual expert group (UI-UX, Technical SEO, and WordPress Architect) with step-by-step implementation guides.
4. Changes & Reversion Control Panel: A secure management interface that logs all active optimizations, letting you perform granular single-click rollbacks or execute a bulk database purge to safely restore the site to its original state.


== External Services ==

This plugin relies on the following third-party services to perform advanced audits and generate AI recommendations:

1. Google PageSpeed Insights API (https://www.googleapis.com/pagespeedonline/v5/runPagespeed)
   - What is sent: The analyzed page URL is sent to Google's API. If configured, an optional API Key is sent to bypass default rate limits.
   - Purpose: To retrieve performance, accessibility, best practices, and SEO scores (Core Web Vitals).
   - Terms of Use: https://developers.google.com/speed/docs/insights/v5/get-started
   - Privacy Policy: https://policies.google.com/privacy

2. OpenAI API (https://api.openai.com/v1/chat/completions)
   - What is sent: The analyzed URL and local technical diagnostic scores (no private database credentials, admin details, passwords, or personal user data are ever sent).
   - Purpose: Used optionally to fetch premium AI recommendations if configured by the administrator with their own API key.
   - Terms of Use: https://openai.com/policies/terms-of-use
   - Privacy Policy: https://openai.com/policies/privacy-policy

3. Anthropic Claude API (https://api.anthropic.com/v1/messages)
   - What is sent: The analyzed URL and local technical diagnostic scores (no private database credentials, admin details, passwords, or personal user data are ever sent).
   - Purpose: Used optionally to fetch premium AI recommendations if configured by the administrator with their own API key.
   - Terms of Use: https://www.anthropic.com/legal/terms
   - Privacy Policy: https://www.anthropic.com/legal/privacy

4. Google Gemini API (https://generativelanguage.googleapis.com/v1beta/models/)
   - What is sent: The analyzed URL and local technical diagnostic scores (no private database credentials, admin details, passwords, or personal user data are ever sent).
   - Purpose: Used optionally to fetch premium AI recommendations if configured by the administrator with their own API key.
   - Terms of Use: https://developers.google.com/terms
   - Privacy Policy: https://policies.google.com/privacy


