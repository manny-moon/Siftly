<?php /** Import from files. @var float $maxMb */ ?>
<div class="page-head">
  <div>
    <h1>Import mail</h1>
    <p>Duplicates are skipped. Rules and the deal finder run on new mail.</p>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('inbox')) ?>"><?= icon('arrow-left') ?> Inbox</a></div>
</div>

<div class="dash-grid">
  <section class="panel span-6" aria-labelledby="csv-title">
    <div class="panel-title"><h2 id="csv-title">CSV file</h2></div>
    <p class="muted">Required columns: <code>from_email</code>, <code>subject</code>. Optional: <code>from_name</code>, <code>body</code>, <code>date</code>, <code>has_attachment</code>. Max 500 rows.</p>
    <p><a href="<?= e(base_path() . '/assets/samples/sample-inbox.csv') ?>" download>Download a sample CSV</a></p>
    <form class="form" method="post" action="<?= e(url('import', ['action' => 'csv'])) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="field">
        <label for="csv-file">CSV file (max <?= e($maxMb) ?> MB)</label>
        <input class="input" id="csv-file" name="file" type="file" accept=".csv,text/csv" required>
      </div>
      <button class="btn btn--primary" type="submit"><?= icon('upload') ?> Import CSV</button>
    </form>
  </section>

  <section class="panel span-6" aria-labelledby="eml-title">
    <div class="panel-title"><h2 id="eml-title">One .eml message</h2></div>
    <p><a href="<?= e(base_path() . '/assets/samples/sample-deal.eml') ?>" download>Download a sample .eml</a></p>
    <form class="form" method="post" action="<?= e(url('import', ['action' => 'eml'])) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="field">
        <label for="eml-file">.eml file (max <?= e($maxMb) ?> MB)</label>
        <input class="input" id="eml-file" name="file" type="file" accept=".eml,message/rfc822" required>
      </div>
      <button class="btn btn--primary" type="submit"><?= icon('upload') ?> Import .eml</button>
    </form>
  </section>
</div>
