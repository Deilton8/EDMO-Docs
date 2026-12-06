<?php /** Lista rótulo/valor. Parâmetros: rows = list<array{0:string,1:string}> (linhas com valor vazio são omitidas) */ ?>
<dl class="kv">
<?php foreach ($rows as [$label, $value]): if ($value === '' || $value === null) { continue; } ?>
  <div class="kv__row"><dt><?= $this->e($label) ?></dt><dd><?= $this->e($value) ?></dd></div>
<?php endforeach; ?>
</dl>
