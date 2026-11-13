<?php
declare(strict_types=1);

/**
 * Partial: asistente de conexión de Search Console (cuenta de servicio).
 * Se incluye desde templates/search-console-page.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<section class="bgsc-card bgsc-wizard" x-show="loaded && showWizard" style="display:none;">
    <div class="bgsc-card-head">
        <div>
            <h3><?php esc_html_e( 'Conectar Search Console', 'baloa-structure-auditor-seo' ); ?></h3>
            <p class="bgsc-desc"><?php esc_html_e( 'La conexión usa una cuenta de servicio de tu propio proyecto de Google Cloud. La clave se guarda cifrada en tu base de datos y las peticiones van directamente de este WordPress a Google. Solo si usas el resumen con IA se envían datos del panel a tu proveedor de IA.', 'baloa-structure-auditor-seo' ); ?></p>
        </div>
        <button type="button" class="btn btn-secondary bgsc-btn-sm" x-show="state.connected && state.property" @click="closeWizard()"><?php esc_html_e( 'Volver al panel', 'baloa-structure-auditor-seo' ); ?></button>
    </div>

    <ol class="bgsc-steps">
        <li :class="{ open: step === 1 }">
            <button type="button" class="bgsc-step-head" @click="step = 1"><span class="bgsc-step-num">1</span><?php esc_html_e( 'Crear un proyecto en Google Cloud', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 1">
                <p><?php esc_html_e( 'Entra en Google Cloud con tu cuenta de Google y crea un proyecto (por ejemplo "Search Console WordPress"). Si ya tienes uno, puedes usarlo. No hace falta activar la facturación para esta API.', 'baloa-structure-auditor-seo' ); ?></p>
                <p><a class="btn btn-secondary bgsc-btn-sm" href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir "Nuevo proyecto" en Google Cloud', 'baloa-structure-auditor-seo' ); ?></a></p>
                <button type="button" class="btn btn-primary bgsc-btn-sm" @click="step = 2"><?php esc_html_e( 'Siguiente', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </li>
        <li :class="{ open: step === 2 }">
            <button type="button" class="bgsc-step-head" @click="step = 2"><span class="bgsc-step-num">2</span><?php esc_html_e( 'Activar la API de Search Console', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 2">
                <p><?php esc_html_e( 'En la barra superior de Google Cloud, comprueba que está elegido el proyecto del paso 1. Después abre la página de la API y pulsa «Habilitar». Puede tardar unos minutos en estar disponible.', 'baloa-structure-auditor-seo' ); ?></p>
                <p><a class="btn btn-secondary bgsc-btn-sm" href="https://console.cloud.google.com/apis/library/searchconsole.googleapis.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir la API de Search Console', 'baloa-structure-auditor-seo' ); ?></a></p>
                <button type="button" class="btn btn-primary bgsc-btn-sm" @click="step = 3"><?php esc_html_e( 'Siguiente', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </li>
        <li :class="{ open: step === 3 }">
            <button type="button" class="bgsc-step-head" @click="step = 3"><span class="bgsc-step-num">3</span><?php esc_html_e( 'Crear una cuenta de servicio y su clave JSON', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 3">
                <ol class="bgsc-substeps">
                    <li><?php esc_html_e( 'En Google Cloud, ve a IAM y administración → Cuentas de servicio y pulsa «Crear cuenta de servicio».', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( 'Ponle un nombre y continúa. Los pasos opcionales de permisos y acceso se dejan vacíos: pulsa «Listo».', 'baloa-structure-auditor-seo' ); ?></li>
                    <li><?php esc_html_e( 'Abre la cuenta creada → pestaña «Claves» → «Agregar clave» → «Crear clave nueva» → tipo JSON → «Crear». Se descargará un archivo .json: lo subirás en el paso 4.', 'baloa-structure-auditor-seo' ); ?></li>
                </ol>
                <p class="bgsc-desc"><?php esc_html_e( 'Algunas organizaciones de Google Workspace bloquean la creación de claves de cuentas de servicio con las políticas iam.disableServiceAccountKeyCreation o iam.managed.disableServiceAccountKeyCreation (esta última viene activada por defecto en las organizaciones creadas recientemente). Si Google muestra ese aviso, pide a quien administra tu organización que lo permita en este proyecto, o crea el proyecto con una cuenta de Google que no dependa de esa organización.', 'baloa-structure-auditor-seo' ); ?></p>
                <p><a class="btn btn-secondary bgsc-btn-sm" href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir «Cuentas de servicio»', 'baloa-structure-auditor-seo' ); ?></a></p>
                <button type="button" class="btn btn-primary bgsc-btn-sm" @click="step = 4"><?php esc_html_e( 'Siguiente', 'baloa-structure-auditor-seo' ); ?></button>
            </div>
        </li>
        <li :class="{ open: step === 4 }">
            <button type="button" class="bgsc-step-head" @click="step = 4"><span class="bgsc-step-num">4</span><?php esc_html_e( 'Subir el archivo JSON', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 4">
                <p class="bgsc-notice bgsc-notice-error" x-show="!state.crypto_ok" style="display:none;"><?php esc_html_e( 'No se puede subir la clave: falta OpenSSL en el servidor (ver el aviso de arriba).', 'baloa-structure-auditor-seo' ); ?></p>
                <div x-show="state.crypto_ok">
                    <p x-show="state.connected"><?php esc_html_e( 'Ya hay una clave guardada. Si subes otra, sustituye a la actual.', 'baloa-structure-auditor-seo' ); ?></p>
                    <p><label class="bgsc-label" for="bgsc-json-file"><?php esc_html_e( 'Archivo .json', 'baloa-structure-auditor-seo' ); ?></label>
                        <input type="file" id="bgsc-json-file" class="url-input" accept="application/json,.json" @change="readFile($event)"></p>
                    <p><label class="bgsc-label" for="bgsc-json-text"><?php esc_html_e( 'O pega aquí el contenido del archivo', 'baloa-structure-auditor-seo' ); ?></label>
                        <textarea id="bgsc-json-text" class="bgsc-textarea" rows="6" x-model="jsonText" spellcheck="false" autocomplete="off" placeholder='{"type": "service_account", ...}'></textarea></p>
                    <p class="bgsc-desc"><?php esc_html_e( 'La clave privada no se vuelve a mostrar. Para cambiarla, sube otro JSON aquí: sustituye a la actual.', 'baloa-structure-auditor-seo' ); ?></p>
                    <div class="bgsc-notice bgsc-notice-error" x-show="saveError" x-text="saveError" style="display:none;"></div>
                    <button type="button" class="btn btn-primary bgsc-btn-sm" @click="saveCredentials()" :disabled="busy.save || !jsonText.trim()">
                        <span x-show="!busy.save"><?php esc_html_e( 'Guardar y continuar', 'baloa-structure-auditor-seo' ); ?></span>
                        <span x-show="busy.save"><?php esc_html_e( 'Guardando…', 'baloa-structure-auditor-seo' ); ?></span>
                    </button>
                </div>
            </div>
        </li>
        <li :class="{ open: step === 5 }">
            <button type="button" class="bgsc-step-head" @click="step = 5"><span class="bgsc-step-num">5</span><?php esc_html_e( 'Dar acceso a la cuenta de servicio en Search Console', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 5">
                <div class="bgsc-notice bgsc-notice-warn" x-show="pendingAccess" style="display:none;">
                    <p><?php esc_html_e( 'La clave se guardó, pero la cuenta de servicio todavía no ve tu propiedad. Haz este paso y luego pulsa Siguiente.', 'baloa-structure-auditor-seo' ); ?></p>
                    <p x-text="pendingAccess"></p>
                </div>
                <p x-show="!state.account"><?php esc_html_e( 'Primero sube el JSON (paso 4) para ver aquí el email de la cuenta de servicio.', 'baloa-structure-auditor-seo' ); ?></p>
                <div x-show="state.account">
                    <p><?php esc_html_e( 'Copia este email:', 'baloa-structure-auditor-seo' ); ?></p>
                    <div class="bgsc-copy">
                        <code x-text="state.account ? state.account.client_email : ''"></code>
                        <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="copyEmail()" x-text="copied ? strings.copied : '<?php echo esc_js( __( 'Copiar', 'baloa-structure-auditor-seo' ) ); ?>'"></button>
                    </div>
                    <ol class="bgsc-substeps">
                        <li><?php esc_html_e( 'En Search Console, abre la propiedad de este sitio.', 'baloa-structure-auditor-seo' ); ?></li>
                        <li><?php esc_html_e( 'Ve a Ajustes → Usuarios y permisos → Añadir usuario.', 'baloa-structure-auditor-seo' ); ?></li>
                        <li><?php esc_html_e( 'Pega el email y elige el permiso:', 'baloa-structure-auditor-seo' ); ?>
                            <ul>
                                <li><strong><?php esc_html_e( 'Restringido', 'baloa-structure-auditor-seo' ); ?></strong>: <?php esc_html_e( 'solo lectura. Suficiente para rendimiento, sitemaps e inspección de URL.', 'baloa-structure-auditor-seo' ); ?></li>
                                <li><strong><?php esc_html_e( 'Completo', 'baloa-structure-auditor-seo' ); ?></strong>: <?php esc_html_e( 'además permite enviar sitemaps desde este panel.', 'baloa-structure-auditor-seo' ); ?></li>
                            </ul>
                        </li>
                    </ol>
                    <p><a class="btn btn-secondary bgsc-btn-sm" href="https://search.google.com/search-console/users" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Abrir «Usuarios y permisos» en Search Console', 'baloa-structure-auditor-seo' ); ?></a></p>
                    <button type="button" class="btn btn-primary bgsc-btn-sm" @click="step = 6; testConnection()"><?php esc_html_e( 'Siguiente', 'baloa-structure-auditor-seo' ); ?></button>
                </div>
            </div>
        </li>
        <li :class="{ open: step === 6 }">
            <button type="button" class="bgsc-step-head" @click="step = 6"><span class="bgsc-step-num">6</span><?php esc_html_e( 'Probar la conexión y elegir la propiedad', 'baloa-structure-auditor-seo' ); ?></button>
            <div class="bgsc-step-body" x-show="step === 6">
                <p><?php esc_html_e( 'Se comprueba cada paso en orden. Si alguno falla, el mensaje indica qué corregir.', 'baloa-structure-auditor-seo' ); ?></p>
                <button type="button" class="btn btn-primary bgsc-btn-sm" @click="testConnection()" :disabled="busy.test || !state.connected || !state.crypto_ok">
                    <span x-show="!busy.test"><?php esc_html_e( 'Probar conexión', 'baloa-structure-auditor-seo' ); ?></span>
                    <span x-show="busy.test"><?php esc_html_e( 'Probando…', 'baloa-structure-auditor-seo' ); ?></span>
                </button>
                <p class="bgsc-desc" x-show="!state.connected" style="display:none;"><?php esc_html_e( 'Sube primero el JSON en el paso 4.', 'baloa-structure-auditor-seo' ); ?></p>
                <ul class="bgsc-test" x-show="test && test.steps" style="display:none;">
                    <template x-for="item in (test ? test.steps : [])" :key="item.id">
                        <li :class="item.ok ? 'ok' : 'fail'">
                            <strong x-text="(item.ok ? '✓ ' : '✗ ') + (item.label || strings.test_failed)"></strong>
                            <span x-text="item.message"></span>
                        </li>
                    </template>
                </ul>

                <div class="bgsc-property-pick" x-show="sites.length" style="display:none;">
                    <label class="bgsc-label" for="bgsc-property"><?php esc_html_e( 'Propiedad que usa este sitio', 'baloa-structure-auditor-seo' ); ?></label>
                    <p class="bgsc-desc"><?php esc_html_e( 'Se elige sola si coincide con la dirección de este WordPress. Puedes elegir otra, por ejemplo para probar desde un sitio local con los datos de la web publicada.', 'baloa-structure-auditor-seo' ); ?></p>
                    <div class="bgsc-inline">
                        <select id="bgsc-property" class="url-input" x-model="selectedSite">
                            <template x-for="site in sites" :key="site.site_url">
                                <option :value="site.site_url" x-text="site.site_url + ' (' + permissionLabel(site.permission) + ')'"></option>
                            </template>
                        </select>
                        <button type="button" class="btn btn-secondary bgsc-btn-sm" @click="saveProperty()" :disabled="busy.property || !selectedSite"><?php esc_html_e( 'Usar esta propiedad', 'baloa-structure-auditor-seo' ); ?></button>
                    </div>
                </div>

                <p x-show="test && test.ok && state.property" style="display:none;">
                    <button type="button" class="btn btn-primary bgsc-btn-sm" @click="closeWizard()"><?php esc_html_e( 'Ir al panel', 'baloa-structure-auditor-seo' ); ?></button>
                </p>
            </div>
        </li>
    </ol>

    <p class="bgsc-desc" x-show="!state.connected">
        <?php esc_html_e( 'El registro de 404, las redirecciones e IndexNow funcionan sin conectar Search Console.', 'baloa-structure-auditor-seo' ); ?>
        <button type="button" class="bgsc-link" @click="showWizard = false; setTab('broken')"><?php esc_html_e( 'Ver URLs rotas y redirecciones', 'baloa-structure-auditor-seo' ); ?></button>
    </p>
</section>
