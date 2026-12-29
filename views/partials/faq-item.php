<?php /** @var array $faq @var bool $open */ ?>
<details data-topic="<?= e($faq['topic']) ?>"<?= !empty($open) ? ' open' : '' ?>>
  <summary><?= e($faq['question']) ?><?= icon('plus') ?></summary>
  <div class="faq-body"><?= paragraphs(app(App\Services\ContentTokens::class)->fill($faq['answer'])) ?></div>
</details>
