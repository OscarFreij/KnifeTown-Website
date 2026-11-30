<?php
/** Renders the week's opening hours + visible special days. Expects $weekHours and $specialHours. */
?>
<ul class="hours">
    <?php foreach ($weekHours as $row) { ?>
    <li class="hours__row<?=$row['today'] ? ' is-today' : ''?><?=$row['closed'] ? ' is-closed' : ''?>">
        <span class="hours__day"><?=functions::e($row['name'])?><?php if ($row['today']) { ?> <small>idag</small><?php } ?></span>
        <span class="hours__time"><?=functions::e($row['hours'])?></span>
    </li>
    <?php } ?>
</ul>
<?php if (count($specialHours) > 0) { ?>
<p class="hours__heading">Avvikande öppettider</p>
<ul class="hours hours--special">
    <?php foreach ($specialHours as $row) { ?>
    <li class="hours__row<?=$row['today'] ? ' is-today' : ''?><?=$row['closed'] ? ' is-closed' : ''?>">
        <span class="hours__day">
            <?=functions::e($row['name'])?>
            <small><?=functions::e(date('j/n', strtotime($row['date'])))?></small>
        </span>
        <span class="hours__time"><?=functions::e($row['hours'])?></span>
    </li>
    <?php } ?>
</ul>
<?php } ?>
