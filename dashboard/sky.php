<?php // The line moon and sun of the night mode button, one drawing: style.css turns one into the other. $sky keeps the ids of two buttons apart ?>
<svg class="icon daynight" viewBox="0 0 24 24" aria-hidden="true">
    <mask id="moon-<?= $sky ?>" maskUnits="userSpaceOnUse" x="0" y="0" width="24" height="24"><path fill="#fff" stroke="none" d="M0 0h24v24H0z"/><circle class="bite" fill="#000" stroke="none" cx="15.150" cy="8.850" r="6.670"/></mask>
    <mask id="bite-<?= $sky ?>" maskUnits="userSpaceOnUse" x="0" y="0" width="24" height="24"><circle class="ball" fill="#fff" stroke="#fff" cx="12" cy="12" r="8.800"/></mask>
    <g mask="url(#moon-<?= $sky ?>)"><circle class="ball" cx="12" cy="12" r="8.800"/></g>
    <g mask="url(#bite-<?= $sky ?>)"><circle class="bite" cx="15.150" cy="8.850" r="7.570"/></g>
    <path class="rays" d="M12 2.500v2M12 19.500v2M2.500 12h2M19.500 12h2M5.300 5.300l1.400 1.400M17.300 17.300l1.400 1.400M5.300 18.700l1.400-1.400M17.300 6.700l1.400-1.400"/>
</svg>
