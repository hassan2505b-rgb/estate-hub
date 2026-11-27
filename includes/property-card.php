<?php
/**
 * Property card partial.
 * Expects: $property (array)
 */
$cover = img(property_cover((int) $property['id']));
$saved = is_saved((int) $property['id']);
?>
<article class="property-card" data-reveal>
  <div class="property-card__media">
    <a href="<?= property_url($property) ?>" aria-label="View <?= e($property['title']) ?>">
      <img src="<?= e($cover) ?>" alt="<?= e($property['title']) ?>, <?= e($property['city']) ?>" loading="lazy"
           onerror="this.src='<?= e(url('assets/img/placeholder.svg')) ?>'">
    </a>
    <div class="property-card__badges">
      <span class="badge <?= $property['purpose'] === 'rent' ? 'badge--gold' : '' ?>"><?= purpose_label($property['purpose']) ?></span>
      <?php if ($property['status'] !== 'available'): ?>
        <span class="badge badge--muted"><?= status_label($property['status']) ?></span>
      <?php elseif ((int) $property['featured'] === 1): ?>
        <span class="badge badge--light">Featured</span>
      <?php endif; ?>
    </div>
    <div class="property-card__fav">
      <form action="<?= url('save-property.php') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="property_id" value="<?= (int) $property['id'] ?>">
        <input type="hidden" name="action" value="<?= $saved ? 'remove' : 'save' ?>">
        <button class="fav-btn <?= $saved ? 'is-saved' : '' ?>" type="submit"
                aria-label="<?= $saved ? 'Remove from saved' : 'Save property' ?>"
                title="<?= $saved ? 'Saved' : 'Save property' ?>">
          <?= icon('heart') ?>
        </button>
      </form>
    </div>
  </div>

  <div class="property-card__body">
    <div class="property-card__top">
      <span class="property-card__city"><?= icon('pin') ?> <?= e($property['city']) ?></span>
      <span class="property-card__price"><?= money($property['price']) ?><?php if ($property['purpose'] === 'rent'): ?><small>/mo</small><?php endif; ?></span>
    </div>
    <h3 class="property-card__title"><a href="<?= property_url($property) ?>"><?= e($property['title']) ?></a></h3>
    <p class="property-card__addr"><?= e($property['location']) ?><?= $property['address'] ? ' · ' . e(excerpt($property['address'], 46)) : '' ?></p>
    <div class="property-card__specs">
      <?php if ((int) $property['bedrooms'] > 0): ?>
        <span class="spec"><?= icon('bed') ?> <?= (int) $property['bedrooms'] ?> Beds</span>
      <?php endif; ?>
      <?php if ((int) $property['bathrooms'] > 0): ?>
        <span class="spec"><?= icon('bath') ?> <?= (int) $property['bathrooms'] ?> Baths</span>
      <?php endif; ?>
      <span class="spec"><?= icon('area') ?> <?= number_format((int) $property['area_sqft']) ?> sq.ft.</span>
      <span class="spec"><?= icon('home') ?> <?= category_label($property['category']) ?></span>
    </div>
  </div>

  <a class="property-card__cta" href="<?= property_url($property) ?>">
    <span>View residence</span>
    <?= icon('arrow') ?>
  </a>
</article>
