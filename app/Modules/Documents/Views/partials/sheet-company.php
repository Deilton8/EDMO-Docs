<?php /** Cabeçalho da empresa nas folhas impressas. Parâmetros: company */ ?>
<div class="sheet__company">
  <img class="sheet__logo" src="<?= $this->route('media.logo') ?>" alt="<?= $this->e($company['company_name']) ?>">
  <div class="sheet__company-info">
    <strong><?= $this->e($company['company_name']) ?></strong>
<?php if ($company['company_address'] !== ''): ?><span><?= $this->e($company['company_address']) ?></span><?php endif; ?>
<?php if ($company['company_phone'] !== ''): ?><span>Tel: <?= $this->e($company['company_phone']) ?></span><?php endif; ?>
<?php if ($company['company_email'] !== '' || $company['company_website'] !== ''): ?>
    <span><?= $this->e(trim($company['company_email'] . ($company['company_email'] !== '' && $company['company_website'] !== '' ? ' · ' : '') . $company['company_website'])) ?></span>
<?php endif; ?>
<?php if ($company['company_nuit'] !== '' || $company['company_alvara'] !== ''): ?>
    <span><?= $company['company_nuit'] !== '' ? 'NUIT: ' . $this->e($company['company_nuit']) : '' ?><?= ($company['company_nuit'] !== '' && $company['company_alvara'] !== '') ? ' · ' : '' ?><?= $company['company_alvara'] !== '' ? 'Alvará Nº ' . $this->e($company['company_alvara']) : '' ?></span>
<?php endif; ?>
  </div>
</div>
