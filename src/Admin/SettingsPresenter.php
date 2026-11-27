<?php
declare(strict_types=1);

/**
 * BaloaStructureAuditorSEO\Admin\SettingsPresenter
 * Presenter class handling the HTML rendering for plugin settings fields and panels.
 */

namespace BaloaStructureAuditorSEO\Admin;

use BaloaStructureAuditorSEO\Core\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SettingsPresenter {

	/**
	 * Renders a standard text or password input field.
	 */
	private static function render_text_input( string $key, string $type = 'text', string $placeholder = '', string $desc = '' ): void {
		$options = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$val     = $options[ $key ] ?? '';
		?>
		<input
			type="<?php echo esc_attr( $type ); ?>"
			name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
			value="<?php echo esc_attr( $val ); ?>"
			class="regular-text"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
		/>
		<?php if ( ! empty( $desc ) ) : ?>
			<p class="description"><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders a checkbox input field.
	 */
	private static function render_checkbox( string $key, string $label, string $desc = '' ): void {
		$options = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$enabled = $options[ $key ] ?? false;
		?>
		<label>
			<input
				type="checkbox"
				name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]"
				value="1"
				<?php checked( $enabled, true ); ?>
			/>
			<?php echo esc_html( $label ); ?>
		</label>
		<?php if ( ! empty( $desc ) ) : ?>
			<p class="description"><?php echo esc_html( $desc ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders a select dropdown input field.
	 */
	private static function render_select( string $key, array $options_list, string $desc = '' ): void {
		$options  = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$selected = $options[ $key ] ?? '';
		?>
		<select name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]">
			<?php foreach ( $options_list as $val => $label ) : ?>
				<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $selected, $val ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( ! empty( $desc ) ) : ?>
			<p class="description"><?php echo wp_kses_post( $desc ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders the settings main wrapper dashboard page.
	 */
	public static function render_settings_page(): void {
		if ( ! Capabilities::user_can_manage_settings() ) {
			return;
		}

		$options = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$theme   = $options['ui_theme'] ?? 'dark';
		?>
		<div class="seoi-dashboard-root" data-theme="<?php echo esc_attr( $theme ); ?>">
			<!-- SIDEBAR -->
			<?php
			\BaloaStructureAuditorSEO\Core\ViewRenderer::render_echo( 'partials/sidebar', [
				'current_page' => 'settings',
				'is_spa'       => false,
			] );
			?>

			<!-- MAIN CONTENT -->
			<div class="main">
				<header class="topbar">
					<h2 style="font-family: var(--font-main); font-size: 20px; font-weight: 700; margin: 0; color: var(--text-primary);"><?php esc_html_e( 'Configuración General', 'baloa-structure-auditor-seo' ); ?></h2>
				</header>

				<div class="content">
					
					<!-- Pestañas de Navegación Modular -->
				<div class="baloa-settings-tabs">
					<?php
					$is_premium = \BaloaStructureAuditorSEO\Core\Plugin::get_instance()->get_license()->is_premium();
					?>
					<button type="button" class="baloa-tab-btn active" data-tab="api"><?php esc_html_e( '🔑 APIs y Claves', 'baloa-structure-auditor-seo' ); ?></button>
					<button type="button" class="baloa-tab-btn" data-tab="analysis"><?php esc_html_e( '🔧 Opciones de Análisis', 'baloa-structure-auditor-seo' ); ?></button>
					<button type="button" class="baloa-tab-btn" data-tab="ui"><?php esc_html_e( '🎨 Aspecto e Interfaz', 'baloa-structure-auditor-seo' ); ?></button>
				</div>

					<div class="baloa-settings-form-card">
						<form action="options.php" method="post" class="baloa-settings-form">
							<?php
							settings_fields( Settings::OPTION_GROUP );
							do_settings_sections( 'baloa-settings' );
							submit_button(
								__( 'Guardar configuración', 'baloa-structure-auditor-seo' ),
								'btn btn-primary',
								'submit',
								true,
								[
									'style' => 'background: linear-gradient(135deg, var(--accent-purple), var(--accent-purple-bright)); color: #fff; padding: 12px 28px; border: none; font-family: var(--font-main); font-weight: 600; cursor: pointer; border-radius: var(--radius-sm); transition: all 0.2s;',
								]
							);
							?>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public static function render_section_api( array $args ): void {
		echo '<p>' . esc_html__( 'Configura las claves de API para servicios externos.', 'baloa-structure-auditor-seo' ) . '</p>';
	}

	public static function render_section_analysis( array $args ): void {
		echo '<p>' . esc_html__( 'Ajusta las opciones de comportamiento del análisis.', 'baloa-structure-auditor-seo' ) . '</p>';
	}

	public static function render_section_ui( array $args ): void {
		echo '<p>' . esc_html__( 'Personaliza la visualización y apariencia de la interfaz de administración del plugin.', 'baloa-structure-auditor-seo' ) . '</p>';
	}

	public static function render_field_pagespeed_key( array $args ): void {
		self::render_text_input(
			'pagespeed_api_key',
			'text',
			'AIzaSy...',
			__( 'Opcional pero recomendada. Sin clave, Core Web Vitals usa la cuota gratuita compartida de Google, que suele agotarse. La clave es gratis: en Google Cloud Console crea un proyecto, activa «PageSpeed Insights API» y genera una clave en APIs y servicios > Credenciales.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_openai_key( array $args ): void {
		self::render_text_input(
			'openai_api_key',
			'password',
			'sk-proj-...',
			__( 'Necesario si deseas usar OpenAI para el diagnóstico semántico.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_gemini_key( array $args ): void {
		self::render_text_input(
			'gemini_api_key',
			'password',
			'AIzaSy...',
			__( 'Necesario si deseas usar Google Gemini para el diagnóstico semántico.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_claude_key( array $args ): void {
		self::render_text_input(
			'claude_api_key',
			'password',
			'sk-ant-...',
			__( 'Necesario si deseas usar Anthropic Claude para el diagnóstico semántico.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_ai_provider( array $args ): void {
		self::render_select(
			'ai_provider',
			[
				'default' => __( '🤖 BSA Expert Engine (Local)', 'baloa-structure-auditor-seo' ),
				'openai'  => __( '🔮 OpenAI', 'baloa-structure-auditor-seo' ),
				'gemini'  => __( '♊ Google Gemini', 'baloa-structure-auditor-seo' ),
				'claude'  => __( '🦉 Anthropic Claude', 'baloa-structure-auditor-seo' ),
			],
			__( 'Elige el motor de IA predeterminado para el análisis del grupo de expertos.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_enable_cwv( array $args ): void {
		self::render_checkbox(
			'enable_cwv',
			__( 'Habilitar análisis de Core Web Vitals', 'baloa-structure-auditor-seo' ),
			__( 'Deshabilita si no quieres usar PageSpeed API (ahorra tiempo de análisis).', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_timeout( array $args ): void {
		$options = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$timeout = $options['timeout'] ?? 20;
		?>
		<input
			type="number"
			name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[timeout]"
			value="<?php echo esc_attr( $timeout ); ?>"
			min="5"
			max="60"
			class="small-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Tiempo máximo de espera para solicitudes HTTP (5-60 segundos).', 'baloa-structure-auditor-seo' ); ?>
		</p>
		<?php
	}

	public static function render_field_enable_structural_fixes( array $args ): void {
		self::render_checkbox(
			'enable_structural_fixes',
			__( 'Habilitar auto-corrección estructural dinámica en el frontend.', 'baloa-structure-auditor-seo' ),
			__( 'Si se activa, el plugin reescribirá dinámicamente la salida HTML (Output Buffering) para solucionar problemas de falta de etiquetas semánticas (header, main, footer), múltiples H1 y viewport meta ausente.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_structural_fixes_strategy( array $args ): void {
		self::render_select(
			'structural_fixes_strategy',
			[
				'wrap'    => __( 'Envolver contenedor (Wrap)', 'baloa-structure-auditor-seo' ),
				'replace' => __( 'Reemplazar etiqueta (Replace)', 'baloa-structure-auditor-seo' ),
			],
			__( '<strong>Envolver:</strong> Envuelve el contenedor encontrado con la etiqueta semántica correspondiente (ej. &lt;header class="baloa-semantic-header"&gt;&lt;div id="masthead"&gt;...&lt;/div&gt;&lt;/header&gt;).<br><strong>Reemplazar:</strong> Reemplaza la etiqueta del contenedor encontrado (ej. convierte &lt;div id="masthead"&gt; en &lt;header id="masthead" class="baloa-semantic-header"&gt;).', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_structural_header_selectors( array $args ): void {
		self::render_text_input(
			'structural_header_selectors',
			'text',
			'masthead, site-header, header-wrap',
			__( 'Lista de selectores (IDs o clases de CSS sin prefijo # o .) separados por comas que identifican el encabezado de la página. Ej. masthead, site-header, header-wrap.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_structural_main_selectors( array $args ): void {
		self::render_text_input(
			'structural_main_selectors',
			'text',
			'content, primary, content-area',
			__( 'Lista de selectores (IDs o clases) separados por comas que identifican el contenido principal. Ej. content, primary, content-area.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_structural_footer_selectors( array $args ): void {
		self::render_text_input(
			'structural_footer_selectors',
			'text',
			'colophon, site-footer, footer-wrap',
			__( 'Lista de selectores (IDs o clases) separados por comas que identifican el pie de página. Ej. colophon, site-footer, footer-wrap.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_faq_page( array $args ): void {
		$options     = get_option( Settings::OPTION_NAME, Settings::get_defaults() );
		$faq_page_id = absint( $options['faq_page_id'] ?? 0 );

		$dropdown = wp_dropdown_pages( [
			'name'              => esc_attr( Settings::OPTION_NAME ) . '[faq_page_id]',
			'selected'          => esc_attr( $faq_page_id ),
			'show_option_none'  => esc_html__( '— Ninguna (deshabilitado) —', 'baloa-structure-auditor-seo' ),
			'option_none_value' => 0,
			'echo'              => 0,
		] );
		echo wp_kses(
			(string) $dropdown,
			[
				'select' => [ 'name' => true, 'id' => true, 'class' => true ],
				'option' => [ 'value' => true, 'selected' => true, 'class' => true ],
			]
		);
		?>
		<p class="description">
			<?php esc_html_e( 'Selecciona la página de Preguntas Frecuentes. El plugin extraerá las preguntas y respuestas del contenido y generará automáticamente un esquema JSON-LD FAQPage.', 'baloa-structure-auditor-seo' ); ?>
		</p>
		<?php
	}

	public static function render_field_ui_theme( array $args ): void {
		self::render_select(
			'ui_theme',
			[
				'dark'  => __( 'Modo Noche (Oscuro)', 'baloa-structure-auditor-seo' ),
				'light' => __( 'Modo Día (Claro)', 'baloa-structure-auditor-seo' ),
				'auto'  => __( 'Automático (Preferencia del Sistema)', 'baloa-structure-auditor-seo' ),
			],
			__( 'Define la apariencia visual de la interfaz de administración del plugin (Dashboard, Glosario y Ajustes).', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_enable_telemetry( array $args ): void {
		self::render_checkbox(
			'enable_telemetry',
			__( 'Habilitar telemetría RUM en el frontend para Core Web Vitals', 'baloa-structure-auditor-seo' ),
			__( 'Recolecta métricas de carga y estabilidad reales (LCP, FID, CLS, INP) de los usuarios que navegan por tu sitio para agregarlas en el panel de control.', 'baloa-structure-auditor-seo' )
		);
	}

	private static function render_standalone_checkbox( string $option_name, bool $checked, string $label, string $desc = '' ): void {
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>" value="1" <?php checked( $checked, true ); ?> />
			<?php echo esc_html( $label ); ?>
		</label>
		<?php if ( '' !== $desc ) : ?>
			<p class="description"><?php echo wp_kses_post( $desc ); ?></p>
		<?php endif; ?>
		<?php
	}

	public static function render_field_content_signals( array $args ): void {
		$enabled = \BaloaStructureAuditorSEO\Services\ContentSignalsService::is_enabled();
		$config  = \BaloaStructureAuditorSEO\Services\ContentSignalsService::get_config();
		self::render_standalone_checkbox(
			'baloa_content_signals_enabled',
			$enabled,
			__( 'Inyectar directiva Content-Signal en robots.txt virtual', 'baloa-structure-auditor-seo' ),
			__( 'Declara de forma explícita tus preferencias de uso para buscadores, respuestas IA (RAG/AEO) y entrenamiento de modelos (contentsignals.org).', 'baloa-structure-auditor-seo' )
		);
		self::render_content_signals_selects( $config );
	}

	private static function render_content_signals_selects( array $config ): void {
		$labels = [
			'search'   => __( 'search (indexación en buscadores)', 'baloa-structure-auditor-seo' ),
			'ai-input' => __( 'ai-input (respuestas IA / RAG / AEO)', 'baloa-structure-auditor-seo' ),
			'ai-train' => __( 'ai-train (entrenamiento de modelos)', 'baloa-structure-auditor-seo' ),
		];
		echo '<div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:10px;">';
		foreach ( $labels as $key => $label ) {
			$val = (string) ( $config[ $key ] ?? '' );
			echo '<label style="display:flex;flex-direction:column;gap:4px;font-size:12px;">';
			echo '<span>' . esc_html( $label ) . '</span>';
			echo '<select name="baloa_content_signals_config[' . esc_attr( $key ) . ']">';
			echo '<option value="yes"' . selected( $val, 'yes', false ) . '>' . esc_html__( 'Permitir (yes)', 'baloa-structure-auditor-seo' ) . '</option>';
			echo '<option value="no"' . selected( $val, 'no', false ) . '>' . esc_html__( 'Rechazar (no)', 'baloa-structure-auditor-seo' ) . '</option>';
			echo '<option value=""' . selected( $val, '', false ) . '>' . esc_html__( 'Omitir (sin preferencia)', 'baloa-structure-auditor-seo' ) . '</option>';
			echo '</select></label>';
		}
		echo '</div>';
	}

	public static function render_field_agent_link_headers( array $args ): void {
		self::render_standalone_checkbox(
			'baloa_agent_link_headers_enabled',
			\BaloaStructureAuditorSEO\Services\AgentHeadersService::is_enabled(),
			__( 'Enviar cabeceras HTTP Link (rel="service-doc", rel="sitemap") para agentes IA', 'baloa-structure-auditor-seo' ),
			__( 'Anuncia automáticamente /llms.txt, tu sitemap XML activo y /.well-known/api-catalog (si está habilitado) en la cabecera HTTP Link.', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_markdown_negotiation( array $args ): void {
		self::render_standalone_checkbox(
			'baloa_enable_markdown_negotiation',
			\BaloaStructureAuditorSEO\Services\MarkdownNegotiationService::is_enabled(),
			__( 'Servir versión Markdown limpia cuando un agente envía Accept: text/markdown', 'baloa-structure-auditor-seo' ),
			__( 'Reduce el consumo de tokens al devolver contenido semántico con frontmatter YAML y cabecera x-markdown-tokens (compatible con Markdown for Agents de Cloudflare).', 'baloa-structure-auditor-seo' )
		);
	}

	public static function render_field_agent_well_known( array $args ): void {
		$api_desc = sprintf(
			/* translators: %s: api-catalog URL */
			__( 'Publica un catálogo JSON Linkset en <a href="%s" target="_blank">/.well-known/api-catalog</a> apuntando a tu REST API (<code>/wp-json/</code>) y a <code>/llms.txt</code>.', 'baloa-structure-auditor-seo' ),
			esc_url( home_url( '/.well-known/api-catalog' ) )
		);
		$search_desc = sprintf(
			/* translators: %s: search endpoint URL */
			__( 'Habilita búsquedas públicas en Markdown vía <code>GET</code>/<code>QUERY</code> en <a href="%s" target="_blank">/.well-known/search</a> sobre entradas y páginas publicadas.', 'baloa-structure-auditor-seo' ),
			esc_url( home_url( '/.well-known/search' ) )
		);
		echo '<div style="display:flex;flex-direction:column;gap:10px;"><div>';
		self::render_standalone_checkbox( 'baloa_agent_api_catalog_enabled', \BaloaStructureAuditorSEO\Services\AgentDiscoveryService::is_api_catalog_enabled(), __( 'Servir /.well-known/api-catalog (RFC 9727)', 'baloa-structure-auditor-seo' ), $api_desc );
		echo '</div><div>';
		self::render_standalone_checkbox( 'baloa_agent_search_enabled', \BaloaStructureAuditorSEO\Services\AgentDiscoveryService::is_agent_search_enabled(), __( 'Servir /.well-known/search en Markdown (Search for Agents)', 'baloa-structure-auditor-seo' ), $search_desc );
		echo '</div></div>';
	}

	public static function render_field_ai_crawler_control( array $args ): void {
		if ( ! class_exists( '\BaloaStructureAuditorSEO\Pro\Services\AIControlService' ) ) {
			return;
		}

		$agents = \BaloaStructureAuditorSEO\Pro\Services\AIControlService::get_configured_agents();
		?>
		<table class="wp-list-table widefat fixed striped" style="max-width: 600px; border-radius: 6px; border: 1px solid var(--border); overflow: hidden; margin-top: 8px;">
			<thead>
				<tr>
					<th style="padding: 10px; font-weight: 600; color: var(--text-primary);"><?php esc_html_e( 'Agente de IA', 'baloa-structure-auditor-seo' ); ?></th>
					<th style="padding: 10px; font-weight: 600; color: var(--text-primary);"><?php esc_html_e( 'Directiva (Acceso)', 'baloa-structure-auditor-seo' ); ?></th>
					<th style="padding: 10px; font-weight: 600; color: var(--text-primary);"><?php esc_html_e( 'Descripción', 'baloa-structure-auditor-seo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $agents as $agent ) :
					$name = $agent->get_name();
					$dir  = $agent->get_directive();
					?>
					<tr>
						<td style="padding: 10px; font-family: monospace; font-weight: bold; color: var(--text-primary);"><?php echo esc_html( $name ); ?></td>
						<td style="padding: 10px;">
							<select name="baloa_structure_auditor_seo_ai_crawler_options[<?php echo esc_attr( $name ); ?>][directive]">
								<option value="Disallow" <?php selected( $dir, 'Disallow' ); ?>><?php esc_html_e( 'Bloquear (Disallow)', 'baloa-structure-auditor-seo' ); ?></option>
								<option value="Allow" <?php selected( $dir, 'Allow' ); ?>><?php esc_html_e( 'Permitir (Allow)', 'baloa-structure-auditor-seo' ); ?></option>
							</select>
						</td>
						<td style="padding: 10px; font-size: 12px; color: var(--text-secondary);"><?php echo esc_html( $agent->get_description() ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description" style="margin-top: 8px;">
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: 1: llms.txt link, 2: llms-full.txt link */
					__( 'Ajusta las políticas para cada bot de inteligencia artificial en tu archivo <code>robots.txt</code>. También puedes ver los archivos dinámicos generados: %1$s y %2$s.', 'baloa-structure-auditor-seo' ),
					'<a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank">/llms.txt</a>',
					'<a href="' . esc_url( home_url( '/llms-full.txt' ) ) . '" target="_blank">/llms-full.txt</a>'
				)
			);
			?>
		</p>
		<?php
	}
}