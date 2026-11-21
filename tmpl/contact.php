<?php

/**
 * mod_qlcontact
 *
 * @copyright  Copyright (C) 2026. All rights reserved.
 * @license    GNU General Public License version 2 or later;
 * @var     $contact     ?Contact
 * @var     $parametersBasic     ParametersBasic
 * @var     $parametersCustom    ParametersCustom
 * @var     $BASE_PATH   string
 * @var     $ROOT_URL    string
 */

use Hoochicken\Module\Qlcontact\Site\Helper\ParametersBasic;
use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersCustom;

defined('_JEXEC') or die;

if (empty($contact)) return;

$e ??= static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<div class="qlcontact contact-card <?= $e($parametersCustom->getContactItemClass('col-md-4')) ?>">
    <h2><?= $e($contact->getName()) ?> <?php if ($parametersCustom->isDebug()): ?>(<?= $contact->getId() ?>)<?php endif; ?></h2>

    <?php if ($contact->hasPosition()): ?>
    <div class="position">
        <?= $e($contact->getPosition()) ?>
    </div>
    <?php endif; ?>
    <?php if ($contact->existsImage($BASE_PATH)): ?>
        <div class="image">
            <img src="<?= $e($contact->getImageUrl($ROOT_URL ?? '')) ?>" title="<?= $e($contact->getName()) ?>" alt="<?= $e($contact->getName()) ?>"/>
        </div>
    <?php endif; ?>
    <?php if ($contact->hasEmail()): ?>
    <div class="email">
        <a href="mailto:<?= $e($contact->getEmail()) ?>"><?= $e($contact->getEmail()) ?></a>
    </div>
    <?php endif; ?>
    <?php if ($contact->hasTelephone()): ?>
    <div class="telephone">
        <a href="tel:<?= $e($contact->getTelephoneNormalized()) ?>"><?= $e($contact->getTelephone()) ?></a>
    </div>
    <?php endif; ?>
    <?php if ($contact->hasMobile()): ?>
    <div class="mobile">
        <a href="tel:<?= $e($contact->getMobileNormalized()) ?>"><?= $e($contact->getMobile()) ?></a>
    </div>
    <?php endif; ?>
    <?php if ($contact->hasMisc()): ?>
    <div class="misc">
        <?= $contact->getMisc() /* editor HTML, intentionally not escaped */ ?>
    </div>
    <?php endif; ?>
</div>
