<?php
/**
 * Informe de Auditoría: una sola página con dos pestañas (Ejecutiva y Técnica).
 *
 * Variables esperadas ($d, preparadas por PDFReport::render_audit_report()).
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) exit;

$bsa_hex = static function ( int $score ): string {
    return $score >= 85 ? '#16a34a' : ( $score >= 70 ? '#65a30d' : ( $score >= 50 ? '#d97706' : '#dc2626' ) );
};
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( \BaloaStructureAuditorSEO\Pro\Services\PDFReport::report_lang() ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( sprintf( /* translators: %s: dominio */ __( 'Audit Report - %s', 'baloa-structure-auditor-seo' ), $d['domain'] ) ); ?></title>
<style>
:root{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f8fafc;--card:#fff;--brand:#4f46e5;--ok:#16a34a;--warn:#d97706;--bad:#dc2626}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--bg);line-height:1.55}
.wrap{max-width:960px;margin:0 auto;padding:24px 16px 64px}
.head{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;margin-bottom:16px}
.head h1{margin:0;font-size:22px}.head small{color:var(--muted)}
.score-big{font-size:44px;font-weight:800;line-height:1}
.bar-actions{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}
.btn{border:1px solid var(--line);background:var(--card);padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;color:var(--ink)}
.btn.primary{background:var(--brand);border-color:var(--brand);color:#fff}
.tabs{display:flex;gap:4px;border-bottom:2px solid var(--line);margin-bottom:20px}
.tab-btn{border:0;background:none;padding:10px 18px;font-size:15px;font-weight:700;color:var(--muted);cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px}
.tab-btn.active{color:var(--brand);border-bottom-color:var(--brand)}
.panel{display:none}
body[data-tab="executive"] #tab-executive,body[data-tab="technical"] #tab-technical{display:block}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px 18px;margin-bottom:14px;page-break-inside:avoid;break-inside:avoid}
.card h3{margin:0 0 6px;font-size:16px}
h2{font-size:19px;margin:28px 0 12px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.muted{color:var(--muted);font-size:13px}
.pill{display:inline-block;padding:2px 10px;border-radius:99px;font-size:11px;font-weight:700;background:#eef2ff;color:var(--brand)}
.pill.critical{background:#fee2e2;color:var(--bad)}.pill.warning{background:#fef3c7;color:#92400e}.pill.ok{background:#dcfce7;color:#166534}
.scale{display:flex;height:14px;border-radius:7px;overflow:hidden;margin:10px 0 4px}
.scale span{flex:1}
.progress{height:12px;background:var(--line);border-radius:6px;overflow:hidden}.progress>i{display:block;height:100%;background:var(--ok)}
.task{display:flex;gap:10px;align-items:flex-start}
.task .glyph{font-size:18px;line-height:1.3}
.task-row[hidden]{display:none}
.filters{display:flex;gap:6px;margin:8px 0}
.filters .btn.on{background:var(--ink);color:#fff;border-color:var(--ink)}
pre{background:#0f172a;color:#e2e8f0;padding:12px;border-radius:8px;overflow:auto;font-size:12px;white-space:pre-wrap;word-break:break-word;margin:6px 0}
code{background:#eef2ff;padding:1px 6px;border-radius:4px;font-size:12px}
table{border-collapse:collapse;width:100%;font-size:13px}th,td{border:1px solid var(--line);padding:6px 8px;text-align:left}
details>summary{cursor:pointer;font-weight:600}
ol{padding-left:20px;margin:6px 0}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.notice.warn{background:#fffbeb;border-color:#fcd34d;color:#78350f}
.card.is-critical{border-left:4px solid var(--bad)}
.card.is-empty{background:var(--bg);border-style:dashed;color:var(--muted)}
.card.table-card{overflow-x:auto;page-break-inside:auto;break-inside:auto}
.priority-table{table-layout:fixed}
.priority-table td,.priority-table th{vertical-align:top;overflow-wrap:normal;word-break:normal;hyphens:none}
.priority-table td:first-child{overflow-wrap:anywhere}
.priority-table code{white-space:normal;overflow-wrap:anywhere}
@media(max-width:640px){.row2{grid-template-columns:1fr}.score-big{font-size:34px}}
@media print{
  body{background:#fff}.no-print,.tabs,.bar-actions,.filters,.bsa-manual{display:none!important}
  .wrap{max-width:none;padding:0}
  .panel{display:none}
  body[data-tab="executive"] #tab-executive,body[data-tab="technical"] #tab-technical{display:block}
  body.print-executive #tab-executive{display:block!important}body.print-executive #tab-technical{display:none!important}
  body.print-technical #tab-technical{display:block!important}body.print-technical #tab-executive{display:none!important}
  body.print-all #tab-executive,body.print-all #tab-technical{display:block!important}
  body.print-all #tab-technical{page-break-before:always}
  .card{box-shadow:none}
  h2,h3{break-after:avoid;page-break-after:avoid}
  pre,table{break-inside:avoid;page-break-inside:avoid}
  .priority-table{break-inside:auto;page-break-inside:auto}
  .priority-table thead{display:table-header-group}
  .priority-table tr{break-inside:avoid;page-break-inside:avoid}
  .card.table-card{overflow:visible}
  a{color:inherit;text-decoration:none}
}
</style>
</head>
<body data-tab="<?php echo esc_attr( $d['tab'] ); ?>" data-print="<?php echo $d['print'] ? '1' : '0'; ?>" data-task-key="<?php echo esc_attr( $d['task_key'] ); ?>">
<div class="wrap">
  <div class="head">
    <div>
      <h1><?php esc_html_e( 'Audit Report', 'baloa-structure-auditor-seo' ); ?></h1>
      <small><?php echo esc_html( $d['domain'] ); ?> · <a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['url'] ); ?></a> · <?php echo esc_html( $d['date'] ); ?></small>
    </div>
    <div style="text-align:right">
      <?php if ( $d['has_data'] ) : ?>
      <div class="score-big" style="color:<?php echo esc_attr( $bsa_hex( $d['global'] ) ); ?>"><?php echo esc_html( (string) $d['global'] ); ?><small style="font-size:16px;color:var(--muted)">/100</small></div>
      <div class="muted"><?php echo esc_html( $d['global_label'] ); ?></div>
      <?php else : ?>
      <div class="score-big" style="color:var(--muted)">—<small style="font-size:16px">/100</small></div>
      <div class="muted"><?php esc_html_e( 'No analysis data', 'baloa-structure-auditor-seo' ); ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="bar-actions no-print">
    <button type="button" class="btn" data-print-mode="executive"><?php esc_html_e( 'Executive PDF', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn" data-print-mode="technical"><?php esc_html_e( 'Technical PDF', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="btn primary" data-print-mode="all"><?php esc_html_e( 'Full PDF', 'baloa-structure-auditor-seo' ); ?></button>
  </div>

  <div class="tabs" role="tablist">
    <button type="button" class="tab-btn<?php echo 'executive' === $d['tab'] ? ' active' : ''; ?>" role="tab" data-tab-target="executive"><?php esc_html_e( 'Executive', 'baloa-structure-auditor-seo' ); ?></button>
    <button type="button" class="tab-btn<?php echo 'technical' === $d['tab'] ? ' active' : ''; ?>" role="tab" data-tab-target="technical"><?php esc_html_e( 'Technical', 'baloa-structure-auditor-seo' ); ?></button>
  </div>

  <section id="tab-executive" class="panel" role="tabpanel">
    <?php include __DIR__ . '/_executive.php'; ?>
  </section>
  <section id="tab-technical" class="panel" role="tabpanel">
    <?php include __DIR__ . '/_technical.php'; ?>
  </section>
</div>

<script>
(function () {
  var body = document.body;
  var key = body.getAttribute('data-task-key') || 'bsa_tasks';
  var marks = {};
  try { marks = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { marks = {}; }

  function save() { try { localStorage.setItem(key, JSON.stringify(marks)); } catch (e) {} }

  function setTab(tab) {
    body.setAttribute('data-tab', tab);
    document.querySelectorAll('.tab-btn').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-tab-target') === tab);
    });
  }
  document.querySelectorAll('.tab-btn').forEach(function (b) {
    b.addEventListener('click', function () { setTab(b.getAttribute('data-tab-target')); });
  });

  document.querySelectorAll('[data-print-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      var cls = 'print-' + b.getAttribute('data-print-mode');
      body.classList.add(cls);
      window.addEventListener('afterprint', function done() {
        body.classList.remove(cls);
        window.removeEventListener('afterprint', done);
      });
      window.print();
    });
  });

  function refreshMarks() {
    var n = 0;
    document.querySelectorAll('.bsa-manual').forEach(function (cb) {
      var id = cb.getAttribute('data-task');
      cb.checked = !!marks[id];
    });
    Object.keys(marks).forEach(function (id) { if (marks[id]) n++; });
    document.querySelectorAll('.bsa-marked-count').forEach(function (el) { el.textContent = String(n); });
    document.querySelectorAll('.task-row[data-task]').forEach(function (row) {
      row.classList.toggle('is-marked', !!marks[row.getAttribute('data-task')]);
    });
  }
  document.querySelectorAll('.bsa-manual').forEach(function (cb) {
    cb.addEventListener('change', function () {
      marks[cb.getAttribute('data-task')] = cb.checked;
      save();
      refreshMarks();
    });
  });
  refreshMarks();

  document.querySelectorAll('.filters').forEach(function (group) {
    group.querySelectorAll('[data-filter]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var f = btn.getAttribute('data-filter');
        var scope = group.parentNode;
        group.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('on', x === btn); });
        scope.querySelectorAll('.task-row').forEach(function (row) {
          row.hidden = !(f === 'all' || row.getAttribute('data-status') === f);
        });
      });
    });
  });

  if (body.getAttribute('data-print') === '1') {
    window.addEventListener('load', function () {
      body.classList.add('print-all');
      setTimeout(function () { window.print(); }, 300);
    });
  }
})();
</script>
</body>
</html>
