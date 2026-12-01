/**
 * Ersatz für <datalist>-Vorschläge auf Geräten, deren Browser Datalists nicht oder nur unzuverlässig
 * anzeigen (u. a. Firefox für Android, siehe Issue #178).
 *
 * Jedes <input list="..."> wird auf Touch-Geräten bzw. Firefox Android durch eine eigene Vorschlagsliste
 * ergänzt. Die Optionen werden aus dem verknüpften <datalist> gelesen, das Formular bleibt unverändert
 * (der Wert wird weiterhin als normales Textfeld übertragen). Auf allen anderen Geräten bleibt die native
 * Datalist aktiv.
 */
(function () {
    'use strict';

    const MAX_TREFFER = 8;

    function brauchtErsatz() {
        const ua = navigator.userAgent || '';
        const firefoxAndroid = /Android/i.test(ua) && /Firefox|FxiOS/i.test(ua);
        const touch = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        return firefoxAndroid || touch || !('HTMLDataListElement' in window);
    }

    function normalisieren(text) {
        return (text || '')
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .trim();
    }

    function optionenLesen(datalist) {
        return Array.from(datalist.querySelectorAll('option'))
            .map(function (option) {
                const wert = option.value || option.textContent || '';
                const beschriftung = (option.label || option.textContent || '').trim();
                return {
                    wert: wert,
                    text: beschriftung && beschriftung !== wert ? wert + ' – ' + beschriftung : wert,
                    suche: normalisieren(wert + ' ' + beschriftung),
                };
            })
            .filter(function (option) {
                return option.wert !== '';
            });
    }

    let zaehler = 0;

    function aufruesten(input) {
        const datalist = document.getElementById(input.getAttribute('list'));
        if (!datalist) {
            return;
        }
        const optionen = optionenLesen(datalist);
        if (optionen.length === 0) {
            return;
        }

        // Native (ggf. defekte) Datalist-Oberfläche abschalten
        input.removeAttribute('list');
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('autocapitalize', 'none');
        input.setAttribute('spellcheck', 'false');

        const listeId = 'ehl-vorschlaege-' + (++zaehler);
        const container = document.createElement('div');
        container.className = 'ehl-datalist';
        input.parentNode.insertBefore(container, input);
        container.appendChild(input);

        const liste = document.createElement('ul');
        liste.id = listeId;
        liste.className = 'ehl-datalist-liste w3-card-4 w3-white';
        liste.setAttribute('role', 'listbox');
        liste.hidden = true;
        container.appendChild(liste);

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', listeId);
        input.setAttribute('aria-expanded', 'false');

        let aktiv = -1;
        let treffer = [];

        function schliessen() {
            liste.hidden = true;
            aktiv = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }

        function markieren(index) {
            const eintraege = liste.querySelectorAll('li');
            eintraege.forEach(function (li, i) {
                li.classList.toggle('ehl-datalist-aktiv', i === index);
                li.setAttribute('aria-selected', i === index ? 'true' : 'false');
            });
            aktiv = index;
            if (index >= 0 && eintraege[index]) {
                input.setAttribute('aria-activedescendant', eintraege[index].id);
                eintraege[index].scrollIntoView({block: 'nearest'});
            }
        }

        function uebernehmen(option) {
            input.value = option.wert;
            schliessen();
            input.dispatchEvent(new Event('input', {bubbles: true}));
            input.dispatchEvent(new Event('change', {bubbles: true}));
        }

        function anzeigen() {
            const suchbegriff = normalisieren(input.value);
            treffer = optionen.filter(function (option) {
                return suchbegriff === '' || option.suche.includes(suchbegriff);
            });
            // Treffer am Wortanfang zuerst
            treffer.sort(function (a, b) {
                return (b.suche.startsWith(suchbegriff) ? 1 : 0) - (a.suche.startsWith(suchbegriff) ? 1 : 0);
            });
            treffer = treffer.slice(0, MAX_TREFFER);

            liste.innerHTML = '';
            if (treffer.length === 0 || (treffer.length === 1 && treffer[0].wert === input.value)) {
                schliessen();
                return;
            }
            treffer.forEach(function (option, i) {
                const li = document.createElement('li');
                li.id = listeId + '-' + i;
                li.className = 'ehl-datalist-eintrag';
                li.setAttribute('role', 'option');
                li.textContent = option.text;
                // pointerdown statt click, damit der Fokus (blur) die Liste nicht vorher schließt
                li.addEventListener('pointerdown', function (event) {
                    event.preventDefault();
                    uebernehmen(option);
                });
                liste.appendChild(li);
            });
            liste.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            aktiv = -1;
        }

        input.addEventListener('input', anzeigen);
        input.addEventListener('focus', anzeigen);
        input.addEventListener('blur', function () {
            setTimeout(schliessen, 150);
        });
        input.addEventListener('keydown', function (event) {
            if (liste.hidden) {
                if (event.key === 'ArrowDown') {
                    anzeigen();
                    event.preventDefault();
                }
                return;
            }
            if (event.key === 'ArrowDown') {
                markieren(Math.min(aktiv + 1, treffer.length - 1));
                event.preventDefault();
            } else if (event.key === 'ArrowUp') {
                markieren(Math.max(aktiv - 1, 0));
                event.preventDefault();
            } else if (event.key === 'Enter' && aktiv >= 0) {
                uebernehmen(treffer[aktiv]);
                event.preventDefault();
            } else if (event.key === 'Escape') {
                schliessen();
            }
        });
    }

    function init() {
        if (!brauchtErsatz()) {
            return;
        }
        document.querySelectorAll('input[list]').forEach(aufruesten);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
