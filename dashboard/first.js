// Runs before anything is drawn. top.php loads it at the start of the page
{
    // PHP needs the time zone to know what day it is here
    const zone = 'tz=' + Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (!document.cookie.split('; ').includes(zone)) {
        document.cookie = zone + '; path=/; max-age=31536000; samesite=lax';
        if (document.cookie.includes(zone)) location.reload();
    }
    // The side menu is open on the first page of a visit, then every page starts with it closed. The journeys and phones always do
    if (matchMedia('(min-width: 901px)').matches && ('road' in document.currentScript.dataset || sessionStorage.getItem('entered'))) document.body.classList.add('toggled');
    sessionStorage.setItem('entered', 'yes');
    // The graphs that were open on the dashboard are open again
    if ('graphs' in document.currentScript.dataset) for (const id of ['feels', 'nights', 'sips', 'strides', 'blooms', 'trail']) if (sessionStorage.getItem(id)) document.body.classList.add(id);
}
