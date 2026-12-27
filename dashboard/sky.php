<?php // The sun and the moon of the night mode button, one drawing: style.css turns one into the other. $sky keeps the ids of two buttons apart ?>
<svg class="daynight" viewBox="0 0 40 40" aria-hidden="true">
    <defs>
        <radialGradient id="sun-<?= $sky ?>" cx=".36" cy=".3" r=".8"><stop stop-color="#fff0a8"/><stop offset=".45" stop-color="#ffc13b"/><stop offset="1" stop-color="#ec7f0c"/></radialGradient>
        <radialGradient id="moon-<?= $sky ?>" cx=".3" cy=".4" r=".85"><stop stop-color="#fff"/><stop offset=".5" stop-color="#dcdcf4"/><stop offset="1" stop-color="#9a97cc"/></radialGradient>
        <mask id="bite-<?= $sky ?>" maskUnits="userSpaceOnUse" x="0" y="0" width="40" height="40"><path fill="#fff" d="M0 0h40v40H0z"/><circle class="shadow" cx="26.500" cy="14.500" r="9.800"/></mask>
    </defs>
    <path class="rays" fill="none" d="M20 3.500v4M20 32.500v4M3.500 20h4M32.500 20h4M9 9l2 2M29 29l2 2M9 31l2-2M29 11l2-2"/>
    <g mask="url(#bite-<?= $sky ?>)"><g class="ball">
        <circle cx="20" cy="20" r="8.600" fill="url(#sun-<?= $sky ?>)" stroke="#d9730a" stroke-width=".8"/>
        <g class="moon"><circle cx="20" cy="20" r="9.200" fill="url(#moon-<?= $sky ?>)"/><g fill="#8f8cc0" opacity=".45"><circle cx="14.600" cy="19" r="1.500"/><circle cx="17.500" cy="25" r="1.900"/><circle cx="22.500" cy="26.300" r="1"/></g></g>
    </g></g>
    <g class="stars" fill="#fff"><path d="M28.500 9.500q.4 3.100 3.500 3.500-3.100.4-3.500 3.500-.4-3.100-3.500-3.500 3.100-.4 3.500-3.500z"/><path d="M33 18.500q.25 1.950 2.200 2.200-1.950.25-2.200 2.200-.25-1.950-2.200-2.200 1.950-.25 2.200-2.200z"/></g>
</svg>
